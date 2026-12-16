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
