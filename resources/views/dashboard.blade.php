@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
    <div class="page-header">
        <div>
            <h1>Hello, {{ strtok($user->name, ' ') }} 👋</h1>
            <p class="text-muted mb-0">
                @if ($user->isHq())
                    Here is what is happening across all {{ $stores->count() }} stores today.
                @elseif ($user->isManager())
                    Overview of {{ $user->store->name }}.
                @else
                    Here are the assets currently assigned to you.
                @endif
            </p>
        </div>
        <div class="d-flex align-items-center gap-3">
            <span class="text-muted small d-none d-md-inline"><i class="bi bi-calendar3 me-1"></i>{{ now()->format('l, j F Y') }}</span>
            @can('create', App\Models\Asset::class)
                <a href="{{ route('assets.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Asset</a>
            @endcan
        </div>
    </div>

    {{-- Pending account approvals (HQ & Managers) --}}
    @if ($pendingApprovals > 0)
        <div class="alert alert-warning">
            <i class="bi bi-person-exclamation"></i>
            <div>
                <strong>{{ $pendingApprovals }} {{ Str::plural('account', $pendingApprovals) }}</strong>
                {{ $pendingApprovals === 1 ? 'is' : 'are' }} waiting for activation.
                <a href="{{ route('users.index', ['status' => 'pending']) }}" class="alert-link">Review now</a>
            </div>
        </div>
    @endif

    {{-- Stat cards (5 for HQ / Managers, 3 for Staff) --}}
    <div class="row row-cols-1 row-cols-sm-2 {{ count($cards) === 5 ? 'row-cols-xl-5' : 'row-cols-xl-3' }} g-3 mb-4">
        @foreach ($cards as [$label, $value, $icon, $color])
            <div class="col">
                <div class="card stat-card">
                    <span class="stat-icon {{ $color }}"><i class="bi bi-{{ $icon }}"></i></span>
                    <div>
                        <div class="stat-value">{{ number_format($value) }}</div>
                        <div class="stat-label">{{ $label }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-4">
        {{-- Main column: recent assets --}}
        <div class="col-xl-8">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h3 class="card-title">{{ $user->isStaff() ? 'Assets With Me' : 'Recently Added Assets' }}</h3>
                    <a href="{{ route('assets.index') }}" class="small fw-semibold">View all <i class="bi bi-arrow-right"></i></a>
                </div>

                @if ($recentAssets->isEmpty())
                    <div class="empty-state">
                        <i class="bi bi-inbox d-block mb-2"></i>
                        {{ $user->isStaff() ? 'No assets are on loan to you right now.' : 'No assets yet.' }}
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Asset Tag</th>
                                    <th>Equipment</th>
                                    <th>Department</th>
                                    @if ($user->isHq()) <th>Store</th> @endif
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recentAssets as $asset)
                                    <tr>
                                        <td><a href="{{ route('assets.show', $asset) }}" class="text-decoration-none"><span class="asset-tag">{{ $asset->asset_tag }}</span></a></td>
                                        <td>
                                            <div class="fw-semibold">{{ $asset->equipment_name }}</div>
                                            <div class="small text-muted">{{ trim($asset->manufacturer.' '.$asset->model_number) ?: '—' }}</div>
                                        </td>
                                        <td>{{ $asset->department->name }}</td>
                                        @if ($user->isHq()) <td><span class="store-code">{{ $asset->store->store_code }}</span></td> @endif
                                        <td>@include('partials.status-badge', ['status' => $asset->status])</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        {{-- Side column --}}
        <div class="col-xl-4 d-flex flex-column gap-4">
            @if ($user->isHq())
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title">Stores Overview</h3>
                        <a href="{{ route('stores.index') }}" class="small fw-semibold">Manage <i class="bi bi-arrow-right"></i></a>
                    </div>
                    @foreach ($stores as $store)
                        <div class="list-row">
                            <div class="d-flex align-items-center gap-3">
                                <span class="store-code">{{ $store->store_code }}</span>
                                <div>
                                    <div class="fw-semibold">{{ $store->name }}</div>
                                    <div class="small text-muted">{{ $store->location ?? '—' }}</div>
                                </div>
                            </div>
                            <div class="text-end">
                                <div class="fw-bold">{{ $store->assets_count }}</div>
                                <div class="small text-muted">assets</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($user->isStaff())
                <div class="card h-100">
                    <div class="card-header"><h3 class="card-title">Return Due Dates</h3></div>
                    @forelse ($myLoans as $loan)
                        <div class="list-row">
                            <div>
                                <div class="fw-semibold">{{ $loan->asset->equipment_name }}</div>
                                <div class="small text-muted">Loaned {{ $loan->loaned_at->format('j M Y') }}</div>
                            </div>
                            <div class="text-end small">
                                @if ($loan->expected_return_date)
                                    <div class="fw-semibold {{ $loan->expected_return_date->isPast() ? 'text-danger' : '' }}">
                                        {{ $loan->expected_return_date->format('j M Y') }}
                                    </div>
                                    <div class="text-muted">due</div>
                                @else
                                    <span class="text-muted">No due date</span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="empty-state"><i class="bi bi-check2-circle d-block mb-2"></i>Nothing to return.</div>
                    @endforelse
                </div>
            @else
                <div class="card flex-grow-1">
                    <div class="card-header"><h3 class="card-title">Recent Activity</h3></div>
                    @forelse ($recentActivity as $log)
                        @include('partials.activity-item', ['log' => $log])
                    @empty
                        <div class="empty-state py-4"><i class="bi bi-journal-text d-block mb-2"></i>No activity recorded yet.</div>
                    @endforelse
                </div>
            @endif
        </div>
    </div>
@endsection
