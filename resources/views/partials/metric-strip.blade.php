{{--
    A row of figures in one panel, divided by hairlines.
    Usage: @include('partials.metric-strip', ['metrics' => [[label, value, tone, foot], ...], 'breakdown' => [...] ])
      tone:      'ok' | 'warn' | 'bad' | null  (shown as a small dot before the label)
      breakdown: optional [[label, count, tone], ...] drawn as a stacked bar under the figures
--}}
@php
    $breakdown = $breakdown ?? [];
    $breakdownTotal = max(array_sum(array_column($breakdown, 1)), 1);
@endphp

<section class="metric-panel {{ $class ?? 'mb-4' }}">
    <div class="metric-strip">
        @foreach ($metrics as [$label, $value, $tone, $foot])
            <div class="metric">
                <div class="metric-label">
                    @if ($tone) <span class="dot tone-{{ $tone }}"></span> @endif
                    {{ $label }}
                </div>
                <div class="metric-value">{{ is_numeric($value) ? number_format($value) : $value }}</div>
                @if ($foot) <div class="metric-foot">{{ $foot }}</div> @endif
            </div>
        @endforeach
    </div>

    @if ($breakdown)
        <div class="composition">
            <div class="composition-bar" role="img"
                 aria-label="{{ collect($breakdown)->map(fn ($part) => $part[0].': '.$part[1])->join(', ') }}">
                @foreach ($breakdown as [$label, $count, $tone])
                    @if ($count > 0)
                        <span class="seg-{{ $tone }}" style="width: {{ round($count / $breakdownTotal * 100, 2) }}%"></span>
                    @endif
                @endforeach
            </div>
            <div class="composition-legend">
                @foreach ($breakdown as [$label, $count, $tone])
                    <span class="status status-{{ $tone }}"><span><strong>{{ number_format($count) }}</strong> {{ Str::lower($label) }} · {{ round($count / $breakdownTotal * 100) }}%</span></span>
                @endforeach
            </div>
        </div>
    @endif
</section>
