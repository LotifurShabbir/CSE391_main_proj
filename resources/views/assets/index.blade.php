@extends('layouts.app')

@php
    $user = auth()->user();
    $hasFilters = request()->hasAny(['search', 'store', 'department', 'status']);
    $pageTitle = $user->isStaff() ? 'My assets' : 'Assets';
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
                @else
                    <span class="chip"><i class="bi bi-person"></i>On loan to you</span>
                @endif
                @unless ($hasFilters)
                    <span class="chip chip-muted num">{{ $assets->total() }} {{ Str::plural('asset', $assets->total()) }}</span>
                @endunless
            </div>
        </div>
        @unless ($user->isStaff())
            <div class="page-actions">
                <a href="{{ route('assets.export', request()->query()) }}" class="btn btn-light"><i class="bi bi-download"></i> Export CSV</a>
                @can('create', App\Models\Asset::class)
                    <a href="{{ route('assets.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add asset</a>
                @endcan
            </div>
        @endunless
    </div>

    <div class="card">
        {{-- Filters --}}
        <form method="GET" action="{{ route('assets.index') }}" class="filter-bar border-bottom">
            <div class="row g-2 align-items-end">
                <div class="col-lg">
                    <label for="search" class="form-label">Search</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control"
                               placeholder="Tag, name, serial, model or manufacturer">
                    </div>
                </div>
                @if ($user->isHq())
                    <div class="col-sm-6 col-lg-2">
                        <label for="store" class="form-label">Store</label>
                        <select id="store" name="store" class="form-select">
                            <option value="">All stores</option>
                            @foreach ($stores as $store)
                                <option value="{{ $store->id }}" @selected((string) request('store') === (string) $store->id)>{{ $store->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="col-sm-6 col-lg-2">
                    <label for="department" class="form-label">Department</label>
                    <select id="department" name="department" class="form-select">
                        <option value="">All departments</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected((string) request('department') === (string) $department->id)>{{ $department->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">Any status</option>
                        <option value="available" @selected(request('status') === 'available')>Available</option>
                        <option value="on_loan" @selected(request('status') === 'on_loan')>On loan</option>
                        <option value="decommissioned" @selected(request('status') === 'decommissioned')>Decommissioned</option>
                    </select>
                </div>
                <div class="col-sm-6 col-lg-auto d-flex gap-2">
                    <button type="submit" class="btn btn-light flex-grow-1"><i class="bi bi-funnel"></i> Apply</button>
                    @if ($hasFilters)
                        <a href="{{ route('assets.index') }}" class="btn btn-light btn-icon" title="Clear filters" aria-label="Clear filters"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
            </div>
        </form>

        @if ($hasFilters)
            <div class="table-meta num">{{ $assets->total() }} {{ Str::plural('asset', $assets->total()) }} match your filters</div>
        @endif

        @if ($assets->isEmpty())
            <div class="empty-state">
                <i class="bi bi-inbox"></i>
                {{ $hasFilters ? 'No assets match your filters.' : ($user->isStaff() ? 'No assets are on loan to you right now.' : 'No assets yet.') }}
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Asset tag</th>
                            <th>Equipment</th>
                            <th class="d-none d-xl-table-cell">Serial no.</th>
                            <th class="d-none d-lg-table-cell">Department</th>
                            @if ($user->isHq()) <th class="d-none d-sm-table-cell">Store</th> @endif
                            <th class="col-num d-none d-md-table-cell">Price (BDT)</th>
                            <th class="d-none d-sm-table-cell">Status</th>
                            <th class="col-actions d-none d-md-table-cell"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($assets as $asset)
                            <tr>
                                <td><a href="{{ route('assets.show', $asset) }}"><span class="asset-tag">{{ $asset->asset_tag }}</span></a></td>
                                <td>
                                    <div class="cell-primary">{{ $asset->equipment_name }}</div>
                                    <div class="cell-sub">{{ trim($asset->manufacturer.' '.$asset->model_number) ?: '—' }}</div>
                                    <div class="d-sm-none mt-1">@include('partials.status-badge', ['status' => $asset->status])</div>
                                </td>
                                <td class="mono x-small text-muted text-nowrap d-none d-xl-table-cell">{{ $asset->serial_number ?? '—' }}</td>
                                <td class="d-none d-lg-table-cell">{{ $asset->department->name }}</td>
                                @if ($user->isHq()) <td class="d-none d-sm-table-cell"><span class="store-code">{{ $asset->store->store_code }}</span></td> @endif
                                <td class="col-num d-none d-md-table-cell">{{ $asset->purchase_price !== null ? number_format($asset->purchase_price, 2) : '—' }}</td>
                                <td class="d-none d-sm-table-cell">
                                    @include('partials.status-badge', ['status' => $asset->status])
                                    @if ($asset->activeLoan && ! $user->isStaff())
                                        <div class="cell-sub mt-1 text-nowrap">with {{ $asset->activeLoan->staff->name }}</div>
                                    @endif
                                </td>
                                <td class="col-actions d-none d-md-table-cell">
                                    <div class="actions">
                                        <a href="{{ route('assets.show', $asset) }}" class="btn btn-light btn-icon" title="View" aria-label="View {{ $asset->asset_tag }}"><i class="bi bi-eye"></i></a>
                                        @can('update', $asset)
                                            <a href="{{ route('assets.edit', $asset) }}" class="btn btn-light btn-icon" title="Edit" aria-label="Edit {{ $asset->asset_tag }}"><i class="bi bi-pencil"></i></a>
                                        @endcan
                                        @can('delete', $asset)
                                            <button type="button" class="btn btn-light btn-icon text-danger" title="Delete" aria-label="Delete {{ $asset->asset_tag }}"
                                                    data-bs-toggle="modal" data-bs-target="#deleteModal"
                                                    data-action="{{ route('assets.destroy', $asset) }}" data-name="{{ $asset->asset_tag }}">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($assets->hasPages())
                <div class="card-footer">{{ $assets->links() }}</div>
            @endif
        @endif
    </div>

    @if ($user->isHq())
        @include('partials.delete-modal', ['message' => 'The asset will be removed from the inventory. Its audit history is kept.'])
    @endif
@endsection
