<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetLoan;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** GET /dashboard — one page, with content adjusted to the user's role. */
    public function __invoke(Request $request): View
    {
        $user = $request->user()->load('role', 'store');

        // Asset counts per status, already limited to what this user may see.
        $byStatus = Asset::visibleTo($user)
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $assetCards = [
            ['Total Assets', $byStatus->sum(), 'box-seam', 'primary'],
            ['Available', $byStatus[Asset::STATUS_AVAILABLE] ?? 0, 'check-circle', 'success'],
            ['On Loan', $byStatus[Asset::STATUS_ON_LOAN] ?? 0, 'person-badge', 'warning'],
            ['Decommissioned', $byStatus[Asset::STATUS_DECOMMISSIONED] ?? 0, 'archive', 'secondary'],
        ];

        // Stat cards: [label, value, icon, colour]
        $cards = match (true) {
            $user->isHq() => [...$assetCards,
                ['Active Stores', Store::active()->count(), 'shop', 'info']],
            $user->isManager() => [...$assetCards,
                ['Store Staff', User::where('store_id', $user->store_id)->where('role_id', Role::idFor(Role::STORE_STAFF))->count(), 'people', 'info']],
            default => [
                ['Assets With Me', $user->activeLoans()->count(), 'box-seam', 'primary'],
                ['Total Loans', $user->loans()->count(), 'clock-history', 'info'],
                ['Returned', $user->loans()->where('status', AssetLoan::STATUS_RETURNED)->count(), 'arrow-return-left', 'success'],
            ],
        };

        $recentAssets = Asset::visibleTo($user)
            ->with('store', 'department')
            ->latest('id')
            ->take(6)
            ->get();

        // Accounts waiting for activation (HQ: all stores, Manager: own store only).
        $pendingApprovals = $user->isStaff() ? 0 : User::visibleTo($user)->where('is_active', false)->count();

        $stores = $user->isHq() ? Store::withCount('assets')->orderBy('name')->get() : collect();

        $myLoans = $user->isStaff()
            ? $user->activeLoans()->with('asset')->latest('loaned_at')->get()
            : collect();

        $recentActivity = AuditLog::visibleTo($user)->with('user', 'asset')->latest('id')->take(6)->get();

        return view('dashboard', compact(
            'user', 'cards', 'recentAssets', 'pendingApprovals', 'stores', 'myLoans', 'recentActivity'
        ));
    }
}
