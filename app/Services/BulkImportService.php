<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Department;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Throwable;

/**
 * Bulk import of assets and user accounts from a .csv or .xlsx sheet.
 *
 * All or nothing: every row is checked first. If any row has a problem,
 * nothing is written and the caller gets the list of row numbers and messages.
 * Only when the whole file is clean are the rows saved, in one transaction.
 *
 * Row numbers match the spreadsheet: the header is row 1, the first data row is row 2.
 *
 * Scoping is enforced here, not trusted from the file:
 *  - a Store Manager's assets always go to their own store (store_code is ignored);
 *  - a Store Manager may only create store_staff accounts in their own store.
 */
class BulkImportService
{
    /** Largest file we accept in one go (data rows, header excluded). */
    public const MAX_ROWS = 1000;

    public const DEFAULT_PASSWORD = 'password123';

    /** @var list<string> */
    public const ASSET_COLUMNS = [
        'equipment_name', 'department_name', 'store_code', 'serial_number', 'model_number',
        'manufacturer', 'purchase_price', 'purchase_date', 'payment_voucher_number',
    ];

    /** @var list<string> */
    public const USER_COLUMNS = [
        'name', 'email', 'employee_code', 'role_code', 'store_code', 'password', 'is_active',
    ];

    /**
     * @return array{imported: int, errors: list<array{row: int|null, messages: list<string>}>}
     */
    public function importAssets(UploadedFile $file, User $actor): array
    {
        $required = $actor->isHq()
            ? ['equipment_name', 'department_name', 'store_code']
            : ['equipment_name', 'department_name'];

        $sheet = $this->readSheet($file, self::ASSET_COLUMNS, $required);

        if (isset($sheet['error'])) {
            return $this->fileError($sheet['error']);
        }

        $departments = Department::active()->get()->keyBy(fn (Department $d) => Str::lower(trim($d->name)));
        $stores = Store::active()->get()->keyBy(fn (Store $s) => Str::upper($s->store_code));

        $errors = [];
        $valid = [];

        foreach ($sheet['rows'] as $rowNumber => $row) {
            $messages = Validator::make($row, [
                'equipment_name' => ['required', 'string', 'max:255'],
                'department_name' => ['required', 'string'],
                'store_code' => [$actor->isHq() ? 'required' : 'nullable', 'string'],
                'serial_number' => ['nullable', 'string', 'max:255'],
                'model_number' => ['nullable', 'string', 'max:255'],
                'manufacturer' => ['nullable', 'string', 'max:255'],
                'purchase_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
                'purchase_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
                'payment_voucher_number' => ['nullable', 'string', 'max:100'],
            ], [
                'purchase_date.date_format' => 'The purchase date must be written as YYYY-MM-DD.',
                'purchase_date.before_or_equal' => 'The purchase date cannot be in the future.',
            ])->errors()->all();

            $department = $departments->get(Str::lower($row['department_name']));
            if ($row['department_name'] !== '' && ! $department) {
                $messages[] = "Department \"{$row['department_name']}\" was not found or is inactive.";
            }

            // A manager's rows always land in their own store, whatever the file says.
            $store = $actor->isHq() ? $stores->get(Str::upper($row['store_code'])) : $actor->store;
            if ($actor->isHq() && $row['store_code'] !== '' && ! $store) {
                $messages[] = "Store code \"{$row['store_code']}\" was not found or is inactive.";
            }

            if ($messages) {
                $errors[] = ['row' => $rowNumber, 'messages' => $messages];

                continue;
            }

            $valid[] = [
                'store_id' => $store->id,
                'department_id' => $department->id,
                'equipment_name' => $row['equipment_name'],
                'serial_number' => $row['serial_number'] ?: null,
                'model_number' => $row['model_number'] ?: null,
                'manufacturer' => $row['manufacturer'] ?: null,
                'purchase_price' => $row['purchase_price'] !== '' ? $row['purchase_price'] : null,
                'purchase_date' => $row['purchase_date'] ?: null,
                'payment_voucher_number' => $row['payment_voucher_number'] ?: null,
            ];
        }

        if ($errors) {
            return ['imported' => 0, 'errors' => $errors];
        }

        DB::transaction(function () use ($valid, $actor) {
            foreach ($valid as $attributes) {
                // asset_tag is left empty on purpose: Asset::creating() takes the next tag for the store.
                $asset = Asset::create($attributes + [
                    'status' => Asset::STATUS_AVAILABLE,
                    'created_by' => $actor->id,
                ]);

                AuditLogger::log('asset.imported', asset: $asset,
                    new: Arr::only($asset->getAttributes(), Asset::DETAIL_FIELDS),
                    remarks: "Imported {$asset->asset_tag} — {$asset->equipment_name} (bulk import)",
                    actor: $actor);
            }
        });

        return ['imported' => count($valid), 'errors' => []];
    }

