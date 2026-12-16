@extends('layouts.app')

@section('title', 'Overview')

@php
    // Breakdown table rows from the bar chart data: [label, per-status counts…, total]
    $breakdown = $charts
        ? collect($charts['bar']['labels'])->map(fn ($label, $i) => [
            'label' => $label,
            'counts' => collect($charts['bar']['series'])->map(fn ($series) => $series['data'][$i])->all(),
        ])->map(fn ($row) => $row + ['total' => array_sum($row['counts'])])
        : collect();
@endphp

@section('content')
    <div class="page-header page-header-tight">
        <div>
            <h1>{{ $user->isStaff() ? 'My equipment' : 'Overview' }}</h1>
            <div class="page-meta">
                @if ($user->isHq())
                    <span class="chip"><i class="bi bi-buildings"></i>All stores · {{ $branchCount }} branches</span>
                @else
                    <span class="chip"><span class="mono">{{ $user->store->store_code }}</span>{{ $user->store->name }}</span>
                @endif
                <span class="chip chip-muted num">{{ now()->format('D j M Y, H:i') }}</span>
            </div>
        </div>
    </div>

    {{-- Summary strip: one ledger line of figures --}}
    <section class="summary-strip" aria-label="Summary">
        @foreach ($cards as $card)
            <div class="figure tone-{{ $card['tone'] }}">
                <span class="figure-label">{{ $card['label'] }}</span>
                <span class="figure-value num">{{ number_format($card['value']) }}</span>
                <span class="figure-note">{{ $card['note'] }}</span>
            </div>
        @endforeach
        @unless ($user->isStaff())
            <a href="{{ route('transfers.index', ['status' => 'pending']) }}" class="figure figure-link {{ $pendingIncomingTransfers ? 'is-due' : '' }}">
                <span class="figure-label">Pending transfers</span>
                <span class="figure-value num">{{ $pendingIncomingTransfers }}</span>
                <span class="figure-note">{{ $pendingIncomingTransfers ? 'Review now' : 'None waiting' }} <i class="bi bi-arrow-right"></i></span>
            </a>
            <a href="{{ route('users.index', ['status' => 'pending']) }}" class="figure figure-link {{ $pendingApprovals ? 'is-due' : '' }}">
                <span class="figure-label">Pending users</span>
                <span class="figure-value num">{{ $pendingApprovals }}</span>
                <span class="figure-note">{{ $pendingApprovals ? 'Approve accounts' : 'None waiting' }} <i class="bi bi-arrow-right"></i></span>
            </a>
        @endunless
    </section>

    <div class="workbench">
        {{-- Left: action ledger --}}
        <div class="workbench-main">
            @if ($user->isStaff())
                <section class="wb-section">
                    <header class="wb-head">
                        <h2>Assets with me</h2>
                        <a href="{{ route('loans.index') }}" class="link-more">All my loans <i class="bi bi-arrow-right"></i></a>
                    </header>
                    @if ($myLoans->isEmpty())
                        <div class="empty-state"><i class="bi bi-check2-circle"></i>Nothing is on loan to you right now.</div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr><th>Tag</th><th>Equipment</th><th class="d-none d-md-table-cell">Department</th><th class="col-num">Since</th><th class="col-num">Due back</th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($myLoans as $loan)
                                        <tr class="row-link" data-href="{{ route('assets.show', $loan->asset) }}">
                                            <td><a href="{{ route('assets.show', $loan->asset) }}" class="tag-link">{{ $loan->asset->asset_tag }}</a></td>
                                            <td><div class="cell-primary">{{ $loan->asset->equipment_name }}</div></td>
                                            <td class="d-none d-md-table-cell">{{ $loan->asset->department?->name }}</td>
                                            <td class="col-num">{{ $loan->loaned_at->format('j M Y') }}</td>
                                            <td class="col-num">
                                                @if ($loan->expected_return_date)
                                                    <span class="{{ $loan->isOverdue() ? 'text-danger fw-semibold' : '' }}">{{ $loan->expected_return_date->format('j M Y') }}</span>
                                                @else
                                                    <span class="text-faint">—</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            @else
                {{-- Action required --}}
                <section class="wb-section">
                    <header class="wb-head">
                        <h2>Action required</h2>
                        <a href="{{ route('loans.index', ['status' => 'active']) }}" class="link-more">All open loans <i class="bi bi-arrow-right"></i></a>
                    </header>

                    @if ($incomingTransfers->isNotEmpty())
                        <div class="queue-label">
                            <span class="status status-warn">{{ $pendingIncomingTransfers }} incoming {{ Str::plural('transfer', $pendingIncomingTransfers) }}</span>
                            {{ $pendingIncomingTransfers === 1 ? 'needs' : 'need' }} your approval. Assets don't move until you accept.
                        </div>
                        <ul class="queue">
                            @foreach ($incomingTransfers as $transfer)
                                <li>
                                    <a href="{{ route('assets.show', $transfer->asset) }}" class="tag-link">{{ $transfer->asset->asset_tag }}</a>
                                    <span class="queue-main text-truncate">{{ $transfer->asset->equipment_name }}</span>
                                    <span class="queue-meta"><span class="mono">{{ $transfer->fromStore->store_code }}</span> → <span class="mono">{{ $transfer->toStore->store_code }}</span> · {{ $transfer->initiator?->name }} · {{ $transfer->initiated_at->diffForHumans(['parts' => 1]) }}</span>
                                    <a href="{{ route('transfers.index', ['status' => 'pending']) }}" class="btn btn-light btn-sm">Review</a>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($openLoans->isNotEmpty())
                        <div class="queue-label">Out on loan · due soonest first</div>
                        <ul class="queue">
                            @foreach ($openLoans as $loan)
                                <li>
                                    <a href="{{ route('assets.show', $loan->asset) }}" class="tag-link">{{ $loan->asset->asset_tag }}</a>
                                    <span class="queue-main text-truncate">{{ $loan->asset->equipment_name }}</span>
                                    <span class="queue-meta">{{ $loan->staff->name }} ·
                                        @if ($loan->expected_return_date)
                                            <span class="{{ $loan->isOverdue() ? 'text-danger fw-semibold' : '' }}">{{ $loan->isOverdue() ? 'overdue since' : 'due' }} {{ $loan->expected_return_date->format('j M') }}</span>
                                        @else
                                            no due date
                                        @endif
                                    </span>
                                    <a href="{{ route('assets.show', $loan->asset) }}" class="btn btn-light btn-sm">Open</a>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($incomingTransfers->isEmpty() && $openLoans->isEmpty())
                        <div class="empty-state py-4"><i class="bi bi-check2-circle"></i>Nothing needs your attention.</div>
                    @endif
                </section>

                {{-- Breakdown: chart + figures --}}
                <section class="wb-section">
                    <header class="wb-head">
                        <h2>{{ $charts['bar']['title'] }}</h2>
                        <ul class="chart-legend">
                            @foreach ($charts['bar']['series'] as $series)
                                <li><span class="swatch" style="background: var({{ $series['color'] }})"></span>{{ $series['label'] }}</li>
                            @endforeach
                        </ul>
                    </header>
                    <div class="breakdown {{ $charts['bar']['mono'] ? '' : 'breakdown-stacked' }}">
                        <div class="chart-box" style="height: {{ max(140, $breakdown->count() * 38 + 36) }}px">
                            <canvas id="barChart" role="img" aria-label="{{ $charts['bar']['title'] }}, stacked by status"></canvas>
                        </div>
                        <div class="breakdown-table table-responsive">
                        <table class="table table-compact">
                            <thead>
                                <tr>
                                    <th>{{ $user->isHq() ? 'Branch' : 'Department' }}</th>
                                    @foreach ($charts['bar']['series'] as $series)
                                        <th class="col-num" title="{{ $series['label'] }}">{{ Str::of($series['label'])->replace('Decommissioned', 'Retired') }}</th>
                                    @endforeach
                                    <th class="col-num">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($breakdown as $row)
                                    <tr>
                                        <td class="{{ $charts['bar']['mono'] ? 'mono fw-semibold text-ink' : 'text-ink' }}">{{ $row['label'] }}</td>
                                        @foreach ($row['counts'] as $count)
                                            <td class="col-num {{ $count ? '' : 'text-faint' }}">{{ $count }}</td>
                                        @endforeach
                                        <td class="col-num fw-semibold text-ink">{{ $row['total'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        </div>
                    </div>

                    @if ($user->isHq() && $charts['doughnut']['total'] > 0)
                        <div class="share-list" aria-label="{{ $charts['doughnut']['title'] }}">
                            <div class="queue-label">{{ $charts['doughnut']['title'] }}</div>
                            @foreach ($charts['doughnut']['slices'] as $slice)
                                @php $pct = round($slice['value'] / $charts['doughnut']['total'] * 100); @endphp
                                <div class="share-row">
                                    <span class="name text-truncate">{{ $slice['label'] }}</span>
                                    <span class="share-bar"><span style="width: {{ $pct }}%; background: var({{ $slice['color'] }})"></span></span>
                                    <span class="count num">{{ $slice['value'] }}</span>
                                    <span class="pct num">{{ $pct }}%</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endif

            {{-- Recent equipment register --}}
            @unless ($user->isStaff())
                <section class="wb-section">
                    <header class="wb-head">
                        <h2>Recent equipment register</h2>
                        <a href="{{ route('assets.index') }}" class="link-more">All assets <i class="bi bi-arrow-right"></i></a>
                    </header>
                    @if ($recentAssets->isEmpty())
                        <div class="empty-state"><i class="bi bi-inbox"></i>No assets registered yet.</div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Tag</th>
                                        <th>Equipment &amp; model</th>
                                        <th class="d-none d-md-table-cell">Branch</th>
                                        <th class="d-none d-xl-table-cell">Department</th>
                                        <th>Status</th>
                                        <th class="col-num d-none d-sm-table-cell">Updated</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($recentAssets as $asset)
                                        <tr class="row-link" data-href="{{ route('assets.show', $asset) }}">
                                            <td><a href="{{ route('assets.show', $asset) }}" class="tag-link">{{ $asset->asset_tag }}</a></td>
                                            <td>
                                                <div class="cell-primary">{{ $asset->equipment_name }}</div>
                                                @if ($asset->model_number || $asset->manufacturer)
                                                    <div class="cell-sub">{{ collect([$asset->manufacturer, $asset->model_number])->filter()->join(' · ') }}</div>
                                                @endif
                                            </td>
                                            <td class="d-none d-md-table-cell"><span class="store-code">{{ $asset->store->store_code }}</span></td>
                                            <td class="d-none d-xl-table-cell">{{ $asset->department->name }}</td>
                                            <td>@include('partials.status-badge', ['status' => $asset->status])</td>
                                            <td class="col-num d-none d-sm-table-cell" title="{{ $asset->updated_at->format('j M Y, H:i') }}">{{ $asset->updated_at->format('j M, H:i') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            @endunless
        </div>

        {{-- Right: live activity stream --}}
        <aside class="workbench-side">
            @if ($user->isStaff())
                <section class="wb-section">
                    <header class="wb-head"><h2>Due back</h2></header>
                    @forelse ($myLoans->sortBy(fn ($loan) => $loan->expected_return_date ?? now()->addYears(10)) as $loan)
                        <div class="due-row">
                            <div class="min-w-0">
                                <div class="fw-medium text-ink text-truncate">{{ $loan->asset->equipment_name }}</div>
                                <div class="x-small text-muted"><span class="mono">{{ $loan->asset->asset_tag }}</span> · since {{ $loan->loaned_at->format('j M') }}</div>
                            </div>
                            <div class="text-end text-nowrap">
                                @if ($loan->expected_return_date)
                                    <div class="fw-semibold num {{ $loan->isOverdue() ? 'text-danger' : 'text-ink' }}">{{ $loan->expected_return_date->format('j M Y') }}</div>
                                    <div class="x-small text-muted">{{ $loan->isOverdue() ? 'Overdue' : $loan->expected_return_date->diffForHumans(['parts' => 1]) }}</div>
                                @else
                                    <span class="small text-muted">No due date</span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="empty-state"><i class="bi bi-check2-circle"></i>Nothing to return.</div>
                    @endforelse
                </section>
            @else
                <section class="wb-section">
                    <header class="wb-head">
                        <h2>Activity</h2>
                        <a href="{{ route('audit-logs.index') }}" class="link-more">Audit log <i class="bi bi-arrow-right"></i></a>
                    </header>
                    <div class="stream">
                        @forelse ($recentActivity as $log)
                            @include('partials.activity-item', ['log' => $log])
                        @empty
                            <p class="text-muted small mb-0 py-3">No changes recorded yet.</p>
                        @endforelse
                    </div>
                </section>
            @endif
        </aside>
    </div>
@endsection

@if ($charts)
    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
        <script>
            (() => {
                if (!window.Chart) { return; } // CDN unreachable: the table still shows every figure

                const data = @json($charts['bar']);
                const root = document.documentElement;
                const token = (name) => getComputedStyle(root).getPropertyValue(name).trim();
                let chart = null;

                // Colours come from CSS tokens, so the chart is rebuilt whenever the theme changes
                const render = () => {
                    chart?.destroy();
                    Chart.defaults.font.family = token('--font-sans');
                    Chart.defaults.font.size = 12;

                    chart = new Chart(document.getElementById('barChart'), {
                        type: 'bar',
                        data: {
                            labels: data.labels,
                            datasets: data.series.map((series) => ({
                                label: series.label,
                                data: series.data,
                                backgroundColor: token(series.color),
                                borderColor: token('--surface'),
                                borderWidth: 1,
                                borderRadius: 2,
                                borderSkipped: false,
                                maxBarThickness: 22,
                            })),
                        },
                        options: {
                            indexAxis: 'y',
                            maintainAspectRatio: false,
                            animation: { duration: 300 },
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    backgroundColor: token('--surface'),
                                    borderColor: token('--line-strong'),
                                    borderWidth: 1,
                                    titleColor: token('--ink'),
                                    bodyColor: token('--ink-2'),
                                    padding: 8,
                                    boxPadding: 4,
                                    cornerRadius: 4,
                                },
                            },
                            scales: {
                                x: {
                                    stacked: true,
                                    beginAtZero: true,
                                    border: { display: false },
                                    grid: { color: token('--line-soft') },
                                    ticks: { precision: 0, color: token('--ink-3') },
                                },
                                y: {
                                    stacked: true,
                                    border: { display: false },
                                    grid: { display: false },
                                    ticks: {
                                        color: token('--ink-2'),
                                        font: { family: token(data.mono ? '--font-mono' : '--font-sans'), weight: 500 },
                                    },
                                },
                            },
                        },
                    });
                };

                render();
                new MutationObserver(render).observe(root, { attributes: true, attributeFilter: ['data-theme'] });
            })();
        </script>
    @endpush
@endif
