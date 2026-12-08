{{-- One audit log entry. Usage: @include('partials.activity-item', ['log' => $log]) --}}
@php
    [$icon, $color, $label] = match ($log->action_type) {
        'asset.created'          => ['plus-lg', 'success', 'Asset created'],
        'asset.updated'          => ['pencil', 'primary', 'Asset updated'],
        'asset.deleted'          => ['trash', 'danger', 'Asset deleted'],
        'user.created'           => ['person-plus', 'success', 'User created'],
        'user.updated'           => ['person-gear', 'primary', 'User updated'],
        'user.activated'         => ['person-check', 'success', 'Account activated'],
        'user.deactivated'       => ['person-dash', 'warning', 'Account deactivated'],
        'store.created'          => ['shop', 'success', 'Store created'],
        'store.updated'          => ['shop', 'primary', 'Store updated'],
        'store.activated'        => ['shop', 'success', 'Store activated'],
        'store.deactivated'      => ['shop', 'warning', 'Store deactivated'],
        'store.deleted'          => ['shop', 'danger', 'Store deleted'],
        'department.created'     => ['diagram-3', 'success', 'Department added'],
        'department.updated'     => ['diagram-3', 'primary', 'Department renamed'],
        'department.activated'   => ['diagram-3', 'success', 'Department activated'],
        'department.deactivated' => ['diagram-3', 'warning', 'Department deactivated'],
        default                  => ['dot', 'secondary', Str::headline($log->action_type)],
    };
@endphp

<div class="activity-item">
    <span class="activity-icon {{ $color }}"><i class="bi bi-{{ $icon }}"></i></span>
    <div class="flex-grow-1 min-w-0">
        <div class="fw-semibold small">{{ $label }}</div>
        @if ($log->remarks)
            <div class="small text-truncate" title="{{ $log->remarks }}">{{ $log->remarks }}</div>
        @endif
        <div class="activity-meta">
            {{ $log->user?->name ?? 'System' }} · <span title="{{ $log->created_at }}">{{ $log->created_at->diffForHumans() }}</span>
        </div>
    </div>
</div>
