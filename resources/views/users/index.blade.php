@extends('layouts.app')

@php
    $actor = auth()->user();
    $hasFilters = request()->hasAny(['search', 'role', 'store', 'status']);
@endphp

@section('title', 'Users')
@section('page-title', 'User Management')

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ $actor->isHq() ? 'Users' : 'Staff' }}</h1>
            <p class="text-muted mb-0">
                {{ $actor->isHq() ? 'All user accounts across every store.' : 'Accounts in '.$actor->store->name.'.' }}
            </p>
        </div>
        @can('create', App\Models\User::class)
            <a href="{{ route('users.create') }}" class="btn btn-primary">
                <i class="bi bi-person-plus me-1"></i> {{ $actor->isHq() ? 'Add User' : 'Add Staff' }}
            </a>
        @endcan
    </div>

    {{-- Pending approvals call-out --}}
    @if ($pendingCount > 0 && request('status') !== 'pending')
        <div class="alert alert-warning">
            <i class="bi bi-hourglass-split"></i>
            <div class="flex-grow-1">
                <strong>{{ $pendingCount }} {{ Str::plural('account', $pendingCount) }}</strong> waiting for approval.
                <a href="{{ route('users.index', ['status' => 'pending']) }}" class="alert-link">Show pending only</a>
            </div>
        </div>
    @endif

    {{-- Filters --}}
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('users.index') }}" class="row g-2 align-items-end">
                <div class="col-lg">
                    <label for="search" class="form-label small">Search</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control"
                               placeholder="Name, email or employee code">
                    </div>
                </div>
                @if ($actor->isHq())
                    <div class="col-sm-6 col-lg-2">
                        <label for="role" class="form-label small">Role</label>
                        <select id="role" name="role" class="form-select">
                            <option value="">All roles</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->role_code }}" @selected(request('role') === $role->role_code)>{{ $role->role_name }}</option>
                            @endforeach
                        </select>
                    </div>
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
                    <label for="status" class="form-label small">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">Any status</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="pending" @selected(request('status') === 'pending')>Pending Approval</option>
                    </select>
                </div>
                <div class="col-sm-6 col-lg-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-funnel me-1"></i>Filter</button>
                    @if ($hasFilters)
                        <a href="{{ route('users.index') }}" class="btn btn-light" title="Clear filters"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Users table --}}
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title">{{ $hasFilters ? 'Filtered results' : 'All accounts' }}</h3>
            <span class="text-muted small">{{ $users->total() }} {{ Str::plural('user', $users->total()) }}</span>
        </div>

        @if ($users->isEmpty())
            <div class="empty-state">
                <i class="bi bi-people d-block mb-2"></i>
                No users match your filters.
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Employee Code</th>
                            <th>Role</th>
                            @if ($actor->isHq()) <th>Store</th> @endif
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr class="{{ $user->is_active ? '' : 'row-pending' }}">
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="avatar">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                        <div>
                                            <div class="fw-semibold">
                                                {{ $user->name }}
                                                @if ($actor->is($user)) <span class="badge-soft badge-soft-secondary ms-1">You</span> @endif
                                            </div>
                                            <div class="small text-muted">{{ $user->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $user->employee_code ?? '—' }}</td>
                                <td>@include('partials.role-badge', ['role' => $user->role])</td>
                                @if ($actor->isHq())
                                    <td class="text-nowrap">{{ $user->store?->name ?? 'All Stores (HQ)' }}</td>
                                @endif
                                <td>@include('partials.status-badge', ['status' => $user->is_active ? 'account_active' : 'account_pending'])</td>
                                <td class="text-end text-nowrap">
                                    @can('toggleActive', $user)
                                        <form method="POST" action="{{ route('users.toggle-active', $user) }}" class="d-inline"
                                              @if ($user->is_active) onsubmit="return confirm('Deactivate {{ addslashes($user->name) }}? They will be signed out and unable to log in.')" @endif>
                                            @csrf
                                            @method('PATCH')
                                            @if ($user->is_active)
                                                <button type="submit" class="btn btn-sm btn-light text-danger" title="Deactivate" aria-label="Deactivate">
                                                    <i class="bi bi-pause-circle"></i>
                                                </button>
                                            @else
                                                <button type="submit" class="btn btn-sm btn-success" title="Approve and activate">
                                                    <i class="bi bi-check-lg"></i> Approve
                                                </button>
                                            @endif
                                        </form>
                                    @endcan
                                    @can('update', $user)
                                        <a href="{{ route('users.edit', $user) }}" class="btn btn-sm btn-light" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="card-footer bg-transparent py-3">{{ $users->links() }}</div>
            @endif
        @endif
    </div>
@endsection
