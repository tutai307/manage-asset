@props(['badge', 'earned' => true, 'emoji' => null])

{{--
    A badge drawn as a medal: a ribbon, a ring in the tier's metal and the badge's emoji. A badge
    not earned yet is grey; a secret one not earned shows a question mark. Decorative: the badge's
    name is always written beside it.
--}}
@php
    $id = 'medal'.Illuminate\Support\Str::random(8);
    $tier = $badge->tier()->value;
    [$light, $mid, $dark] = match ($tier) {
        'bronze' => ['#f3c19a', '#cd7f45', '#8a4b1f'],
        'silver' => ['#f1f5f9', '#b8c2cc', '#64748b'],
        'gold' => ['#fff1a8', '#f5c542', '#b7791f'],
        'diamond' => ['#cffafe', '#5fd4f4', '#2563eb'],
    };
    $face = $earned ? ($emoji ?? $badge->emoji()) : ($badge->isSecret() ? '❓' : $badge->emoji());
@endphp

<svg viewBox="0 0 100 112" aria-hidden="true" {{ $attributes->class(['medal', 'medal-locked' => ! $earned]) }} data-tier="{{ $tier }}">
    <defs>
        <linearGradient id="{{ $id }}-ring" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="{{ $light }}" />
            <stop offset=".5" stop-color="{{ $mid }}" />
            <stop offset="1" stop-color="{{ $dark }}" />
        </linearGradient>
        <radialGradient id="{{ $id }}-face" cx="40%" cy="35%" r="70%">
            <stop offset="0" stop-color="#ffffff" />
            <stop offset="1" stop-color="{{ $light }}" />
        </radialGradient>
    </defs>
    {{-- Ribbon --}}
    <path d="M30 4h16l8 30-14 6z" fill="{{ $dark }}" opacity=".85" />
    <path d="M70 4H54l-8 30 14 6z" fill="{{ $mid }}" opacity=".9" />
    {{-- Medal --}}
    <circle cx="50" cy="66" r="40" fill="url(#{{ $id }}-ring)" />
    <circle cx="50" cy="66" r="31" fill="url(#{{ $id }}-face)" stroke="{{ $dark }}" stroke-opacity=".25" stroke-width="2" />
    @if ($tier === 'diamond' || $tier === 'gold')
        <path d="M24 50a30 30 0 0 1 18-14" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" opacity=".7" />
    @endif
    <text x="50" y="68" text-anchor="middle" dominant-baseline="central" font-size="32">{{ $face }}</text>
</svg>
