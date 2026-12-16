@extends('layouts.app')

@php
    $user = auth()->user();
    // Label => value pairs for the detail grid; blank values show as "Not recorded".
    $identification = [
        'Equipment name' => $asset->equipment_name,
        'Manufacturer' => $asset->manufacturer,
        'Model number' => $asset->model_number,
        'Serial number' => $asset->serial_number,
    ];
    $purchase = [
        'Purchase price' => $asset->purchase_price !== null ? 'BDT '.number_format((float) $asset->purchase_price, 2) : null,
        'Purchase date' => $asset->purchase_date?->format('j M Y'),
        'Payment voucher no.' => $asset->payment_voucher_number,
    ];
    // What can happen to the asset right now (buttons are disabled otherwise, with the reason shown).
    $pending = $asset->pendingTransfer;
    $isFree = $asset->status === 'available' && ! $pending;
    $blockedReason = match (true) {
        $asset->status === 'decommissioned' => 'Decommissioned assets are kept for the record only.',
        $asset->status === 'on_loan' => 'On loan: it must be returned first.',
        (bool) $pending => 'A transfer to '.$pending->toStore->store_code.' is waiting for approval.',
        default => null,
    };
    $assignment = [
        'Department in charge' => $asset->department->name.($asset->department->is_active ? '' : ' (inactive)'),
        'Store' => $asset->store->store_code.' — '.$asset->store->name,
    ];
@endphp

@section('title', $asset->asset_tag)

