{{--
    One audit_logs entry in two lines.
    Line 1: actor, a one-word verb, the asset tag. Line 2: who or what it concerns, and when.
    Usage: @include('partials.activity-item', ['log' => $log])
--}}
@php
    $remarks = (string) $log->remarks;
    $equipment = $log->asset?->equipment_name ?? Str::between($remarks, '(', ')');

    [$verb, $detail] = match ($log->action_type) {
        'loan.created', 'asset.loaned' => ['loaned', 'To '.Str::after($remarks, ' to ')],
        'loan.returned', 'asset.returned' => ['returned', 'From '.Str::before($remarks, ' returned ')],
        'asset.created' => ['added', $equipment],
        'asset.imported' => ['imported', $equipment],
        'asset.updated' => ['updated', $equipment],
        'asset.deleted' => ['deleted', $equipment],
        'asset.decommissioned' => ['retired', $equipment],
        'transfer.initiated' => ['sent', 'To '.Str::before(Str::afterLast($remarks, ' to '), ' requested')],
        'transfer.accepted' => ['accepted', str_replace(' → ', ' to ', Str::after($remarks, ' moved '))],
        'transfer.rejected' => ['rejected', 'To '.Str::before(Str::afterLast($remarks, ' to '), ' rejected')],
        'user.registered' => ['registered', Str::before($remarks, ' registered')],
        'user.created' => ['added', Str::before(Str::after($remarks, 'user '), ' (')],
        'user.imported' => ['imported', Str::before(Str::after($remarks, 'user '), ' (')],
        'user.updated' => ['updated', Str::before(Str::after($remarks, 'user '), ' (')],
        'user.activated' => ['activated', Str::after($remarks, 'user ')],
        'user.deactivated' => ['deactivated', Str::after($remarks, 'user ')],
        'store.created' => ['added', Str::after($remarks, 'store ')],
        'store.updated' => ['updated', Str::after($remarks, 'store ')],
        'store.activated' => ['activated', Str::after($remarks, 'store ')],
        'store.deactivated' => ['deactivated', Str::after($remarks, 'store ')],
        'store.deleted' => ['deleted', Str::after($remarks, 'store ')],
        'department.created' => ['added', Str::after($remarks, 'department ')],
        'department.updated' => ['renamed', Str::after($remarks, 'renamed department to ')],
        'department.activated' => ['activated', Str::after($remarks, 'department ')],
        'department.deactivated' => ['deactivated', Str::after($remarks, 'department ')],
        default => [Str::lower(Str::headline(Str::afterLast($log->action_type, '.'))), Str::words(Str::before($remarks, ':'), 6, '…')],
    };

    $actor = $log->user?->name ?? 'System';
    $actorInitials = collect(explode(' ', $actor))->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->join('');
    $actorTint = 'tint-'.(crc32($actor) % 5 + 1);
@endphp

<div class="activity-item">
    <span class="avatar avatar-xs {{ $actorTint }}" aria-hidden="true">{{ strtoupper($actorInitials) }}</span>
    <div class="activity-body">
        <div class="activity-line">
            <span class="actor">{{ $actor }}</span>
            <span class="action">{{ $verb }}</span>
            @if ($log->asset)
                @include('partials.asset-tag', ['tag' => $log->asset->asset_tag, 'href' => route('assets.show', $log->asset)])
            @endif
        </div>
        <div class="activity-sub">
            <span class="activity-text" @if ($remarks) title="{{ $remarks }}" @endif>{{ trim($detail) }}</span>
            <time class="activity-time" datetime="{{ $log->created_at->toIso8601String() }}" title="{{ $log->created_at->format('j M Y, H:i') }}">{{ $log->created_at->format('j M, H:i') }}</time>
        </div>
    </div>
</div>
