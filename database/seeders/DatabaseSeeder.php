<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Order matters: each seeder relies on the ones before it.
     * (Model events stay ON so stores get tag counters and assets get tags.)
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            StoreSeeder::class,
            UserSeeder::class,
            DepartmentSeeder::class,
            AssetSeeder::class,
            AssetLoanSeeder::class,
        ]);
    }
}
