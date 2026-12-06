@props(['href', 'icon', 'active' => false])

{{-- Dense and neutral for teachers; large, rounded and coloured for students. --}}
<a href="{{ $href }}" @if ($active) aria-current="page" @endif
    @class([
        'group flex items-center gap-2.5 rounded-md px-2.5 py-1.5 text-sm transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600',
        'learn:gap-3.5 learn:rounded-2xl learn:px-3 learn:py-2.5 learn:text-[15px]',
        'bg-ground font-semibold text-ink learn:bg-brand-50 learn:font-extrabold learn:text-brand-700 learn:ring-1 learn:ring-brand-200 learn:ring-inset' => $active,
        'font-medium text-ink-muted hover:bg-ground hover:text-ink learn:font-bold' => ! $active,
    ])>
    <x-icon :name="$icon" @class([
        'size-4 learn:size-6',
        'text-brand-600' => $active,
        'text-ink-subtle group-hover:text-ink-muted' => ! $active,
    ]) />
    <span>{{ $slot }}</span>
</a>
