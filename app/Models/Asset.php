<?php

namespace App\Models;

use App\Services\AssetTagGenerator;
use Database\Factories\AssetFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Asset extends Model
{
    /** @use HasFactory<AssetFactory> */
    use HasFactory, SoftDeletes;

    public const STATUS_AVAILABLE = 'available';

    public const STATUS_ON_LOAN = 'on_loan';

    public const STATUS_DECOMMISSIONED = 'decommissioned';

    /** The 9 inventory fields + store (used for forms and audit log snapshots). */
    public const DETAIL_FIELDS = [
        'equipment_name', 'asset_tag', 'serial_number', 'model_number', 'manufacturer',
        'purchase_price', 'purchase_date', 'payment_voucher_number', 'department_id', 'store_id',
    ];

    protected $fillable = [
        'store_id', 'department_id', 'asset_tag', 'equipment_name',
        'serial_number', 'model_number', 'manufacturer',
        'purchase_price', 'purchase_date', 'payment_voucher_number',
        'status', 'decommission_reason', 'decommissioned_at', 'created_by',
    ];

    /**
     * Asset tags are never typed by users: every new asset gets the next tag
     * for its store automatically (controller, seeder or CSV import alike).
     */
    protected static function booted(): void
    {
        static::creating(function (Asset $asset) {
            if (empty($asset->asset_tag)) {
                $asset->asset_tag = AssetTagGenerator::next($asset->store);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'purchase_price' => 'decimal:2',
            'purchase_date' => 'date',
            'decommissioned_at' => 'datetime',
        ];
    }

    // ---------- Relationships ----------

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function loans(): HasMany
    {
        return $this->hasMany(AssetLoan::class);
    }

    /** The loan currently open for this asset (null when not on loan). */
    public function activeLoan(): HasOne
    {
        return $this->hasOne(AssetLoan::class)->where('status', AssetLoan::STATUS_ACTIVE);
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(AssetTransfer::class);
    }

    /** The transfer waiting for the receiving store to accept/reject (null if none). */
    public function pendingTransfer(): HasOne
    {
        return $this->hasOne(AssetTransfer::class)->where('status', AssetTransfer::STATUS_PENDING);
    }

    /**
     * Can it be loaned, transferred or decommissioned right now?
     * Only when it sits in its store (available) and isn't already on its way to another one.
     */
    public function isFreeForAction(): bool
    {
        return $this->status === self::STATUS_AVAILABLE && ! $this->pendingTransfer()->exists();
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    // ---------- Scopes ----------

    /**
     * Limit assets to what the given user may see:
     *  - HQ:       all stores
     *  - Manager:  only their own store
     *  - Staff:    only assets currently loaned to them
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isHq()) {
            return $query;
        }

        if ($user->isManager()) {
            return $query->where('store_id', $user->store_id);
        }

        if ($user->isStaff()) {
            return $query->whereHas('activeLoan', fn (Builder $loan) => $loan->where('staff_user_id', $user->id));
        }

        return $query->whereRaw('1 = 0'); // unknown role: see nothing
    }
}
