<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\Department;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

/**
 * 29 fixed demo assets: DHK 12, CTG 9, SYL 8 (one of them decommissioned).
 *
 * Tables written:
 *  - assets               one INSERT per row below
 *  - asset_tag_sequences  last_number +1 per asset (done by the Asset model -> AssetTagGenerator)
 *  - audit_logs           one "asset.created" entry per asset (+ one "asset.decommissioned")
 *
 * The data is fixed (not random) so every `migrate:fresh --seed` gives the same tags,
 * serial numbers and prices — easy to explain and to look up during a demo.
 */
class AssetSeeder extends Seeder
{
    /**
     * [equipment, manufacturer, model, serial, price (BDT), purchase date, voucher, department]
     * Rows are created in order, so the first DHK row becomes DHK-0001, and so on.
     *
     * @var array<string, list<array{0: string, 1: ?string, 2: ?string, 3: ?string, 4: ?int, 5: ?string, 6: ?string, 7: string}>>
     */
    private const ASSETS = [
        'DHK' => [
            ['Network switch (24-port)', 'Cisco', 'WS-C2960X-24TS-L', 'FOC2231X0AB', 92500, '2023-02-14', 'PV-2023-0118', 'IT & Networking'],
            ['Laptop', 'Dell', 'Latitude 5440', 'DL5440-7HQ2KX3', 118000, '2024-07-03', 'PV-2024-0412', 'IT & Networking'],
            ['Laser printer', 'HP', 'LaserJet Pro M404dn', 'PHBQ8C1D2F', 38500, '2023-05-22', 'PV-2023-0231', 'Administration'],
            ['Desktop computer', 'HP', 'EliteDesk 800 G6', '8CG1234XYZ', 74000, '2022-11-09', 'PV-2022-0587', 'Finance & Accounts'],
            ['Barcode scanner', 'Zebra', 'DS2208', 'S21094523017', 15800, '2024-01-18', 'PV-2024-0027', 'Logistics & Warehouse'],
            ['POS receipt printer', 'Epson', 'TM-T82X', 'X4RF019283', 22400, '2024-03-11', 'PV-2024-0133', 'Operations'],
            ['Cash counting machine', 'Glory', 'GFB-800', 'GL800-55120', 34000, '2022-08-25', 'PV-2022-0402', 'Finance & Accounts'],
            ['Multimedia projector', 'Epson', 'EB-X51', 'X5EB710245', 61500, '2023-09-30', 'PV-2023-0506', 'Administration'],
            ['UPS 1500VA', 'APC', 'SMT1500I', 'AS2204118832', 52000, '2023-02-14', 'PV-2023-0118', 'IT & Networking'],
            ['Split air conditioner 1.5 ton', 'Daikin', 'FTKF50', null, 86000, '2021-04-17', 'PV-2021-0211', 'Operations'],
            ['Electric forklift', 'Toyota', '8FBE15', '8FBE15-60231', 2150000, '2021-10-05', 'PV-2021-0640', 'Logistics & Warehouse'],
            ['24" LED monitor', 'Samsung', 'LS24C310', null, null, null, null, 'Administration'], // only required fields + a few optional
        ],
        'CTG' => [
            ['Laptop', 'Lenovo', 'ThinkPad T14 Gen 4', 'PF4K2L9M', 124000, '2024-05-20', 'PV-2024-0301', 'IT & Networking'],
            ['Barcode scanner', 'Zebra', 'DS2208', 'S21094523388', 15800, '2024-01-18', 'PV-2024-0028', 'Logistics & Warehouse'],
            ['Pallet jack', 'Jungheinrich', 'AM 22', 'JH22-118930', 48000, '2022-06-13', 'PV-2022-0344', 'Logistics & Warehouse'],
            ['Wi-Fi router', 'TP-Link', 'Archer AX55', '2236107004512', 11900, '2024-02-02', 'PV-2024-0061', 'IT & Networking'],
            ['CCTV IP camera', 'Hikvision', 'DS-2CD1043G0-I', 'J12345678', 8700, '2023-08-08', 'PV-2023-0444', 'Operations'],
            ['Fireproof safe', 'Godrej', 'Defender Aurum', 'GDA-20931', 78000, '2021-12-01', 'PV-2021-0702', 'Finance & Accounts'],
            ['Display refrigerator', 'Walton', 'WFC-3D8-GDEL', 'WT3D8-77120', 64500, '2023-03-27', 'PV-2023-0175', 'Operations'],
            ['Photocopier', 'Canon', 'imageRUNNER 2425', '2PJ01577', 185000, '2022-02-16', 'PV-2022-0092', 'Administration'],
            ['POS receipt printer', 'Epson', 'TM-T82X', 'X4RF020117', 22400, '2024-03-11', 'PV-2024-0134', 'Operations'],
        ],
        'SYL' => [
            ['Desktop computer', 'HP', 'EliteDesk 800 G6', '8CG5678ABC', 74000, '2023-01-10', 'PV-2023-0012', 'Administration'],
            ['Laptop', 'Dell', 'Latitude 5440', 'DL5440-9KM3RT1', 118000, '2024-07-03', 'PV-2024-0413', 'IT & Networking'],
            ['Network switch (24-port)', 'Cisco', 'WS-C2960X-24TS-L', 'FOC2231X0CD', 92500, '2023-02-14', 'PV-2023-0119', 'IT & Networking'],
            ['Split air conditioner 1.5 ton', 'Daikin', 'FTKF50', null, 86000, '2022-05-30', 'PV-2022-0290', 'Operations'],
            ['Cash counting machine', 'Glory', 'GFB-800', 'GL800-55377', 34000, '2023-11-21', 'PV-2023-0611', 'Finance & Accounts'],
            ['Laser printer', 'HP', 'LaserJet Pro M404dn', 'PHBQ9D4E5G', 38500, '2023-05-22', 'PV-2023-0232', 'Administration'],
            ['CCTV IP camera', 'Hikvision', 'DS-2CD1043G0-I', 'J12345901', 8700, '2023-08-08', 'PV-2023-0445', 'Operations'],
            ['Multimedia projector', 'Epson', 'EB-X51', 'X5EB700981', 61500, '2019-06-15', 'PV-2019-0318', 'Administration'],
        ],
    ];

