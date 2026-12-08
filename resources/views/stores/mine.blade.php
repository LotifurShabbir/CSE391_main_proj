@extends('layouts.app')

@section('title', 'My Store')
@section('page-title', 'Store Profile')

@php
    $statusCards = [
        ['Total Assets', $byStatus->sum(), 'box-seam', 'primary'],
        ['Available', $byStatus['available'] ?? 0, 'check-circle', 'success'],
        ['On Loan', $byStatus['on_loan'] ?? 0, 'person-badge', 'warning'],
        ['Decommissioned', $byStatus['decommissioned'] ?? 0, 'archive', 'secondary'],
    ];
    $totalAssets = max($byStatus->sum(), 1);
@endphp

@section('content')
    {{-- Store header --}}
    <div class="card mb-4">
        <div class="card-body p-4 d-flex flex-wrap align-items-center gap-4">
            <span class="stat-icon lg primary"><i class="bi bi-shop"></i></span>
            <div class="flex-grow-1">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <h1 class="h3 mb-0">{{ $store->name }}</h1>
                    <span class="store-code">{{ $store->store_code }}</span>
                    @include('partials.status-badge', ['status' => $store->is_active ? 'account_active' : 'inactive'])
                </div>
                <div class="text-muted"><i class="bi bi-geo-alt me-1"></i>{{ $store->location ?? 'No location recorded' }}</div>
            </div>
            <div class="text-lg-end">
                <div class="small text-muted mb-1">Next asset tag</div>
                <span class="asset-tag lg">{{ App\Services\AssetTagGenerator::preview($store) }}</span>
            </div>
        </div>
    </div>

    {{-- Asset summary --}}
    <div class="row g-3 mb-4">
        @foreach ($statusCards as [$label, $value, $icon, $color])
            <div class="col-sm-6 col-xl-3">
                <div class="card stat-card">
                    <span class="stat-icon {{ $color }}"><i class="bi bi-{{ $icon }}"></i></span>
                    <div>
                        <div class="stat-value">{{ $value }}</div>
                        <div class="stat-label">{{ $label }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-4">
        {{-- Assets by department --}}
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Assets by department</h3>
                    <a href="{{ route('assets.create') }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg"></i> Add Asset</a>
                </div>
                <div class="card-body p-4">
                    @forelse ($byDepartment as $row)
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <a href="{{ route('assets.index', ['department' => $row->department_id]) }}" class="fw-semibold text-decoration-none">{{ $row->department->name }}</a>
                                <span class="text-muted">{{ $row->total }}</span>
                            </div>
                            <div class="progress progress-thin">
                                <div class="progress-bar" style="width: {{ round($row->total / $totalAssets * 100) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <div class="empty-state py-3">No assets registered yet.</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Staff --}}
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Staff <span class="text-muted fw-normal">({{ $staff->count() }})</span></h3>
                    <a href="{{ route('users.index') }}" class="small fw-semibold">Manage staff <i class="bi bi-arrow-right"></i></a>
                </div>
                @forelse ($staff as $member)
                    <div class="list-row">
                        <div class="d-flex align-items-center gap-3">
                            <span class="avatar">{{ strtoupper(mb_substr($member->name, 0, 1)) }}</span>
                            <div>
                                <div class="fw-semibold">{{ $member->name }}</div>
                                <div class="small text-muted">{{ $member->active_loans_count }} {{ Str::plural('asset', $member->active_loans_count) }} on loan</div>
                            </div>
                        </div>
                        @include('partials.status-badge', ['status' => $member->is_active ? 'account_active' : 'account_pending'])
                    </div>
                @empty
                    <div class="empty-state py-4">No staff accounts yet.</div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
