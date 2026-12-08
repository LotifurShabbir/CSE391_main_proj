@extends('layouts.app')

@php
    $user = auth()->user();
    // [label, value] pairs for the detail grid; null values show as "Not recorded".
    $identification = [
        'Asset Tag Number' => $asset->asset_tag,
        'Equipment Name'   => $asset->equipment_name,
        'Manufacturer'     => $asset->manufacturer,
        'Model Number'     => $asset->model_number,
        'Serial Number'    => $asset->serial_number,
    ];
    $purchase = [
        'Purchase Price'         => $asset->purchase_price !== null ? 'BDT '.number_format((float) $asset->purchase_price, 2) : null,
        'Purchase Date'          => $asset->purchase_date?->format('j M Y'),
        'Payment Voucher Number' => $asset->payment_voucher_number,
    ];
    $assignment = [
        'Department In Charge' => $asset->department->name.($asset->department->is_active ? '' : ' (inactive)'),
        'Store'                => $asset->store->store_code.' — '.$asset->store->name,
    ];
@endphp

@section('title', $asset->asset_tag)
@section('page-title', 'Inventory')

@section('content')
    <div class="page-header">
        <div>
            <a href="{{ route('assets.index') }}" class="small text-muted text-decoration-none"><i class="bi bi-arrow-left"></i> Back to assets</a>
            <h1 class="mt-1">{{ $asset->equipment_name }}</h1>
            <div class="d-flex align-items-center gap-2">
                <span class="asset-tag lg">{{ $asset->asset_tag }}</span>
                @include('partials.status-badge', ['status' => $asset->status])
            </div>
        </div>
        <div class="d-flex gap-2">
            @can('update', $asset)
                <a href="{{ route('assets.edit', $asset) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i> Edit</a>
            @endcan
            @can('delete', $asset)
                <button type="button" class="btn btn-light text-danger" data-bs-toggle="modal" data-bs-target="#deleteModal"
                        data-action="{{ route('assets.destroy', $asset) }}" data-name="{{ $asset->asset_tag }}">
                    <i class="bi bi-trash3 me-1"></i> Delete
                </button>
            @endcan
        </div>
    </div>

    <div class="row g-4">
        {{-- Left column: details + history --}}
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header"><h3 class="card-title">Asset details</h3></div>
                <div class="card-body p-4">
                    @foreach (['Identification' => $identification, 'Purchase' => $purchase, 'Assignment' => $assignment] as $section => $fields)
                        <div class="section-label {{ $loop->first ? '' : 'mt-4 pt-3 border-top' }}">{{ $section }}</div>
                        <dl class="detail-grid">
                            @foreach ($fields as $label => $value)
                                <div>
                                    <dt>{{ $label }}</dt>
                                    <dd class="{{ blank($value) ? 'empty' : '' }}">{{ blank($value) ? 'Not recorded' : $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @endforeach
                </div>
            </div>

            @unless ($user->isStaff())
                <div class="card mb-4">
                    <div class="card-header"><h3 class="card-title">Loan history</h3></div>
                    @if ($asset->loans->isEmpty())
                        <div class="empty-state py-4"><i class="bi bi-clock-history d-block mb-2"></i>This asset has never been loaned.</div>
                    @else
                        <div class="table-responsive">
                            <table class="table">
                                <thead><tr><th>Staff</th><th>Loaned</th><th>Due</th><th>Returned</th><th>Status</th></tr></thead>
                                <tbody>
                                    @foreach ($asset->loans->sortByDesc('loaned_at') as $loan)
                                        <tr>
                                            <td class="fw-semibold">{{ $loan->staff->name }}</td>
                                            <td>{{ $loan->loaned_at->format('j M Y') }}</td>
                                            <td>{{ $loan->expected_return_date?->format('j M Y') ?? '—' }}</td>
                                            <td>{{ $loan->returned_at?->format('j M Y') ?? '—' }}</td>
                                            <td>@include('partials.status-badge', ['status' => $loan->status])</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                <div class="card">
                    <div class="card-header"><h3 class="card-title">Activity history</h3></div>
                    @forelse ($auditLogs as $log)
                        @include('partials.activity-item', ['log' => $log])
                    @empty
                        <div class="empty-state py-4"><i class="bi bi-journal-text d-block mb-2"></i>No recorded activity yet.</div>
                    @endforelse
                </div>
            @endunless
        </div>

        {{-- Right column: status, lifecycle actions, record info --}}
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header"><h3 class="card-title">Current status</h3></div>
                <div class="card-body p-4">
                    <div class="mb-3">@include('partials.status-badge', ['status' => $asset->status])</div>

                    @if ($asset->activeLoan)
                        <div class="d-flex align-items-center gap-3">
                            <span class="avatar">{{ strtoupper(mb_substr($asset->activeLoan->staff->name, 0, 1)) }}</span>
                            <div>
                                <div class="fw-semibold">{{ $asset->activeLoan->staff->name }}</div>
                                <div class="small text-muted">
                                    Since {{ $asset->activeLoan->loaned_at->format('j M Y') }}
                                    @if ($asset->activeLoan->expected_return_date) · due {{ $asset->activeLoan->expected_return_date->format('j M Y') }} @endif
                                </div>
                            </div>
                        </div>
                    @elseif ($asset->status === 'decommissioned')
                        <div class="small">
                            <div class="fw-semibold">Decommissioned {{ $asset->decommissioned_at?->format('j M Y') }}</div>
                            <div class="text-muted">{{ $asset->decommission_reason ?? 'No reason recorded.' }}</div>
                        </div>
                    @else
                        <p class="small text-muted mb-0">In {{ $asset->store->name }}, ready to be assigned.</p>
                    @endif
                </div>
            </div>

            @unless ($user->isStaff())
                {{-- Milestone 3 plugs the loan / transfer / decommission workflows in here. --}}
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title">Lifecycle actions</h3>
                        <span class="badge-soft badge-soft-secondary">Milestone 3</span>
                    </div>
                    <div class="card-body p-4 d-grid gap-2">
                        <button class="btn btn-light text-start" disabled><i class="bi bi-person-check me-2"></i>Loan to staff</button>
                        <button class="btn btn-light text-start" disabled><i class="bi bi-arrow-left-right me-2"></i>Transfer to another store</button>
                        <button class="btn btn-light text-start" disabled><i class="bi bi-archive me-2"></i>Decommission</button>
                    </div>
                </div>
            @endunless

            <div class="card">
                <div class="card-header"><h3 class="card-title">Record</h3></div>
                <div class="card-body p-4">
                    <dl class="detail-grid single">
                        <div><dt>Created by</dt><dd>{{ $asset->creator?->name ?? 'System' }}</dd></div>
                        <div><dt>Created</dt><dd>{{ $asset->created_at->format('j M Y, g:i A') }}</dd></div>
                        <div><dt>Last updated</dt><dd>{{ $asset->updated_at->format('j M Y, g:i A') }}</dd></div>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    @can('delete', $asset)
        @include('partials.delete-modal', ['message' => 'The asset will be removed from the inventory. Its audit history is kept.'])
    @endcan
@endsection
