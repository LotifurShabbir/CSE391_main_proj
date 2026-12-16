<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssetRequest;
use App\Models\Asset;
use App\Models\Department;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use App\Services\AssetTagGenerator;
use App\Services\AuditLogger;
use App\Services\CsvExporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Inventory assets.
 *  - Which rows a user sees:   Asset::visibleTo($user)
 *  - What they may do to one:  AssetPolicy (Gate::authorize / AssetRequest::authorize)
 *  - Asset tags:               generated automatically by the Asset model (AssetTagGenerator)
 */
class AssetController extends Controller
{
    /** GET /assets — search, filter, paginate. */
    public function index(Request $request): View
    {
        $assets = $this->filteredAssets($request)
            ->with('store', 'department', 'activeLoan.staff')
            ->paginate(15)
            ->withQueryString();

        return view('assets.index', [
            'assets' => $assets,
            'stores' => Store::orderBy('name')->get(),
            'departments' => Department::orderBy('name')->get(),
        ]);
    }

    /** GET /assets/export — the list as it is currently filtered, as a CSV file (HQ + managers). */
    public function export(Request $request): StreamedResponse
    {
        $rows = $this->filteredAssets($request)
            ->with('store', 'department')
            ->lazy(500)
            ->map(fn (Asset $asset) => [
                $asset->asset_tag,
                $asset->equipment_name,
                $asset->serial_number,
                $asset->model_number,
                $asset->manufacturer,
                $asset->purchase_price,
                $asset->purchase_date?->toDateString(),
                $asset->payment_voucher_number,
                $asset->department->name,
                $asset->store->store_code,
                $asset->store->name,
                Str::headline($asset->status),
                $asset->decommission_reason,
                $asset->created_at?->format('Y-m-d H:i:s'),
            ]);

        return CsvExporter::download('assets', [
            'Asset Tag', 'Equipment Name', 'Serial Number', 'Model Number', 'Manufacturer',
            'Purchase Price', 'Purchase Date', 'Payment Voucher Number', 'Department In Charge',
            'Store Code', 'Store Name', 'Status', 'Decommission Reason', 'Created At',
        ], $rows);
    }

    /** GET /assets/create */
    public function create(Request $request): View
    {
        Gate::authorize('create', Asset::class);

        return view('assets.create', $this->formOptions($request->user(), new Asset));
    }

    /** POST /assets — the tag (e.g. DHK-0013) is generated inside the same DB transaction. */
    public function store(AssetRequest $request): RedirectResponse
    {
        $asset = DB::transaction(fn () => Asset::create($request->validated() + [
            'status' => Asset::STATUS_AVAILABLE,
            'created_by' => $request->user()->id,
        ]));

        AuditLogger::log('asset.created', asset: $asset,
            new: Arr::only($asset->getAttributes(), Asset::DETAIL_FIELDS),
            remarks: "Created {$asset->asset_tag} — {$asset->equipment_name}");

        return redirect()->route('assets.show', $asset)
            ->with('success', "Asset created with tag {$asset->asset_tag}.");
    }

    /** GET /assets/{asset} */
    public function show(Request $request, Asset $asset): View
    {
        Gate::authorize('view', $asset);

        $user = $request->user();
        $asset->load('store', 'department', 'creator', 'activeLoan.staff', 'loans.staff', 'pendingTransfer.toStore', 'pendingTransfer.initiator');

        $auditLogs = $user->isStaff()
            ? collect()
            : $asset->auditLogs()->with('user')->latest('id')->take(10)->get();

        // Choices for the Loan / Transfer forms (only for people who can manage this asset).
        $canManage = $user->can('update', $asset);
        $staffOptions = $canManage
            ? User::where('store_id', $asset->store_id)->where('role_id', Role::idFor(Role::STORE_STAFF))
                ->where('is_active', true)->orderBy('name')->get()
            : collect();
        $destinationStores = $canManage
            ? Store::active()->whereKeyNot($asset->store_id)->orderBy('store_code')->get()
            : collect();

        return view('assets.show', compact('asset', 'auditLogs', 'canManage', 'staffOptions', 'destinationStores'));
    }

    /** GET /assets/{asset}/edit */
    public function edit(Request $request, Asset $asset): View
    {
        Gate::authorize('update', $asset);

        return view('assets.edit', $this->formOptions($request->user(), $asset));
    }

