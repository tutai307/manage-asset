@props(['rows', 'max' => 100, 'suffix' => '', 'empty' => '—'])

{{--
    Horizontal bars on one scale, labelled directly: `rows` is a list of
    ['label' => name, 'value' => number or null, 'note' => small text, 'color' => optional CSS colour].
    A row without a value shows a dash instead of an empty bar.
--}}
<ul {{ $attributes->class('space-y-3') }}>
    @foreach ($rows as $row)
        <li>
            <div class="mb-1 flex items-baseline justify-between gap-3 text-sm">
                <span class="truncate font-medium">{{ $row['label'] }}</span>
                <span class="shrink-0 tabular-nums">
                    <span class="font-semibold">{{ $row['value'] === null ? $empty : $row['value'].$suffix }}</span>
                    @if (! empty($row['note']))
                        <span class="ml-1 text-xs text-ink-subtle">{{ $row['note'] }}</span>
                    @endif
                </span>
            </div>
            <div class="h-2 rounded-full bg-ground" role="presentation">
                @if ($row['value'] !== null && $row['value'] > 0)
                    <div class="h-full rounded-full" style="width: {{ min(100, $row['value'] / max($max, 1) * 100) }}%; background: {{ $row['color'] ?? 'var(--chart-1)' }}"></div>
                @endif
            </div>
        </li>
    @endforeach
</ul>
