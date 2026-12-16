<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReturnLoanRequest;
use App\Http\Requests\StoreLoanRequest;
use App\Models\Asset;
use App\Models\AssetLoan;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\CsvExporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Loans & returns (table: asset_loans).
 *  - Who sees which loans:  AssetLoan::visibleTo($user)
 *  - Who may lend / return: route middleware (HQ + managers) + the form requests (own store only)
 */
class LoanController extends Controller
{
    /** GET /loans — filter by status, search by asset tag / equipment / staff name. */
    public function index(Request $request): View
    {
        $user = $request->user();

        $loans = $this->filteredLoans($request)
            ->with('asset', 'store', 'staff', 'assigner')
            ->paginate(15)
            ->withQueryString();

        $openLoans = AssetLoan::visibleTo($user)->where('status', AssetLoan::STATUS_ACTIVE);

        return view('loans.index', [
            'loans' => $loans,
            'activeCount' => (clone $openLoans)->count(),
            'overdueCount' => (clone $openLoans)->whereDate('expected_return_date', '<', today())->count(),
            'canLend' => $user->isHq() || $user->isManager(),
            'loanableAssets' => $this->loanableAssets($user),
            'staffOptions' => $this->staffOptions($user),
        ]);
    }

    /** GET /loans/export — the list as currently filtered, as a CSV file (HQ + managers). */
    public function export(Request $request): StreamedResponse
    {
        $rows = $this->filteredLoans($request)
            ->with('asset', 'store', 'staff', 'assigner')
            ->lazy(500)
            ->map(fn (AssetLoan $loan) => [
                $loan->asset->asset_tag,
                $loan->asset->equipment_name,
                $loan->store->store_code.' — '.$loan->store->name,
                $loan->staff->name,
                $loan->staff->email,
                $loan->assigner->name,
                $loan->status === AssetLoan::STATUS_ACTIVE ? 'On loan' : 'Returned',
                $loan->loaned_at?->format('Y-m-d H:i:s'),
                $loan->expected_return_date?->toDateString(),
                $loan->returned_at?->format('Y-m-d H:i:s'),
                $loan->return_condition,
                $loan->notes,
            ]);

        return CsvExporter::download('loans', [
            'Asset Tag', 'Equipment Name', 'Store', 'Staff Name', 'Staff Email', 'Assigned By',
            'Status', 'Loaned At', 'Expected Return Date', 'Returned At', 'Return Condition', 'Notes',
        ], $rows);
    }

    /** POST /loans — asset becomes "on_loan" and a loan row is opened. */
    public function store(StoreLoanRequest $request): RedirectResponse
    {
        $loan = DB::transaction(function () use ($request) {
            // Lock the asset row and re-check, so two people can't lend the same item at once.
            $asset = Asset::lockForUpdate()->findOrFail($request->integer('asset_id'));
            if (! $asset->isFreeForAction()) {
                throw ValidationException::withMessages(['asset_id' => "{$asset->asset_tag} is no longer available."]);
            }

            $loan = AssetLoan::create([
                'asset_id' => $asset->id,
                'store_id' => $asset->store_id,
                'staff_user_id' => $request->integer('staff_user_id'),
                'assigned_by' => $request->user()->id,
                'loaned_at' => now(),
                'expected_return_date' => $request->validated('expected_return_date'),
                'notes' => $request->validated('notes'),
                'status' => AssetLoan::STATUS_ACTIVE,
            ]);

            $asset->update(['status' => Asset::STATUS_ON_LOAN]);

            AuditLogger::log('asset.loaned', asset: $asset,
                old: ['status' => Asset::STATUS_AVAILABLE],
                new: ['status' => Asset::STATUS_ON_LOAN, 'staff_user_id' => $loan->staff_user_id, 'expected_return_date' => $loan->expected_return_date?->toDateString()],
                remarks: "Loaned {$asset->asset_tag} to {$loan->staff->name}");

            return $loan;
        });

        return back()->with('success', "{$loan->asset->asset_tag} loaned to {$loan->staff->name}.");
    }

    /** POST /loans/{loan}/return — loan closed, asset back to "available". */
    public function return(ReturnLoanRequest $request, AssetLoan $loan): RedirectResponse
    {
        if ($loan->status !== AssetLoan::STATUS_ACTIVE) {
            return back()->with('error', "This loan of {$loan->asset->asset_tag} was already returned.");
        }

        DB::transaction(function () use ($request, $loan) {
            $note = $request->validated('notes');

            $loan->update([
                'status' => AssetLoan::STATUS_RETURNED,
                'returned_at' => now(),
                'return_condition' => $request->validated('return_condition'),
                // Keep the note written when the item was lent; add the return note after it.
                'notes' => $note ? trim(($loan->notes ? $loan->notes."\n" : '').'Return: '.$note) : $loan->notes,
            ]);

            $loan->asset->update(['status' => Asset::STATUS_AVAILABLE]);

            AuditLogger::log('asset.returned', asset: $loan->asset,
                old: ['status' => Asset::STATUS_ON_LOAN],
                new: ['status' => Asset::STATUS_AVAILABLE, 'return_condition' => $loan->return_condition],
                remarks: "{$loan->staff->name} returned {$loan->asset->asset_tag} (condition: {$loan->return_condition})");
        });

        return back()->with('success', "{$loan->asset->asset_tag} returned by {$loan->staff->name}.");
    }

    /** Role scope + status filter + search, shared by index() and export(). */
    private function filteredLoans(Request $request): Builder
    {
        return AssetLoan::visibleTo($request->user())
            ->when(in_array($request->input('status'), [AssetLoan::STATUS_ACTIVE, AssetLoan::STATUS_RETURNED], true),
                fn ($query) => $query->where('status', $request->input('status')))
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%'.$request->input('search').'%';
                $query->where(fn ($q) => $q
                    ->whereHas('asset', fn ($asset) => $asset->withTrashed()
                        ->where(fn ($match) => $match->where('asset_tag', 'like', $term)->orWhere('equipment_name', 'like', $term)))
                    ->orWhereHas('staff', fn ($staff) => $staff->where('name', 'like', $term)));
            })
            ->orderByRaw('status = ? DESC', [AssetLoan::STATUS_ACTIVE]) // open loans first
            ->latest('loaned_at')
            ->orderByDesc('id');
    }

    /**
     * Assets the user could lend right now: available, no pending transfer.
     *
     * @return Collection<int, Asset>
     */
    private function loanableAssets(User $user): Collection
    {
        if (! $user->isHq() && ! $user->isManager()) {
            return collect();
        }

        return Asset::visibleTo($user)
            ->with('store')
            ->where('status', Asset::STATUS_AVAILABLE)
            ->whereDoesntHave('pendingTransfer')
            ->orderBy('asset_tag')
            ->get();
    }

    /**
     * Active staff accounts the user could lend to (the form narrows them to the chosen asset's store).
     *
     * @return Collection<int, User>
     */
    private function staffOptions(User $user): Collection
    {
        if (! $user->isHq() && ! $user->isManager()) {
            return collect();
        }

        return User::visibleTo($user)
            ->where('role_id', Role::idFor(Role::STORE_STAFF))
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }
}