    /** PUT /assets/{asset} — only the changed fields are written to the audit log. */
    public function update(AssetRequest $request, Asset $asset): RedirectResponse
    {
        $asset->update($request->validated());

        [$old, $new] = AuditLogger::changes($asset);
        if ($new) {
            AuditLogger::log('asset.updated', asset: $asset, old: $old, new: $new,
                remarks: 'Changed: '.implode(', ', array_keys($new)));
        }

        return redirect()->route('assets.show', $asset)->with('success', "Asset {$asset->asset_tag} updated.");
    }

    /** DELETE /assets/{asset} — HQ only; a soft delete, so history is kept. */
    public function destroy(Asset $asset): RedirectResponse
    {
        Gate::authorize('delete', $asset);

        if ($asset->status === Asset::STATUS_ON_LOAN) {
            return back()->with('error', "{$asset->asset_tag} is currently on loan. It must be returned before it can be deleted.");
        }

        if ($asset->pendingTransfer()->exists()) {
            return back()->with('error', "{$asset->asset_tag} has a pending transfer. Accept or reject it before deleting the asset.");
        }

        AuditLogger::log('asset.deleted', asset: $asset,
            old: Arr::only($asset->getAttributes(), Asset::DETAIL_FIELDS),
            remarks: "Deleted {$asset->asset_tag} — {$asset->equipment_name}");

        $asset->delete();

        return redirect()->route('assets.index')->with('success', "Asset {$asset->asset_tag} deleted.");
    }

    /** POST /assets/{asset}/decommission — HQ only (route middleware). The record is kept, marked as retired. */
    public function decommission(Request $request, Asset $asset): RedirectResponse
    {
        $validated = $request->validate([
            'decommission_reason' => ['required', 'string', 'max:1000'],
        ], [], ['decommission_reason' => 'reason']);

        $blocker = match (true) {
            $asset->status === Asset::STATUS_DECOMMISSIONED => "{$asset->asset_tag} is already decommissioned.",
            $asset->status === Asset::STATUS_ON_LOAN => "{$asset->asset_tag} is on loan. It must be returned before it can be decommissioned.",
            $asset->pendingTransfer()->exists() => "{$asset->asset_tag} has a pending transfer. Accept or reject it first.",
            default => null,
        };

        if ($blocker) {
            return back()->with('error', $blocker);
        }

        $oldStatus = $asset->status;
        $asset->update([
            'status' => Asset::STATUS_DECOMMISSIONED,
            'decommission_reason' => $validated['decommission_reason'],
            'decommissioned_at' => now(),
        ]);

        AuditLogger::log('asset.decommissioned', asset: $asset,
            old: ['status' => $oldStatus],
            new: ['status' => Asset::STATUS_DECOMMISSIONED, 'decommission_reason' => $asset->decommission_reason],
            remarks: "Decommissioned {$asset->asset_tag}: {$asset->decommission_reason}");

        return redirect()->route('assets.show', $asset)->with('success', "{$asset->asset_tag} decommissioned.");
    }

    /**
     * The asset list exactly as the index page shows it: role scope + search + filters.
     * Shared by index() and export() so a download always matches the screen.
     */
    private function filteredAssets(Request $request): Builder
    {
        $user = $request->user();

        return Asset::visibleTo($user)
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%'.$request->input('search').'%';
                $query->where(fn ($q) => $q->where('asset_tag', 'like', $term)
                    ->orWhere('equipment_name', 'like', $term)
                    ->orWhere('serial_number', 'like', $term)
                    ->orWhere('model_number', 'like', $term)
                    ->orWhere('manufacturer', 'like', $term));
            })
            ->when($user->isHq() && $request->filled('store'), fn ($q) => $q->where('store_id', $request->input('store')))
            ->when($request->filled('department'), fn ($q) => $q->where('department_id', $request->input('department')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->latest('id');
    }

    /** Stores, departments and tag previews the form needs. */
    private function formOptions(User $user, Asset $asset): array
    {
        $stores = $user->isHq()
            ? Store::active()->with('tagSequence')->orderBy('name')->get()
            : Store::whereKey($user->store_id)->with('tagSequence')->get();

        // Active departments, plus the asset's current one if it has since been deactivated.
        $departments = Department::where('is_active', true)
            ->when($asset->department_id, fn ($q) => $q->orWhere('id', $asset->department_id))
            ->orderBy('name')
            ->get();

        return [
            'asset' => $asset,
            'stores' => $stores,
            'departments' => $departments,
            'tagPreviews' => $stores->mapWithKeys(fn (Store $store) => [$store->id => AssetTagGenerator::preview($store)]),
        ];
    }
}
