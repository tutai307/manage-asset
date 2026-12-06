<div class="space-y-8">
    <header class="page-header flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="page-title">{{ __('flashcards.title') }}</h1>
            <p class="mt-1 max-w-prose text-sm text-ink-muted learn:text-base learn:font-semibold">{{ __('flashcards.subtitle') }}</p>
        </div>

        <x-grade-picker :grades="$grades" :grade="$grade" :can-choose="$canChooseGrade" />
    </header>

    @foreach ($units as $term => $termUnits)
        <section aria-labelledby="deck-term-{{ $term }}">
            <h2 id="deck-term-{{ $term }}" class="label-eyebrow mb-3 learn:text-sm learn:font-black learn:text-ink-muted">{{ __('curriculum.term', ['term' => $term]) }}</h2>

            @learn
                {{-- Vocabulary is the language skill, so decks wear its colour. --}}
                <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" data-skill="language">
                    @foreach ($termUnits as $unit)
                        @php
                            $total = $unit->vocabulary_count;
                            $knownCount = min($known[$unit->id] ?? 0, $total);
                            $allKnown = $total > 0 && $knownCount === $total;
                        @endphp
                        <li wire:key="deck-{{ $unit->id }}">
                            <a href="{{ route('flashcards.show', $unit) }}" class="card flex h-full flex-col gap-4 p-4 transition hover:border-(--skill) active:translate-y-(--lift) active:shadow-none">
                                <div class="flex items-start gap-3.5">
                                    <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-(--skill-soft) text-3xl" aria-hidden="true">{{ $unit->emoji }}</span>
                                    <div class="min-w-0">
                                        <p class="text-xs font-black tracking-wide text-(--skill-deep) uppercase tabular-nums">{{ $unit->label() }}</p>
                                        <p class="text-lg leading-snug font-black">{{ $unit->title() }}</p>
                                    </div>
                                </div>

                                <div class="mt-auto">
                                    @if ($total > 0)
                                        <div class="flex items-center gap-2.5">
                                            <div class="h-3 flex-1 overflow-hidden rounded-full bg-line" aria-hidden="true">
                                                <div @class(['h-full rounded-full', 'bg-good' => $allKnown, 'bg-(--skill)' => ! $allKnown]) style="width: {{ round($knownCount / $total * 100) }}%"></div>
                                            </div>
                                            <span class="text-xs font-black text-ink-subtle tabular-nums">{{ $knownCount }}/{{ $total }}</span>
                                        </div>
                                        <p class="mt-1.5 text-xs font-bold text-ink-muted">{{ __('flashcards.known_of', ['known' => $knownCount, 'total' => $total]) }}</p>
                                    @else
                                        <p class="text-sm font-bold text-ink-subtle">{{ __('flashcards.no_words') }}</p>
                                    @endif
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <ul class="card divide-y divide-line">
                    @foreach ($termUnits as $unit)
                        @php($grammarCount = count($unit->flashcardDeck?->grammar ?? []))
                        <li wire:key="deck-{{ $unit->id }}">
                            <a href="{{ route('flashcards.show', $unit) }}" class="flex items-center gap-4 px-4 py-3 text-sm transition hover:bg-ground">
                                <span class="w-14 shrink-0 text-xs font-medium text-ink-subtle tabular-nums">{{ $unit->label() }}</span>
                                <span aria-hidden="true">{{ $unit->emoji }}</span>
                                <span class="min-w-0 flex-1 truncate font-medium">{{ $unit->title() }}</span>
                                <span class="hidden text-xs text-ink-muted tabular-nums sm:inline">
                                    {{ $unit->vocabulary_count > 0 ? trans_choice('flashcards.word_count', $unit->vocabulary_count, ['count' => $unit->vocabulary_count]) : __('flashcards.no_words') }}
                                    @if ($grammarCount > 0)
                                        · {{ __('flashcards.grammar_count', ['count' => $grammarCount]) }}
                                    @endif
                                </span>
                                @if ($unit->flashcardDeck)
                                    <span @class([
                                        'pill font-medium',
                                        'bg-good-soft text-good' => $unit->flashcardDeck->status->isVisibleToStudents(),
                                        'bg-warn-soft text-warn' => ! $unit->flashcardDeck->status->isVisibleToStudents(),
                                    ])>{{ $unit->flashcardDeck->status->label() }}</span>
                                @else
                                    <span class="pill bg-ground font-medium text-ink-subtle">{{ __('flashcards.no_deck') }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endlearn
        </section>
    @endforeach
</div>
