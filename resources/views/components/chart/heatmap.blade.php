@props(['rows', 'columns', 'label', 'unit' => '', 'category' => ''])

{{--
    A grid of cells shaded on one hue, light to dark by count. `columns` is a list of column
    labels; `rows` is a list of ['label' => row label, 'values' => [count per column, in order]].
    Hovering a cell names it and gives its count; the same figures are in the table below.
--}}
@php
    $max = max(1, ...array_merge(...array_map(fn ($row) => array_values($row['values']), $rows)));
    $shade = fn ($value) => $value <= 0
        ? 'var(--color-ground)'
        : 'color-mix(in oklch, var(--chart-1) '.(int) round(12 + $value / $max * 88).'%, var(--color-surface))';
@endphp

<figure {{ $attributes->class('chart') }} x-data="{ tip: null, view: 'chart' }">
    <x-chart.view-switch :label="$label" />

    <div x-show="view === 'chart'">
        <div class="grid gap-[3px]" style="grid-template-columns: 2.5rem repeat({{ count($columns) }}, minmax(0, 1fr))" x-on:mouseleave="tip = null">
            <span></span>
            @foreach ($columns as $column)
                <span class="pb-1 text-center text-[11px] text-ink-subtle tabular-nums" aria-hidden="true">{{ $column }}</span>
            @endforeach

            @foreach ($rows as $r => $row)
                <span class="self-center text-xs text-ink-muted" aria-hidden="true">{{ $row['label'] }}</span>
                @foreach (array_values($row['values']) as $c => $value)
                    <div class="relative h-7 rounded-[4px]" style="background: {{ $shade($value) }}"
                        x-on:mouseenter="tip = {{ $r * 100 + $c }}">
                        <template x-if="tip === {{ $r * 100 + $c }}">
                            <div @class(['chart-tip bottom-full mb-1 whitespace-nowrap', 'right-0' => $c >= count($columns) / 2, 'left-0' => $c < count($columns) / 2])>
                                <span class="font-semibold">{{ $row['label'] }} · {{ $columns[$c] }}</span>: {{ $value }} {{ $unit }}
                            </div>
                        </template>
                    </div>
                @endforeach
            @endforeach
        </div>

        {{-- The scale: what light and dark mean. --}}
        <div class="mt-3 flex items-center justify-end gap-2 text-[11px] text-ink-subtle" aria-hidden="true">
            <span>{{ __('dashboard.scale_less') }}</span>
            @foreach ([0, 0.25, 0.5, 0.75, 1] as $step)
                <span class="size-3 rounded-[3px]" style="background: {{ $shade($step * $max) }}"></span>
            @endforeach
            <span>{{ __('dashboard.scale_more') }}</span>
        </div>
    </div>

    <div x-show="view === 'table'" x-cloak class="chart-data">
        <div>
            <table>
                <caption class="sr-only">{{ $label }}</caption>
                <thead><tr><th scope="col">{{ $category }}</th>@foreach ($columns as $column)<th scope="col" class="text-right">{{ $column }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <th scope="row" class="font-normal">{{ $row['label'] }}</th>
                            @foreach ($row['values'] as $value)<td class="text-right tabular-nums">{{ $value }}</td>@endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</figure>
