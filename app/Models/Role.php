<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    // Role codes used across the app (middleware, policies, seeders)
    public const HQ_ADMIN = 'hq_admin';
    public const STORE_MANAGER = 'store_manager';
    public const STORE_STAFF = 'store_staff';

    protected $fillable = ['role_code', 'role_name', 'description'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** Look up a role's id by its code, e.g. Role::idFor(Role::STORE_STAFF). */
    public static function idFor(string $code): ?int
    {
        return static::where('role_code', $code)->value('id');
    }
}
