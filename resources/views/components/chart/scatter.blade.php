@props(['points', 'label', 'xLabel', 'yLabel', 'xMax', 'yMax' => 100, 'ySuffix' => '%', 'height' => 'h-64'])

{{--
    One dot per item on two scales, with a dashed least-squares trend line. `points` is a list of
    ['x' => number, 'y' => number]; dots on the same spot are drawn once, larger, and the tooltip
    says how many share it. Hovering a dot gives its figures; the table gives, for each x, how many
    items and their mean y.
--}}
@php
    $groups = collect($points)->groupBy(fn ($p) => $p['x'].':'.$p['y'])
        ->map(fn ($same) => ['x' => $same[0]['x'], 'y' => $same[0]['y'], 'count' => $same->count()])
        ->sortBy('x')->values();
    $px = fn ($x) => min(100, $x / max(1, $xMax) * 100);
    $py = fn ($y) => 100 - min(100, $y / max(1, $yMax) * 100);
    $xTicks = range(0, $xMax, max(1, (int) ceil($xMax / 6)));
    $yTicks = range(0, $yMax, (int) ($yMax / 4));

    // Least squares over every point, drawn across the range of x that has data.
    $n = count($points);
    $trend = null;
    if ($n >= 3) {
        $mx = array_sum(array_column($points, 'x')) / $n;
        $my = array_sum(array_column($points, 'y')) / $n;
        $sxx = array_sum(array_map(fn ($p) => ($p['x'] - $mx) ** 2, $points));
        if ($sxx > 0) {
            $slope = array_sum(array_map(fn ($p) => ($p['x'] - $mx) * ($p['y'] - $my), $points)) / $sxx;
            $from = min(array_column($points, 'x'));
            $to = max(array_column($points, 'x'));
            $trend = [[$from, $my + $slope * ($from - $mx)], [$to, $my + $slope * ($to - $mx)]];
        }
    }
@endphp

<figure {{ $attributes->class('chart') }} x-data="{ tip: null, view: 'chart' }">
    <x-chart.view-switch :label="$label" />

    <div x-show="view === 'chart'">
        <div class="flex gap-2">
            <div class="relative w-8 shrink-0 text-right text-[11px] text-ink-subtle tabular-nums" aria-hidden="true">
                @foreach ($yTicks as $tick)
                    <span class="absolute right-0 -translate-y-1/2" style="top: {{ $py($tick) }}%">{{ $tick }}{{ $ySuffix }}</span>
                @endforeach
            </div>
            <div class="relative flex-1 {{ $height }}" x-on:mouseleave="tip = null">
                @foreach ($yTicks as $tick)
                    <div class="absolute inset-x-0 border-t {{ $tick === 0 ? 'border-line-strong' : 'border-dashed border-line' }}" style="top: {{ $py($tick) }}%"></div>
                @endforeach

                @if ($trend)
                    <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="pointer-events-none absolute inset-0 size-full overflow-visible" aria-hidden="true">
                        <line x1="{{ $px($trend[0][0]) }}" y1="{{ $py($trend[0][1]) }}" x2="{{ $px($trend[1][0]) }}" y2="{{ $py($trend[1][1]) }}"
                            stroke="var(--color-ink)" stroke-opacity=".55" stroke-width="2" stroke-dasharray="6 4" vector-effect="non-scaling-stroke" />
                    </svg>
                @endif

                {{-- Many dots, one tooltip: each dot carries its text, the plot shows the one under the pointer.
                     The transparent border makes the hit target larger than the dot. --}}
                <div class="absolute inset-0" x-on:mouseover="const d = $event.target.dataset; if (d.tip) tip = { text: d.tip, left: $event.target.style.left, top: $event.target.style.top, flip: parseFloat($event.target.style.left) > 60 }">
                    @foreach ($groups as $dot)
                        @php $size = min(16, 7 + ($dot['count'] - 1) * 2); @endphp
                        <span class="chart-dot" style="left:{{ round($px($dot['x']), 2) }}%;top:{{ round($py($dot['y']), 2) }}%;--size:{{ $size + 8 }}px"
                            data-tip="{{ $xLabel }}: {{ $dot['x'] }} · {{ $yLabel }}: {{ $dot['y'] }}{{ $ySuffix }}{{ $dot['count'] > 1 ? ' · '.trans_choice('dashboard.students_count', $dot['count'], ['count' => $dot['count']]) : '' }}"></span>
                    @endforeach
                </div>
                <template x-if="tip">
                    <div class="pointer-events-none absolute" x-bind:style="{ left: tip.left, top: tip.top }">
                        <div class="chart-tip bottom-0 mb-2 whitespace-nowrap" x-bind:class="tip.flip ? 'right-0' : 'left-0'" x-text="tip.text"></div>
                    </div>
                </template>
            </div>
        </div>

        <div class="relative mt-2 ml-10 h-4 text-[11px] text-ink-subtle tabular-nums" aria-hidden="true">
            @foreach ($xTicks as $tick)
                <span class="absolute -translate-x-1/2" style="left: {{ $px($tick) }}%">{{ $tick }}</span>
            @endforeach
        </div>
        <p class="mt-1 ml-10 text-center text-xs text-ink-muted">{{ $xLabel }}</p>
    </div>

    <div x-show="view === 'table'" x-cloak class="chart-data">
        <div>
            <table>
                <caption class="sr-only">{{ $label }}</caption>
                <thead><tr><th scope="col" class="text-right">{{ $xLabel }}</th><th scope="col" class="text-right">{{ __('dashboard.students') }}</th><th scope="col" class="text-right">{{ $yLabel }} ({{ __('dashboard.mean') }})</th></tr></thead>
                <tbody>
                    @foreach (collect($points)->groupBy('x')->sortKeys() as $x => $same)
                        <tr><td class="text-right tabular-nums">{{ $x }}</td><td class="text-right tabular-nums">{{ $same->count() }}</td><td class="text-right tabular-nums">{{ round($same->avg('y')) }}{{ $ySuffix }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</figure>
