<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

/**
 * 28 sample assets across the 3 stores. Asset tags (DHK-0001 ...) and the
 * asset_tag_sequences counters are handled automatically by the Asset model.
 */
class AssetSeeder extends Seeder
{
    public function run(): void
    {
        $perStore = ['DHK' => 12, 'CTG' => 9, 'SYL' => 7];
        $hqId = User::where('email', 'hq@inventory.test')->value('id');

        foreach ($perStore as $code => $count) {
            $store = Store::where('store_code', $code)->firstOrFail();

            // Assets are created by the store's manager, or by HQ if the store has none.
            $creatorId = $store->users()->where('role_id', Role::idFor(Role::STORE_MANAGER))->value('id') ?? $hqId;

            Asset::factory($count)->create(['store_id' => $store->id, 'created_by' => $creatorId]);
        }

        // One retired asset so the "decommissioned" status shows up in the UI.
        Asset::factory()->decommissioned()->create([
            'store_id' => Store::where('store_code', 'SYL')->value('id'),
            'created_by' => $hqId,
        ]);

        // Matching audit trail entries, so the activity feeds have history from day one.
        foreach (Asset::orderBy('id')->get() as $asset) {
            AuditLog::create([
                'action_type' => 'asset.created',
                'asset_id' => $asset->id,
                'store_id' => $asset->store_id,
                'user_id' => $asset->created_by,
                'new_values' => Arr::only($asset->getAttributes(), Asset::DETAIL_FIELDS),
                'remarks' => "Created {$asset->asset_tag} — {$asset->equipment_name}",
            ]);
        }
    }
}
