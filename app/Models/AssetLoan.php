<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetLoan extends Model
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_RETURNED = 'returned';

    protected $fillable = [
        'asset_id', 'store_id', 'staff_user_id', 'assigned_by',
        'loaned_at', 'expected_return_date', 'returned_at',
        'return_condition', 'notes', 'status',
    ];

    protected function casts(): array
    {
        return [
            'loaned_at' => 'datetime',
            'expected_return_date' => 'date',
            'returned_at' => 'datetime',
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

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_user_id');
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    /** Past its expected return date and still not back. */
    public function isOverdue(): bool
    {
        return $this->status === self::STATUS_ACTIVE
            && $this->expected_return_date !== null
            && $this->expected_return_date->lt(today());
    }

    /**
     * Loans the user may see:
     *  - HQ:       every store
     *  - Manager:  loans of their own store
     *  - Staff:    loans made to them
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->isHq() => $query,
            $user->isManager() => $query->where('store_id', $user->store_id),
            $user->isStaff() => $query->where('staff_user_id', $user->id),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
