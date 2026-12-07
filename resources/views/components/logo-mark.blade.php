{{--
    The ENGLISH BUDDY mark: a speech bubble with a friendly face, the buddy a student talks
    English with. The orange dot is the language skill colour. Colours come from the theme, so
    the same mark works in both interfaces; public/favicon.svg is a fixed-colour copy.

    raised  — stands on a solid base, like the student theme's buttons (learn theme)
    inverse — a white bubble, for use on a brand-coloured block
--}}
@props(['raised' => false, 'inverse' => false])

@php
    $bubble = 'M12 4h16a9 9 0 0 1 9 9v9a9 9 0 0 1-9 9H17l-6.3 5.2c-.7.6-1.7 0-1.6-.9l.5-4.6A9 9 0 0 1 3 22v-9a9 9 0 0 1 9-9Z';
    $fill = $inverse ? '#fff' : 'var(--color-brand-600)';
    $face = $inverse ? 'var(--color-brand-700)' : '#fff';
@endphp

<svg viewBox="0 0 40 42" fill="none" aria-hidden="true" {{ $attributes->merge(['class' => 'shrink-0']) }}>
    @if ($raised)
        <path d="{{ $bubble }}" transform="translate(0 2.5)" fill="var(--color-brand-800)" />
    @endif
    <path d="{{ $bubble }}" fill="{{ $fill }}" />
    <ellipse cx="15" cy="16" rx="2.2" ry="2.8" fill="{{ $face }}" />
    <ellipse cx="25" cy="16" rx="2.2" ry="2.8" fill="{{ $face }}" />
    <path d="M14.5 21.8q5.5 4.6 11 0" stroke="{{ $face }}" stroke-width="2.4" stroke-linecap="round" />
    <circle cx="34" cy="6" r="4.5" fill="var(--color-skill-language)" stroke="{{ $inverse ? 'var(--color-brand-600)' : 'var(--color-surface)' }}" stroke-width="2" />
</svg>
