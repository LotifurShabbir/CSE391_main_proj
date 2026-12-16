@extends('layouts.app')

@php
    $user = auth()->user();
    $hasFilters = request()->hasAny(['search', 'status']);
    $pageTitle = $user->isStaff() ? 'My loans' : 'Loans';
@endphp

@section('title', $pageTitle)

@section('content')
    <div class="page-header">
        <div>
            <div class="crumbs">
                <a href="{{ route('dashboard') }}">Overview</a><span class="sep">/</span>
                <span class="current">{{ $pageTitle }}</span>
            </div>
            <h1>{{ $pageTitle }}</h1>
            <div class="page-meta">
                @if ($user->isHq())
                    <span class="chip"><i class="bi bi-buildings"></i>All stores</span>
                @elseif ($user->isManager())
                    <span class="chip"><span class="mono">{{ $user->store->store_code }}</span>{{ $user->store->name }}</span>
                @endif
                <span class="chip chip-muted num">{{ $activeCount }} on loan</span>
                @if ($overdueCount > 0)
                    <span class="status status-bad num">{{ $overdueCount }} overdue</span>
                @endif
            </div>
        </div>
        @unless ($user->isStaff())
            <div class="page-actions">
                <a href="{{ route('loans.export', request()->query()) }}" class="btn btn-light"><i class="bi bi-download"></i> Export CSV</a>
                @if ($canLend)
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#lendModal">
                        <i class="bi bi-plus-lg"></i> New loan
                    </button>
                @endif
            </div>
        @endunless
    </div>

    <div class="card">
        <form method="GET" action="{{ route('loans.index') }}" class="filter-bar">
            <div class="row g-2 align-items-end">
                <div class="col-md">
                    <label for="search" class="form-label">Search</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control"
                               placeholder="Asset tag, equipment or staff name">
                    </div>
                </div>
                <div class="col-sm-6 col-md-3 col-lg-2">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">Any status</option>
                        <option value="active" @selected(request('status') === 'active')>On loan</option>
                        <option value="returned" @selected(request('status') === 'returned')>Returned</option>
                    </select>
                </div>
                <div class="col-sm-6 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-light"><i class="bi bi-funnel"></i> Apply</button>
                    @if ($hasFilters)
                        <a href="{{ route('loans.index') }}" class="btn btn-ghost">Clear</a>
                    @endif
                </div>
            </div>
        </form>

        @if ($hasFilters)
            <div class="table-meta num">{{ $loans->total() }} {{ Str::plural('loan', $loans->total()) }} match your filters</div>
        @endif

        @if ($loans->isEmpty())
            <div class="empty-state">
                <i class="bi bi-person-check"></i>
                {{ $hasFilters ? 'No loans match your filters.' : ($user->isStaff() ? 'Nothing has been loaned to you yet.' : 'No loans yet.') }}
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Asset</th>
                            @unless ($user->isStaff()) <th>Staff</th> @endunless
                            @if ($user->isHq()) <th class="d-none d-lg-table-cell">Store</th> @endif
                            <th class="d-none d-md-table-cell">Loaned</th>
                            <th class="d-none d-sm-table-cell">Due back</th>
                            <th class="d-none d-xl-table-cell">Returned</th>
                            <th>Status</th>
                            @if ($canLend) <th class="col-actions"><span class="visually-hidden">Actions</span></th> @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($loans as $loan)
                            @php
                                // Staff can only open assets that are still with them.
                                $canOpenAsset = ! $user->isStaff() || $loan->status === 'active';
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        @if ($canOpenAsset && ! $loan->asset->trashed())
                                            <a href="{{ route('assets.show', $loan->asset) }}"><span class="asset-tag">{{ $loan->asset->asset_tag }}</span></a>
                                        @else
                                            <span class="asset-tag">{{ $loan->asset->asset_tag }}</span>
                                        @endif
                                        <span class="cell-primary text-truncate">{{ $loan->asset->equipment_name }}</span>
                                    </div>
                                </td>
                                @unless ($user->isStaff())
                                    <td>
                                        <div class="fw-medium text-ink text-nowrap">{{ $loan->staff->name }}</div>
                                        <div class="cell-sub">by {{ $loan->assigner->name }}</div>
                                    </td>
                                @endunless
                                @if ($user->isHq()) <td class="d-none d-lg-table-cell"><span class="store-code">{{ $loan->store->store_code }}</span></td> @endif
                                <td class="num text-nowrap d-none d-md-table-cell">{{ $loan->loaned_at->format('j M Y') }}</td>
                                <td class="num text-nowrap d-none d-sm-table-cell">
                                    @if ($loan->expected_return_date)
                                        <span class="{{ $loan->isOverdue() ? 'text-danger fw-semibold' : '' }}">{{ $loan->expected_return_date->format('j M Y') }}</span>
                                        @if ($loan->isOverdue()) <div class="x-small text-danger">Overdue</div> @endif
                                    @else
                                        <span class="text-faint">—</span>
                                    @endif
                                </td>
                                <td class="num text-nowrap d-none d-xl-table-cell">
                                    @if ($loan->returned_at)
                                        {{ $loan->returned_at->format('j M Y') }}
                                        <div class="cell-sub">{{ $loan->return_condition ?? '—' }}</div>
                                    @else
                                        <span class="text-faint">—</span>
                                    @endif
                                </td>
                                <td>@include('partials.status-badge', ['status' => $loan->status === 'active' ? 'on_loan' : 'returned'])</td>
                                @if ($canLend)
                                    <td class="col-actions">
                                        @if ($loan->status === 'active')
                                            <button type="button" class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#returnModal"
                                                    data-action="{{ route('loans.return', $loan) }}"
                                                    data-name="{{ $loan->asset->asset_tag }} from {{ $loan->staff->name }}">
                                                <i class="bi bi-arrow-return-left"></i> Return
                                            </button>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($loans->hasPages())
                <div class="card-footer">{{ $loans->links() }}</div>
            @endif
        @endif
    </div>

    @if ($canLend)
        @include('loans._lend-modal', ['assets' => $loanableAssets, 'staff' => $staffOptions])
        @include('loans._return-modal')
    @endif
@endsection