@section('content')
    <div class="page-header">
        <div>
            <div class="crumbs">
                <a href="{{ route('dashboard') }}">Overview</a><span class="sep">/</span>
                <a href="{{ route('assets.index') }}">{{ $user->isStaff() ? 'My assets' : 'Assets' }}</a><span class="sep">/</span>
                <span class="current mono">{{ $asset->asset_tag }}</span>
            </div>
            <h1>{{ $asset->equipment_name }}</h1>
            <div class="d-flex align-items-center gap-2 mt-2">
                <span class="asset-tag lg">{{ $asset->asset_tag }}</span>
                @include('partials.status-badge', ['status' => $asset->status])
            </div>
        </div>
        <div class="page-actions">
            @can('delete', $asset)
                <button type="button" class="btn btn-light text-danger" data-bs-toggle="modal" data-bs-target="#deleteModal"
                        data-action="{{ route('assets.destroy', $asset) }}" data-name="{{ $asset->asset_tag }}">
                    <i class="bi bi-trash3"></i> Delete
                </button>
            @endcan
            @can('update', $asset)
                <a href="{{ route('assets.edit', $asset) }}" class="btn btn-primary"><i class="bi bi-pencil"></i> Edit</a>
            @endcan
        </div>
    </div>

    <div class="row g-4">
        {{-- Left column: details + history --}}
        <div class="col-xl-8 d-flex flex-column gap-4">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Asset details</h2></div>
                <div class="card-body">
                    @foreach (['Identification' => $identification, 'Purchase' => $purchase, 'Assignment' => $assignment] as $section => $fields)
                        <section class="form-section">
                            <h3 class="form-section-title">{{ $section }}</h3>
                            <dl class="detail-grid mb-0">
                                @foreach ($fields as $label => $value)
                                    <div>
                                        <dt>{{ $label }}</dt>
                                        <dd class="{{ blank($value) ? 'empty' : '' }} {{ $section === 'Purchase' ? 'num' : '' }}">{{ blank($value) ? 'Not recorded' : $value }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </section>
                    @endforeach
                </div>
            </div>

            @unless ($user->isStaff())
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title">Loan history</h2>
                        </div>
                    </div>
                    @if ($asset->loans->isEmpty())
                        <div class="empty-state py-4"><i class="bi bi-clock-history"></i>This asset has never been loaned.</div>
                    @else
                        <div class="table-responsive">
                            <table class="table">
                                <thead><tr><th>Staff</th><th>Loaned</th><th>Due</th><th>Returned</th><th>Status</th></tr></thead>
                                <tbody>
                                    @foreach ($asset->loans->sortByDesc('loaned_at') as $loan)
                                        <tr>
                                            <td class="cell-primary">{{ $loan->staff->name }}</td>
                                            <td class="num text-nowrap">{{ $loan->loaned_at->format('j M Y') }}</td>
                                            <td class="num text-nowrap">{{ $loan->expected_return_date?->format('j M Y') ?? '—' }}</td>
                                            <td class="num text-nowrap">{{ $loan->returned_at?->format('j M Y') ?? '—' }}</td>
                                            <td>@include('partials.status-badge', ['status' => $loan->status])</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title">History</h2>
                        </div>
                    </div>
                    @if ($auditLogs->isEmpty())
                        <div class="empty-state py-4"><i class="bi bi-journal-text"></i>No changes recorded yet.</div>
                    @else
                        <div class="timeline">
                            @foreach ($auditLogs as $log)
                                @include('partials.activity-item', ['log' => $log])
                            @endforeach
                        </div>
                    @endif
                </div>
            @endunless
        </div>

        {{-- Right column: where the item is now, what can happen to it, record details --}}
        <div class="col-xl-4 d-flex flex-column gap-5">
            <section>
                <div class="section-head"><h2>Where it is now</h2></div>
                <ul class="plain-list">
                    @if ($asset->activeLoan)
                        <li>
                            <div class="d-flex align-items-center gap-3 min-w-0">
                                <span class="avatar">{{ strtoupper(mb_substr($asset->activeLoan->staff->name, 0, 1)) }}</span>
                                <div class="min-w-0">
                                    <div class="fw-semibold text-ink text-truncate">{{ $asset->activeLoan->staff->name }}</div>
                                    <div class="x-small text-muted num">Since {{ $asset->activeLoan->loaned_at->format('j M Y') }}</div>
                                </div>
                            </div>
                            @if ($asset->activeLoan->expected_return_date)
                                <div class="text-end">
                                    <div class="fw-semibold text-ink num">{{ $asset->activeLoan->expected_return_date->format('j M Y') }}</div>
                                    <div class="x-small text-muted">Due back</div>
                                </div>
                            @endif
                        </li>
                    @elseif ($asset->status === 'decommissioned')
                        <li class="d-block">
                            <div class="d-flex justify-content-between gap-3">
                                @include('partials.status-badge', ['status' => $asset->status])
                                <span class="small text-muted num">{{ $asset->decommissioned_at?->format('j M Y') }}</span>
                            </div>
                            <p class="small text-muted mb-0 mt-2">{{ $asset->decommission_reason ?? 'No reason recorded.' }}</p>
                        </li>
                    @else
                        <li>
                            <div>
                                <div class="fw-semibold text-ink">{{ $asset->store->name }}</div>
                                <div class="x-small text-muted">In store, not assigned to anyone</div>
                            </div>
                            @include('partials.status-badge', ['status' => $asset->status])
                        </li>
                    @endif
                    @if ($pending)
                        <li>
                            <div class="min-w-0">
                                <div class="fw-semibold text-ink">
                                    <span class="mono">{{ $asset->store->store_code }} → {{ $pending->toStore->store_code }}</span> transfer
                                </div>
                                <div class="x-small text-muted text-truncate">
                                    Requested by {{ $pending->initiator->name }} · {{ $pending->initiated_at->diffForHumans() }}
                                </div>
                            </div>
                            @include('partials.status-badge', ['status' => 'pending'])
                        </li>
                    @endif
                </ul>
            </section>

            @if ($canManage)
                {{-- Loan / return / transfer / decommission. The server re-checks every rule. --}}
                <div class="card">
                    <div class="card-header"><h2 class="card-title">Lifecycle actions</h2></div>
                    <div class="card-body d-grid gap-2 lifecycle-actions">
                        @if ($asset->activeLoan)
                            <button type="button" class="btn btn-primary justify-content-start" data-bs-toggle="modal" data-bs-target="#returnModal"
                                    data-action="{{ route('loans.return', $asset->activeLoan) }}"
                                    data-name="{{ $asset->asset_tag }} from {{ $asset->activeLoan->staff->name }}">
                                <i class="bi bi-arrow-return-left"></i> Return asset
                            </button>
                        @else
                            <button type="button" class="btn btn-primary justify-content-start" data-bs-toggle="modal" data-bs-target="#lendModal" @disabled(! $isFree)>
                                <i class="bi bi-person-check"></i> Loan to staff
                            </button>
                        @endif

                        <button type="button" class="btn btn-light justify-content-start" data-bs-toggle="modal" data-bs-target="#transferModal"
                                @disabled(! $isFree || $destinationStores->isEmpty())>
                            <i class="bi bi-arrow-left-right"></i> Initiate transfer
                        </button>

                        @if ($user->isHq())
                            <button type="button" class="btn btn-light text-danger justify-content-start" data-bs-toggle="modal" data-bs-target="#decommissionModal" @disabled(! $isFree)>
                                <i class="bi bi-archive"></i> Decommission asset
                            </button>
                        @endif

                        @if ($blockedReason)
                            <p class="form-text mb-0"><i class="bi bi-info-circle"></i> {{ $blockedReason }}</p>
                        @endif
                    </div>
                </div>
            @endif

            <section>
                <div class="section-head"><h2>Record</h2></div>
                <dl class="kv">
                    <dt>Created by</dt><dd>{{ $asset->creator?->name ?? 'System' }}</dd>
                    <dt>Created</dt><dd class="num">{{ $asset->created_at->format('j M Y, g:i A') }}</dd>
                    <dt>Last updated</dt><dd class="num">{{ $asset->updated_at->format('j M Y, g:i A') }}</dd>
                </dl>
            </section>
        </div>
    </div>

    @can('delete', $asset)
        @include('partials.delete-modal', ['message' => 'The asset will be removed from the inventory. Its audit history is kept.'])
    @endcan

    @if ($canManage)
        @if ($asset->activeLoan)
            @include('loans._return-modal')
        @elseif ($isFree)
            @include('loans._lend-modal', ['asset' => $asset, 'staff' => $staffOptions])
        @endif

        @if ($isFree && $destinationStores->isNotEmpty())
            @include('transfers._transfer-modal', ['asset' => $asset, 'stores' => $destinationStores])
        @endif

        @if ($user->isHq() && $isFree)
            {{-- Decommission: HQ only, needs a reason --}}
            @php $decommissionAgain = $errors->any() && old('_modal') === 'decommissionModal'; @endphp
            <div class="modal fade" id="decommissionModal" tabindex="-1" aria-labelledby="decommissionModalTitle" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form method="POST" action="{{ route('assets.decommission', $asset) }}" class="modal-content" novalidate>
                        @csrf
                        <input type="hidden" name="_modal" value="decommissionModal">
                        <div class="modal-body d-flex gap-3">
                            <span class="modal-icon"><i class="bi bi-archive"></i></span>
                            <div class="flex-grow-1">
                                <h2 class="modal-title mb-1" id="decommissionModalTitle">Decommission {{ $asset->asset_tag }}?</h2>
                                <p class="text-muted mb-3">It stays in the records but can no longer be loaned or transferred. This can't be undone.</p>
                                <label for="decommission_reason" class="form-label">Reason <span class="req">*</span></label>
                                <textarea id="decommission_reason" name="decommission_reason" rows="3" maxlength="1000" required
                                          class="form-control @if ($decommissionAgain) @error('decommission_reason') is-invalid @enderror @endif"
                                          placeholder="e.g. motherboard failure, beyond economical repair">{{ $decommissionAgain ? old('decommission_reason') : '' }}</textarea>
                                @if ($decommissionAgain) @error('decommission_reason') <div class="invalid-feedback">{{ $message }}</div> @enderror @endif
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-danger"><i class="bi bi-archive"></i> Decommission</button>
                        </div>
                    </form>
                </div>
            </div>

            @if ($decommissionAgain)
                @push('scripts')
                    <script>bootstrap.Modal.getOrCreateInstance(document.getElementById('decommissionModal')).show();</script>
                @endpush
            @endif
        @endif
    @endif
@endsection
