@extends('layouts.app')

@section('title', 'Stores')
@section('page-title', 'Stores')

@section('content')
    <div class="page-header">
        <div>
            <h1>Stores</h1>
            <p class="text-muted mb-0">Every branch, its people and its equipment.</p>
        </div>
        <a href="{{ route('stores.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Store</a>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title">All stores</h3>
            <span class="text-muted small">{{ $stores->count() }} {{ Str::plural('store', $stores->count()) }}</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Store</th>
                        <th>Location</th>
                        <th class="text-center">Users</th>
                        <th class="text-center">Assets</th>
                        <th>Next Tag</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($stores as $store)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="store-code">{{ $store->store_code }}</span>
                                    <span class="fw-semibold">{{ $store->name }}</span>
                                </div>
                            </td>
                            <td class="text-muted">{{ $store->location ?? '—' }}</td>
                            <td class="text-center">{{ $store->users_count }}</td>
                            <td class="text-center">
                                <a href="{{ route('assets.index', ['store' => $store->id]) }}" class="fw-semibold text-decoration-none">{{ $store->assets_count }}</a>
                            </td>
                            <td><span class="asset-tag">{{ App\Services\AssetTagGenerator::preview($store) }}</span></td>
                            <td>@include('partials.status-badge', ['status' => $store->is_active ? 'account_active' : 'inactive'])</td>
                            <td class="text-end text-nowrap">
                                <form method="POST" action="{{ route('stores.toggle-active', $store) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-light {{ $store->is_active ? 'text-danger' : 'text-success' }}"
                                            title="{{ $store->is_active ? 'Deactivate' : 'Activate' }}">
                                        <i class="bi bi-{{ $store->is_active ? 'pause-circle' : 'play-circle' }}"></i>
                                    </button>
                                </form>
                                <a href="{{ route('stores.edit', $store) }}" class="btn btn-sm btn-light" title="Edit"><i class="bi bi-pencil"></i></a>
                                @if ($store->users_count === 0 && $store->assets_count === 0)
                                    <button type="button" class="btn btn-sm btn-light text-danger" title="Delete"
                                            data-bs-toggle="modal" data-bs-target="#deleteModal"
                                            data-action="{{ route('stores.destroy', $store) }}" data-name="{{ $store->name }}">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty-state">No stores yet.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-transparent small text-muted py-3">
            <i class="bi bi-info-circle me-1"></i>Stores with users or assets can't be deleted — deactivate them instead.
        </div>
    </div>

    @include('partials.delete-modal', ['message' => 'This empty store will be removed permanently.'])
@endsection
