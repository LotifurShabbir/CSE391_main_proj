@extends('layouts.app')

@php
    $actor = auth()->user();
    $hasFilters = request()->hasAny(['search', 'role', 'store', 'status']);
@endphp

@section('title', $actor->isHq() ? 'Users' : 'Staff')

@section('content')
    <div class="page-header">
        <div>
            <div class="crumbs">
                <a href="{{ route('dashboard') }}">Overview</a><span class="sep">/</span>
                <span class="current">{{ $actor->isHq() ? 'Users' : 'Staff' }}</span>
            </div>
            <h1>{{ $actor->isHq() ? 'Users' : 'Staff' }}</h1>
            <div class="page-meta">
                @if ($actor->isHq())
                    <span class="chip"><i class="bi bi-buildings"></i>All stores</span>
                @else
                    <span class="chip"><span class="mono">{{ $actor->store->store_code }}</span>{{ $actor->store->name }}</span>
                @endif
                @unless ($hasFilters)
                    <span class="chip chip-muted num">{{ $users->total() }} {{ Str::plural('account', $users->total()) }}</span>
                @endunless
            </div>
        </div>
        @can('create', App\Models\User::class)
            <div class="page-actions">
                <a href="{{ route('users.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg"></i> {{ $actor->isHq() ? 'Add user' : 'Add staff member' }}
                </a>
            </div>
        @endcan
    </div>

    @if ($pendingCount > 0 && request('status') !== 'pending')
        <div class="alert alert-warning mb-4">
            <i class="bi bi-hourglass-split"></i>
            <div class="flex-grow-1">
                <strong>{{ $pendingCount }} {{ Str::plural('account', $pendingCount) }}</strong> waiting for approval.
            </div>
            <a href="{{ route('users.index', ['status' => 'pending']) }}" class="alert-link text-nowrap">Show pending</a>
        </div>
    @endif

    <div class="card">
        {{-- Filters --}}
        <form method="GET" action="{{ route('users.index') }}" class="filter-bar border-bottom">
            <div class="row g-2 align-items-end">
                <div class="col-lg">
                    <label for="search" class="form-label">Search</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control"
                               placeholder="Name, email or employee code">
                    </div>
                </div>
                @if ($actor->isHq())
                    <div class="col-sm-6 col-lg-2">
                        <label for="role" class="form-label">Role</label>
                        <select id="role" name="role" class="form-select">
                            <option value="">All roles</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->role_code }}" @selected(request('role') === $role->role_code)>{{ $role->role_name }}</option>
                            @endforeach
                        </select>
                    </div>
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
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">Any status</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="pending" @selected(request('status') === 'pending')>Pending approval</option>
                    </select>
                </div>
                <div class="col-sm-6 col-lg-auto d-flex gap-2">
                    <button type="submit" class="btn btn-light flex-grow-1"><i class="bi bi-funnel"></i> Apply</button>
                    @if ($hasFilters)
                        <a href="{{ route('users.index') }}" class="btn btn-light btn-icon" title="Clear filters" aria-label="Clear filters"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
            </div>
        </form>

        @if ($hasFilters)
            <div class="table-meta num">{{ $users->total() }} {{ Str::plural('account', $users->total()) }} match your filters</div>
        @endif

        @if ($users->isEmpty())
            <div class="empty-state"><i class="bi bi-people"></i>No accounts match your filters.</div>
        @else
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th class="d-none d-lg-table-cell">Employee code</th>
                            <th class="d-none d-md-table-cell">Role</th>
                            @if ($actor->isHq()) <th class="d-none d-xl-table-cell">Store</th> @endif
                            <th>Status</th>
                            <th class="col-actions"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr class="{{ $user->is_active ? '' : 'row-attention' }}">
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="avatar">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                        <div class="min-w-0">
                                            <div class="cell-primary">
                                                {{ $user->name }}
                                                @if ($actor->is($user)) <span class="chip chip-muted ms-1">You</span> @endif
                                            </div>
                                            <div class="cell-sub">{{ $user->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="mono small d-none d-lg-table-cell">{{ $user->employee_code ?? '—' }}</td>
                                <td class="d-none d-md-table-cell">@include('partials.role-badge', ['role' => $user->role])</td>
                                @if ($actor->isHq())
                                    <td class="text-nowrap d-none d-xl-table-cell">{{ $user->store?->name ?? 'All stores' }}</td>
                                @endif
                                <td>@include('partials.status-badge', ['status' => $user->is_active ? 'account_active' : 'account_pending'])</td>
                                <td class="col-actions">
                                    <div class="actions">
                                        @can('toggleActive', $user)
                                            <form method="POST" action="{{ route('users.toggle-active', $user) }}"
                                                  @if ($user->is_active) onsubmit="return confirm('Deactivate {{ addslashes($user->name) }}? They will be signed out and unable to sign in.')" @endif>
                                                @csrf
                                                @method('PATCH')
                                                @if ($user->is_active)
                                                    <button type="submit" class="btn btn-light btn-icon text-danger" title="Deactivate" aria-label="Deactivate {{ $user->name }}">
                                                        <i class="bi bi-slash-circle"></i>
                                                    </button>
                                                @else
                                                    <button type="submit" class="btn btn-success btn-sm">
                                                        <i class="bi bi-check-lg"></i> Approve
                                                    </button>
                                                @endif
                                            </form>
                                        @endcan
                                        @can('update', $user)
                                            <a href="{{ route('users.edit', $user) }}" class="btn btn-light btn-icon" title="Edit" aria-label="Edit {{ $user->name }}">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="card-footer">{{ $users->links() }}</div>
            @endif
        @endif
    </div>
@endsection
