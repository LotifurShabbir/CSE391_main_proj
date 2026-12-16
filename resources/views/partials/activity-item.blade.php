{{-- One audit_logs entry. Usage: @include('partials.activity-item', ['log' => $log]) --}}
@php
    [$icon, $tone, $label] = match ($log->action_type) {
        'asset.created' => ['plus-lg', 'ok', 'Asset created'],
        'asset.updated' => ['pencil', 'brand', 'Asset updated'],
        'asset.deleted' => ['trash3', 'bad', 'Asset deleted'],
        'asset.decommissioned' => ['archive', 'bad', 'Asset decommissioned'],
        'asset.imported' => ['file-earmark-arrow-up', 'ok', 'Asset imported'],
        'loan.created', 'asset.loaned' => ['person-check', 'warn', 'Asset loaned'],
        'loan.returned', 'asset.returned' => ['arrow-return-left', 'ok', 'Asset returned'],
        'transfer.initiated' => ['send', 'warn', 'Transfer requested'],
        'transfer.accepted' => ['arrow-left-right', 'ok', 'Transfer accepted'],
        'transfer.rejected' => ['x-circle', 'bad', 'Transfer rejected'],
        'user.registered' => ['person-add', 'warn', 'Account registered'],
        'user.created' => ['person-plus', 'ok', 'User created'],
        'user.imported' => ['file-earmark-arrow-up', 'ok', 'User imported'],
        'user.updated' => ['person-gear', 'brand', 'User updated'],
        'user.activated' => ['person-check', 'ok', 'Account activated'],
        'user.deactivated' => ['person-dash', 'bad', 'Account deactivated'],
        'store.created' => ['shop', 'ok', 'Store created'],
        'store.updated' => ['shop', 'brand', 'Store updated'],
        'store.activated' => ['shop', 'ok', 'Store activated'],
        'store.deactivated' => ['shop', 'bad', 'Store deactivated'],
        'store.deleted' => ['shop', 'bad', 'Store deleted'],
        'department.created' => ['diagram-3', 'ok', 'Department added'],
        'department.updated' => ['diagram-3', 'brand', 'Department renamed'],
        'department.activated' => ['diagram-3', 'ok', 'Department activated'],
        'department.deactivated' => ['diagram-3', 'bad', 'Department deactivated'],
        default => ['dot', '', Str::headline($log->action_type)],
    };
@endphp

@php
    $actor = $log->user?->name ?? 'System';
    $actorInitials = collect(explode(' ', $actor))->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->join('');
@endphp

<div class="activity-item">
    <span class="avatar avatar-xs" aria-hidden="true">{{ strtoupper($actorInitials) }}</span>
    <div class="activity-body">
        <div class="activity-line">
            <span class="actor">{{ $actor }}</span>
            <span class="action {{ $tone ? 'tone-'.$tone : '' }}"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i>{{ Str::lower($label) }}</span>
            @if ($log->asset)
                <a href="{{ route('assets.show', $log->asset) }}" class="tag-link">{{ $log->asset->asset_tag }}</a>
            @endif
        </div>
        @if ($log->remarks)
            <div class="activity-text" title="{{ $log->remarks }}">{{ $log->remarks }}</div>
        @endif
        <time class="activity-time num" datetime="{{ $log->created_at->toIso8601String() }}" title="{{ $log->created_at->diffForHumans() }}">{{ $log->created_at->format('j M Y · H:i') }}</time>
    </div>
</div>
