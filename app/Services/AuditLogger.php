<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * One place to write audit trail entries (table: audit_logs).
 *
 * Examples:
 *   AuditLogger::log('user.created', storeId: $user->store_id, new: [...], remarks: 'Created user ...');
 *   AuditLogger::log('asset.updated', asset: $asset, old: $old, new: $new);
 *
 * The acting user defaults to whoever is logged in. Seeders (where nobody is
 * logged in) pass `actor:` explicitly so seeded history still names a person.
 */
class AuditLogger
{
    public static function log(
        string $action,
        ?Asset $asset = null,
        ?int $storeId = null,
        ?array $old = null,
        ?array $new = null,
        ?string $remarks = null,
        ?User $actor = null,
    ): AuditLog {
        return AuditLog::create([
            'action_type' => $action,
            'asset_id' => $asset?->id,
            'store_id' => $storeId ?? $asset?->store_id,
            'user_id' => $actor?->id ?? auth()->id(),
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'remarks' => $remarks,
        ]);
    }

    /**
     * Call right after $model->update(...): returns [old values, new values]
     * for only the fields that actually changed (secrets and timestamps left out).
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    public static function changes(Model $model): array
    {
        $new = Arr::except($model->getChanges(), ['password', 'remember_token', 'updated_at']);
        $old = Arr::only($model->getPrevious(), array_keys($new));

        return [$old, $new];
    }
}
