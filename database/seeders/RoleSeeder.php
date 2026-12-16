<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * The three access levels used by the role middleware and policies.
 *
 * Tables written:
 *  - roles  3 rows: hq_admin, store_manager, store_staff
 */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [Role::HQ_ADMIN, 'Main Office / HQ', 'Full access to all stores, users, departments and assets.'],
            [Role::STORE_MANAGER, 'Local Store Manager', 'Manages assets, staff, loans and transfers for their own store.'],
            [Role::STORE_STAFF, 'Store-Level Staff', 'Views assets loaned to them and their loan history.'],
        ];

        foreach ($roles as [$code, $name, $description]) {
            Role::updateOrCreate(['role_code' => $code], ['role_name' => $name, 'description' => $description]);
        }
    }
}
