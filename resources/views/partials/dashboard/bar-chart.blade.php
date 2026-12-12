@php
    $points = collect($series ?? []);
    $max = max(1, (int) $points->max('value'));
    $dense = $points->count() > 12;
    $barColor = $color ?? '#c0396e';
@endphp

<div class="dash-bars {{ $dense ? 'dash-bars--dense' : '' }}">
    @foreach($points as $point)
        @php
            $value = (int) ($point['value'] ?? 0);
            $height = $value > 0 ? max(4, (int) round($value / $max * 100)) : 2;
        @endphp

        <div class="dash-bar-col" title="{{ $point['label'] ?? '' }}: {{ number_format($value) }} تومان">
            <div class="dash-bar-value">{{ $value > 0 ? number_format($value) : '' }}</div>
            <div class="dash-bar-track">
                <div class="dash-bar" style="height: {{ $height }}%; background: {{ $barColor }};"></div>
            </div>
            <span class="dash-bar-label">{{ $point['label'] ?? '' }}</span>
        </div>
    @endforeach
</div>