    /** The one retired asset, so the "Decommissioned" status is visible in the demo. */
    private const DECOMMISSIONED_TAG = 'SYL-0008';

    public function run(): void
    {
        $hq = User::where('email', 'hq@inventory.test')->firstOrFail();
        $departmentIds = Department::pluck('id', 'name');

        foreach (self::ASSETS as $storeCode => $rows) {
            $store = Store::where('store_code', $storeCode)->firstOrFail();

            // Each store's manager registers its assets; Sylhet has no manager, so HQ does.
            $creator = $store->users()->where('role_id', Role::idFor(Role::STORE_MANAGER))->first() ?? $hq;

            foreach ($rows as [$name, $maker, $model, $serial, $price, $date, $voucher, $department]) {
                // asset_tag is left out on purpose: the Asset model generates it (DHK-0001, ...).
                $asset = Asset::create([
                    'store_id' => $store->id,
                    'department_id' => $departmentIds[$department],
                    'equipment_name' => $name,
                    'manufacturer' => $maker,
                    'model_number' => $model,
                    'serial_number' => $serial,
                    'purchase_price' => $price,
                    'purchase_date' => $date,
                    'payment_voucher_number' => $voucher,
                    'status' => Asset::STATUS_AVAILABLE,
                    'created_by' => $creator->id,
                ]);

                AuditLogger::log('asset.created', asset: $asset, actor: $creator,
                    new: Arr::only($asset->getAttributes(), Asset::DETAIL_FIELDS),
                    remarks: "Created {$asset->asset_tag} — {$asset->equipment_name}");
            }
        }

        $this->decommission(self::DECOMMISSIONED_TAG, $hq);
    }

    private function decommission(string $tag, User $hq): void
    {
        $asset = Asset::where('asset_tag', $tag)->firstOrFail();
        $reason = 'Lamp and main board failed; repair cost exceeds replacement value.';

        $asset->update([
            'status' => Asset::STATUS_DECOMMISSIONED,
            'decommission_reason' => $reason,
            'decommissioned_at' => now()->subDays(40),
        ]);

        AuditLogger::log('asset.decommissioned', asset: $asset, actor: $hq,
            old: ['status' => Asset::STATUS_AVAILABLE],
            new: ['status' => Asset::STATUS_DECOMMISSIONED],
            remarks: "Decommissioned {$asset->asset_tag}: {$reason}");
    }
}
