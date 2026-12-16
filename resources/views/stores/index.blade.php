@extends('layouts.app')

@section('title', 'Stores')

@section('content')
    <div class="page-header">
        <div>
            <div class="crumbs">
                <a href="{{ route('dashboard') }}">Overview</a><span class="sep">/</span>
                <span class="current">Stores</span>
            </div>
            <h1>Stores</h1>
            <div class="page-meta">
                <span class="chip chip-muted num">{{ $stores->count() }} {{ Str::plural('branch', $stores->count()) }}</span>
                <span class="chip chip-muted num">{{ $stores->where('is_active', true)->count() }} active</span>
            </div>
        </div>
        <div class="page-actions">
            <a href="{{ route('stores.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add store</a>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Store</th>
                        <th class="d-none d-lg-table-cell">Location</th>
                        <th class="col-num d-none d-md-table-cell">Users</th>
                        <th class="col-num">Assets</th>
                        <th class="d-none d-sm-table-cell">Next tag</th>
                        <th>Status</th>
                        <th class="col-actions"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($stores as $store)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="store-code">{{ $store->store_code }}</span>
                                    <span class="cell-primary">{{ $store->name }}</span>
                                </div>
                            </td>
                            <td class="text-muted d-none d-lg-table-cell">{{ $store->location ?? '—' }}</td>
                            <td class="col-num d-none d-md-table-cell">{{ $store->users_count }}</td>
                            <td class="col-num">
                                <a href="{{ route('assets.index', ['store' => $store->id]) }}" class="fw-medium">{{ $store->assets_count }}</a>
                            </td>
                            <td class="d-none d-sm-table-cell"><span class="asset-tag">{{ App\Services\AssetTagGenerator::preview($store) }}</span></td>
                            <td>@include('partials.status-badge', ['status' => $store->is_active ? 'account_active' : 'inactive'])</td>
                            <td class="col-actions">
                                <div class="actions">
                                    <form method="POST" action="{{ route('stores.toggle-active', $store) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-light btn-icon {{ $store->is_active ? 'text-danger' : 'text-success' }}"
                                                title="{{ $store->is_active ? 'Deactivate' : 'Activate' }}"
                                                aria-label="{{ $store->is_active ? 'Deactivate' : 'Activate' }} {{ $store->name }}">
                                            <i class="bi bi-{{ $store->is_active ? 'pause-circle' : 'play-circle' }}"></i>
                                        </button>
                                    </form>
                                    <a href="{{ route('stores.edit', $store) }}" class="btn btn-light btn-icon" title="Edit" aria-label="Edit {{ $store->name }}">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    @if ($store->users_count === 0 && $store->assets_count === 0)
                                        <button type="button" class="btn btn-light btn-icon text-danger" title="Delete" aria-label="Delete {{ $store->name }}"
                                                data-bs-toggle="modal" data-bs-target="#deleteModal"
                                                data-action="{{ route('stores.destroy', $store) }}" data-name="{{ $store->name }}">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    @else
                                        {{-- Disabled buttons ignore hover, so the tooltip sits on a wrapper --}}
                                        <span class="d-inline-flex" tabindex="0" data-bs-toggle="tooltip"
                                              data-bs-title="In use — deactivate instead">
                                            <button type="button" class="btn btn-light btn-icon" disabled aria-label="{{ $store->name }} is in use and can't be deleted">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty-state"><i class="bi bi-shop"></i>No stores yet.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @include('partials.delete-modal', ['message' => 'This empty store will be removed permanently.'])
@endsection
