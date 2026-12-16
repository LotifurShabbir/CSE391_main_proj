<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Tests\TestCase;

/** Bulk import: tags are generated, scope is enforced, and a bad file writes nothing. */
class ImportTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function store(string $code): Store
    {
        return Store::where('store_code', $code)->firstOrFail();
    }

    /** @param  list<list<string>>  $rows  first row is the header */
    private function csv(array $rows): UploadedFile
    {
        $content = implode("\n", array_map(fn (array $row) => implode(',', $row), $rows))."\n";

        return UploadedFile::fake()->createWithContent('import.csv', "\xEF\xBB\xBF".$content);
    }

    public function test_hq_imports_assets_into_several_stores_with_generated_tags(): void
    {
        $file = $this->csv([
            ['equipment_name', 'department_name', 'store_code', 'serial_number', 'purchase_price', 'purchase_date'],
            ['Dell Latitude 5440', 'it & networking', 'dhk', 'SN-1', '98500', '2026-10-14'],
            ['HP LaserJet M404dn', 'Operations', 'CTG', '', '', ''],
        ]);

        $this->actingAs($this->user('hq@inventory.test'))
            ->post('/imports/assets', ['file' => $file])
            ->assertRedirect('/imports')
            ->assertSessionHas('success', '2 assets imported successfully.');

        $laptop = Asset::where('asset_tag', 'DHK-0013')->firstOrFail();
        $this->assertSame('Dell Latitude 5440', $laptop->equipment_name);
        $this->assertSame('IT & Networking', $laptop->department->name);
        $this->assertSame(Asset::STATUS_AVAILABLE, $laptop->status);

        $printer = Asset::where('asset_tag', 'CTG-0010')->firstOrFail();
        $this->assertSame($this->store('CTG')->id, $printer->store_id);
        $this->assertNull($printer->purchase_price);

        $this->assertSame(2, AuditLog::where('action_type', 'asset.imported')->count());
    }

    public function test_manager_asset_import_always_goes_to_their_own_store(): void
    {
        $file = $this->csv([
            ['equipment_name', 'department_name', 'store_code'],
            ['Epson Projector', 'Operations', 'DHK'],
            ['Cisco Switch', 'IT & Networking', ''],
        ]);

        $this->actingAs($this->user('manager.ctg@inventory.test'))
            ->post('/imports/assets', ['file' => $file])
            ->assertSessionHas('success', '2 assets imported successfully.');

        $imported = Asset::whereIn('equipment_name', ['Epson Projector', 'Cisco Switch'])->orderBy('asset_tag')->get();
        $this->assertSame(['CTG-0010', 'CTG-0011'], $imported->pluck('asset_tag')->all());
        $this->assertTrue($imported->every(fn (Asset $asset) => $asset->store_id === $this->store('CTG')->id));
        $this->assertFalse(Asset::where('asset_tag', 'DHK-0013')->exists());
    }

    public function test_invalid_rows_are_reported_by_row_number_and_nothing_is_saved(): void
    {
        $assetCount = Asset::count();
        $file = $this->csv([
            ['equipment_name', 'department_name', 'store_code', 'purchase_date'],
            ['Valid Laptop', 'Operations', 'DHK', '2026-01-05'],
            ['', 'Space Program', 'DHK', '05/01/2026'],
            ['Router', 'Operations', 'XYZ', ''],
        ]);

        $this->actingAs($this->user('hq@inventory.test'))
            ->post('/imports/assets', ['file' => $file])
            ->assertRedirect('/imports')
            ->assertSessionMissing('success')
            ->assertSessionHas('import_type', 'assets')
            ->assertSessionHas('import_errors', function (array $errors) {
                $byRow = array_column($errors, 'messages', 'row');

                return array_keys($byRow) === [3, 4]
                    && count($byRow[3]) === 3 // name, department, date
                    && str_contains($byRow[4][0], 'XYZ');
            });

        $this->get('/imports')->assertOk()
            ->assertSee('Assets import stopped. Nothing was saved.')
            ->assertSee('Store code &quot;XYZ&quot; was not found or is inactive.', false);

        $this->assertSame($assetCount, Asset::count());
        $this->assertFalse(AuditLog::where('action_type', 'asset.imported')->exists());

        // The tag counter was not consumed either: the next real asset still gets DHK-0013.
        $this->actingAs($this->user('hq@inventory.test'))
            ->post('/imports/assets', ['file' => $this->csv([
                ['equipment_name', 'department_name', 'store_code'],
                ['Valid Laptop', 'Operations', 'DHK'],
            ])]);
        $this->assertTrue(Asset::where('asset_tag', 'DHK-0013')->exists());
    }

    public function test_a_file_with_an_asset_tag_column_is_rejected(): void
    {
        $file = $this->csv([
            ['asset_tag', 'equipment_name', 'department_name', 'store_code'],
            ['DHK-9999', 'Laptop', 'Operations', 'DHK'],
        ]);

        $this->actingAs($this->user('hq@inventory.test'))
            ->post('/imports/assets', ['file' => $file])
            ->assertSessionHas('import_errors', fn (array $errors) => $errors[0]['row'] === null
                && str_contains($errors[0]['messages'][0], 'asset_tag'));

        $this->assertFalse(Asset::where('asset_tag', 'DHK-9999')->exists());
    }

    public function test_hq_imports_users_with_hashed_default_passwords(): void
    {
        $file = $this->csv([
            ['name', 'email', 'employee_code', 'role_code', 'store_code', 'password', 'is_active'],
            ['Farhana Akter', 'farhana@inventory.test', 'EMP-2041', 'store_manager', 'SYL', '', '1'],
            ['Rakib Hossain', 'rakib@inventory.test', '', '', 'CTG', 'Welcome2026', '0'],
            ['Head Office Two', 'hq2@inventory.test', '', 'hq_admin', '', '', ''],
        ]);

        $this->actingAs($this->user('hq@inventory.test'))
            ->post('/imports/users', ['file' => $file])
            ->assertSessionHas('success', '3 users imported successfully.');

        $farhana = $this->user('farhana@inventory.test');
        $this->assertTrue($farhana->isManager());
        $this->assertSame($this->store('SYL')->id, $farhana->store_id);
        $this->assertTrue(Hash::check('password123', $farhana->password));

        $rakib = $this->user('rakib@inventory.test');
        $this->assertTrue($rakib->isStaff());
        $this->assertFalse($rakib->is_active);
        $this->assertTrue(Hash::check('Welcome2026', $rakib->password));

        $this->assertNull($this->user('hq2@inventory.test')->store_id);
        $this->assertSame(3, AuditLog::where('action_type', 'user.imported')->count());
    }

    public function test_manager_cannot_import_managers_admins_or_other_stores_users(): void
    {
        $userCount = User::count();
        $file = $this->csv([
            ['name', 'email', 'role_code', 'store_code'],
            ['New Staff', 'new.staff@inventory.test', 'store_staff', ''],
            ['Sneaky Manager', 'sneaky.manager@inventory.test', 'store_manager', 'DHK'],
            ['Sneaky Admin', 'sneaky.admin@inventory.test', 'hq_admin', ''],
            ['Wrong Store', 'wrong.store@inventory.test', 'store_staff', 'CTG'],
        ]);

        $this->actingAs($this->user('manager.dhk@inventory.test'))
            ->post('/imports/users', ['file' => $file])
            ->assertSessionHas('import_errors', fn (array $errors) => array_column($errors, 'row') === [3, 4, 5]);

        $this->assertSame($userCount, User::count());
    }

    public function test_manager_imports_staff_into_their_own_store(): void
    {
        $this->actingAs($this->user('manager.dhk@inventory.test'))
            ->post('/imports/users', ['file' => $this->csv([
                ['name', 'email', 'store_code'],
                ['Mitu Rahman', 'mitu@inventory.test', ''],
            ])])
            ->assertSessionHas('success', '1 user imported successfully.');

        $mitu = $this->user('mitu@inventory.test');
        $this->assertSame(Role::idFor(Role::STORE_STAFF), $mitu->role_id);
        $this->assertSame($this->store('DHK')->id, $mitu->store_id);
    }

    public function test_duplicate_emails_in_the_file_or_database_are_rejected(): void
    {
        $file = $this->csv([
            ['name', 'email', 'store_code'],
            ['First Copy', 'twin@inventory.test', 'DHK'],
            ['Second Copy', 'TWIN@inventory.test', 'DHK'],
            ['Existing', 'staff.ctg@inventory.test', 'CTG'],
        ]);

        $this->actingAs($this->user('hq@inventory.test'))
            ->post('/imports/users', ['file' => $file])
            ->assertSessionHas('import_errors', fn (array $errors) => array_column($errors, 'row') === [3, 4]
                && str_contains($errors[0]['messages'][0], 'row 2'));

        $this->assertFalse(User::where('email', 'twin@inventory.test')->exists());
    }

    public function test_xlsx_files_are_imported_too(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'import').'.xlsx';
        $writer = new XlsxWriter;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(['equipment_name', 'department_name', 'store_code', 'purchase_price', 'purchase_date']));
        // A date cell as Excel saves it: a number with a date format.
        $writer->addRow(Row::fromValuesWithStyles(
            ['Lenovo ThinkPad T14', 'Finance & Accounts', 'SYL', 112000, new DateTimeImmutable('2026-09-01')],
            [4 => (new Style)->withFormat('yyyy-mm-dd')],
        ));
        $writer->close();

        $this->actingAs($this->user('hq@inventory.test'))
            ->post('/imports/assets', ['file' => new UploadedFile($path, 'assets.xlsx', null, null, true)])
            ->assertSessionHas('success', '1 asset imported successfully.');

        $thinkpad = Asset::where('equipment_name', 'Lenovo ThinkPad T14')->firstOrFail();
        $this->assertSame('SYL-0009', $thinkpad->asset_tag);
        $this->assertSame('112000.00', $thinkpad->purchase_price);
        $this->assertSame('2026-09-01', $thinkpad->purchase_date->format('Y-m-d'));

        @unlink($path);
    }

    public function test_templates_download_and_staff_are_kept_out(): void
    {
        $response = $this->actingAs($this->user('manager.dhk@inventory.test'))->get('/imports/templates/assets');
        $response->assertOk()->assertDownload('asset_import_template.csv');
        $this->assertStringContainsString('equipment_name,department_name,store_code', $response->streamedContent());

        $staff = $this->user('staff.dhk@inventory.test');
        $this->actingAs($staff)->get('/imports')->assertForbidden();
        $this->actingAs($staff)->post('/imports/assets')->assertForbidden();
        $this->actingAs($staff)->post('/imports/users')->assertForbidden();
    }
}
