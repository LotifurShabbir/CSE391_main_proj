<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Six demo accounts — all use the password: password123
 *
 * Tables written:
 *  - users  6 rows: 1 HQ admin, 2 store managers, 3 store staff (1 of them pending approval)
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $dhk = Store::where('store_code', 'DHK')->value('id');
        $ctg = Store::where('store_code', 'CTG')->value('id');

        $users = [
            // email, name, role, store, employee code, active?
            ['hq@inventory.test', 'HQ Administrator', Role::HQ_ADMIN, null, 'HQ-001', true],
            ['manager.dhk@inventory.test', 'Rahim Uddin', Role::STORE_MANAGER, $dhk, 'DHK-M01', true],
            ['manager.ctg@inventory.test', 'Karim Chowdhury', Role::STORE_MANAGER, $ctg, 'CTG-M01', true],
            ['staff.dhk@inventory.test', 'Nusrat Jahan', Role::STORE_STAFF, $dhk, 'DHK-S01', true],
            ['staff.ctg@inventory.test', 'Tanvir Hasan', Role::STORE_STAFF, $ctg, 'CTG-S01', true],
            ['pending.staff@inventory.test', 'Farhana Akter', Role::STORE_STAFF, $dhk, 'DHK-S02', false],
        ];

        foreach ($users as [$email, $name, $role, $storeId, $code, $active]) {
            User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'role_id' => Role::idFor($role),
                'store_id' => $storeId,
                'employee_code' => $code,
                'password' => 'password123', // hashed automatically by the User model cast
                'is_active' => $active,
            ]);
        }
    }
}
