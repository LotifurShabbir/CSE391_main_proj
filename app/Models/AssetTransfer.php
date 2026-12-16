<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetTransfer extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'asset_id', 'from_store_id', 'to_store_id', 'initiated_by', 'reviewed_by',
        'status', 'remarks', 'initiated_at', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'initiated_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class)->withTrashed();
    }

    public function fromStore(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'from_store_id');
    }

    public function toStore(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'to_store_id');
    }

    public function initiator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Step 2 (accept / reject) belongs to HQ or the RECEIVING store's manager.
     * The sending store's manager can never approve their own transfer.
     */
    public function canBeReviewedBy(User $user): bool
    {
        return $user->isHq()
            || ($user->isManager() && $user->store_id === $this->to_store_id);
    }

    /**
     * Transfers the user may see:
     *  - HQ:       all
     *  - Manager:  outgoing from or incoming to their store
     *  - Staff:    none
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->isHq() => $query,
            $user->isManager() => $query->where(fn (Builder $q) => $q
                ->where('from_store_id', $user->store_id)
                ->orWhere('to_store_id', $user->store_id)),
            default => $query->whereRaw('1 = 0'),
        };
    }

    /** Pending transfers waiting for this user's decision (see canBeReviewedBy). */
    public function scopeAwaitingReviewBy(Builder $query, User $user): Builder
    {
        $query->where('status', self::STATUS_PENDING);

        return match (true) {
            $user->isHq() => $query,
            $user->isManager() => $query->where('to_store_id', $user->store_id),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
