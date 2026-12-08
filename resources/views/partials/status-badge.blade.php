{{--
    One badge for every status in the system (assets, loans, transfers, accounts).
    Usage: @include('partials.status-badge', ['status' => $asset->status])
--}}
@php
    [$color, $icon, $label] = match ($status) {
        // assets
        'available'      => ['success', 'check-circle', 'Available'],
        'on_loan'        => ['warning', 'person-badge', 'On Loan'],
        'decommissioned' => ['secondary', 'archive', 'Decommissioned'],
        // loans
        'active'         => ['primary', 'hourglass-split', 'Active'],
        'returned'       => ['success', 'arrow-return-left', 'Returned'],
        // transfers
        'pending'        => ['warning', 'clock', 'Pending'],
        'accepted'       => ['success', 'check2-circle', 'Accepted'],
        'rejected'       => ['danger', 'x-circle', 'Rejected'],
        // user accounts
        'account_active'  => ['success', 'check-circle-fill', 'Active'],
        'account_pending' => ['warning', 'hourglass-split', 'Pending Approval'],
        // stores / departments
        'inactive'        => ['secondary', 'pause-circle', 'Inactive'],
        default          => ['secondary', 'dot', ucfirst(str_replace('_', ' ', (string) $status))],
    };
@endphp

<span class="badge-soft badge-soft-{{ $color }}">
    <i class="bi bi-{{ $icon }}"></i>{{ $label }}
</span>