    /**
     * @return array{imported: int, errors: list<array{row: int|null, messages: list<string>}>}
     */
    public function importUsers(UploadedFile $file, User $actor): array
    {
        $sheet = $this->readSheet($file, self::USER_COLUMNS, ['name', 'email']);

        if (isset($sheet['error'])) {
            return $this->fileError($sheet['error']);
        }

        $roles = Role::all()->keyBy('role_code');
        $stores = Store::active()->get()->keyBy(fn (Store $s) => Str::upper($s->store_code));
        $allowedRoles = $actor->isHq()
            ? [Role::HQ_ADMIN, Role::STORE_MANAGER, Role::STORE_STAFF]
            : [Role::STORE_STAFF];

        $errors = [];
        $valid = [];
        /** @var array<string, int> $seenEmails lower-cased email => first row it appeared on */
        $seenEmails = [];

        foreach ($sheet['rows'] as $rowNumber => $row) {
            $row['role_code'] = Str::lower($row['role_code']) ?: Role::STORE_STAFF;
            $row['is_active'] = Str::lower($row['is_active']);

            $messages = Validator::make($row, [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
                'employee_code' => ['nullable', 'string', 'max:50'],
                'role_code' => [Rule::in($allowedRoles)],
                'password' => ['nullable', 'string', 'min:8'],
                'is_active' => ['nullable', Rule::in(['1', '0', 'true', 'false', 'yes', 'no'])],
            ], [
                'email.unique' => "The email {$row['email']} is already registered.",
                'role_code.in' => $actor->isHq()
                    ? 'The role code must be hq_admin, store_manager or store_staff.'
                    : 'Store managers can only import store_staff accounts.',
                'is_active.in' => 'is_active must be 1 or 0.',
            ])->errors()->all();

            $emailKey = Str::lower($row['email']);
            if ($emailKey !== '' && isset($seenEmails[$emailKey])) {
                $messages[] = "The email {$row['email']} is already used on row {$seenEmails[$emailKey]} of this file.";
            } elseif ($emailKey !== '') {
                $seenEmails[$emailKey] = $rowNumber;
            }

            $store = $this->storeForUserRow($row, $actor, $stores, $messages);

            if ($messages) {
                $errors[] = ['row' => $rowNumber, 'messages' => $messages];

                continue;
            }

            $valid[] = [
                'name' => $row['name'],
                'email' => $row['email'],
                'employee_code' => $row['employee_code'] ?: null,
                'role_id' => $roles[$row['role_code']]->id,
                'store_id' => $store?->id,
                'password' => $row['password'] ?: self::DEFAULT_PASSWORD, // hashed below, once the whole file is valid
                'is_active' => ! in_array($row['is_active'], ['0', 'false', 'no'], true),
            ];
        }

        if ($errors) {
            return ['imported' => 0, 'errors' => $errors];
        }

        DB::transaction(function () use ($valid, $actor, $roles) {
            foreach ($valid as $attributes) {
                $user = User::create(['password' => Hash::make($attributes['password'])] + $attributes);
                $roleName = $roles->firstWhere('id', $user->role_id)->role_name;

                AuditLogger::log('user.imported',
                    storeId: $user->store_id,
                    new: $user->only(['name', 'email', 'employee_code', 'role_id', 'store_id', 'is_active']),
                    remarks: "Imported user {$user->email} ({$roleName}) (bulk import)",
                    actor: $actor);
            }
        });

        return ['imported' => count($valid), 'errors' => []];
    }

    /**
     * Example rows for the downloadable template, using real store codes and departments.
     *
     * @return array{columns: list<string>, rows: list<list<string>>}
     */
    public function template(string $type, User $actor): array
    {
        $storeCodes = $actor->isHq()
            ? Store::active()->orderBy('id')->limit(2)->pluck('store_code')->all()
            : [$actor->store->store_code];
        $firstStore = $storeCodes[0] ?? '';
        $secondStore = $storeCodes[1] ?? $firstStore;

        if ($type === 'users') {
            return [
                'columns' => self::USER_COLUMNS,
                'rows' => [
                    $actor->isHq()
                        ? ['Farhana Akter', 'farhana.akter@example.com', 'EMP-2041', Role::STORE_MANAGER, $firstStore, '', '1']
                        : ['Farhana Akter', 'farhana.akter@example.com', 'EMP-2041', Role::STORE_STAFF, $firstStore, '', '1'],
                    ['Rakib Hossain', 'rakib.hossain@example.com', 'EMP-2042', Role::STORE_STAFF, $secondStore, 'Welcome2026', '1'],
                ],
            ];
        }

        $departments = Department::active()->orderBy('name')->limit(2)->pluck('name')->all();

        return [
            'columns' => self::ASSET_COLUMNS,
            'rows' => [
                ['Dell Latitude 5440 Laptop', $departments[0] ?? '', $firstStore, 'DL5440-8FX2K93', 'Latitude 5440', 'Dell', '98500.00', now()->subMonths(2)->format('Y-m-d'), 'PV-'.now()->year.'-1184'],
                ['HP LaserJet Pro M404dn Printer', $departments[1] ?? $departments[0] ?? '', $secondStore, 'VNB3K45821', 'M404dn', 'HP', '42000.00', now()->subMonth()->format('Y-m-d'), 'PV-'.now()->year.'-1207'],
            ],
        ];
    }

