<div class="space-y-8">
    <header class="page-header flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="page-title">{{ __('curriculum.title') }}</h1>
            <p class="mt-1 text-sm text-ink-muted learn:text-base learn:font-semibold">{{ __('curriculum.subtitle') }}</p>
        </div>

        <x-grade-picker :grades="$grades" :grade="$grade" :can-choose="$canChooseGrade" />
    </header>

    @foreach ($units as $term => $termUnits)
        <section aria-labelledby="term-{{ $term }}">
            <h2 id="term-{{ $term }}" class="label-eyebrow mb-3 learn:text-sm learn:font-black learn:text-ink-muted">{{ __('curriculum.term', ['term' => $term]) }}</h2>

            @learn
                <ul class="grid gap-4 sm:grid-cols-2">
                    @foreach ($termUnits as $unit)
                        @php($count = $unit->published_topics_count)
                        <li wire:key="unit-{{ $unit->id }}">
                            <a href="{{ route('curriculum.show', $unit) }}" class="card flex h-full items-start gap-4 p-4 transition hover:border-brand-200 active:translate-y-(--lift) active:shadow-none">
                                <span class="grid size-16 shrink-0 place-items-center rounded-2xl bg-brand-50 text-3xl" aria-hidden="true">{{ $unit->emoji }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-black tracking-wide text-brand-600 uppercase tabular-nums">{{ $unit->label() }}</p>
                                    <p class="text-lg leading-snug font-black">{{ $unit->title() }}</p>
                                    @if ($unit->title() !== $unit->title_en)
                                        <p lang="en" class="text-sm font-bold text-ink-subtle">{{ $unit->title_en }}</p>
                                    @endif
                                    <p class="mt-1.5 line-clamp-2 text-sm font-semibold text-ink-muted">{{ $unit->focus() }}</p>
                                    <p class="mt-3">
                                        @if ($count > 0)
                                            <span class="pill bg-good-soft text-good">{{ trans_choice('curriculum.lesson_count', $count, ['count' => $count]) }}</span>
                                        @else
                                            <span class="pill bg-ground text-ink-subtle">{{ __('curriculum.no_lessons_yet') }}</span>
                                        @endif
                                    </p>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <ul class="card divide-y divide-line">
                    @foreach ($termUnits as $unit)
                        @php($count = $publishedOnly ? $unit->published_topics_count : $unit->published_topics_count + $unit->draft_topics_count)
                        <li wire:key="unit-{{ $unit->id }}">
                            <a href="{{ route('curriculum.show', $unit) }}" class="flex items-center gap-4 px-4 py-3 transition hover:bg-ground">
                                <span class="w-14 shrink-0 text-xs font-medium text-ink-subtle tabular-nums">{{ $unit->label() }}</span>
                                <span class="text-lg" aria-hidden="true">{{ $unit->emoji }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="flex flex-wrap items-baseline gap-x-2 text-sm">
                                        <span class="font-medium">{{ $unit->title() }}</span>
                                        {{-- The book prints the English title, so keep it visible for matching. --}}
                                        @if ($unit->title() !== $unit->title_en)
                                            <span lang="en" class="text-ink-subtle">{{ $unit->title_en }}</span>
                                        @endif
                                    </p>
                                    <p class="truncate text-xs text-ink-subtle">{{ $unit->focus() }}</p>
                                </div>
                                <span @class(['hidden shrink-0 text-xs sm:inline', 'font-medium text-good' => $count > 0, 'text-ink-subtle' => $count === 0])>
                                    {{ $count > 0 ? trans_choice('curriculum.lesson_count', $count, ['count' => $count]) : __('curriculum.no_lessons_yet') }}
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endlearn
        </section>
    @endforeach
</div>
