@props(['columns', 'series', 'label', 'height' => 'h-56'])

{{--
    Vertical bars, stacked when there is more than one series. `series` is
    [key => ['label' => name, 'color' => CSS colour]] in a fixed order; `columns` is a list of
    ['label' => axis label, 'values' => [key => number]]. Segments are separated by a 2px gap,
    the legend sits above, and hovering a column lists its figures.
--}}
@php
    $totals = array_map(fn ($c) => array_sum($c['values']), $columns);
    $top = max(1, ...$totals);
    $step = $top <= 4 ? 1 : (int) ceil($top / 4);
    $max = $step * (int) ceil($top / $step);
    $ticks = range(0, $max, $step);
    $stacked = count($series) > 1;
@endphp

<figure {{ $attributes->class('chart') }} x-data="{ i: null }">
    @if ($stacked)
        <ul class="mb-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-ink-muted">
            @foreach ($series as $key => $item)
                <li class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm" style="background: {{ $item['color'] }}"></span>{{ $item['label'] }}</li>
            @endforeach
        </ul>
    @endif

    <div class="flex gap-2">
        <div class="relative w-7 shrink-0 text-right text-[11px] text-ink-subtle tabular-nums" aria-hidden="true">
            @foreach ($ticks as $tick)
                <span class="absolute right-0 -translate-y-1/2" style="top: {{ 100 - $tick / $max * 100 }}%">{{ $tick }}</span>
            @endforeach
        </div>
        <div class="relative flex-1 {{ $height }}">
            @foreach ($ticks as $tick)
                <div class="absolute inset-x-0 border-t {{ $tick === 0 ? 'border-line-strong' : 'border-dashed border-line' }}" style="top: {{ 100 - $tick / $max * 100 }}%"></div>
            @endforeach

            <div class="absolute inset-0 flex items-end gap-[6%] px-[2%]">
                @foreach ($columns as $i => $column)
                    <div class="relative flex h-full flex-1 flex-col justify-end" x-on:mouseenter="i = {{ $i }}" x-on:mouseleave="i = null">
                        <div class="flex flex-col-reverse gap-[2px]" style="height: {{ $totals[$i] / $max * 100 }}%">
                            @foreach ($series as $key => $item)
                                @if (($column['values'][$key] ?? 0) > 0)
                                    <div @class(['w-full', 'rounded-t-[4px]' => $loop->last || ! $stacked]) style="flex: {{ $column['values'][$key] }} 1 0; background: {{ $item['color'] }}"></div>
                                @endif
                            @endforeach
                        </div>
                        <template x-if="i === {{ $i }}">
                            <div @class(['chart-tip bottom-full mb-1', 'right-0' => $i >= count($columns) / 2, 'left-0' => $i < count($columns) / 2])>
                                <p class="font-semibold">{{ $column['label'] }}</p>
                                @foreach ($series as $key => $item)
                                    <p class="flex items-center gap-1.5 whitespace-nowrap"><span class="size-2 rounded-sm" style="background: {{ $item['color'] }}"></span>{{ $item['label'] }}: {{ $column['values'][$key] ?? 0 }}</p>
                                @endforeach
                            </div>
                        </template>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="mt-2 ml-9 flex gap-[6%] px-[2%] text-center text-[11px] text-ink-subtle" aria-hidden="true">
        @foreach ($columns as $column)
            <span class="flex-1 truncate">{{ $column['label'] }}</span>
        @endforeach
    </div>

    <details class="chart-table">
        <summary>{{ __('dashboard.chart_table') }}</summary>
        <div class="overflow-x-auto">
            <table class="data-table mt-2">
                <caption class="sr-only">{{ $label }}</caption>
                <thead><tr><th scope="col"></th>@foreach ($series as $item)<th scope="col" class="text-right">{{ $item['label'] }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($columns as $column)
                        <tr>
                            <th scope="row" class="font-normal">{{ $column['label'] }}</th>
                            @foreach ($series as $key => $item)<td class="text-right tabular-nums">{{ $column['values'][$key] ?? 0 }}</td>@endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
</figure>
