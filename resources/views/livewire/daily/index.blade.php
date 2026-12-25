<div class="mx-auto max-w-3xl space-y-8">
    <header class="page-header flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="page-title">{{ __('daily.title') }}</h1>
            <p class="mt-1 max-w-prose text-sm text-ink-muted learn:text-base learn:font-semibold">{{ __('daily.subtitle') }}</p>
        </div>
        <x-grade-picker :grades="App\Models\CurriculumUnit::GRADES" :grade="$shownGrade" :can-choose="$canChooseGrade" />
    </header>

    @if ($canReview)
        <section class="card flex flex-wrap items-center justify-between gap-4 p-4">
            <p class="max-w-prose text-sm text-ink-muted">{{ __('daily.review.invite') }}</p>
            <a href="{{ route('daily.review', ['grade' => $shownGrade]) }}" class="btn-secondary">{{ __('daily.review.title') }}</a>
        </section>
    @endif

    @if ($current)
        <section class="card flex flex-wrap items-center gap-5 p-5 sm:p-6" data-skill="brand" aria-labelledby="daily-today">
            <span class="grid size-16 shrink-0 place-items-center rounded-2xl bg-(--skill-soft) text-4xl" aria-hidden="true">{{ $current->emoji }}</span>
            <div class="min-w-0 flex-1 basis-56">
                <h2 id="daily-today" class="section-title">{{ __('daily.today_title') }}</h2>
                <p class="mt-0.5 font-semibold learn:font-extrabold">{{ $current->label() }} · {{ $current->title() }}</p>
                <p class="mt-1 text-sm text-ink-muted learn:font-semibold">
                    {{ $today > 0 ? __('daily.today_done', ['count' => $today]) : __('daily.today_none') }}
                    @learn {{ trans_choice('daily.streak', $streak, ['count' => $streak]) }}. @endlearn
                </p>
            </div>
            <button type="button" wire:click="start({{ $current->id }})" wire:loading.attr="disabled" wire:target="start" class="btn-primary learn:px-6 learn:py-3.5 learn:text-base">
                {{ $today > 0 ? __('daily.start_more') : __('daily.start') }}
                <x-icon name="arrow-right" class="size-5" />
            </button>
        </section>
    @endif

    <section aria-labelledby="daily-path">
        <h2 id="daily-path" class="section-title mb-4">{{ __('daily.path_title', ['grade' => __('curriculum.grade_n', ['grade' => $shownGrade])]) }}</h2>

        <ol class="space-y-3">
            @foreach ($units as $row)
                @php
                    $unit = $row['unit'];
                    $isCurrent = $current?->is($unit) ?? false;
                    $filled = $row['rounds'] >= $roundsPerUnit;
                    $done = min($row['rounds'], $roundsPerUnit);
                @endphp
                <li wire:key="daily-unit-{{ $unit->id }}" @class(['card flex flex-wrap items-center gap-4 p-4', 'border-brand-600' => $isCurrent])>
                    <span @class([
                        'grid size-12 shrink-0 place-items-center rounded-full text-lg font-black tabular-nums',
                        'bg-good text-white' => $filled,
                        'bg-brand-600 text-white' => ! $filled && $isCurrent,
                        'bg-line text-ink-muted' => ! $filled && ! $isCurrent,
                    ]) aria-hidden="true">
                        @if ($filled) <x-icon name="check" class="size-6" /> @else {{ $unit->number }} @endif
                    </span>

                    <div class="min-w-0 flex-1 basis-48">
                        <p class="flex flex-wrap items-center gap-2 text-xs font-semibold text-ink-subtle">
                            {{ $unit->label() }}
                            @if ($isCurrent) <span class="pill bg-brand-50 text-brand-700">{{ __('daily.current') }}</span> @endif
                            @if ($filled) <span class="pill bg-good-soft text-good">{{ __('daily.filled') }}</span> @endif
                        </p>
                        <p class="font-semibold learn:text-lg learn:leading-snug learn:font-black">{{ $unit->title() }}</p>
                        @if ($row['ready'])
                            <div class="mt-2 flex items-center gap-3">
                                <span class="flex flex-1 gap-1" aria-hidden="true">
                                    @for ($i = 0; $i < $roundsPerUnit; $i++)
                                        <span @class(['h-2 max-w-12 flex-1 rounded-full', 'bg-good' => $i < $done, 'bg-line' => $i >= $done])></span>
                                    @endfor
                                </span>
                                <span class="text-xs font-semibold text-ink-muted tabular-nums">{{ __('daily.rounds', ['done' => $done, 'total' => $roundsPerUnit]) }}</span>
                            </div>
                        @endif
                    </div>

                    @if ($row['ready'])
                        <button type="button" wire:click="start({{ $unit->id }})" wire:loading.attr="disabled" wire:target="start" class="btn-secondary"
                            aria-label="{{ __('daily.practise') }}: {{ $unit->label() }}, {{ $unit->title() }}">{{ __('daily.practise') }}</button>
                    @else
                        <span class="text-sm text-ink-subtle">{{ __('daily.coming_soon') }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </section>
</div>
