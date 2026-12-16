@extends('layouts.app')

@section('title', 'My store')

@php
    $totalAssets = max($byStatus->sum(), 1);
@endphp

@section('content')
    <div class="page-header">
        <div>
            <div class="crumbs">
                <a href="{{ route('dashboard') }}">Overview</a><span class="sep">/</span>
                <span class="current">My store</span>
            </div>
            <h1 class="d-flex align-items-center gap-3">
                <span class="store-code">{{ $store->store_code }}</span>
                {{ $store->name }}
            </h1>
            <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                @include('partials.status-badge', ['status' => $store->is_active ? 'account_active' : 'inactive'])
                <span class="small text-muted"><i class="bi bi-geo-alt me-1"></i>{{ $store->location ?? 'No location recorded' }}</span>
            </div>
        </div>
        <div class="page-actions align-items-center">
            <div class="text-end me-2">
                <div class="x-small text-muted">Next asset tag</div>
                <span class="asset-tag lg">{{ App\Services\AssetTagGenerator::preview($store) }}</span>
            </div>
            <a href="{{ route('assets.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add asset</a>
        </div>
    </div>

    @include('partials.metric-strip', [
        'metrics' => [
            ['Total assets', $byStatus->sum(), null, 'Registered to '.$store->store_code],
            ['Available', $byStatus['available'] ?? 0, 'ok', 'Ready to assign'],
            ['On loan', $byStatus['on_loan'] ?? 0, 'warn', 'Held by store staff'],
            ['Decommissioned', $byStatus['decommissioned'] ?? 0, 'bad', 'Retired from service'],
        ],
    ])

    <div class="row g-4">
        {{-- Assets by department --}}
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Assets by department</h2>
                    </div>
                    <a href="{{ route('assets.index') }}" class="link-more">Inventory <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="card-body">
                    @forelse ($byDepartment as $row)
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <a href="{{ route('assets.index', ['department' => $row->department_id]) }}" class="fw-medium text-ink">{{ $row->department->name }}</a>
                                <span class="text-muted num">{{ $row->total }}</span>
                            </div>
                            <div class="progress progress-thin">
                                <div class="progress-bar" style="width: {{ round($row->total / $totalAssets * 100) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <div class="empty-state py-3"><i class="bi bi-inbox"></i>No assets registered yet.</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Staff --}}
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Staff</h2>
                        <div class="card-subtitle num">{{ $staff->count() }} {{ Str::plural('account', $staff->count()) }}</div>
                    </div>
                    <a href="{{ route('users.index') }}" class="link-more">Manage <i class="bi bi-arrow-right"></i></a>
                </div>
                @forelse ($staff as $member)
                    <div class="list-row">
                        <div class="d-flex align-items-center gap-3 min-w-0">
                            <span class="avatar">{{ strtoupper(mb_substr($member->name, 0, 1)) }}</span>
                            <div class="min-w-0">
                                <div class="fw-medium text-ink text-truncate">{{ $member->name }}</div>
                                <div class="small text-muted num">{{ $member->active_loans_count }} {{ Str::plural('asset', $member->active_loans_count) }} on loan</div>
                            </div>
                        </div>
                        @include('partials.status-badge', ['status' => $member->is_active ? 'account_active' : 'account_pending'])
                    </div>
                @empty
                    <div class="empty-state py-4"><i class="bi bi-people"></i>No staff accounts yet.</div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
