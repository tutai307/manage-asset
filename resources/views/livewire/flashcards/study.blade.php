<div class="mx-auto max-w-3xl space-y-6" data-skill="language">
    <a href="{{ route('flashcards.index', ['grade' => $unit->grade]) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-ink-muted transition hover:text-ink learn:font-extrabold">
        <x-icon name="arrow-left" class="size-4" /> {{ __('flashcards.all_decks') }}
    </a>

    <header class="flex items-start gap-4">
        <span class="text-3xl learn:grid learn:size-16 learn:shrink-0 learn:place-items-center learn:rounded-2xl learn:bg-(--skill-soft) learn:text-4xl" aria-hidden="true">{{ $unit->emoji }}</span>
        <div class="min-w-0">
            <p class="text-xs font-semibold text-ink-subtle tabular-nums learn:font-black learn:text-(--skill-deep) learn:uppercase">
                {{ __('curriculum.grade_n', ['grade' => $unit->grade]) }} · {{ $unit->label() }}
            </p>
            <h1 class="page-title mt-1">{{ $unit->title() }}</h1>
            @if ($unit->grammar())
                <p class="mt-1 text-sm text-ink-muted">{{ __('curriculum.grammar') }}: {{ $unit->grammar() }}</p>
            @endif
        </div>
    </header>

    @if ($error)
        <p role="alert" class="rounded-(--radius-control) bg-bad-soft px-4 py-3 text-sm font-medium text-bad">{{ $error }}</p>
    @endif

    {{-- Teacher: what the AI added on top of the approved word list, and whether students see it --}}
    @if ($canManage)
        <section class="card p-5" aria-labelledby="deck-title">
            <h2 id="deck-title" class="section-title">{{ __('flashcards.panel_title') }}</h2>
            <p class="mt-1 max-w-prose text-sm text-ink-muted">{{ __('flashcards.panel_hint') }}</p>

            <p class="mt-3 text-sm">
                @if ($deck)
                    {{ __('flashcards.deck_status', ['status' => $deck->status->label(), 'cards' => count($deck->cards), 'grammar' => count($deck->grammar)]) }}
                @else
                    {{ __('flashcards.no_deck') }}
                @endif
            </p>

            @if ($set['vocab'])
                <div class="mt-4 flex flex-wrap gap-2">
                    <button type="button" wire:click="generate" wire:loading.attr="disabled" wire:target="generate"
                        @if ($deck) wire:confirm="{{ __('flashcards.regenerate_confirm') }}" @endif
                        @class(['btn-secondary' => $deck, 'btn-primary' => ! $deck])>
                        <span wire:loading.remove wire:target="generate">{{ $deck ? __('flashcards.regenerate') : __('flashcards.generate') }}</span>
                        <span wire:loading wire:target="generate">{{ __('flashcards.generating') }}</span>
                    </button>

                    @if ($deck && ! $deck->status->isVisibleToStudents())
                        <button type="button" wire:click="publish" class="btn-primary">{{ __('flashcards.publish') }}</button>
                    @elseif ($deck)
                        <button type="button" wire:click="unpublish" class="btn-secondary">{{ __('flashcards.unpublish') }}</button>
                    @endif

                    @if ($deck)
                        <button type="button" wire:click="deleteDeck" wire:confirm="{{ __('flashcards.delete_confirm') }}" class="btn-quiet text-bad hover:bg-bad-soft">
                            {{ __('flashcards.delete') }}
                        </button>
                    @endif
                </div>
            @endif
        </section>
    @endif

    @if (! $set['vocab'])
        <div class="card px-5 py-10 text-center">
            <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-(--skill-soft) text-(--skill-deep)"><x-icon name="sparkles" class="size-7" /></span>
            <p class="mt-3 text-ink-muted learn:font-bold">{{ $canManage ? __('flashcards.empty_teacher') : __('flashcards.empty_student') }}</p>
            @if ($canManage)
                <a href="{{ route('curriculum.show', $unit) }}" class="btn-primary mt-5">{{ __('flashcards.edit_vocabulary') }}</a>
            @endif
        </div>
    @else
        @if (! $canSave)
            <p class="rounded-(--radius-control) bg-brand-50 px-4 py-2.5 text-sm font-medium text-brand-700">{{ __('flashcards.preview_note') }}</p>
        @endif

        {{-- Keyed on the content so a teacher's publish or redraft restarts the study screen with it --}}
        <div wire:key="study-{{ md5(json_encode([$set['vocab'], $set['grammar']])) }}"
            x-data="flashcardStudy({
                vocab: @js($set['vocab']),
                grammar: @js($set['grammar']),
                progress: @js($set['progress']),
                canSave: @js($canSave),
                labels: @js(__('flashcards')),
            })"
            class="relative space-y-6">

            {{-- Celebration --}}
            <div x-show="celebrate" x-cloak x-transition.opacity class="pointer-events-none fixed inset-0 z-50 grid place-items-center" aria-hidden="true">
                <x-companion :companion="auth()->user()->companion ?? App\Enums\Companion::Miu" class="fc-pop size-56" />
            </div>

            {{-- Progress band --}}
            <div class="flex flex-wrap items-center gap-4 rounded-(--radius-card) bg-(--skill) p-5 text-white shadow-[0_var(--lift)_0_var(--skill-deep)]">
                <div class="relative size-16 shrink-0">
                    <svg viewBox="0 0 36 36" class="size-full -rotate-90" aria-hidden="true">
                        <circle cx="18" cy="18" r="15.5" fill="none" stroke="currentColor" stroke-opacity=".2" stroke-width="4" />
                        <circle cx="18" cy="18" r="15.5" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round"
                            :stroke-dasharray="`${pct * 0.974} 100`" class="text-white transition-all duration-700" />
                    </svg>
                    <span class="absolute inset-0 grid place-items-center text-sm font-bold" x-text="`${pct}%`"></span>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-lg font-bold learn:text-xl learn:font-black" x-text="t('known_words', { known: known.length, total: vocab.length })"></p>
                    <p class="mt-0.5 flex flex-wrap gap-x-4 gap-y-1 text-sm font-semibold text-white/90">
                        <span>{{ __('flashcards.quiz_record') }} <span x-text="quizStars ? '⭐'.repeat(quizStars) : t('no_stars')"></span></span>
                        <span>{{ __('flashcards.match_record') }} <span x-text="bestMatchMs ? formatMs(bestMatchMs) : t('not_played')"></span></span>
                    </p>
                </div>
                <button type="button" x-on:click="toggleSound()" class="rounded-full bg-black/10 p-2.5 transition hover:bg-black/20"
                    :aria-label="sound ? t('sound_off') : t('sound_on')" :title="sound ? t('sound_off') : t('sound_on')">
                    <x-icon name="speaker" class="size-5" x-bind:class="sound ? '' : 'opacity-40'" />
                </button>
            </div>

            {{-- Modes --}}
            @php
                $modes = ['flip' => 'replay', 'quiz' => 'check', 'match' => 'user-group', 'grammar' => 'academic'];
            @endphp
            <div role="group" aria-label="{{ __('flashcards.choose_mode') }}" class="grid gap-3"
                :class="modes.length === 4 ? 'grid-cols-2 sm:grid-cols-4' : 'grid-cols-3'">
                @foreach ($modes as $key => $icon)
                    <button type="button" x-show="modes.includes('{{ $key }}')" x-on:click="setMode('{{ $key }}')"
                        :aria-pressed="mode === '{{ $key }}'"
                        :class="mode === '{{ $key }}' ? 'border-transparent bg-(--skill) text-white shadow-[0_var(--lift)_0_var(--skill-deep)]' : 'border-line bg-surface hover:border-(--skill) shadow-[0_var(--lift)_0_var(--color-line)]'"
                        class="rounded-(--radius-card) border p-3 text-left transition learn:border learn:p-4">
                        <x-icon :name="$icon" class="size-5 learn:size-7" />
                        <span class="mt-1.5 block font-bold learn:font-black">{{ __("flashcards.mode_{$key}") }}</span>
                        <span class="block text-xs opacity-80">{{ __("flashcards.mode_{$key}_hint") }}</span>
                    </button>
                @endforeach
            </div>

            {{-- ============================ Flip cards ============================ --}}
            <section x-show="mode === 'flip'">
                <template x-if="card">
                    <div>
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-sm">
                            <span class="font-medium text-ink-muted" x-text="t('card_n', { n: flip.pos + 1, total: flip.queue.length })"></span>
                            <div class="flex gap-1">
                                <button type="button" class="btn-quiet" x-on:click="toggleFront()" x-text="t('front_side', { side: flip.frontVi ? t('side_vi') : t('side_en') })"></button>
                                <button type="button" class="btn-quiet" x-on:click="flipShuffle()">{{ __('flashcards.shuffle') }}</button>
                            </div>
                        </div>
                        <div class="mb-5 h-2 overflow-hidden rounded-full bg-line">
                            <div class="h-full rounded-full bg-(--skill) transition-all duration-500" :style="`width: ${(flip.pos / flip.queue.length) * 100}%`"></div>
                        </div>

                        <div class="relative mx-auto h-96 max-w-lg cursor-pointer touch-pan-y select-none perspective-distant"
                            :style="`transform: translateX(${flip.drag}px) rotate(${tilt * 8}deg); transition: ${flip.dragging ? 'none' : 'transform .25s'}`"
                            x-on:click="cardClick()" x-on:pointerdown="cardDown($event)" x-on:pointermove="cardMove($event)"
                            x-on:pointerup="cardUp()" x-on:pointercancel="flip.dragging = false; flip.swiped = false; flip.drag = 0">
                            <span class="pointer-events-none absolute top-5 left-5 z-10 -rotate-12 rounded-xl border border-good px-3 py-1 text-lg font-extrabold text-good"
                                :style="`opacity: ${Math.max(0, tilt)}`">{{ __('flashcards.swipe_known') }}</span>
                            <span class="pointer-events-none absolute top-5 right-5 z-10 rotate-12 rounded-xl border border-warn px-3 py-1 text-lg font-extrabold text-warn"
                                :style="`opacity: ${Math.max(0, -tilt)}`">{{ __('flashcards.swipe_again') }}</span>

                            <div class="relative size-full transition-transform duration-500 transform-3d" :class="flip.flipped && 'rotate-y-180'">
                                {{-- Front and back swap their faces when the Vietnamese side is in front --}}
                                @foreach (['front', 'back'] as $face)
                                    <div @class([
                                        'absolute inset-0 flex flex-col items-center justify-center rounded-3xl border p-8 text-center shadow-[0_var(--lift)_0_var(--color-line)] backface-hidden',
                                        'border-line bg-surface' => $face === 'front',
                                        'rotate-y-180 border-(--skill) bg-(--skill-soft) shadow-[0_var(--lift)_0_var(--skill)]' => $face === 'back',
                                    ])>
                                        @if ($face === 'front')
                                            <span x-show="isKnown(card.word)" class="absolute top-4 right-4 text-xl" :title="t('known_star')">⭐</span>
                                            <span class="absolute bottom-4 text-xs text-ink-subtle">{{ __('flashcards.tap_to_flip') }}</span>
                                        @endif

                                        {{-- English face --}}
                                        <div x-show="{{ $face === 'front' ? '!' : '' }}flip.frontVi" class="flex flex-col items-center">
                                            <div class="text-7xl" aria-hidden="true" x-text="card.emoji || '📘'"></div>
                                            <div lang="en" class="mt-4 text-3xl font-bold tracking-tight sm:text-4xl" x-text="card.word"></div>
                                            <div class="mt-2 flex items-center gap-2 text-ink-muted">
                                                <span x-show="card.ipa" class="font-mono" x-text="card.ipa"></span>
                                                <span x-show="card.pos" class="rounded-full bg-ground px-2 py-0.5 text-xs font-medium" x-text="card.pos"></span>
                                            </div>
                                        </div>

                                        {{-- Vietnamese face --}}
                                        <div x-show="{{ $face === 'front' ? '' : '!' }}flip.frontVi" class="flex flex-col items-center">
                                            <div class="text-5xl" aria-hidden="true" x-text="card.emoji || '📘'"></div>
                                            <div class="mt-3 text-2xl font-bold text-brand-700 sm:text-3xl" x-text="card.meaning"></div>
                                            <div x-show="card.example" class="mt-5 max-w-md rounded-2xl bg-ground px-4 py-3 text-sm">
                                                <p lang="en" class="font-medium" x-text="`“${card.example}”`"></p>
                                                <p x-show="card.exampleVi" class="mt-1 text-ink-muted" x-text="card.exampleVi"></p>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="mt-6 flex items-center justify-center gap-3">
                            <button type="button" x-on:click="decide(false)" class="btn border border-warn/40 bg-warn-soft text-warn shadow-[0_var(--lift)_0_color-mix(in_oklab,var(--color-warn)_35%,transparent)] hover:border-warn">
                                {{ __('flashcards.again') }}
                            </button>
                            <button type="button" x-on:click="turnCard()" class="btn-secondary size-12 rounded-full p-0" aria-label="{{ __('flashcards.flip') }}" title="{{ __('flashcards.flip') }}">
                                <x-icon name="replay" class="size-5" />
                            </button>
                            <button type="button" x-on:click="speak(card.word)" class="btn-secondary size-12 rounded-full p-0" aria-label="{{ __('flashcards.listen') }}" title="{{ __('flashcards.listen') }}">
                                <x-icon name="speaker" class="size-5" />
                            </button>
                            <button type="button" x-on:click="decide(true)" class="btn border border-good/40 bg-good-soft text-good shadow-[0_var(--lift)_0_color-mix(in_oklab,var(--color-good)_35%,transparent)] hover:border-good">
                                {{ __('flashcards.got_it') }}
                            </button>
                        </div>
                        <p class="mt-3 hidden text-center text-xs text-ink-subtle sm:block">{{ __('flashcards.shortcuts') }}</p>
                    </div>
                </template>

                <template x-if="!card">
                    <div class="card fc-pop py-10 text-center">
                        <div class="text-6xl" aria-hidden="true">🎉</div>
                        <h3 class="mt-3 text-xl font-bold">{{ __('flashcards.round_done') }}</h3>
                        <p class="mt-1 text-ink-muted" x-text="t('round_summary', { known: flip.round.known, again: flip.round.again })"></p>
                        <div class="mt-6 flex flex-wrap justify-center gap-2">
                            <button type="button" x-show="unknownIndices.length" class="btn-primary"
                                x-on:click="flipRestart(unknownIndices)" x-text="t('review_unknown', { count: unknownIndices.length })"></button>
                            <button type="button" class="btn-secondary" x-on:click="flipRestart(Array.from(vocab.keys()))">{{ __('flashcards.restart_all') }}</button>
                        </div>
                    </div>
                </template>
            </section>

            {{-- ============================ Quick quiz ============================ --}}
            <section x-show="mode === 'quiz'" x-cloak>
                <template x-if="vocab.length < 4">
                    <p class="card px-5 py-8 text-center text-ink-muted">{{ __('flashcards.need_more_words') }}</p>
                </template>

                <template x-if="vocab.length >= 4 && !quiz.questions">
                    <div class="card py-10 text-center">
                        <div class="text-6xl" aria-hidden="true">⚡</div>
                        <h3 class="mt-3 text-xl font-bold" x-text="t('quiz_title', { count: quizLength })"></h3>
                        <p class="mx-auto mt-1 max-w-sm text-sm text-ink-muted">{{ __('flashcards.quiz_intro') }}</p>
                        <p x-show="quizStars > 0" class="mt-3 text-sm">{{ __('flashcards.your_record') }} <span class="text-lg" x-text="'⭐'.repeat(quizStars)"></span></p>
                        <button type="button" class="btn-primary mt-6 px-6 py-3" x-on:click="quizStart()">{{ __('flashcards.start') }}</button>
                    </div>
                </template>

                <template x-if="question">
                    <div>
                        <div class="mb-3 flex items-center justify-between text-sm">
                            <span class="font-medium text-ink-muted" x-text="t('question_n', { n: quiz.i + 1, total: quiz.questions.length })"></span>
                            <span class="font-bold transition" :class="quiz.combo >= 2 ? 'scale-110 text-(--skill)' : 'text-line-strong'" x-text="`🔥 x${quiz.combo}`"></span>
                        </div>
                        <div class="mb-5 flex gap-1" aria-hidden="true">
                            <template x-for="(_, k) in quiz.questions" :key="k">
                                <div class="h-2 flex-1 rounded-full transition" :class="k < quiz.i ? 'bg-(--skill)' : k === quiz.i ? 'bg-(--skill-soft) ring-1 ring-(--skill)' : 'bg-line'"></div>
                            </template>
                        </div>

                        <div class="card fc-pop p-6 text-center" :key="quiz.i">
                            <template x-if="question.kind === 'meaning'">
                                <div>
                                    <p class="text-sm text-ink-muted">{{ __('flashcards.ask_meaning') }}</p>
                                    <div class="mt-3 text-6xl" aria-hidden="true" x-text="question.target.emoji"></div>
                                    <div class="mt-2 text-2xl font-bold text-brand-700" x-text="question.target.meaning"></div>
                                </div>
                            </template>
                            <template x-if="question.kind === 'word'">
                                <div>
                                    <p class="text-sm text-ink-muted">{{ __('flashcards.ask_word') }}</p>
                                    <div lang="en" class="mt-3 text-3xl font-bold" x-text="question.target.word"></div>
                                    <div x-show="question.target.ipa" class="mt-1 font-mono text-ink-muted" x-text="question.target.ipa"></div>
                                </div>
                            </template>
                            <template x-if="question.kind === 'listen'">
                                <div>
                                    <p class="text-sm text-ink-muted">{{ __('flashcards.ask_listen') }}</p>
                                    <button type="button" x-on:click="speak(question.target.word)" aria-label="{{ __('flashcards.listen_again') }}"
                                        class="mx-auto mt-4 grid size-24 place-items-center rounded-full bg-(--skill) text-white shadow-[0_var(--lift)_0_var(--skill-deep)] transition hover:scale-105 active:translate-y-[5px] active:shadow-none">
                                        <x-icon name="speaker" class="size-10" />
                                    </button>
                                    <p class="mt-2 text-xs text-ink-subtle">{{ __('flashcards.listen_again') }}</p>
                                </div>
                            </template>

                            <div class="mt-6 grid gap-2.5 sm:grid-cols-2">
                                <template x-for="option in question.options" :key="option.word">
                                    <button type="button" :disabled="quiz.picked !== null" x-on:click="quizChoose(option)"
                                        class="rounded-2xl border px-4 py-3.5 font-semibold transition" :class="quizOptionClass(option)"
                                        x-text="quizLabel(option)"></button>
                                </template>
                            </div>

                            <div x-show="quiz.picked !== null" class="fc-pop mt-5 rounded-2xl bg-ground px-4 py-3 text-left text-sm">
                                <p>
                                    <span x-text="question.target.emoji"></span>
                                    <b lang="en" x-text="question.target.word"></b>
                                    <span class="font-mono text-ink-muted" x-text="question.target.ipa"></span>
                                    — <span x-text="question.target.meaning"></span>
                                </p>
                                <p x-show="question.target.example" lang="en" class="mt-1 text-ink-muted italic" x-text="`“${question.target.example}”`"></p>
                            </div>
                        </div>

                        <div x-show="quiz.picked !== null" class="mt-4 flex justify-end">
                            <button type="button" class="btn-primary px-6" x-on:click="quizNext()"
                                x-text="quiz.i + 1 < quiz.questions.length ? t('next') : t('see_result')"></button>
                        </div>
                    </div>
                </template>

                <template x-if="quiz.questions && !question">
                    <div class="card fc-pop py-10 text-center">
                        <div class="flex justify-center gap-2 text-5xl" aria-hidden="true">
                            <template x-for="s in [0, 1, 2]" :key="s">
                                <span :class="s < quizResultStars ? '' : 'opacity-20 grayscale'">⭐</span>
                            </template>
                        </div>
                        <h3 class="mt-4 text-2xl font-bold" x-text="t('quiz_score', { correct: quiz.correct, total: quiz.questions.length })"></h3>
                        <p class="mt-1 text-ink-muted" x-text="t(`praise_${quizResultStars}`)"></p>
                        <p x-show="quiz.maxCombo >= 3" class="mt-2 text-sm font-semibold text-(--skill-deep)" x-text="t('best_combo', { n: quiz.maxCombo })"></p>

                        <div x-show="quiz.wrong.length" class="mx-auto mt-6 max-w-sm text-left">
                            <p class="label-eyebrow mb-2">{{ __('flashcards.to_review') }}</p>
                            <ul class="space-y-1.5">
                                <template x-for="v in quiz.wrong" :key="v.word">
                                    <li class="flex items-center gap-2 rounded-xl bg-warn-soft px-3 py-2 text-sm">
                                        <span x-text="v.emoji"></span>
                                        <b lang="en" x-text="v.word"></b>
                                        <span class="text-ink-muted" x-text="`— ${v.meaning}`"></span>
                                        <button type="button" class="ml-auto text-warn" x-on:click="speak(v.word)" :aria-label="t('listen')">
                                            <x-icon name="speaker" class="size-4" />
                                        </button>
                                    </li>
                                </template>
                            </ul>
                        </div>
                        <button type="button" class="btn-primary mt-6" x-on:click="quizStart()">{{ __('flashcards.play_again') }}</button>
                    </div>
                </template>
            </section>

            {{-- ============================ Matching race ============================ --}}
            <section x-show="mode === 'match'" x-cloak>
                <template x-if="vocab.length < 4">
                    <p class="card px-5 py-8 text-center text-ink-muted">{{ __('flashcards.need_more_words') }}</p>
                </template>

                <template x-if="vocab.length >= 4 && !match.tiles">
                    <div class="card py-10 text-center">
                        <div class="text-6xl" aria-hidden="true">🧩</div>
                        <h3 class="mt-3 text-xl font-bold">{{ __('flashcards.match_title') }}</h3>
                        <p class="mx-auto mt-1 max-w-sm text-sm text-ink-muted" x-text="t('match_intro', { count: matchPairs })"></p>
                        <p x-show="bestMatchMs !== null" class="mt-3 text-sm">{{ __('flashcards.your_record') }} <b class="text-brand-700" x-text="formatMs(bestMatchMs ?? 0)"></b> ⏱️</p>
                        <button type="button" class="btn-primary mt-6 px-6 py-3" x-on:click="matchStart($event.timeStamp)">{{ __('flashcards.start') }}</button>
                    </div>
                </template>

                <template x-if="match.tiles">
                    <div>
                        <div class="mb-4 flex items-center justify-between text-sm">
                            <span class="font-medium text-ink-muted" x-text="t('matched_n', { n: match.matched.length, total: match.tiles.length / 2 })"></span>
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-line bg-surface px-3 py-1 font-mono font-bold">
                                <x-icon name="clock" class="size-4 text-brand-600" /> <span x-text="formatMs(matchElapsed)"></span>
                            </span>
                        </div>

                        <template x-if="match.result">
                            <div class="card fc-pop py-10 text-center">
                                <div class="text-6xl" aria-hidden="true" x-text="match.result.record ? '🏆' : '👏'"></div>
                                <h3 class="mt-3 text-2xl font-bold" x-text="formatMs(match.result.ms)"></h3>
                                <p class="mt-1 text-ink-muted" x-text="match.result.record ? t('new_record') : t('old_record', { time: formatMs(match.result.previous ?? 0) })"></p>
                                <button type="button" class="btn-primary mt-6" x-on:click="matchStart($event.timeStamp)">{{ __('flashcards.play_again') }}</button>
                            </div>
                        </template>

                        <div x-show="!match.result" class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            <template x-for="tile in match.tiles" :key="tile.id">
                                <button type="button" x-on:click="matchPick(tile, $event.timeStamp)" :disabled="match.matched.includes(tile.pair)"
                                    class="flex min-h-24 flex-col items-center justify-center gap-1 rounded-2xl border p-3 text-center font-semibold transition duration-300"
                                    :class="matchTileClass(tile)">
                                    <span x-show="tile.emoji" class="text-2xl" aria-hidden="true" x-text="tile.emoji"></span>
                                    <span :lang="tile.side === 'en' ? 'en' : 'vi'" :class="tile.side === 'en' ? 'text-lg' : 'text-sm text-ink-muted'" x-text="tile.text"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </template>
            </section>

            {{-- ============================ Grammar cards ============================ --}}
            <section x-show="mode === 'grammar'" x-cloak>
                <div class="mb-4 flex flex-wrap gap-2">
                    <template x-for="(g, k) in grammar" :key="k">
                        <button type="button" x-on:click="showPoint(k)" class="rounded-full px-3 py-1 text-sm font-medium transition"
                            :class="k === gram.index ? 'bg-(--skill) text-white' : 'border border-line bg-surface text-ink-muted hover:border-(--skill)'"
                            x-text="`${k + 1}. ${g.title}`"></button>
                    </template>
                    <button type="button" x-show="grammar.length > 1 && allQuiz.length" x-on:click="showPoint(-1)" class="rounded-full px-3 py-1 text-sm font-medium transition"
                        :class="gram.index === -1 ? 'bg-(--skill) text-white' : 'border border-line bg-surface text-ink-muted hover:border-(--skill)'"
                        x-text="t('mixed', { count: allQuiz.length })"></button>
                </div>

                <article class="card space-y-5 p-6">
                    {{-- Theory for one grammar point --}}
                    <template x-if="point">
                        <div class="space-y-5">
                            <h3 class="text-xl font-bold learn:font-black" x-text="point.title"></h3>

                            <div x-show="point.formula.length" class="space-y-2">
                                <template x-for="(f, k) in point.formula" :key="k">
                                    <div lang="en" class="rounded-(--radius-control) bg-(--skill-soft) px-4 py-2.5 font-mono text-sm font-semibold text-ink ring-1 ring-(--skill) ring-inset" x-html="hl(f)"></div>
                                </template>
                            </div>

                            <p class="leading-relaxed" x-html="hl(point.explanation_vi)"></p>

                            <div x-show="point.examples.length">
                                <p class="label-eyebrow mb-2" x-text="t('examples', { count: point.examples.length })"></p>
                                <ul class="space-y-2">
                                    <template x-for="(e, k) in shownExamples" :key="k">
                                        <li class="flex items-start gap-2 rounded-xl bg-ground px-3 py-2 text-sm">
                                            <button type="button" class="mt-0.5 text-brand-600 hover:text-brand-700" x-on:click="speak(e)" :aria-label="t('listen_example')">
                                                <x-icon name="speaker" class="size-4" />
                                            </button>
                                            <span lang="en" x-html="hl(e)"></span>
                                        </li>
                                    </template>
                                </ul>
                                <button type="button" x-show="hiddenExamples" class="btn-quiet mt-2" x-on:click="gram.allExamples = !gram.allExamples"
                                    x-text="gram.allExamples ? t('fewer_examples') : t('more_examples', { count: hiddenExamples })"></button>
                            </div>

                            <div x-show="point.tip_vi" class="rounded-(--radius-control) border-l-4 border-warn bg-warn-soft px-4 py-3 text-sm text-ink">
                                <b>{{ __('flashcards.tip') }}</b> <span x-html="hl(point.tip_vi)"></span>
                            </div>
                        </div>
                    </template>

                    <template x-if="!point">
                        <div>
                            <h3 class="flex items-center gap-2 text-xl font-bold"><span aria-hidden="true">🎯</span> {{ __('flashcards.mixed_title') }}</h3>
                            <p class="mt-1 text-sm text-ink-muted">{{ __('flashcards.mixed_hint') }}</p>
                        </div>
                    </template>

                    {{-- Practice rounds: wrong answers come back first --}}
                    <div x-show="practiceItems.length" :class="point && 'border-t border-line pt-5'">
                        <template x-if="!gram.round">
                            <div class="rounded-2xl bg-brand-50 px-5 py-6 text-center">
                                <div class="text-4xl" aria-hidden="true">🎯</div>
                                <p class="mt-2 font-semibold" x-text="t('practice', { count: practiceItems.length })"></p>
                                <p class="mt-1 text-sm text-ink-muted" x-text="t('practice_intro', { count: roundSize })"></p>
                                <button type="button" class="btn-primary mt-4" x-on:click="practiceStart()">{{ __('flashcards.practice_start') }}</button>
                            </div>
                        </template>

                        <template x-if="asked">
                            <div>
                                <div class="mb-3 flex items-center justify-between text-sm">
                                    <span class="font-medium text-ink-muted" x-text="t('question_n', { n: gram.pos + 1, total: gram.round.length })"></span>
                                    <span class="font-semibold text-good" x-text="`✔ ${gram.correct}`"></span>
                                </div>
                                <p x-show="!point" class="mb-1 text-xs font-medium text-brand-700" x-text="asked.q.topic"></p>
                                <p lang="en" class="mb-4 text-lg font-semibold" x-html="hl(asked.q.prompt)"></p>
                                <div class="grid gap-2 sm:grid-cols-2">
                                    <template x-for="oi in asked.order" :key="oi">
                                        <button type="button" lang="en" :disabled="gram.picked !== null" x-on:click="practicePick(oi)"
                                            class="rounded-xl border px-4 py-2.5 text-left font-semibold transition" :class="practiceOptionClass(oi)"
                                            x-text="asked.q.options[oi]"></button>
                                    </template>
                                </div>
                                <div x-show="gram.picked !== null" class="fc-pop mt-4 space-y-3">
                                    <div class="rounded-xl px-4 py-3 text-sm" :class="gram.picked === asked.q.answer ? 'bg-good-soft' : 'bg-warn-soft'">
                                        <b x-text="gram.picked === asked.q.answer ? `🎯 ${t('correct')}` : `💭 ${t('right_answer', { answer: asked.q.options[asked.q.answer] })}`"></b>
                                        <p x-show="asked.q.explanation_vi" class="mt-1" x-html="hl(asked.q.explanation_vi)"></p>
                                    </div>
                                    <div class="flex justify-end">
                                        <button type="button" class="btn-primary" x-on:click="practiceNext()"
                                            x-text="gram.pos + 1 < gram.round.length ? t('next') : t('see_result')"></button>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <template x-if="practiceDone">
                            <div class="fc-pop rounded-2xl bg-brand-50 px-5 py-6 text-center">
                                <div class="text-5xl" aria-hidden="true" x-text="gram.correct === gram.round.length ? '🏆' : gram.correct >= gram.round.length / 2 ? '👏' : '💪'"></div>
                                <p class="mt-2 text-xl font-bold" x-text="t('practice_score', { correct: gram.correct, total: gram.round.length })"></p>
                                <p class="mt-1 text-sm text-ink-muted"
                                    x-text="gram.wrong.length ? t('left_wrong', { count: gram.wrong.length }) : (practiceItems.length - gram.seen.length) ? t('left_unseen', { count: practiceItems.length - gram.seen.length }) : t('all_done')"></p>
                                <button type="button" class="btn-primary mt-4" x-on:click="practiceStart()" x-text="t('practice_more', { count: roundSize })"></button>
                            </div>
                        </template>
                    </div>
                </article>

                <div x-show="point" class="mt-4 flex justify-between">
                    <button type="button" class="btn-secondary" :disabled="gram.index <= 0" x-on:click="showPoint(gram.index - 1)">
                        <x-icon name="arrow-left" class="size-4" /> {{ __('flashcards.previous') }}
                    </button>
                    <button type="button" class="btn-secondary" :disabled="gram.index >= grammar.length - 1" x-on:click="showPoint(gram.index + 1)">
                        {{ __('flashcards.following') }} <x-icon name="arrow-right" class="size-4" />
                    </button>
                </div>
            </section>
        </div>
    @endif
</div>
