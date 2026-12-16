<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Entry point for `php artisan migrate:fresh --seed`.
 *
 * Order matters — each seeder relies on the rows created before it:
 *   roles → stores (+ tag counters) → users → departments → assets → loans
 *
 * Model events stay ON, so stores get their tag counter and assets get their tag
 * exactly the same way as when a user creates them in the app.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,       // roles
            StoreSeeder::class,      // stores, asset_tag_sequences
            UserSeeder::class,       // users
            DepartmentSeeder::class, // departments
            AssetSeeder::class,      // assets, asset_tag_sequences (counters), audit_logs
            AssetLoanSeeder::class,  // asset_loans, assets (status), audit_logs
        ]);

        // Print a "rows per table" summary so it's obvious what the seed produced.
        $tables = ['roles', 'stores', 'users', 'departments', 'asset_tag_sequences', 'assets', 'asset_loans', 'asset_transfers', 'audit_logs'];

        $this->command?->newLine();
        $this->command?->table(
            ['Table', 'Rows'],
            array_map(fn (string $table) => [$table, DB::table($table)->count()], $tables),
        );
    }
}
