{{--
    One status badge for the whole system (assets, loans, transfers, accounts, stores).
    A dot + plain word. Emerald = good, amber = in progress / needs attention, rose = out of service, slate = inactive, cyan = informational.
    Usage: @include('partials.status-badge', ['status' => $asset->status])
--}}
@php
    [$tone, $label] = match ($status) {
        // assets
        'available' => ['ok', 'Available'],
        'on_loan' => ['warn', 'On loan'],
        'decommissioned' => ['bad', 'Retired'],
        // loans
        'active' => ['info', 'Active'],
        'returned' => ['ok', 'Returned'],
        // transfers
        'pending' => ['warn', 'Pending'],
        'accepted' => ['ok', 'Accepted'],
        'rejected' => ['bad', 'Rejected'],
        // user accounts
        'account_active' => ['ok', 'Active'],
        'account_pending' => ['warn', 'Pending approval'],
        // stores / departments
        'inactive' => ['muted', 'Inactive'],
        default => ['', ucfirst(str_replace('_', ' ', (string) $status))],
    };
@endphp

<span class="status {{ $tone ? 'status-'.$tone : '' }}">{{ $label }}</span>
