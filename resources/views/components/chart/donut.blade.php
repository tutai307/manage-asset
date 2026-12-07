@props(['segments', 'label', 'category' => '', 'valueLabel' => '', 'center' => null, 'caption' => null])

{{--
    A part-of-whole ring for a handful of ordered groups. `segments` is
    [key => ['label' => name, 'value' => number, 'color' => CSS colour]] in a fixed order; empty
    groups keep their place in the legend. Segments are split by a small surface gap, the legend
    carries each count and share, hovering a segment or a legend row highlights it, and the same
    figures are in the table below.
--}}
@php
    $total = max(1, array_sum(array_column($segments, 'value')));
    $gap = count(array_filter($segments, fn ($s) => $s['value'] > 0)) > 1 ? 0.8 : 0;
    $offset = 0;
    $arcs = [];
    foreach ($segments as $key => $segment) {
        $share = $segment['value'] / $total * 100;
        $arcs[$key] = ['start' => $offset, 'length' => max(0, $share - $gap), 'share' => (int) round($share)];
        $offset += $share;
    }
@endphp

<figure {{ $attributes->class('chart') }} x-data="{ k: null, view: 'chart' }">
    <x-chart.view-switch :label="$label" />

    <div x-show="view === 'chart'">
        <div class="flex flex-wrap items-center justify-center gap-x-8 gap-y-4">
            <div class="relative size-44 shrink-0">
                <svg viewBox="0 0 42 42" class="size-full -rotate-90" role="img" aria-label="{{ $label }}">
                    <circle cx="21" cy="21" r="15.9155" fill="none" stroke="var(--color-ground)" stroke-width="6" />
                    @foreach ($segments as $key => $segment)
                        @if ($arcs[$key]['length'] > 0)
                            <circle cx="21" cy="21" r="15.9155" fill="none" stroke="{{ $segment['color'] }}"
                                stroke-dasharray="{{ round($arcs[$key]['length'], 3) }} {{ round(100 - $arcs[$key]['length'], 3) }}"
                                stroke-dashoffset="{{ round(-$arcs[$key]['start'], 3) }}"
                                class="transition-[stroke-width,opacity] duration-150"
                                :stroke-width="k === '{{ $key }}' ? 7.5 : 6"
                                :opacity="k === null || k === '{{ $key }}' ? 1 : 0.35"
                                x-on:mouseenter="k = '{{ $key }}'" x-on:mouseleave="k = null" />
                        @endif
                    @endforeach
                </svg>
                <div class="pointer-events-none absolute inset-0 grid place-content-center text-center">
                    @foreach ($segments as $key => $segment)
                        <template x-if="k === '{{ $key }}'">
                            <div>
                                <p class="text-2xl font-bold tabular-nums">{{ $arcs[$key]['share'] }}%</p>
                                <p class="max-w-24 text-xs text-ink-muted">{{ $segment['label'] }}</p>
                            </div>
                        </template>
                    @endforeach
                    <template x-if="k === null">
                        <div>
                            <p class="text-2xl font-bold tabular-nums">{{ $center }}</p>
                            <p class="max-w-24 text-xs text-ink-muted">{{ $caption }}</p>
                        </div>
                    </template>
                </div>
            </div>

            <ul class="min-w-44 space-y-1.5 text-sm">
                @foreach ($segments as $key => $segment)
                    <li class="flex items-center gap-2 rounded-md px-1.5 py-0.5" :class="k === '{{ $key }}' && 'bg-ground'"
                        x-on:mouseenter="k = '{{ $key }}'" x-on:mouseleave="k = null">
                        <span class="size-2.5 shrink-0 rounded-sm" style="background: {{ $segment['color'] }}"></span>
                        <span class="flex-1 text-ink-muted">{{ $segment['label'] }}</span>
                        <span class="font-semibold tabular-nums">{{ $segment['value'] }}</span>
                        <span class="w-9 text-right text-xs text-ink-subtle tabular-nums">{{ $arcs[$key]['share'] }}%</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    <div x-show="view === 'table'" x-cloak class="chart-data">
        <table>
            <caption class="sr-only">{{ $label }}</caption>
            <thead><tr><th scope="col">{{ $category }}</th><th scope="col" class="text-right">{{ $valueLabel }}</th><th scope="col" class="text-right">{{ __('dashboard.table_share') }}</th></tr></thead>
            <tbody>
                @foreach ($segments as $key => $segment)
                    <tr>
                        <th scope="row" class="font-normal">{{ $segment['label'] }}</th>
                        <td class="text-right tabular-nums">{{ $segment['value'] }}</td>
                        <td class="text-right tabular-nums">{{ $arcs[$key]['share'] }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</figure>
