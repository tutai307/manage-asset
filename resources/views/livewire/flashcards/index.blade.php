<div class="space-y-8">
    <header class="flex flex-wrap items-end justify-between gap-4 border-b border-line pb-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">{{ __('flashcards.title') }}</h1>
            <p class="mt-1 max-w-prose text-sm text-ink-muted">{{ __('flashcards.subtitle') }}</p>
        </div>

        @if ($canChooseGrade)
            <div role="group" aria-label="{{ __('curriculum.choose_grade') }}" class="inline-flex rounded-lg border border-line p-0.5">
                @foreach ($grades as $g)
                    <button type="button" wire:click="setGrade({{ $g }})" aria-pressed="{{ (int) $grade === $g ? 'true' : 'false' }}"
                        @class([
                            'rounded-md px-3 py-1.5 text-sm transition',
                            'bg-brand-600 font-semibold text-white' => (int) $grade === $g,
                            'font-medium text-ink-muted hover:text-ink' => (int) $grade !== $g,
                        ])>
                        {{ __('curriculum.grade_short', ['grade' => $g]) }}
                    </button>
                @endforeach
            </div>
        @else
            <p class="rounded-lg bg-brand-50 px-3 py-1.5 text-sm font-medium text-brand-700">{{ __('curriculum.grade_n', ['grade' => $grade]) }}</p>
        @endif
    </header>

    @foreach ($units as $term => $termUnits)
        <section>
            <h2 class="label-eyebrow mb-3">{{ __('curriculum.term', ['term' => $term]) }}</h2>

            <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($termUnits as $unit)
                    @php
                        $total = $unit->vocabulary_count;
                        $knownCount = min($known[$unit->id] ?? 0, $total);
                        $grammarCount = count($unit->flashcardDeck?->grammar ?? []);
                    @endphp
                    <li wire:key="deck-{{ $unit->id }}">
                        <a href="{{ route('flashcards.show', $unit) }}"
                            class="card flex h-full flex-col gap-3 p-4 transition hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-md">
                            <div class="flex items-start gap-3">
                                <span class="grid size-11 shrink-0 place-items-center rounded-lg bg-ground text-2xl" aria-hidden="true">{{ $unit->emoji }}</span>
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-ink-subtle tabular-nums">{{ $unit->label() }}</p>
                                    <p class="font-medium leading-snug">{{ $unit->title() }}</p>
                                </div>
                            </div>

                            <div class="mt-auto space-y-2">
                                @if ($total > 0)
                                    <div class="h-1.5 overflow-hidden rounded-full bg-ground" aria-hidden="true">
                                        <div class="h-full rounded-full bg-good" style="width: {{ round($knownCount / $total * 100) }}%"></div>
                                    </div>
                                    <p class="flex flex-wrap gap-x-3 gap-y-1 text-xs text-ink-muted">
                                        <span>{{ __('flashcards.known_of', ['known' => $knownCount, 'total' => $total]) }}</span>
                                        @if ($grammarCount > 0)
                                            <span>{{ __('flashcards.grammar_count', ['count' => $grammarCount]) }}</span>
                                        @endif
                                        @if ($unit->flashcardDeck && ! $unit->flashcardDeck->status->isVisibleToStudents())
                                            <span class="rounded-full bg-warn-soft px-2 font-medium text-warn">{{ __('flashcards.draft') }}</span>
                                        @endif
                                    </p>
                                @else
                                    <p class="text-xs text-ink-subtle">{{ __('flashcards.no_words') }}</p>
                                @endif
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
</div>
