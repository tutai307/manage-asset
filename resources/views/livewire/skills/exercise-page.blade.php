<div class="mx-auto max-w-3xl space-y-6" data-skill="{{ $exercise->skill->value }}">
    @if ($exercise->unit)
        <a href="{{ route('curriculum.show', $exercise->unit) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-ink-muted transition hover:text-ink learn:font-extrabold">
            <x-icon name="arrow-left" class="size-4" /> {{ $exercise->unit->label() }} · {{ $exercise->unit->title() }}
        </a>
    @else
        <a href="{{ route('assignments.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-ink-muted transition hover:text-ink learn:font-extrabold">
            <x-icon name="arrow-left" class="size-4" /> {{ auth()->user()->role->canTeach() ? __('nav.assignments') : __('nav.assigned') }}
        </a>
    @endif

    <header class="page-header">
        <p class="flex items-center gap-2 text-sm text-ink-muted">
            <span class="inline-flex items-center gap-1.5 learn:pill learn:bg-(--skill) learn:py-1 learn:text-[13px] learn:font-extrabold learn:text-white">
                <x-icon :name="$exercise->skill->icon()" class="size-4 text-(--skill-deep) learn:text-white" /> {{ $exercise->skill->label() }}
            </span>
            @if (auth()->user()->role->canTeach() && ($exercise->isTeacherOwned() || ! $exercise->status->isVisibleToStudents()) && ! $exercise->assignments()->exists())
                <span class="pill bg-warn-soft font-medium text-warn">{{ __('skills.not_assigned') }}</span>
            @endif
        </p>
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="page-title mt-1">{{ $exercise->title() }}</h1>
                <p class="mt-1 text-sm text-ink-muted learn:text-base learn:font-semibold">{{ $exercise->instructions() }}</p>
            </div>
            @can('update', $exercise)
                <a href="{{ route('exercises.edit', $exercise) }}" class="btn-secondary">
                    {{ __('skills.edit') }}
                </a>
            @endcan
        </div>
    </header>


    @can('assign', $exercise)
        <livewire:assignments.assign-panel :exercise-id="$exercise->id" :key="'assign-'.$exercise->id" />
    @endcan

    @if ($error)
        <p role="alert" class="rounded-(--radius-control) bg-bad-soft px-4 py-3 text-sm font-medium text-bad">{{ $error }}</p>
    @endif

    {{-- Listening: the text is read aloud and stays hidden until the student has answered --}}
    @if ($exercise->skill === App\Enums\SkillType::Listening)
        <section class="card p-5" x-data="{ revealed: false }">
            <div class="flex flex-wrap items-center gap-3">
                <button type="button" x-on:click="speakEnglish(@js($exercise->passage))" class="btn-skill learn:px-6 learn:py-3.5 learn:text-base">
                    <x-icon name="speaker" class="size-5" /> {{ __('skills.play') }}
                </button>
                <button type="button" x-on:click="stopSpeaking()" class="btn-secondary">{{ __('skills.stop') }}</button>
                <p class="text-sm text-ink-subtle">{{ __('skills.play_hint') }}</p>
            </div>

            <div class="mt-4">
                <button type="button" x-on:click="revealed = !revealed" class="btn-quiet">
                    <span x-show="!revealed">{{ __('skills.show_script') }}</span>
                    <span x-show="revealed" x-cloak>{{ __('skills.hide_script') }}</span>
                </button>
                <p lang="en" x-show="revealed" x-cloak class="mt-2 rounded-(--radius-control) bg-ground p-4 text-sm whitespace-pre-line learn:text-base">{{ $exercise->passage }}</p>
            </div>
        </section>
    @endif

    {{-- Reading: the passage is on the page --}}
    @if ($exercise->skill === App\Enums\SkillType::Reading)
        <section class="card p-5">
            {{-- On a phone the speaker sits above the passage, so the text keeps the full width. --}}
            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-start sm:justify-between">
                <p lang="en" class="max-w-prose text-[15px]/7 whitespace-pre-line learn:text-[17px]/8 learn:font-semibold">{{ $exercise->passage }}</p>
                <button type="button" x-on:click="speakEnglish(@js($exercise->passage))"
                    aria-label="{{ __('skills.play') }}"
                    class="grid size-9 shrink-0 self-end sm:self-auto place-items-center rounded-md text-ink-subtle transition hover:bg-(--skill-soft) hover:text-(--skill-deep) learn:size-11 learn:rounded-2xl learn:bg-(--skill) learn:text-white learn:shadow-[0_var(--lift)_0_var(--skill-deep)] learn:hover:bg-(--skill) learn:hover:text-white">
                    <x-icon name="speaker" class="size-5" />
                </button>
            </div>
        </section>
    @endif

    {{-- Writing: the task --}}
    @if ($exercise->skill === App\Enums\SkillType::Writing)
        <section class="card p-5">
            <p class="whitespace-pre-line learn:text-lg learn:font-bold">{{ $exercise->prompt() }}</p>
            @if ($exercise->min_words)
                <p class="mt-3 text-sm text-ink-subtle">{{ __('skills.min_words', ['count' => $exercise->min_words]) }}</p>
            @endif
        </section>
    @endif

    @if ($attempt)
        {{-- Result --}}
        @php($percent = $attempt->percentage())
        <section class="card overflow-hidden">
            @learn
                {{-- The companion reacts to the score; the words carry the meaning, not only the colour. --}}
                <div @class([
                    'rise flex items-center gap-4 px-5 py-5 sm:px-7',
                    'bg-good text-white' => $percent >= 70,
                    'bg-skill-language text-white' => $percent >= 40 && $percent < 70,
                    'bg-brand-600 text-white' => $percent < 40,
                ])>
                    <x-companion :companion="auth()->user()->companion ?? App\Enums\Companion::Miu" class="size-24 shrink-0 sm:size-28" />
                    <div class="min-w-0">
                        <p class="text-2xl font-black">{{ $percent >= 70 ? __('skills.result_great') : ($percent >= 40 ? __('skills.result_good') : __('skills.result_retry')) }}</p>
                        <p class="mt-1 text-4xl font-black tabular-nums">{{ $attempt->score }}/{{ $attempt->max_score }} <span class="text-xl opacity-80">· {{ $percent }}%</span></p>
                    </div>
                </div>
            @endlearn
            <header class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4 learn:hidden">
                <h2 class="font-semibold">{{ __('skills.result') }}</h2>
                <p class="flex items-baseline gap-2">
                    <span @class([
                        'text-2xl font-bold tabular-nums',
                        'text-good' => $attempt->percentage() >= 70,
                        'text-warn' => $attempt->percentage() >= 40 && $attempt->percentage() < 70,
                        'text-bad' => $attempt->percentage() < 40,
                    ])>{{ $attempt->score }}/{{ $attempt->max_score }}</span>
                    <span class="text-sm text-ink-subtle tabular-nums">{{ $attempt->percentage() }}%</span>
                </p>
            </header>

            @if ($attempt->feedback())
                <p class="border-b border-line bg-ground px-5 py-4 text-sm whitespace-pre-line">{{ $attempt->feedback() }}</p>
            @endif

            @if ($exercise->questions->isNotEmpty())
                <ol class="divide-y divide-line">
                    @foreach ($exercise->questions as $question)
                        @php($result = $attempt->answers[$question->id] ?? null)
                        <li wire:key="result-{{ $question->id }}" @class(['flex items-start gap-3 px-5 py-4', 'learn:bg-good-soft/50' => $result['correct'] ?? false, 'learn:bg-bad-soft/60' => ! ($result['correct'] ?? false)])>
                            <x-icon :name="($result['correct'] ?? false) ? 'check' : 'x'"
                                :class="($result['correct'] ?? false) ? 'mt-0.5 size-5 shrink-0 text-good' : 'mt-0.5 size-5 shrink-0 text-bad'" />
                            <div class="min-w-0 flex-1">
                                <p lang="en" class="text-sm font-medium learn:text-base learn:font-bold"><x-marked :text="$question->prompt" :marks="$question->type === App\Enums\QuestionType::Pronunciation" /></p>
                                <p class="mt-1 text-sm">
                                    <span class="text-ink-subtle">{{ __('skills.your_answer') }}:</span>
                                    <x-marked :text="$result['given'] ?? '—'" :marks="$question->type === App\Enums\QuestionType::Pronunciation" lang="en" />
                                </p>
                                @unless ($result['correct'] ?? false)
                                    <p class="text-sm">
                                        <span class="text-ink-subtle">{{ __('skills.correct_answer') }}:</span>
                                        <x-marked :text="$question->answer" :marks="$question->type === App\Enums\QuestionType::Pronunciation" lang="en" class="font-medium text-good" />
                                    </p>
                                    @if ($question->explanation_vi)
                                        <p class="mt-1 text-sm text-ink-muted">{{ $question->explanation_vi }}</p>
                                    @endif
                                @endunless
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif

            <div class="flex flex-wrap gap-2 border-t border-line px-5 py-4">
                <button type="button" wire:click="tryAgain" class="@learn btn-skill @else btn-secondary @endlearn">{{ __('skills.try_again') }}</button>
                @if ($exercise->unit)
                    <a href="{{ route('curriculum.show', $exercise->unit) }}" class="btn-quiet">{{ __('skills.back_to_unit') }}</a>
                @endif
            </div>
        </section>
    @elseif ($canAttempt)
        {{-- The exercise itself --}}
        <form wire:submit="submit" class="space-y-6">
            @if ($exercise->skill === App\Enums\SkillType::Writing)
                <div class="card p-5">
                    <label for="written" class="mb-2 block text-sm font-medium">{{ __('skills.your_writing') }}</label>
                    <textarea wire:model="written" id="written" rows="10" lang="en" class="form-input" placeholder="{{ __('skills.writing_placeholder') }}"></textarea>
                    @error('written') <p class="mt-1.5 text-sm text-bad">{{ $message }}</p> @enderror
                </div>
            @else
                <ol class="@learn space-y-4 @else card divide-y divide-line @endlearn">
                    @foreach ($exercise->questions as $index => $question)
                        <li wire:key="question-{{ $question->id }}" class="@learn card p-5 @else px-5 py-4 @endlearn">
                            <p lang="en" class="font-medium learn:flex learn:items-start learn:gap-3 learn:text-lg learn:font-extrabold">
                                <span class="text-ink-subtle tabular-nums learn:grid learn:size-8 learn:shrink-0 learn:place-items-center learn:rounded-full learn:bg-(--skill) learn:text-sm learn:font-black learn:text-white">{{ $index + 1 }}<span class="learn:hidden">.</span></span>
                                @if ($question->type === App\Enums\QuestionType::Reorder)
                                    <span lang="vi">{{ __('skills.reorder_tap') }}</span>
                                @else
                                    <x-marked :text="$question->prompt" :marks="$question->type === App\Enums\QuestionType::Pronunciation" />
                                @endif
                            </p>

                            @if ($question->type === App\Enums\QuestionType::Matching)
                                <select wire:model="answers.{{ $question->id }}" lang="en" aria-label="{{ $question->prompt }}" class="form-input mt-3 sm:max-w-sm">
                                    <option value="">{{ __('skills.choose') }}</option>
                                    @foreach ($question->options as $option)
                                        <option value="{{ $option }}">{{ $option }}</option>
                                    @endforeach
                                </select>
                            @elseif ($question->type === App\Enums\QuestionType::Reorder)
                                {{-- Tap the words in order; the sentence built so far is the answer --}}
                                <div x-data="{ words: @js($question->scrambledWords()), picked: [] }"
                                    x-init="$watch('picked', (p) => $wire.set('answers.{{ $question->id }}', p.map((i) => words[i]).join(' '), false))">
                                    <p lang="en" class="mt-3 flex min-h-11 flex-wrap items-center gap-1.5 rounded-md border border-dashed border-line-strong px-3 py-2 learn:min-h-14 learn:rounded-2xl learn:border">
                                        <template x-for="(i, position) in picked" :key="position">
                                            <button type="button" x-on:click="picked.splice(position, 1)" x-text="words[i]"
                                                class="rounded-md bg-(--skill) px-2.5 py-1 text-sm font-medium text-white learn:rounded-xl learn:px-3.5 learn:py-2 learn:text-base learn:font-extrabold learn:shadow-[0_var(--lift)_0_var(--skill-deep)]"></button>
                                        </template>
                                    </p>
                                    <div class="mt-2 flex flex-wrap items-center gap-1.5" lang="en">
                                        <template x-for="(word, i) in words" :key="i">
                                            <button type="button" x-show="! picked.includes(i)" x-on:click="picked.push(i)" x-text="word"
                                                class="rounded-md border border-line bg-surface px-2.5 py-1 text-sm font-medium transition hover:border-(--skill) learn:rounded-xl learn:border learn:px-3.5 learn:py-2 learn:text-base learn:font-extrabold learn:shadow-[0_var(--lift)_0_var(--color-line)]"></button>
                                        </template>
                                        <button type="button" x-show="picked.length" x-on:click="picked = []" class="btn-quiet text-xs">{{ __('skills.reorder_clear') }}</button>
                                    </div>
                                </div>
                            @elseif ($question->type->hasOptions())
                                <div class="mt-3 grid gap-2" role="group">
                                    @foreach ($question->options as $option)
                                        <label class="flex cursor-pointer items-center gap-3 rounded-md border border-line px-3.5 py-2.5 text-sm transition hover:bg-ground has-checked:border-brand-600 has-checked:bg-brand-50 learn:rounded-2xl learn:border learn:px-4 learn:py-3.5 learn:text-base learn:font-bold learn:shadow-[0_var(--lift)_0_var(--color-line)] learn:has-checked:border-(--skill) learn:has-checked:bg-(--skill-soft) learn:has-checked:shadow-[0_var(--lift)_0_var(--skill)]">
                                            <input type="radio" wire:model="answers.{{ $question->id }}" value="{{ $option }}"
                                                name="question-{{ $question->id }}" class="size-4 accent-brand-600 learn:size-5 learn:accent-(--skill)">
                                            <x-marked :text="$option" :marks="$question->type === App\Enums\QuestionType::Pronunciation" lang="en" />
                                        </label>
                                    @endforeach
                                </div>
                            @else
                                <input type="text" wire:model="answers.{{ $question->id }}" lang="en"
                                    aria-label="{{ __('skills.your_answer') }}"
                                    class="form-input mt-3" placeholder="{{ __('skills.type_answer') }}">
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif

            <button type="submit" wire:loading.attr="disabled" wire:target="submit" class="@learn btn-skill w-full px-8 py-4 text-base sm:w-auto @else btn-primary @endlearn">
                <span wire:loading.remove wire:target="submit">{{ __('skills.submit') }}</span>
                <span wire:loading wire:target="submit">{{ __('skills.marking') }}</span>
            </button>
        </form>
    @else
        <p class="card p-6 text-sm text-ink-muted">{{ __('skills.preview_only') }}</p>
    @endif

    @if ($previousAttempts->isNotEmpty())
        <section>
            <h2 class="label-eyebrow mb-2">{{ __('skills.previous_attempts') }}</h2>
            <ul class="card divide-y divide-line text-sm">
                @foreach ($previousAttempts as $previous)
                    <li wire:key="attempt-{{ $previous->id }}" class="flex items-center justify-between px-5 py-3">
                        <time datetime="{{ $previous->created_at->toIso8601String() }}" class="text-ink-muted">
                            {{ $previous->created_at->setTimezone(config('app.display_timezone'))->format('d/m/Y H:i') }}
                        </time>
                        <span class="font-semibold tabular-nums">{{ $previous->score }}/{{ $previous->max_score }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
