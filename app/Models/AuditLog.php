<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $fillable = [
        'asset_id', 'store_id', 'user_id', 'action_type',
        'old_values', 'new_values', 'remarks',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class)->withTrashed();
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Human label and dot tone for an action_type, e.g. loan.created → "Asset loaned" (warn).
     * The raw action_type stays the stored, filtered and exported value.
     *
     * @return array{label: string, tone: string}
     */
    public static function describeAction(string $action): array
    {
        [$label, $tone] = match ($action) {
            'asset.created' => ['Asset added', 'ok'],
            'asset.imported' => ['Asset imported', 'ok'],
            'asset.updated' => ['Asset updated', 'muted'],
            'asset.deleted' => ['Asset deleted', 'bad'],
            'asset.decommissioned' => ['Asset retired', 'bad'],
            'loan.created', 'asset.loaned' => ['Asset loaned', 'warn'],
            'loan.returned', 'asset.returned' => ['Asset returned', 'ok'],
            'transfer.initiated' => ['Transfer requested', 'warn'],
            'transfer.accepted' => ['Transfer accepted', 'ok'],
            'transfer.rejected' => ['Transfer rejected', 'bad'],
            'user.registered' => ['Account registered', 'warn'],
            'user.created' => ['User added', 'ok'],
            'user.imported' => ['User imported', 'ok'],
            'user.updated' => ['User updated', 'muted'],
            'user.approved', 'user.activated' => ['User approved', 'ok'],
            'user.deactivated' => ['User deactivated', 'bad'],
            'store.created' => ['Store added', 'ok'],
            'store.updated' => ['Store updated', 'muted'],
            'store.activated' => ['Store activated', 'ok'],
            'store.deactivated' => ['Store deactivated', 'bad'],
            'store.deleted' => ['Store deleted', 'bad'],
            'department.created' => ['Department added', 'ok'],
            'department.updated' => ['Department renamed', 'muted'],
            'department.activated' => ['Department activated', 'ok'],
            'department.deactivated' => ['Department deactivated', 'bad'],
            default => [ucfirst(str_replace(['.', '_'], ' ', $action)), 'muted'],
        };

        return ['label' => $label, 'tone' => $tone];
    }

    /**
     * HQ sees every entry. A Manager sees entries recorded for their store,
     * plus entries about assets that belong to their store now. Staff see none.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->isHq() => $query,
            $user->isManager() => $query->where(fn (Builder $q) => $q
                ->where('store_id', $user->store_id)
                ->orWhereHas('asset', fn (Builder $asset) => $asset->where('store_id', $user->store_id))),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
