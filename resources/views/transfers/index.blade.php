@extends('layouts.app')

@php
    $user = auth()->user();
    $hasFilters = request()->hasAny(['search', 'status']);
@endphp

@section('title', 'Transfers')

@section('content')
    <div class="page-header">
        <div>
            <div class="crumbs">
                <a href="{{ route('dashboard') }}">Overview</a><span class="sep">/</span>
                <span class="current">Transfers</span>
            </div>
            <h1>Transfers</h1>
            <div class="page-meta">
                @if ($user->isHq())
                    <span class="chip"><i class="bi bi-buildings"></i>All stores</span>
                @else
                    <span class="chip"><span class="mono">{{ $user->store->store_code }}</span>In and out of {{ $user->store->name }}</span>
                @endif
                @if ($awaitingReview->isNotEmpty())
                    <span class="status status-warn num">{{ $awaitingReview->count() }} awaiting you</span>
                @endif
            </div>
        </div>
        <div class="page-actions">
            <a href="{{ route('transfers.export', request()->query()) }}" class="btn btn-light"><i class="bi bi-download"></i> Export CSV</a>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#transferModal">
                <i class="bi bi-arrow-left-right"></i> New transfer
            </button>
        </div>
    </div>

    {{-- Step 2 queue: incoming transfers this user must accept or reject --}}
    @if ($awaitingReview->isNotEmpty())
        <section class="card review-queue mb-4">
            <div class="card-header">
                <div class="d-flex align-items-center gap-2">
                    <span class="status status-warn">Pending incoming</span>
                    <h2 class="card-title">Waiting for your decision</h2>
                </div>
                <span class="small text-muted">The asset moves only when you accept.</span>
            </div>
            @foreach ($awaitingReview as $transfer)
                <div class="list-row review-row">
                    <div class="d-flex align-items-center gap-3 min-w-0 flex-wrap">
                        <a href="{{ route('assets.show', $transfer->asset) }}"><span class="asset-tag">{{ $transfer->asset->asset_tag }}</span></a>
                        <div class="min-w-0">
                            <div class="fw-semibold text-ink text-truncate">{{ $transfer->asset->equipment_name }}</div>
                            <div class="x-small text-muted">
                                <span class="mono">{{ $transfer->fromStore->store_code }} → {{ $transfer->toStore->store_code }}</span>
                                · {{ $transfer->initiator->name }} · {{ $transfer->initiated_at->diffForHumans() }}
                            </div>
                            @if ($transfer->remarks)
                                <div class="x-small text-muted fst-italic text-truncate" title="{{ $transfer->remarks }}">“{{ $transfer->remarks }}”</div>
                            @endif
                        </div>
                    </div>
                    <div class="d-flex gap-2 flex-shrink-0">
                        <form method="POST" action="{{ route('transfers.reject', $transfer) }}" class="m-0">
                            @csrf
                            <button type="submit" class="btn btn-light btn-sm text-danger"><i class="bi bi-x-lg"></i> Reject</button>
                        </form>
                        <form method="POST" action="{{ route('transfers.accept', $transfer) }}" class="m-0">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-check2"></i> Accept</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </section>
    @endif

    <div class="card">
        <form method="GET" action="{{ route('transfers.index') }}" class="filter-bar">
            <div class="row g-2 align-items-end">
                <div class="col-md">
                    <label for="search" class="form-label">Search</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control"
                               placeholder="Asset tag or equipment">
                    </div>
                </div>
                <div class="col-sm-6 col-md-3 col-lg-2">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">Any status</option>
                        @foreach (['pending' => 'Pending', 'accepted' => 'Accepted', 'rejected' => 'Rejected'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-light"><i class="bi bi-funnel"></i> Apply</button>
                    @if ($hasFilters)
                        <a href="{{ route('transfers.index') }}" class="btn btn-ghost">Clear</a>
                    @endif
                </div>
            </div>
        </form>

        @if ($hasFilters)
            <div class="table-meta num">{{ $transfers->total() }} {{ Str::plural('transfer', $transfers->total()) }} match your filters</div>
        @endif

        @if ($transfers->isEmpty())
            <div class="empty-state">
                <i class="bi bi-arrow-left-right"></i>
                {{ $hasFilters ? 'No transfers match your filters.' : 'No transfers yet.' }}
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Asset</th>
                            <th>Route</th>
                            <th class="d-none d-md-table-cell">Requested</th>
                            <th class="d-none d-lg-table-cell">Decided</th>
                            <th>Status</th>
                            <th class="col-actions"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transfers as $transfer)
                            @php
                                $isIncoming = $user->isManager() && $transfer->to_store_id === $user->store_id;
                            @endphp
                            <tr class="{{ $transfer->status === 'pending' && $transfer->canBeReviewedBy($user) ? 'row-attention' : '' }}">
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        @if (! $transfer->asset->trashed() && ($user->isHq() || $transfer->asset->store_id === $user->store_id))
                                            <a href="{{ route('assets.show', $transfer->asset) }}"><span class="asset-tag">{{ $transfer->asset->asset_tag }}</span></a>
                                        @else
                                            <span class="asset-tag">{{ $transfer->asset->asset_tag }}</span>
                                        @endif
                                        <span class="cell-primary text-truncate d-none d-sm-inline">{{ $transfer->asset->equipment_name }}</span>
                                    </div>
                                </td>
                                <td class="text-nowrap">
                                    <span class="store-code">{{ $transfer->fromStore->store_code }}</span>
                                    <i class="bi bi-arrow-right text-faint mx-1"></i>
                                    <span class="store-code">{{ $transfer->toStore->store_code }}</span>
                                    @if ($user->isManager())
                                        <div class="cell-sub mt-1">{{ $isIncoming ? 'Incoming' : 'Outgoing' }}</div>
                                    @endif
                                </td>
                                <td class="d-none d-md-table-cell">
                                    <div class="num text-nowrap">{{ $transfer->initiated_at->format('j M Y') }}</div>
                                    <div class="cell-sub">{{ $transfer->initiator->name }}</div>
                                </td>
                                <td class="d-none d-lg-table-cell">
                                    @if ($transfer->reviewed_at)
                                        <div class="num text-nowrap">{{ $transfer->reviewed_at->format('j M Y') }}</div>
                                        <div class="cell-sub">{{ $transfer->reviewer?->name }}</div>
                                    @else
                                        <span class="text-faint">—</span>
                                    @endif
                                </td>
                                <td>
                                    @include('partials.status-badge', ['status' => $transfer->status])
                                    @if ($transfer->status === 'pending' && ! $transfer->canBeReviewedBy($user))
                                        <div class="cell-sub mt-1">Waiting for {{ $transfer->toStore->store_code }}</div>
                                    @endif
                                </td>
                                <td class="col-actions">
                                    @if ($transfer->status === 'pending' && $transfer->canBeReviewedBy($user))
                                        <div class="actions">
                                            <form method="POST" action="{{ route('transfers.reject', $transfer) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-light btn-icon text-danger" title="Reject" aria-label="Reject transfer of {{ $transfer->asset->asset_tag }}">
                                                    <i class="bi bi-x-lg"></i>
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('transfers.accept', $transfer) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-light btn-icon text-success" title="Accept" aria-label="Accept transfer of {{ $transfer->asset->asset_tag }}">
                                                    <i class="bi bi-check2"></i>
                                                </button>
                                            </form>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($transfers->hasPages())
                <div class="card-footer">{{ $transfers->links() }}</div>
            @endif
        @endif
    </div>

    @include('transfers._transfer-modal', ['assets' => $transferableAssets, 'stores' => $destinationStores])
@endsection