    /**
     * Works out (and checks) the store of one user row. Adds to $messages on a problem.
     *
     * @param  array<string, string>  $row
     * @param  Collection<string, Store>  $stores
     * @param  list<string>  $messages
     */
    private function storeForUserRow(array $row, User $actor, Collection $stores, array &$messages): ?Store
    {
        $code = Str::upper($row['store_code']);

        if ($row['role_code'] === Role::HQ_ADMIN) {
            if ($code !== '') {
                $messages[] = 'HQ admin accounts do not belong to a store — leave store_code empty.';
            }

            return null;
        }

        if (! $actor->isHq()) {
            if ($code !== '' && $code !== Str::upper($actor->store->store_code)) {
                $messages[] = "You can only add users to your own store ({$actor->store->store_code}).";
            }

            return $actor->store;
        }

        if ($code === '') {
            $messages[] = 'Store managers and staff need a store_code.';

            return null;
        }

        $store = $stores->get($code);
        if (! $store) {
            $messages[] = "Store code \"{$row['store_code']}\" was not found or is inactive.";
        }

        return $store;
    }

    /**
     * Reads the uploaded sheet into rows keyed by spreadsheet row number.
     * Every known column is present in every row (trimmed string, '' when blank).
     *
     * @param  list<string>  $columns
     * @param  list<string>  $required
     * @return array{rows: array<int, array<string, string>>}|array{error: string}
     */
    private function readSheet(UploadedFile $file, array $columns, array $required): array
    {
        try {
            $lines = Str::lower($file->getClientOriginalExtension()) === 'xlsx'
                ? $this->xlsxLines($file->getRealPath())
                : $this->csvLines($file->getRealPath());
        } catch (Throwable) {
            return ['error' => 'The file could not be read. Save it as .csv (UTF-8) or .xlsx and try again.'];
        }

        if ($lines === []) {
            return ['error' => 'The file is empty.'];
        }

        $header = array_map(
            fn (string $heading) => Str::of($heading)->replace("\u{FEFF}", '')->trim()->lower()->replace([' ', '-'], '_')->toString(),
            array_shift($lines),
        );

        if (in_array('asset_tag', $header, true)) {
            return ['error' => 'Remove the asset_tag column: tags are generated automatically for each store.'];
        }

        $missing = array_values(array_diff($required, $header));
        if ($missing) {
            return ['error' => 'Missing required column'.(count($missing) > 1 ? 's' : '').': '.implode(', ', $missing).'. Download the template to see the expected header row.'];
        }

        $rows = [];
        foreach ($lines as $index => $cells) {
            if (implode('', $cells) === '') {
                continue; // blank line
            }

            $row = [];
            foreach ($columns as $column) {
                $position = array_search($column, $header, true);
                $row[$column] = $position === false ? '' : trim($cells[$position] ?? '');
            }

            $rows[$index + 2] = $row; // +1 for the header, +1 because spreadsheets count from 1
        }

        if ($rows === []) {
            return ['error' => 'The file has a header row but no data rows.'];
        }

        if (count($rows) > self::MAX_ROWS) {
            return ['error' => 'The file has '.count($rows).' rows. Import at most '.self::MAX_ROWS.' rows at a time.'];
        }

        return ['rows' => $rows];
    }

    /**
     * @return list<list<string>>
     */
    private function csvLines(string $path): array
    {
        $handle = fopen($path, 'r');

        // Skip a UTF-8 byte order mark (Excel adds one) and detect ";" files from European Excel.
        $firstLine = (string) fgets($handle);
        $delimiter = ! str_contains($firstLine, ',') && str_contains($firstLine, ';') ? ';' : ',';
        rewind($handle);
        if (fread($handle, 3) !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $lines = [];
        while (($cells = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
            $lines[] = array_map(fn ($cell) => (string) $cell, $cells);
        }

        fclose($handle);

        return $lines;
    }

    /**
     * Reads the first worksheet of an .xlsx file (needs openspout/openspout).
     *
     * @return list<list<string>>
     */
    private function xlsxLines(string $path): array
    {
        $reader = new XlsxReader;
        $reader->open($path);

        $lines = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $lines[] = array_map($this->xlsxCell(...), $row->toArray());
            }
            break; // first sheet only
        }

        $reader->close();

        return $lines;
    }

    /** One spreadsheet cell as plain text (dates as YYYY-MM-DD, whole numbers without ".0"). */
    private function xlsxCell(mixed $value): string
    {
        return match (true) {
            $value === null => '',
            $value instanceof DateTimeInterface => $value->format('Y-m-d'),
            is_bool($value) => $value ? '1' : '0',
            is_float($value) && floor($value) === $value => (string) (int) $value,
            is_array($value) => implode('', array_map(fn ($run) => $run->text ?? '', $value)),
            is_scalar($value) => (string) $value,
            default => '',
        };
    }

    /**
     * @return array{imported: int, errors: list<array{row: int|null, messages: list<string>}>}
     */
    private function fileError(string $message): array
    {
        return ['imported' => 0, 'errors' => [['row' => null, 'messages' => [$message]]]];
    }
}
