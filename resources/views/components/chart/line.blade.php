@props(['points', 'label', 'category' => '', 'valueLabel' => null, 'height' => 'h-56', 'max' => null, 'every' => 7, 'suffix' => ''])

{{--
    One series over time, drawn as a line with a soft area under it. `points` is a list of
    ['label' => axis label, 'value' => number, 'tip' => tooltip text]. Hovering anywhere over the
    plot shows a crosshair, the point and its value; the same figures are in the table below.
--}}
@php
    $values = array_column($points, 'value');
    $top = max(1, $max ?? 0, ...$values);
    $step = $top <= 4 ? 1 : (int) ceil($top / 4);
    $max = $step * (int) ceil($top / $step);
    $count = count($points);
    $x = fn ($i) => $count > 1 ? $i / ($count - 1) * 100 : 50;
    $y = fn ($v) => 100 - $v / $max * 100;
    $line = collect($points)->map(fn ($p, $i) => round($x($i), 3).','.round($y($p['value']), 3))->implode(' ');
    $ticks = range(0, $max, $step);
@endphp

<figure {{ $attributes->class('chart') }} x-data="{ i: null, view: 'chart' }">
    <x-chart.view-switch :label="$label" />

    <div x-show="view === 'chart'">
        <div class="flex gap-2">
            <div class="relative w-8 shrink-0 text-right text-[11px] text-ink-subtle tabular-nums" aria-hidden="true">
                @foreach ($ticks as $tick)
                    <span class="absolute right-0 -translate-y-1/2" style="top: {{ $y($tick) }}%">{{ $tick }}{{ $suffix }}</span>
                @endforeach
            </div>
            <div class="relative flex-1 {{ $height }}" x-on:mouseleave="i = null">
                @foreach ($ticks as $tick)
                    <div class="absolute inset-x-0 border-t border-line {{ $tick === 0 ? 'border-line-strong' : 'border-dashed' }}" style="top: {{ $y($tick) }}%"></div>
                @endforeach

                <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="absolute inset-0 size-full overflow-visible" aria-hidden="true">
                    <polygon points="0,100 {{ $line }} 100,100" fill="var(--chart-1)" opacity=".12" />
                    <polyline points="{{ $line }}" fill="none" stroke="var(--chart-1)" stroke-width="2" vector-effect="non-scaling-stroke" stroke-linejoin="round" stroke-linecap="round" />
                </svg>

                {{-- Hover columns, wider than the line, one per point. --}}
                <div class="absolute inset-0 flex">
                    @foreach ($points as $i => $point)
                        <div class="h-full flex-1" x-on:mouseenter="i = {{ $i }}"></div>
                    @endforeach
                </div>

                @foreach ($points as $i => $point)
                    <template x-if="i === {{ $i }}">
                        <div class="pointer-events-none absolute inset-y-0" style="left: {{ $x($i) }}%">
                            <div class="absolute inset-y-0 border-l border-ink/30"></div>
                            <div class="absolute size-2.5 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-surface bg-(--chart-1)" style="top: {{ $y($point['value']) }}%"></div>
                            <div @class(['chart-tip', '-translate-x-full -ml-2' => $x($i) > 70, 'ml-2' => $x($i) <= 70]) style="top: 0">{{ $point['tip'] }}</div>
                        </div>
                    </template>
                @endforeach
            </div>
        </div>

        {{-- A label every `every` points, counted back from the last, each under its own point. --}}
        <div class="relative mt-2 ml-10 h-4 text-[11px] text-ink-subtle tabular-nums" aria-hidden="true">
            @foreach ($points as $i => $point)
                @if ($i % $every === ($count - 1) % $every)
                    <span @class(['absolute', '-translate-x-full' => $i === $count - 1, '-translate-x-1/2' => $i > 0 && $i < $count - 1]) style="left: {{ $x($i) }}%">{{ $point['label'] }}</span>
                @endif
            @endforeach
        </div>
    </div>

    <div x-show="view === 'table'" x-cloak class="chart-data">
        <table>
            <caption class="sr-only">{{ $label }}</caption>
            <thead><tr><th scope="col">{{ $category }}</th><th scope="col" class="text-right">{{ $valueLabel ?? $label }}</th></tr></thead>
            <tbody>
                @foreach ($points as $point)
                    <tr><th scope="row" class="font-normal">{{ $point['label'] }}</th><td class="text-right tabular-nums">{{ $point['value'] }}{{ $suffix }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
</figure>
