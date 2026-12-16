<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\AssetLoan;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Seeder;

/**
 * Four fixed loans so the staff accounts have something to see.
 *
 * Tables written:
 *  - asset_loans  one INSERT per loan below
 *  - assets       status -> "on_loan" for the loans that are still active
 *  - audit_logs   "loan.created" (and "loan.returned") entries
 *
 * Dates are relative to today, so due dates always look current in a demo.
 */
class AssetLoanSeeder extends Seeder
{
    /**
     * [asset tag, staff email, assigned by, days ago loaned, returned after N days (null = still on loan)]
     *
     * @var list<array{0: string, 1: string, 2: string, 3: int, 4: ?int}>
     */
    private const LOANS = [
        ['DHK-0008', 'staff.dhk@inventory.test', 'manager.dhk@inventory.test', 45, 12],   // returned
        ['DHK-0002', 'staff.dhk@inventory.test', 'manager.dhk@inventory.test', 21, null],
        ['DHK-0005', 'staff.dhk@inventory.test', 'manager.dhk@inventory.test', 9, null],
        ['CTG-0002', 'staff.ctg@inventory.test', 'manager.ctg@inventory.test', 14, null],
    ];

    public function run(): void
    {
        foreach (self::LOANS as [$tag, $staffEmail, $managerEmail, $daysAgo, $returnedAfter]) {
            $asset = Asset::where('asset_tag', $tag)->firstOrFail();
            $staff = User::where('email', $staffEmail)->firstOrFail();
            $manager = User::where('email', $managerEmail)->firstOrFail();

            $loanedAt = now()->subDays($daysAgo)->setTime(10, 30);
            $isReturned = $returnedAfter !== null;

            AssetLoan::create([
                'asset_id' => $asset->id,
                'store_id' => $asset->store_id,
                'staff_user_id' => $staff->id,
                'assigned_by' => $manager->id,
                'loaned_at' => $loanedAt,
                'expected_return_date' => $loanedAt->copy()->addDays(30),
                'returned_at' => $isReturned ? $loanedAt->copy()->addDays($returnedAfter) : null,
                'return_condition' => $isReturned ? 'Good' : null,
                'notes' => 'Assigned for daily store operations.',
                'status' => $isReturned ? AssetLoan::STATUS_RETURNED : AssetLoan::STATUS_ACTIVE,
            ]);

            AuditLogger::log('loan.created', asset: $asset, actor: $manager,
                remarks: "Loaned {$asset->asset_tag} to {$staff->name}");

            if ($isReturned) {
                AuditLogger::log('loan.returned', asset: $asset, actor: $manager,
                    remarks: "{$staff->name} returned {$asset->asset_tag} (condition: Good)");
            } else {
                $asset->update(['status' => Asset::STATUS_ON_LOAN]);
            }
        }
    }
}
