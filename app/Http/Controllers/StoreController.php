<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRequest;
use App\Models\Asset;
use App\Models\Role;
use App\Models\Store;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Stores.
 *  - index/create/store/edit/update/toggleActive/destroy: HQ only ('role:hq_admin' in routes)
 *  - mine: the Store Manager's "My Store" page ('role:store_manager')
 */
class StoreController extends Controller
{
    /** GET /stores */
    public function index(): View
    {
        $stores = Store::withCount(['users', 'assets'])
            ->with('tagSequence')
            ->orderBy('name')
            ->get();

        return view('stores.index', compact('stores'));
    }

    /** GET /stores/create */
    public function create(): View
    {
        return view('stores.create', ['store' => new Store(['is_active' => true])]);
    }

    /** POST /stores — the Store model creates its asset tag counter automatically. */
    public function store(StoreRequest $request): RedirectResponse
    {
        $store = Store::create($request->validated());

        AuditLogger::log('store.created', storeId: $store->id,
            new: $store->only(['store_code', 'name', 'location', 'is_active']),
            remarks: "Created store {$store->store_code} — {$store->name}");

        return redirect()->route('stores.index')
            ->with('success', "Store {$store->name} created. Its first asset will be tagged {$store->store_code}-0001.");
    }

    /** GET /stores/{store}/edit */
    public function edit(Store $store): View
    {
        return view('stores.edit', [
            'store' => $store,
            'codeIsLocked' => $store->assets()->withTrashed()->exists(),
        ]);
    }

    /** PUT /stores/{store} */
    public function update(StoreRequest $request, Store $store): RedirectResponse
    {
        $store->update($request->validated());

        [$old, $new] = AuditLogger::changes($store);
        if ($new) {
            AuditLogger::log('store.updated', storeId: $store->id, old: $old, new: $new,
                remarks: "Updated store {$store->store_code}");
        }

        return redirect()->route('stores.index')->with('success', "Store {$store->name} updated.");
    }

    /** PATCH /stores/{store}/toggle-active — inactive stores can't receive new assets or registrations. */
    public function toggleActive(Store $store): RedirectResponse
    {
        $store->update(['is_active' => ! $store->is_active]);

        AuditLogger::log($store->is_active ? 'store.activated' : 'store.deactivated', storeId: $store->id,
            remarks: ($store->is_active ? 'Activated' : 'Deactivated')." store {$store->store_code}");

        return back()->with('success', "Store {$store->name} is now ".($store->is_active ? 'active.' : 'inactive.'));
    }

    /** DELETE /stores/{store} — only allowed for an empty store; otherwise deactivate it. */
    public function destroy(Store $store): RedirectResponse
    {
        if ($store->users()->exists() || $store->assets()->withTrashed()->exists()) {
            return back()->with('error',
                "{$store->name} still has users or assets, so it cannot be deleted. Deactivate it instead.");
        }

        AuditLogger::log('store.deleted', remarks: "Deleted store {$store->store_code} — {$store->name}");
        $store->delete();

        return redirect()->route('stores.index')->with('success', "Store {$store->name} deleted.");
    }

    /** GET /my-store — the Store Manager's own store at a glance. */
    public function mine(Request $request): View
    {
        $store = $request->user()->store()->with('tagSequence')->firstOrFail();

        $byStatus = $store->assets()
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $byDepartment = Asset::where('store_id', $store->id)
            ->selectRaw('department_id, COUNT(*) AS total')
            ->groupBy('department_id')
            ->with('department')
            ->orderByDesc('total')
            ->get();

        $staff = $store->users()
            ->where('role_id', Role::idFor(Role::STORE_STAFF))
            ->withCount(['activeLoans'])
            ->orderBy('name')
            ->get();

        return view('stores.mine', compact('store', 'byStatus', 'byDepartment', 'staff'));
    }
}
