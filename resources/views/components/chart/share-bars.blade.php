@props(['rows', 'series', 'label', 'valueLabel' => null, 'category' => ''])

{{--
    One 100% bar per row, split into ordered groups: how each row's members spread over them.
    `series` is [key => ['label' => name, 'color' => CSS colour]] in a fixed order; `rows` is a
    list of ['label' => name, 'values' => [key => count], 'value' => figure shown at the right
    end or null, 'emphasis' => bool for a summary row]. Segments are split by a 2px gap, hovering a
    row lists its counts and shares, and the same figures are in the table below.
--}}
<figure {{ $attributes->class('chart') }} x-data="{ i: null, view: 'chart' }">
    <x-chart.view-switch :label="$label" />

    <div x-show="view === 'chart'">
        <ul class="mb-4 flex flex-wrap gap-x-4 gap-y-1 text-xs text-ink-muted">
            @foreach ($series as $item)
                <li class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm" style="background: {{ $item['color'] }}"></span>{{ $item['label'] }}</li>
            @endforeach
        </ul>

        <div class="space-y-1.5">
            @if ($valueLabel)
                <p class="flex justify-end text-[11px] text-ink-subtle">{{ $valueLabel }}</p>
            @endif
            @foreach ($rows as $i => $row)
                @php $total = array_sum($row['values']); @endphp
                <div @class(['relative flex items-center gap-3 rounded-md px-1 py-1', 'mt-3 bg-ground' => $row['emphasis'] ?? false])
                    x-on:mouseenter="i = {{ $i }}" x-on:mouseleave="i = null">
                    <span @class(['w-16 shrink-0 truncate text-sm', 'font-semibold' => $row['emphasis'] ?? false, 'text-ink-muted' => ! ($row['emphasis'] ?? false)])>{{ $row['label'] }}</span>
                    <div class="flex h-4 flex-1 gap-[2px] overflow-hidden rounded-[4px] bg-ground" :class="i === {{ $i }} && 'ring-2 ring-line-strong'">
                        @foreach ($series as $key => $item)
                            @if (($row['values'][$key] ?? 0) > 0)
                                <div class="h-full" style="flex: {{ $row['values'][$key] }} 1 0; background: {{ $item['color'] }}"></div>
                            @endif
                        @endforeach
                    </div>
                    <span class="w-10 shrink-0 text-right text-sm font-semibold tabular-nums">{{ $row['value'] ?? '—' }}</span>

                    <template x-if="i === {{ $i }}">
                        <div class="chart-tip top-full right-12 mt-1">
                            <p class="font-semibold">{{ $row['label'] }}</p>
                            @foreach ($series as $key => $item)
                                <p class="flex items-center gap-1.5 whitespace-nowrap">
                                    <span class="size-2 rounded-sm" style="background: {{ $item['color'] }}"></span>
                                    {{ $item['label'] }}: {{ $row['values'][$key] ?? 0 }} ({{ $total ? round(($row['values'][$key] ?? 0) / $total * 100) : 0 }}%)
                                </p>
                            @endforeach
                        </div>
                    </template>
                </div>
            @endforeach
        </div>
    </div>

    <div x-show="view === 'table'" x-cloak class="chart-data">
        <div>
            <table>
                <caption class="sr-only">{{ $label }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ $category }}</th>
                        @foreach ($series as $item)<th scope="col" class="text-right">{{ $item['label'] }}</th>@endforeach
                        @if ($valueLabel)<th scope="col" class="text-right">{{ $valueLabel }}</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <th scope="row" @class(['font-normal' => ! ($row['emphasis'] ?? false)])>{{ $row['label'] }}</th>
                            @foreach ($series as $key => $item)<td class="text-right tabular-nums">{{ $row['values'][$key] ?? 0 }}</td>@endforeach
                            @if ($valueLabel)<td class="text-right tabular-nums">{{ $row['value'] ?? '—' }}</td>@endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</figure>
