<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use App\Services\CsvExporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Audit trail (table: audit_logs) — HQ and store managers (route middleware).
 *  - HQ: every entry.  Manager: their store's entries (AuditLog::visibleTo).
 *  - Same filters drive the page and the CSV export.
 */
class AuditLogController extends Controller
{
    /** Columns that hold an id, shown by name in the change viewer. */
    private const ID_FIELDS = ['store_id', 'department_id', 'role_id', 'staff_user_id', 'assigned_by', 'created_by', 'from_store_id', 'to_store_id'];

    /** GET /audit-logs */
    public function index(Request $request): View
    {
        $user = $request->user();

        $logs = $this->filteredLogs($request)
            ->with('user', 'asset', 'store')
            ->paginate(25)
            ->withQueryString();

        return view('audit-logs.index', [
            'logs' => $logs,
            'changes' => $this->readableChanges($logs->getCollection()),
            'actionTypes' => AuditLog::visibleTo($user)->distinct()->orderBy('action_type')->pluck('action_type'),
            'stores' => $user->isHq() ? Store::orderBy('store_code')->get() : collect(),
        ]);
    }

    /** GET /audit-logs/export — the filtered, role-scoped entries as audit_logs_YYYY-MM-DD.csv */
    public function export(Request $request): StreamedResponse
    {
        $rows = $this->filteredLogs($request)
            ->with('user', 'asset', 'store')
            ->lazy(500)
            ->map(fn (AuditLog $log) => [
                $log->created_at?->format('Y-m-d H:i:s'),
                $log->action_type,
                $log->store?->store_code,
                $log->asset?->asset_tag,
                $log->user?->name ?? 'System',
                $log->user?->email,
                $log->remarks,
                $log->old_values,
                $log->new_values,
            ]);

        return CsvExporter::download('audit_logs', [
            'Date', 'Action', 'Store', 'Asset Tag', 'User', 'User Email', 'Remarks', 'Old Values', 'New Values',
        ], $rows);
    }

    /** Role scope + search + action / store / date filters, newest first. */
    private function filteredLogs(Request $request): Builder
    {
        $request->validate([
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $user = $request->user();
        $term = '%'.$request->input('search').'%';

        return AuditLog::visibleTo($user)
            ->when($request->filled('search'), fn ($query) => $query->where(fn ($q) => $q
                ->where('remarks', 'like', $term)
                ->orWhereHas('asset', fn ($asset) => $asset->where('asset_tag', 'like', $term))
                ->orWhereHas('user', fn ($actor) => $actor->where('name', 'like', $term)->orWhere('email', 'like', $term))))
            ->when($request->filled('action'), fn ($query) => $query->where('action_type', $request->input('action')))
            ->when($user->isHq() && $request->filled('store'), fn ($query) => $query->where('store_id', $request->input('store')))
            ->when($request->filled('date_from'), fn ($query) => $query->whereDate('created_at', '>=', $request->input('date_from')))
            ->when($request->filled('date_to'), fn ($query) => $query->whereDate('created_at', '<=', $request->input('date_to')))
            ->latest('id');
    }

    /**
     * old_values / new_values as rows of [field, before, after] for the change viewer,
     * with ids replaced by names (store code, department, role, person).
     *
     * @param  Collection<int, AuditLog>  $logs
     * @return array<int, list<array{field: string, old: string, new: string}>>
     */
    private function readableChanges(Collection $logs): array
    {
        $userIds = $logs->flatMap(fn (AuditLog $log) => collect([$log->old_values, $log->new_values])
            ->flatMap(fn ($values) => collect($values ?? [])->only(['staff_user_id', 'assigned_by', 'created_by'])->values()))
            ->filter()->unique();

        $names = [
            'store' => Store::pluck('store_code', 'id'),
            'department' => Department::pluck('name', 'id'),
            'role' => Role::pluck('role_name', 'id'),
            'user' => User::whereIn('id', $userIds)->pluck('name', 'id'),
        ];

        $format = function (string $field, mixed $value) use ($names): string {
            if ($value === null || $value === '') {
                return '—';
            }
            if (is_bool($value)) {
                return $value ? 'Yes' : 'No';
            }
            if (is_array($value)) {
                return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
            if (in_array($field, self::ID_FIELDS, true)) {
                $kind = match (true) {
                    str_contains($field, 'store') => 'store',
                    $field === 'department_id' => 'department',
                    $field === 'role_id' => 'role',
                    default => 'user',
                };

                return $names[$kind][$value] ?? '#'.$value;
            }

            return (string) $value;
        };

        return $logs->mapWithKeys(function (AuditLog $log) use ($format) {
            $old = $log->old_values ?? [];
            $new = $log->new_values ?? [];

            $rows = collect(array_unique([...array_keys($old), ...array_keys($new)]))
                ->map(fn (int|string $field) => [
                    'field' => Str::of((string) $field)->replaceLast('_id', '')->replace('_', ' ')->ucfirst()->toString(),
                    'old' => array_key_exists($field, $old) ? $format((string) $field, $old[$field]) : '—',
                    'new' => array_key_exists($field, $new) ? $format((string) $field, $new[$field]) : '—',
                ])
                ->values()
                ->all();

            return [$log->id => $rows];
        })->all();
    }
}
