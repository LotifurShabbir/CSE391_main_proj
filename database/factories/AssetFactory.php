<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\Department;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Realistic sample equipment. The asset_tag is left empty on purpose:
 * the Asset model generates it automatically when the asset is created.
 *
 * @extends Factory<Asset>
 */
class AssetFactory extends Factory
{
    /** [equipment name, manufacturer, model number, department, min price, max price] (prices in BDT) */
    private const CATALOGUE = [
        ['Laptop', 'Dell', 'Latitude 5440', 'IT & Networking', 85000, 130000],
        ['Laptop', 'Lenovo', 'ThinkPad T14 Gen 4', 'IT & Networking', 90000, 140000],
        ['Desktop Computer', 'HP', 'EliteDesk 800 G6', 'Administration', 60000, 90000],
        ['24" LED Monitor', 'Samsung', 'LS24C310', 'Administration', 14000, 22000],
        ['Network Switch (24-port)', 'Cisco', 'WS-C2960X-24TS-L', 'IT & Networking', 70000, 110000],
        ['Wi-Fi Router', 'TP-Link', 'Archer AX55', 'IT & Networking', 9000, 15000],
        ['Laser Printer', 'HP', 'LaserJet Pro M404dn', 'Administration', 30000, 45000],
        ['Photocopier', 'Canon', 'imageRUNNER 2425', 'Administration', 150000, 220000],
        ['Multimedia Projector', 'Epson', 'EB-X51', 'Administration', 55000, 75000],
        ['UPS 1500VA', 'APC', 'SMT1500I', 'IT & Networking', 45000, 65000],
        ['Barcode Scanner', 'Zebra', 'DS2208', 'Logistics & Warehouse', 12000, 18000],
        ['POS Receipt Printer', 'Epson', 'TM-T82X', 'Operations', 18000, 26000],
        ['CCTV IP Camera', 'Hikvision', 'DS-2CD1043G0-I', 'Operations', 6000, 11000],
        ['Electric Forklift', 'Toyota', '8FBE15', 'Logistics & Warehouse', 1800000, 2500000],
        ['Pallet Jack', 'Jungheinrich', 'AM 22', 'Logistics & Warehouse', 35000, 55000],
        ['Cash Counting Machine', 'Glory', 'GFB-800', 'Finance & Accounts', 25000, 40000],
        ['Fireproof Safe', 'Godrej', 'Defender Aurum', 'Finance & Accounts', 60000, 95000],
        ['Split Air Conditioner 1.5 Ton', 'Daikin', 'FTKF50', 'Operations', 75000, 95000],
        ['Display Refrigerator', 'Walton', 'WFC-3D8-GDEL', 'Operations', 55000, 80000],
    ];

    public function definition(): array
    {
        [$name, $maker, $model, $department, $min, $max] = fake()->randomElement(self::CATALOGUE);

        $purchaseDate = fake()->dateTimeBetween('-4 years', '-1 month');

        return [
            'store_id' => Store::inRandomOrder()->value('id'),
            'department_id' => Department::where('name', $department)->value('id')
                ?? Department::inRandomOrder()->value('id'),
            'equipment_name' => $name,
            'serial_number' => fake()->optional(0.9)->regexify('[A-Z]{2}[0-9]{8}'),
            'model_number' => $model,
            'manufacturer' => $maker,
            'purchase_price' => fake()->optional(0.85)->numberBetween($min, $max),
            'purchase_date' => fake()->optional(0.85)->passthrough($purchaseDate),
            'payment_voucher_number' => fake()->optional(0.7)->numerify('PV-'.$purchaseDate->format('Y').'-####'),
            'status' => Asset::STATUS_AVAILABLE,
        ];
    }

    public function decommissioned(string $reason = 'Beyond economical repair'): static
    {
        return $this->state(fn () => [
            'status' => Asset::STATUS_DECOMMISSIONED,
            'decommission_reason' => $reason,
            'decommissioned_at' => now()->subDays(fake()->numberBetween(5, 60)),
        ]);
    }
}
