{{--
    Shows one-time flash messages set in controllers, e.g.
    return redirect()->route('assets.index')->with('success', 'Asset created.');
--}}
@php
    $types = [
        'success' => ['success', 'check-circle-fill'],
        'error'   => ['danger', 'exclamation-octagon-fill'],
        'warning' => ['warning', 'exclamation-triangle-fill'],
        'info'    => ['info', 'info-circle-fill'],
    ];
@endphp

@foreach ($types as $key => [$color, $icon])
    @if (session($key))
        <div class="alert alert-{{ $color }} alert-dismissible fade show" role="alert">
            <i class="bi bi-{{ $icon }}"></i>
            <div class="flex-grow-1">{{ session($key) }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
@endforeach
