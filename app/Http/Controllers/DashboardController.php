<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetLoan;
use App\Models\AssetTransfer;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Asset statuses in display order: [status, label, colour token]. */
    private const STATUS_SERIES = [
        [Asset::STATUS_AVAILABLE, 'Available', '--ok-dot'],
        [Asset::STATUS_ON_LOAN, 'On loan', '--warn-dot'],
        [Asset::STATUS_DECOMMISSIONED, 'Decommissioned', '--bad-dot'],
    ];

    /** Colour tokens for categorical charts (defined for both themes in app.css). */
    private const CHART_PALETTE = ['--chart-1', '--chart-2', '--chart-3', '--chart-4', '--chart-5', '--chart-6'];

    /** GET /dashboard — one page, with content adjusted to the user's role. */
    public function __invoke(Request $request): View
    {
        $user = $request->user()->load('role', 'store');

        // Asset counts per status, already limited to what this user may see.
        $byStatus = Asset::visibleTo($user)
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $cards = $user->isStaff() ? $this->staffCards($user) : $this->inventoryCards($user, $byStatus);
        $charts = $user->isStaff() ? null : $this->charts($user, $byStatus);

        // Recent equipment register: most recently touched records first.
        $recentAssets = Asset::visibleTo($user)
            ->with('store', 'department')
            ->latest('updated_at')
            ->latest('id')
            ->take(8)
            ->get();

        // Accounts waiting for activation (HQ: all stores, Manager: own store only).
        $pendingApprovals = $user->isStaff() ? 0 : User::visibleTo($user)->where('is_active', false)->count();

        // Incoming transfers waiting for this user's accept / reject (HQ: all, Manager: to their store).
        $incomingTransfers = $user->isStaff()
            ? collect()
            : AssetTransfer::awaitingReviewBy($user)->with('asset', 'fromStore', 'toStore', 'initiator')->oldest('initiated_at')->take(5)->get();
        $pendingIncomingTransfers = $user->isStaff() ? 0 : AssetTransfer::awaitingReviewBy($user)->count();

        // Loans out right now, overdue / due soonest first (HQ & managers).
        $openLoans = $user->isStaff()
            ? collect()
            : AssetLoan::visibleTo($user)
                ->where('status', AssetLoan::STATUS_ACTIVE)
                ->with('asset', 'staff')
                ->orderByRaw('expected_return_date IS NULL')
                ->orderBy('expected_return_date')
                ->take(6)
                ->get();

        $myLoans = $user->isStaff()
            ? $user->activeLoans()->with('asset.department')->latest('loaned_at')->get()
            : collect();

        $recentActivity = AuditLog::visibleTo($user)->with('user', 'asset')->latest('id')->take(14)->get();

        $branchCount = $user->isHq() ? Store::count() : 0;

        return view('dashboard', compact(
            'user', 'cards', 'charts', 'recentAssets', 'pendingApprovals', 'incomingTransfers', 'pendingIncomingTransfers',
            'openLoans', 'myLoans', 'recentActivity', 'branchCount'
        ));
    }

    /**
     * Stat cards for HQ and store managers.
     *
     * @param  Collection<string, int>  $byStatus
     * @return list<array{label: string, value: int, tone: string, icon: string, note: string}>
     */
    private function inventoryCards(User $user, Collection $byStatus): array
    {
        $total = (int) $byStatus->sum();
        $count = fn (string $status): int => (int) ($byStatus[$status] ?? 0);
        $share = fn (int $part): string => $total > 0 ? round($part / $total * 100).'%' : '0%';

        return [
            [
                'label' => 'Total assets', 'value' => $total, 'tone' => 'brand', 'icon' => 'box-seam',
                'note' => $user->isHq() ? 'Across '.Store::count().' branches' : 'Registered to '.$user->store->store_code,
            ],
            [
                'label' => 'Available', 'value' => $count(Asset::STATUS_AVAILABLE), 'tone' => 'ok', 'icon' => 'check2-circle',
                'note' => $share($count(Asset::STATUS_AVAILABLE)).' ready to assign',
            ],
            [
                'label' => 'On loan', 'value' => $count(Asset::STATUS_ON_LOAN), 'tone' => 'warn', 'icon' => 'person-check',
                'note' => $share($count(Asset::STATUS_ON_LOAN)).' assigned to staff',
            ],
            [
                'label' => 'Decommissioned', 'value' => $count(Asset::STATUS_DECOMMISSIONED), 'tone' => 'bad', 'icon' => 'archive',
                'note' => $share($count(Asset::STATUS_DECOMMISSIONED)).' retired',
            ],
        ];
    }

    /**
     * Stat cards for store staff: only their own loans.
     *
     * @return list<array{label: string, value: int, tone: string, icon: string, note: string}>
     */
    private function staffCards(User $user): array
    {
        $withMe = $user->activeLoans()->count();
        $overdue = $user->activeLoans()->whereDate('expected_return_date', '<', today())->count();
        $allLoans = $user->loans()->count();
        $returned = $user->loans()->where('status', AssetLoan::STATUS_RETURNED)->count();

        return [
            ['label' => 'Assets with me', 'value' => $withMe, 'tone' => 'warn', 'icon' => 'person-check', 'note' => 'Currently on loan to you'],
            ['label' => 'Overdue', 'value' => $overdue, 'tone' => 'bad', 'icon' => 'alarm', 'note' => $overdue > 0 ? 'Return these first' : 'Nothing overdue'],
            ['label' => 'Loans to date', 'value' => $allLoans, 'tone' => 'brand', 'icon' => 'clock-history', 'note' => 'Since your account opened'],
            [
                'label' => 'Returned', 'value' => $returned, 'tone' => 'ok', 'icon' => 'arrow-return-left',
                'note' => $allLoans > 0 ? round($returned / $allLoans * 100).'% of all loans' : 'No loans yet',
            ],
        ];
    }

    /**
     * Data for the two dashboard charts, limited to the assets this user may see.
     * HQ: status per branch + share per department. Manager: status per department + overall status split.
     *
     * @param  Collection<string, int>  $byStatus
     * @return array{bar: array<string, mixed>, doughnut: array<string, mixed>}
     */
    private function charts(User $user, Collection $byStatus): array
    {
        $groupColumn = $user->isHq() ? 'store_id' : 'department_id';

        $counts = Asset::visibleTo($user)
            ->selectRaw("{$groupColumn} AS group_id, status, COUNT(*) AS total")
            ->groupBy($groupColumn, 'status')
            ->get();

        // Bar groups: every branch for HQ (empty ones too), departments that hold assets for a manager.
        $groups = $user->isHq()
            ? Store::orderBy('store_code')->pluck('store_code', 'id')
            : Department::whereIn('id', $counts->pluck('group_id'))->orderBy('name')->pluck('name', 'id');

        $bar = [
            'title' => $user->isHq() ? 'Inventory by branch' : 'Inventory by department',
            'mono' => $user->isHq(), // branch codes are set in the mono face
            'labels' => $groups->values(),
            'series' => collect(self::STATUS_SERIES)->map(fn (array $series) => [
                'label' => $series[1],
                'color' => $series[2],
                'data' => $groups->keys()->map(fn (int $groupId) => (int) $counts
                    ->where('group_id', $groupId)
                    ->where('status', $series[0])
                    ->sum('total'))->values(),
            ]),
        ];

        if ($user->isHq()) {
            $perDepartment = Asset::visibleTo($user)
                ->selectRaw('department_id, COUNT(*) AS total')
                ->groupBy('department_id')
                ->orderByDesc('total')
                ->pluck('total', 'department_id');
            $names = Department::whereIn('id', $perDepartment->keys())->pluck('name', 'id');

            $slices = $perDepartment->keys()->values()->map(fn (int $departmentId, int $index) => [
                'label' => $names[$departmentId] ?? 'Unknown',
                'value' => (int) $perDepartment[$departmentId],
                'color' => self::CHART_PALETTE[$index % count(self::CHART_PALETTE)],
            ]);
            $doughnutTitle = 'Assets by department';
        } else {
            $slices = collect(self::STATUS_SERIES)->map(fn (array $series) => [
                'label' => $series[1],
                'value' => (int) ($byStatus[$series[0]] ?? 0),
                'color' => $series[2],
            ]);
            $doughnutTitle = 'Status mix';
        }

        return [
            'bar' => $bar,
            'doughnut' => ['title' => $doughnutTitle, 'total' => $slices->sum('value'), 'slices' => $slices->values()],
        ];
    }
}
