@use('App\Enums\QuestionType')
@use('App\Enums\SkillType')
@use('App\Models\Mistake')
<div class="mx-auto max-w-3xl space-y-8" data-skill="reading">
    <header class="page-header">
        <h1 class="page-title">{{ __('mistakes.title') }}</h1>
        <p class="mt-1 max-w-prose text-sm text-ink-muted learn:text-base learn:font-semibold">{{ __('mistakes.subtitle') }}</p>
    </header>

    @if ($open + $mastered === 0 && ! $current)
        <section class="card p-8 text-center">
            <x-companion :companion="auth()->user()->speakingCompanion()" class="mx-auto size-28" />
            <h2 class="section-title mt-3">{{ __('mistakes.empty_title') }}</h2>
            <p class="mx-auto mt-1 max-w-prose text-ink-muted">{{ __('mistakes.empty') }}</p>
            <a href="{{ route('assignments.index') }}" class="btn-primary mt-5">{{ __('nav.assigned') }}</a>
        </section>
    @else
        <dl class="card grid grid-cols-3 divide-x divide-line text-center">
            @foreach (['due' => $due, 'open' => $open, 'mastered' => $mastered] as $name => $count)
                <div class="flex flex-col-reverse px-2 py-4">
                    <dt class="text-xs font-semibold text-ink-muted sm:text-sm">{{ __("mistakes.stat_{$name}") }}</dt>
                    <dd @class(['text-3xl font-black tabular-nums', 'text-good' => $name === 'mastered'])>{{ $count }}</dd>
                </div>
            @endforeach
        </dl>

        @if ($current)
            @php
                $question = $current->question;
                $exercise = $question->exercise;
                $marks = $question->type === QuestionType::Pronunciation;
                $excerpt = $question->passageExcerpt();
                $position = ($feedback['correct'] ?? false) ? $doneToday : $doneToday + 1;
            @endphp
            {{-- A new key per question and state, so no answer is carried over to the next one. --}}
            <section wire:key="mistake-{{ $current->id }}-{{ $feedback ? 'answered' : 'open' }}" class="card p-5 sm:p-7" aria-labelledby="again">
                <div class="flex flex-wrap items-center justify-between gap-2 text-sm font-semibold text-ink-muted">
                    <h2 id="again" class="pill bg-(--skill) py-1 text-white">{{ __('mistakes.again_title') }}</h2>
                    <span class="tabular-nums">{{ __('mistakes.progress', ['n' => $position, 'total' => $doneToday + $due]) }}</span>
                </div>
                <p class="mt-3 text-sm text-ink-muted">{{ __('mistakes.from', ['title' => $exercise->title()]) }}</p>

                @if ($exercise->skill === SkillType::Listening)
                    <button type="button" x-data x-on:click="speakEnglish(@js($exercise->passage))" class="btn-skill mt-3"><x-icon name="speaker" class="size-5" /> {{ __('skills.play') }}</button>
                @endif

                {{-- The part of the text the question is about; what shows the answer is marked once the
                     student has answered. A listening script stays hidden until then. --}}
                @if ($excerpt && ($feedback || $exercise->skill !== SkillType::Listening))
                    <div class="mt-3 rounded-(--radius-control) bg-ground p-4">
                        <p class="text-sm font-bold">{{ __('skills.quote_from_passage') }}</p>
                        <p lang="en" class="mt-1 whitespace-pre-line"><x-quoted :text="$excerpt" :quotes="$feedback ? $question->quotes() : []" /></p>
                    </div>
                @endif
                @if (filled($exercise->passage) && $exercise->skill !== SkillType::Listening)
                    <details class="mt-3 rounded-(--radius-control) bg-ground p-4" @if (! $excerpt && ($question->type === QuestionType::TrueFalse || $exercise->skill === SkillType::Reading)) open @endif>
                        <summary class="cursor-pointer text-sm font-bold">{{ __('mistakes.passage') }}</summary>
                        <p lang="en" class="mt-2 whitespace-pre-line">{{ $exercise->passage }}</p>
                    </details>
                @endif
                @can('view', $exercise)
                    <x-exercise-pages :exercise="$exercise" class="mt-3" wire:key="pages-{{ $exercise->id }}" />
                @endcan

                <p lang="en" class="mt-4 text-lg font-extrabold">
                    @if ($question->type === QuestionType::Reorder && ! $feedback)
                        <span lang="{{ app()->getLocale() }}">{{ __('skills.reorder_tap') }}</span>
                    @else
                        <span class="whitespace-pre-line"><x-marked :text="$question->prompt" :marks="$marks" /></span>
                    @endif
                </p>

                @if ($feedback)
                    <div class="mt-5 rounded-(--radius-control) p-4 {{ $feedback['correct'] ? 'bg-good-soft' : 'bg-bad-soft' }}" role="status">
                        <p @class(['flex items-center gap-2 text-lg font-black', 'text-good' => $feedback['correct'], 'text-bad' => ! $feedback['correct']])>
                            <x-icon :name="$feedback['correct'] ? 'check' : 'x'" class="size-6" /> {{ $feedback['correct'] ? __('mistakes.correct') : __('mistakes.wrong') }}
                        </p>
                        @unless ($feedback['correct'])
                            <p class="mt-2"><span class="text-ink-muted">{{ __('skills.your_answer') }}:</span> <x-marked :text="$feedback['given']" :marks="$marks" lang="en" /></p>
                        @endunless
                        <p class="mt-1"><span class="text-ink-muted">{{ __('skills.correct_answer') }}:</span> <strong><x-marked :text="$question->answer" :marks="$marks" lang="en" /></strong></p>
                        @if ($question->explanation_vi)
                            <p lang="vi" class="mt-2 text-ink-muted">{{ $question->explanation_vi }}</p>
                        @endif
                        <p class="mt-2 text-sm font-semibold">{{ $current->mastered_at ? __('mistakes.mastered') : ($feedback['correct'] ? __('mistakes.comes_back', ['date' => $current->due_on->format('d/m')]) : __('mistakes.again_soon')) }}</p>
                    </div>
                    @unless ($current->mastered_at)
                        <div class="mt-4">
                            <button type="button" wire:click="toggleUnclear({{ $current->id }})" wire:loading.attr="disabled" aria-pressed="{{ $current->unclear_at ? 'true' : 'false' }}"
                                @class(['btn-secondary', 'border-warn bg-warn-soft' => $current->unclear_at])>
                                @if ($current->unclear_at) <x-icon name="check" class="size-4" /> {{ __('mistakes.unclear_on') }} @else {{ __('mistakes.unclear') }} @endif
                            </button>
                            <p class="mt-2 text-sm text-ink-muted">{{ __('mistakes.unclear_hint') }}</p>
                        </div>
                    @endunless
                    <button type="button" wire:click="next" wire:loading.attr="disabled" class="btn-primary mt-5 w-full py-3.5 text-base">{{ __('mistakes.next') }}</button>
                @else
                    <form wire:submit="submit({{ $current->id }})">
                        @include('livewire.skills.question-input', ['model' => 'answer', 'options' => $current->shuffledOptions()])
                        @error('answer') <p class="mt-2 text-sm text-bad" role="alert">{{ $message }}</p> @enderror
                        <button type="submit" wire:loading.attr="disabled" class="btn-primary mt-6 w-full py-3.5 text-base">{{ __('mistakes.check') }}</button>
                    </form>
                @endif
            </section>
        @else
            <section class="card flex flex-wrap items-center gap-4 p-5">
                <x-companion :companion="auth()->user()->speakingCompanion()" class="size-20 shrink-0" />
                <div class="min-w-0 flex-1 basis-56">
                    @if ($due > 0)
                        <p class="font-bold">{{ __('mistakes.enough', ['count' => $doneToday, 'left' => $due]) }}</p>
                        <button type="button" wire:click="goOn" class="btn-secondary mt-3">{{ __('mistakes.go_on') }}</button>
                    @else
                        <p class="font-bold">{{ $doneToday > 0 ? __('mistakes.all_done') : __('mistakes.nothing_due') }}</p>
                    @endif
                </div>
            </section>
        @endif

        @if ($mistakes->isNotEmpty())
            <section aria-labelledby="mistake-list">
                <h2 id="mistake-list" class="section-title mb-3">{{ __('mistakes.list_title') }}</h2>
                <ul class="card divide-y divide-line">
                    @foreach ($mistakes as $mistake)
                        <li wire:key="row-{{ $mistake->id }}" class="px-5 py-4">
                            <p lang="en" class="font-bold"><x-marked :text="$mistake->question->prompt" :marks="$mistake->question->type === QuestionType::Pronunciation" /></p>
                            <p class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-sm text-ink-muted">
                                <span>{{ $mistake->question->exercise->title() }}</span>
                                <span>{{ __('mistakes.step', ['done' => $mistake->step, 'total' => count(Mistake::WAITS)]) }}</span>
                                <span>{{ $mistake->due_on->toDateString() <= Mistake::today() ? __('mistakes.due_now') : __('mistakes.due_on', ['date' => $mistake->due_on->format('d/m')]) }}</span>
                                @if ($mistake->unclear_at) <span class="font-semibold text-warn">{{ __('mistakes.unclear_on') }}</span> @endif
                            </p>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-4">{{ $mistakes->links() }}</div>
            </section>
        @endif
    @endif
</div>
