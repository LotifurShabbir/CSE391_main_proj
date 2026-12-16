<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransferRequest;
use App\Models\Asset;
use App\Models\AssetTransfer;
use App\Models\Store;
use App\Services\AuditLogger;
use App\Services\CsvExporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Inter-store transfers (table: asset_transfers), in two steps:
 *   1. the sending side initiates  → status "pending"; the asset stays in its store
 *   2. HQ or the RECEIVING manager accepts (asset moves, tag kept) or rejects (nothing moves)
 */
class TransferController extends Controller
{
    /** GET /transfers */
    public function index(Request $request): View
    {
        $user = $request->user();

        $transfers = $this->filteredTransfers($request)
            ->with('asset', 'fromStore', 'toStore', 'initiator', 'reviewer')
            ->paginate(15)
            ->withQueryString();

        $awaitingReview = AssetTransfer::awaitingReviewBy($user)
            ->with('asset', 'fromStore', 'toStore', 'initiator')
            ->oldest('initiated_at')
            ->get();

        $transferableAssets = Asset::visibleTo($user)
            ->with('store')
            ->where('status', Asset::STATUS_AVAILABLE)
            ->whereDoesntHave('pendingTransfer')
            ->orderBy('asset_tag')
            ->get();

        return view('transfers.index', [
            'transfers' => $transfers,
            'awaitingReview' => $awaitingReview,
            'transferableAssets' => $transferableAssets,
            'destinationStores' => Store::active()->orderBy('store_code')->get(),
        ]);
    }

    /** GET /transfers/export — the list as currently filtered, as a CSV file. */
    public function export(Request $request): StreamedResponse
    {
        $rows = $this->filteredTransfers($request)
            ->with('asset', 'fromStore', 'toStore', 'initiator', 'reviewer')
            ->lazy(500)
            ->map(fn (AssetTransfer $transfer) => [
                $transfer->asset->asset_tag,
                $transfer->asset->equipment_name,
                $transfer->fromStore->store_code.' — '.$transfer->fromStore->name,
                $transfer->toStore->store_code.' — '.$transfer->toStore->name,
                ucfirst($transfer->status),
                $transfer->initiator->name,
                $transfer->initiated_at?->format('Y-m-d H:i:s'),
                $transfer->reviewer?->name,
                $transfer->reviewed_at?->format('Y-m-d H:i:s'),
                $transfer->remarks,
            ]);

        return CsvExporter::download('transfers', [
            'Asset Tag', 'Equipment Name', 'From Store', 'To Store', 'Status',
            'Initiated By', 'Initiated At', 'Reviewed By', 'Reviewed At', 'Remarks',
        ], $rows);
    }

    /** POST /transfers — step 1. Only a pending row is created; the asset does not move yet. */
    public function store(StoreTransferRequest $request): RedirectResponse
    {
        $transfer = DB::transaction(function () use ($request) {
            $asset = Asset::lockForUpdate()->findOrFail($request->integer('asset_id'));
            if (! $asset->isFreeForAction()) {
                throw ValidationException::withMessages(['asset_id' => "{$asset->asset_tag} is no longer available for transfer."]);
            }

            $transfer = AssetTransfer::create([
                'asset_id' => $asset->id,
                'from_store_id' => $asset->store_id,
                'to_store_id' => $request->integer('to_store_id'),
                'initiated_by' => $request->user()->id,
                'status' => AssetTransfer::STATUS_PENDING,
                'initiated_at' => now(),
                'remarks' => $request->validated('remarks'),
            ]);

            AuditLogger::log('transfer.initiated', asset: $asset, storeId: $transfer->from_store_id,
                new: ['from_store_id' => $transfer->from_store_id, 'to_store_id' => $transfer->to_store_id, 'status' => AssetTransfer::STATUS_PENDING],
                remarks: "Transfer of {$asset->asset_tag} to {$transfer->toStore->store_code} requested");

            return $transfer;
        });

        return back()->with('success', "Transfer of {$transfer->asset->asset_tag} to {$transfer->toStore->name} sent for approval.");
    }

    /** POST /transfers/{transfer}/accept — step 2: the asset joins the receiving store, tag unchanged. */
    public function accept(Request $request, AssetTransfer $transfer): RedirectResponse
    {
        abort_unless($transfer->canBeReviewedBy($request->user()), 403, 'Only head office or the receiving store\'s manager can accept this transfer.');

        if ($transfer->status !== AssetTransfer::STATUS_PENDING) {
            return back()->with('error', 'This transfer has already been '.$transfer->status.'.');
        }

        DB::transaction(function () use ($request, $transfer) {
            $transfer->update([
                'status' => AssetTransfer::STATUS_ACCEPTED,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            // Only the store changes. The asset tag (e.g. DHK-0004) is permanent.
            $transfer->asset->update(['store_id' => $transfer->to_store_id]);

            AuditLogger::log('transfer.accepted', asset: $transfer->asset, storeId: $transfer->to_store_id,
                old: ['store_id' => $transfer->from_store_id],
                new: ['store_id' => $transfer->to_store_id],
                remarks: "{$transfer->asset->asset_tag} moved {$transfer->fromStore->store_code} → {$transfer->toStore->store_code}");
        });

        return back()->with('success', "{$transfer->asset->asset_tag} is now registered to {$transfer->toStore->name}.");
    }

    /** Role scope + status filter + search, shared by index() and export(). */
    private function filteredTransfers(Request $request): Builder
    {
        $term = '%'.$request->input('search').'%';

        return AssetTransfer::visibleTo($request->user())
            ->when(in_array($request->input('status'), [AssetTransfer::STATUS_PENDING, AssetTransfer::STATUS_ACCEPTED, AssetTransfer::STATUS_REJECTED], true),
                fn ($query) => $query->where('status', $request->input('status')))
            ->when($request->filled('search'), fn ($query) => $query->whereHas('asset', fn ($asset) => $asset
                ->where(fn ($match) => $match->where('asset_tag', 'like', $term)->orWhere('equipment_name', 'like', $term))))
            ->orderByRaw('status = ? DESC', [AssetTransfer::STATUS_PENDING])
            ->latest('initiated_at')
            ->orderByDesc('id');
    }

    /** POST /transfers/{transfer}/reject — step 2: nothing moves. */
    public function reject(Request $request, AssetTransfer $transfer): RedirectResponse
    {
        abort_unless($transfer->canBeReviewedBy($request->user()), 403, 'Only head office or the receiving store\'s manager can reject this transfer.');

        if ($transfer->status !== AssetTransfer::STATUS_PENDING) {
            return back()->with('error', 'This transfer has already been '.$transfer->status.'.');
        }

        $transfer->update([
            'status' => AssetTransfer::STATUS_REJECTED,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        AuditLogger::log('transfer.rejected', asset: $transfer->asset, storeId: $transfer->from_store_id,
            new: ['status' => AssetTransfer::STATUS_REJECTED],
            remarks: "Transfer of {$transfer->asset->asset_tag} to {$transfer->toStore->store_code} rejected");

        return back()->with('success', "Transfer of {$transfer->asset->asset_tag} rejected. It stays in {$transfer->fromStore->name}.");
    }
}
