@extends('layouts.app')

@php
    $user = auth()->user();
    $hasFilters = request()->hasAny(['search', 'store', 'department', 'status']);
@endphp

@section('title', 'Assets')
@section('page-title', 'Inventory')

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ $user->isStaff() ? 'My Assets' : 'Assets' }}</h1>
            <p class="text-muted mb-0">
                @if ($user->isHq())
                    Equipment across all stores.
                @elseif ($user->isManager())
                    Equipment registered to {{ $user->store->name }}.
                @else
                    Equipment currently on loan to you.
                @endif
            </p>
        </div>
        @can('create', App\Models\Asset::class)
            <a href="{{ route('assets.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Asset</a>
        @endcan
    </div>

    {{-- Filters --}}
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('assets.index') }}" class="row g-2 align-items-end">
                <div class="col-lg">
                    <label for="search" class="form-label small">Search</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control"
                               placeholder="Tag, name, serial, model or manufacturer">
                    </div>
                </div>
                @if ($user->isHq())
                    <div class="col-sm-6 col-lg-2">
                        <label for="store" class="form-label small">Store</label>
                        <select id="store" name="store" class="form-select">
                            <option value="">All stores</option>
                            @foreach ($stores as $store)
                                <option value="{{ $store->id }}" @selected((string) request('store') === (string) $store->id)>{{ $store->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="col-sm-6 col-lg-2">
                    <label for="department" class="form-label small">Department</label>
                    <select id="department" name="department" class="form-select">
                        <option value="">All departments</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected((string) request('department') === (string) $department->id)>{{ $department->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label for="status" class="form-label small">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">Any status</option>
                        <option value="available" @selected(request('status') === 'available')>Available</option>
                        <option value="on_loan" @selected(request('status') === 'on_loan')>On Loan</option>
                        <option value="decommissioned" @selected(request('status') === 'decommissioned')>Decommissioned</option>
                    </select>
                </div>
                <div class="col-sm-6 col-lg-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-funnel me-1"></i>Filter</button>
                    @if ($hasFilters)
                        <a href="{{ route('assets.index') }}" class="btn btn-light" title="Clear filters"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Assets table --}}
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title">{{ $hasFilters ? 'Filtered results' : 'All assets' }}</h3>
            <span class="text-muted small">{{ $assets->total() }} {{ Str::plural('asset', $assets->total()) }}</span>
        </div>

        @if ($assets->isEmpty())
            <div class="empty-state">
                <i class="bi bi-inbox d-block mb-2"></i>
                {{ $hasFilters ? 'No assets match your filters.' : ($user->isStaff() ? 'No assets are on loan to you right now.' : 'No assets yet.') }}
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Asset Tag</th>
                            <th>Equipment</th>
                            <th>Serial No.</th>
                            <th>Department</th>
                            @if ($user->isHq()) <th>Store</th> @endif
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($assets as $asset)
                            <tr>
                                <td><a href="{{ route('assets.show', $asset) }}" class="text-decoration-none"><span class="asset-tag">{{ $asset->asset_tag }}</span></a></td>
                                <td>
                                    <div class="fw-semibold">{{ $asset->equipment_name }}</div>
                                    <div class="small text-muted">{{ trim($asset->manufacturer.' '.$asset->model_number) ?: '—' }}</div>
                                </td>
                                <td class="small">{{ $asset->serial_number ?? '—' }}</td>
                                <td>{{ $asset->department->name }}</td>
                                @if ($user->isHq()) <td><span class="store-code">{{ $asset->store->store_code }}</span></td> @endif
                                <td>
                                    @include('partials.status-badge', ['status' => $asset->status])
                                    @if ($asset->activeLoan && ! $user->isStaff())
                                        <div class="small text-muted mt-1">with {{ $asset->activeLoan->staff->name }}</div>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('assets.show', $asset) }}" class="btn btn-sm btn-light" title="View"><i class="bi bi-eye"></i></a>
                                    @can('update', $asset)
                                        <a href="{{ route('assets.edit', $asset) }}" class="btn btn-sm btn-light" title="Edit"><i class="bi bi-pencil"></i></a>
                                    @endcan
                                    @can('delete', $asset)
                                        <button type="button" class="btn btn-sm btn-light text-danger" title="Delete"
                                                data-bs-toggle="modal" data-bs-target="#deleteModal"
                                                data-action="{{ route('assets.destroy', $asset) }}" data-name="{{ $asset->asset_tag }}">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($assets->hasPages())
                <div class="card-footer bg-transparent py-3">{{ $assets->links() }}</div>
            @endif
        @endif
    </div>

    @if ($user->isHq())
        @include('partials.delete-modal', ['message' => 'The asset will be removed from the inventory. Its audit history is kept.'])
    @endif
@endsection
