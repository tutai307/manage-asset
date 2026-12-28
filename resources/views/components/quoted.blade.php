@props(['text', 'quotes' => []])

{{-- Text with the quoted parts marked. Escaped first. --}}
<span {{ $attributes }}>{!! collect($quotes)->reduce(
    fn (string $html, string $quote) => str_replace(e($quote), '<mark class="rounded bg-warn-soft px-0.5 text-ink">'.e($quote).'</mark>', $html),
    e($text),
) !!}</span>
