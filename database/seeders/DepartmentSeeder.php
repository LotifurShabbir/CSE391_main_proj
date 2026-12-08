<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $hqId = User::where('email', 'hq@inventory.test')->value('id');

        $departments = [
            'IT & Networking',
            'Operations',
            'Finance & Accounts',
            'Logistics & Warehouse',
            'Administration',
        ];

        foreach ($departments as $name) {
            Department::updateOrCreate(['name' => $name], ['is_active' => true, 'created_by' => $hqId]);
        }
    }
}
