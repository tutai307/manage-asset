@props(['href', 'icon', 'active' => false])

{{-- Dense and neutral for teachers; large, rounded and coloured for students. --}}
<a href="{{ $href }}" @if ($active) aria-current="page" @endif
    @class([
        'group flex items-center gap-2.5 rounded-md px-2.5 py-1.5 text-sm transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600',
        'learn:gap-3.5 learn:rounded-2xl learn:px-3 learn:py-2.5 learn:text-[15px]',
        'py-2 work:focus-visible:outline-white',
        'bg-white/12 font-semibold text-white learn:bg-brand-50 learn:font-extrabold learn:text-brand-700 learn:ring-1 learn:ring-brand-200 learn:ring-inset' => $active,
        'font-medium text-white/70 hover:bg-white/8 hover:text-white learn:font-bold learn:text-ink-muted learn:hover:bg-ground learn:hover:text-ink' => ! $active,
    ])>
    <x-icon :name="$icon" @class([
        'size-4 learn:size-6',
        'text-white learn:text-brand-600' => $active,
        'text-white/50 group-hover:text-white/80 learn:text-ink-subtle learn:group-hover:text-ink-muted' => ! $active,
    ]) />
    <span>{{ $slot }}</span>
</a>
