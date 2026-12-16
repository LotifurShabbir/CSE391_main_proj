@extends('layouts.app')

@php
    $user = auth()->user();

    // name => [required?, help text]
    $assetColumns = [
        'equipment_name' => [true, 'e.g. Dell Latitude 5440 Laptop'],
        'department_name' => [true, 'An active department (case doesn\'t matter)'],
        'store_code' => [$user->isHq(), $user->isHq() ? 'Store the asset belongs to' : 'Ignored — always '.$user->store->store_code],
        'serial_number' => [false, ''],
        'model_number' => [false, ''],
        'manufacturer' => [false, ''],
        'purchase_price' => [false, 'Number, e.g. 98500.00'],
        'purchase_date' => [false, 'YYYY-MM-DD, not in the future'],
        'payment_voucher_number' => [false, ''],
    ];

    $userColumns = [
        'name' => [true, ''],
        'email' => [true, 'Must be new, and only once in the file'],
        'employee_code' => [false, ''],
        'role_code' => [false, $user->isHq() ? 'hq_admin, store_manager or store_staff (default)' : 'store_staff only (default)'],
        'store_code' => [false, $user->isHq() ? 'Required for managers and staff; empty for hq_admin' : 'Empty or '.$user->store->store_code],
        'password' => [false, 'At least 8 characters; default password123'],
        'is_active' => [false, '1 or 0; default 1'],
    ];

    $sections = [
        'assets' => ['Assets', 'bi-box-seam', $assetColumns, 'Asset tags are generated for each store. Don\'t include an asset_tag column.'],
        'users' => ['Users', 'bi-people', $userColumns, $user->isHq() ? 'Passwords are stored hashed.' : 'You can add store staff to '.$user->store->store_code.' only. Passwords are stored hashed.'],
    ];
@endphp

@section('title', 'Import & export')

@section('content')
    <div class="page-header">
        <div>
            <div class="crumbs">
                <a href="{{ route('dashboard') }}">Overview</a><span class="sep">/</span>
                <span class="current">Import &amp; export</span>
            </div>
            <h1>Import &amp; export</h1>
            <div class="page-meta">
                @if ($user->isHq())
                    <span class="chip"><i class="bi bi-buildings"></i>All stores</span>
                @else
                    <span class="chip"><span class="mono">{{ $user->store->store_code }}</span>{{ $user->store->name }}</span>
                @endif
                <span class="chip chip-muted">.csv or .xlsx · up to {{ number_format(\App\Services\BulkImportService::MAX_ROWS) }} rows · 2 MB</span>
                <span class="chip chip-muted">All or nothing</span>
            </div>
        </div>
    </div>

    @if ($importErrors)
        @php $failed = $sections[$importType] ?? $sections['assets']; @endphp
        <div class="card import-errors mb-4" role="alert">
            <div class="card-header">
                <h2 class="card-title"><i class="bi bi-exclamation-octagon"></i> {{ $failed[0] }} import stopped. Nothing was saved.</h2>
                <span class="status status-bad num">{{ count($importErrors) }} {{ Str::plural('problem', count($importErrors)) }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-compact mb-0">
                    <thead>
                        <tr><th class="col-row">Row</th><th>What to fix</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($importErrors as $error)
                            <tr>
                                <td class="col-row num">{{ $error['row'] ?? 'File' }}</td>
                                <td>
                                    <ul class="import-error-list">
                                        @foreach ($error['messages'] as $message)
                                            <li>{{ $message }}</li>
                                        @endforeach
                                    </ul>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-footer x-small text-muted">Row numbers match your spreadsheet: the header is row 1. Fix the rows and upload the whole file again.</div>
        </div>
    @endif

    <div class="row g-4">
        @foreach ($sections as $type => [$label, $icon, $columns, $note])
            <div class="col-xl-6">
                <div class="card h-100">
                    <div class="card-header">
                        <h2 class="card-title"><i class="bi {{ $icon }}"></i> {{ $label }}</h2>
                        <a href="{{ route('imports.template', $type) }}" class="btn btn-light btn-sm">
                            <i class="bi bi-file-earmark-arrow-down"></i> Template
                        </a>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('imports.'.$type) }}" enctype="multipart/form-data" class="import-form">
                            @csrf
                            <label for="file-{{ $type }}" class="form-label">File</label>
                            <div class="d-flex gap-2">
                                <input type="file" id="file-{{ $type }}" name="file" accept=".csv,.xlsx" required
                                       class="form-control @error('file', $type) is-invalid @enderror">
                                <button type="submit" class="btn btn-primary text-nowrap"><i class="bi bi-upload"></i> Import</button>
                            </div>
                            @error('file', $type)
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @else
                                <div class="form-text">{{ $note }}</div>
                            @enderror
                        </form>

                        <div class="import-columns">
                            <div class="micro-label">Columns</div>
                            <table class="table table-compact mb-0">
                                <tbody>
                                    @foreach ($columns as $column => [$required, $help])
                                        <tr>
                                            <td class="text-nowrap"><code>{{ $column }}</code></td>
                                            <td class="text-nowrap">
                                                @if ($required)
                                                    <span class="status status-warn">Required</span>
                                                @else
                                                    <span class="text-faint x-small">Optional</span>
                                                @endif
                                            </td>
                                            <td class="x-small text-muted">{{ $help }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if ($type === 'assets')
                            <div class="import-reference">
                                <div><span class="x-small text-muted">Store codes</span>
                                    @foreach ($stores as $store) <span class="store-code">{{ $store->store_code }}</span> @endforeach
                                </div>
                                <div><span class="x-small text-muted">Departments</span>
                                    @foreach ($departments as $department) <span class="chip chip-muted">{{ $department }}</span> @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card mt-4">
        <div class="card-header">
            <h2 class="card-title"><i class="bi bi-download"></i> Exports</h2>
            <span class="x-small text-muted">CSV · opens in Excel · uses the filters on each page</span>
        </div>
        <div class="card-body d-flex flex-wrap gap-2">
            <a href="{{ route('assets.export') }}" class="btn btn-light"><i class="bi bi-box-seam"></i> Assets</a>
            <a href="{{ route('loans.export') }}" class="btn btn-light"><i class="bi bi-arrow-left-right"></i> Loans</a>
            <a href="{{ route('transfers.export') }}" class="btn btn-light"><i class="bi bi-truck"></i> Transfers</a>
            <a href="{{ route('audit-logs.export') }}" class="btn btn-light"><i class="bi bi-journal-text"></i> Audit log</a>
        </div>
    </div>
@endsection
