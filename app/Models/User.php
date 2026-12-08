<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'role_id', 'store_id', 'employee_code', 'name', 'email', 'password', 'is_active',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    // ---------- Relationships ----------

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /** Loans where this user is the staff member holding the asset. */
    public function loans(): HasMany
    {
        return $this->hasMany(AssetLoan::class, 'staff_user_id');
    }

    public function activeLoans(): HasMany
    {
        return $this->loans()->where('status', AssetLoan::STATUS_ACTIVE);
    }

    // ---------- Role helpers ----------

    public function hasRole(string ...$codes): bool
    {
        return in_array($this->role?->role_code, $codes, true);
    }

    public function isHq(): bool
    {
        return $this->hasRole(Role::HQ_ADMIN);
    }

    public function isManager(): bool
    {
        return $this->hasRole(Role::STORE_MANAGER);
    }

    public function isStaff(): bool
    {
        return $this->hasRole(Role::STORE_STAFF);
    }

    // ---------- Scopes ----------

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Users the given user may see in User Management: HQ = all, Manager = own store, Staff = only self. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->isHq() => $query,
            $user->isManager() => $query->where('store_id', $user->store_id),
            default => $query->whereKey($user->id),
        };
    }
}
