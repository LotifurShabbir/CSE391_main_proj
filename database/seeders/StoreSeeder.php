<?php

namespace Database\Seeders;

use App\Models\Store;
use Illuminate\Database\Seeder;

/**
 * The three demo branches.
 *
 * Tables written:
 *  - stores               3 rows (DHK, CTG, SYL)
 *  - asset_tag_sequences  1 row per store with last_number = 0 (created by the Store model)
 */
class StoreSeeder extends Seeder
{
    public function run(): void
    {
        $stores = [
            ['DHK', 'Dhaka Main Branch', 'Motijheel, Dhaka'],
            ['CTG', 'Chattogram Branch', 'Agrabad, Chattogram'],
            ['SYL', 'Sylhet Branch', 'Zindabazar, Sylhet'],
        ];

        foreach ($stores as [$code, $name, $location]) {
            $store = Store::updateOrCreate(['store_code' => $code], ['name' => $name, 'location' => $location]);

            // Store::created already adds this row; firstOrCreate keeps re-seeding safe.
            $store->tagSequence()->firstOrCreate([], ['last_number' => 0]);
        }
    }
}
