<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\AssetLoan;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * A few loans so store_staff accounts have something to see
 * (and Asset::visibleTo() can be tested for staff).
 */
class AssetLoanSeeder extends Seeder
{
    public function run(): void
    {
        // staff.dhk: 2 active loans + 1 returned; staff.ctg: 1 active loan
        $this->loan('staff.dhk@inventory.test', 'manager.dhk@inventory.test', active: 2, returned: 1);
        $this->loan('staff.ctg@inventory.test', 'manager.ctg@inventory.test', active: 1, returned: 0);
    }

    private function loan(string $staffEmail, string $managerEmail, int $active, int $returned): void
    {
        $staff = User::where('email', $staffEmail)->firstOrFail();
        $managerId = User::where('email', $managerEmail)->value('id');

        $assets = Asset::where('store_id', $staff->store_id)
            ->where('status', Asset::STATUS_AVAILABLE)
            // prefer equipment a staff member would realistically borrow
            ->orderByRaw("equipment_name IN ('Laptop', 'Barcode Scanner', 'Multimedia Projector', '24\" LED Monitor') DESC")
            ->orderBy('id')
            ->take($active + $returned)
            ->get();

        foreach ($assets as $i => $asset) {
            $isActive = $i < $active;
            $loanedAt = now()->subDays(30 - $i * 5);

            AssetLoan::create([
                'asset_id' => $asset->id,
                'store_id' => $asset->store_id,
                'staff_user_id' => $staff->id,
                'assigned_by' => $managerId,
                'loaned_at' => $loanedAt,
                'expected_return_date' => $loanedAt->copy()->addDays(45),
                'returned_at' => $isActive ? null : $loanedAt->copy()->addDays(10),
                'return_condition' => $isActive ? null : 'Good',
                'notes' => 'Seeded demo loan',
                'status' => $isActive ? AssetLoan::STATUS_ACTIVE : AssetLoan::STATUS_RETURNED,
            ]);

            if ($isActive) {
                $asset->update(['status' => Asset::STATUS_ON_LOAN]);
            }
        }
    }
}
