@extends('layouts.app')

@php
    $user = auth()->user();
    $hasFilters = request()->hasAny(['search', 'action', 'store', 'date_from', 'date_to']);
@endphp

@section('title', 'Audit log')

@section('content')
    <div class="page-header">
        <div>
            <div class="crumbs">
                <a href="{{ route('dashboard') }}">Overview</a><span class="sep">/</span>
                <span class="current">Audit log</span>
            </div>
            <h1>Audit log</h1>
            <div class="page-meta">
                @if ($user->isHq())
                    <span class="chip"><i class="bi bi-buildings"></i>All stores</span>
                @else
                    <span class="chip"><span class="mono">{{ $user->store->store_code }}</span>{{ $user->store->name }}</span>
                @endif
                <span class="chip chip-muted num">{{ number_format($logs->total()) }} {{ Str::plural('entry', $logs->total()) }}{{ $hasFilters ? ' match' : '' }}</span>
            </div>
        </div>
        <div class="page-actions">
            <a href="{{ route('audit-logs.export', request()->query()) }}" class="btn btn-light">
                <i class="bi bi-download"></i> Export CSV
            </a>
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('audit-logs.index') }}" class="filter-bar">
            <div class="row g-2 align-items-end">
                <div class="col-lg">
                    <label for="search" class="form-label">Search</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control"
                               placeholder="Remarks, asset tag, user name or email">
                    </div>
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label for="action" class="form-label">Action</label>
                    <select id="action" name="action" class="form-select">
                        <option value="">All actions</option>
                        @foreach ($actionTypes as $type)
                            <option value="{{ $type }}" @selected(request('action') === $type)>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
                @if ($user->isHq())
                    <div class="col-sm-6 col-lg-2">
                        <label for="store" class="form-label">Store</label>
                        <select id="store" name="store" class="form-select">
                            <option value="">All stores</option>
                            @foreach ($stores as $store)
                                <option value="{{ $store->id }}" @selected((string) request('store') === (string) $store->id)>{{ $store->store_code }} — {{ $store->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="col-6 col-sm-3 col-lg-auto">
                    <label for="date_from" class="form-label">From</label>
                    <input type="date" id="date_from" name="date_from" value="{{ request('date_from') }}"
                           class="form-control @error('date_from') is-invalid @enderror">
                </div>
                <div class="col-6 col-sm-3 col-lg-auto">
                    <label for="date_to" class="form-label">To</label>
                    <input type="date" id="date_to" name="date_to" value="{{ request('date_to') }}"
                           class="form-control @error('date_to') is-invalid @enderror">
                </div>
                <div class="col-sm-6 col-lg-auto d-flex gap-2">
                    <button type="submit" class="btn btn-light flex-grow-1"><i class="bi bi-funnel"></i> Apply</button>
                    @if ($hasFilters)
                        <a href="{{ route('audit-logs.index') }}" class="btn btn-light btn-icon" title="Clear filters" aria-label="Clear filters"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
            </div>
        </form>

        @if ($logs->isEmpty())
            <div class="empty-state"><i class="bi bi-journal-text"></i>{{ $hasFilters ? 'No entries match your filters.' : 'Nothing recorded yet.' }}</div>
        @else
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>When</th>
                            <th>Action</th>
                            <th class="d-none d-md-table-cell">Asset</th>
                            @if ($user->isHq()) <th class="d-none d-lg-table-cell">Store</th> @endif
                            <th class="d-none d-sm-table-cell">By</th>
                            <th class="col-wide d-none d-xl-table-cell">Remarks</th>
                            <th class="col-actions"><span class="visually-hidden">Changes</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td class="text-nowrap">
                                    <div class="num">{{ $log->created_at->format('j M Y, H:i') }}</div>
                                    <div class="cell-sub">{{ $log->created_at->diffForHumans() }}</div>
                                </td>
                                <td><code class="action-code">{{ $log->action_type }}</code></td>
                                <td class="d-none d-md-table-cell">
                                    @if ($log->asset)
                                        <span class="asset-tag">{{ $log->asset->asset_tag }}</span>
                                    @else
                                        <span class="text-faint">—</span>
                                    @endif
                                </td>
                                @if ($user->isHq())
                                    <td class="d-none d-lg-table-cell">
                                        @if ($log->store) <span class="store-code">{{ $log->store->store_code }}</span> @else <span class="text-faint">—</span> @endif
                                    </td>
                                @endif
                                <td class="d-none d-sm-table-cell">
                                    <div class="fw-medium text-ink text-nowrap">{{ $log->user?->name ?? 'System' }}</div>
                                    @if ($log->user) <div class="cell-sub">{{ $log->user->email }}</div> @endif
                                </td>
                                <td class="d-none d-xl-table-cell">
                                    <div class="audit-remarks" title="{{ $log->remarks }}">{{ $log->remarks ?? '—' }}</div>
                                </td>
                                <td class="col-actions">
                                    @if (! empty($changes[$log->id]))
                                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#changesModal"
                                                data-log="{{ $log->id }}" data-title="{{ $log->action_type }}"
                                                data-meta="{{ $log->created_at->format('j M Y, H:i') }} · {{ $log->user?->name ?? 'System' }}">
                                            <i class="bi bi-arrow-left-right"></i> <span class="d-none d-md-inline">Changes</span>
                                        </button>
                                        {{-- Rendered here, copied into the modal on click --}}
                                        <template id="changes-{{ $log->id }}">
                                            @if ($log->remarks)
                                                <p class="small text-muted mb-3">{{ $log->remarks }}</p>
                                            @endif
                                            <div class="table-responsive diff-table">
                                                <table class="table table-compact mb-0">
                                                    <thead><tr><th>Field</th><th>Before</th><th>After</th></tr></thead>
                                                    <tbody>
                                                        @foreach ($changes[$log->id] as $change)
                                                            <tr>
                                                                <td class="fw-medium text-ink text-nowrap">{{ $change['field'] }}</td>
                                                                @foreach (['old' => 'diff-old', 'new' => 'diff-new'] as $side => $class)
                                                                    <td>
                                                                        @if ($change[$side] === '—')
                                                                            <span class="text-faint">—</span>
                                                                        @else
                                                                            <span class="{{ $class }}">{{ $change[$side] }}</span>
                                                                        @endif
                                                                    </td>
                                                                @endforeach
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </template>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="card-footer">{{ $logs->links() }}</div>
            @endif
        @endif
    </div>

    <div class="modal fade" id="changesModal" tabindex="-1" aria-labelledby="changesModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h2 class="modal-title"><code class="action-code" id="changesModalTitle"></code></h2>
                        <div class="x-small text-muted mt-1" data-changes-meta></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" data-changes-body></div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.getElementById('changesModal').addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            const body = event.target.querySelector('[data-changes-body]');
            body.replaceChildren(document.getElementById('changes-' + trigger.dataset.log).content.cloneNode(true));
            document.getElementById('changesModalTitle').textContent = trigger.dataset.title;
            event.target.querySelector('[data-changes-meta]').textContent = trigger.dataset.meta;
        });
    </script>
@endpush
