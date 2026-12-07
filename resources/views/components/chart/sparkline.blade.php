@props(['values'])

{{--
    A small trend line under a headline figure, drawn in the current text colour. Decorative: the
    figure beside it and the full charts below carry the numbers.
--}}
@php
    $top = max(1, ...$values);
    $count = count($values);
    $points = collect($values)->map(fn ($v, $i) => round($count > 1 ? $i / ($count - 1) * 100 : 50, 2).','.round(28 - $v / $top * 26, 2))->implode(' ');
@endphp

<svg viewBox="0 0 100 30" preserveAspectRatio="none" aria-hidden="true" {{ $attributes->class('h-8 w-full overflow-visible') }}>
    <polygon points="0,30 {{ $points }} 100,30" fill="currentColor" opacity="0.1" />
    <polyline points="{{ $points }}" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
</svg>
