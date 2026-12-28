@use('App\Actions\Mistakes\BuildClassMistakes')
@use('App\Enums\QuestionType')
@php $since = Illuminate\Support\Carbon::parse(BuildClassMistakes::SINCE)->format('d/m/Y'); @endphp
<div class="mx-auto max-w-4xl space-y-6">
    <div>
        <a href="{{ route('classrooms.show', $classroom) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-ink-muted transition hover:text-ink">
            <x-icon name="arrow-left" class="size-4" /> {{ __('classrooms.class_name', ['name' => $classroom->name]) }}
        </a>
        <header class="mt-4 page-header">
            <h1 class="page-title">{{ __('mistakes.class_title', ['name' => $classroom->name]) }}</h1>
            <p class="mt-1 max-w-prose text-sm text-ink-muted">{{ __('mistakes.class_subtitle') }}</p>
        </header>
    </div>

    @if (! $chosen)
        <p class="card p-8 text-center text-sm text-ink-muted">{{ __('mistakes.class_no_assignment') }}</p>
    @else
        <div>
            <label for="assignment" class="mb-1.5 block text-sm font-medium">{{ __('mistakes.class_choose') }}</label>
            <select id="assignment" wire:model.live="assignment" class="form-input">
                @foreach ($assignments as $option)
                    <option value="{{ $option->is($chosen) && $assignment === '' ? '' : $option->id }}">{{ __('mistakes.class_option', ['title' => $option->exercise->title(), 'count' => $option->attempts_count]) }}</option>
                @endforeach
            </select>
        </div>

        @if ($result['handedIn'] === 0)
            <p class="card p-8 text-center text-sm text-ink-muted">{{ __('mistakes.class_no_attempt', ['since' => $since]) }}</p>
        @else
            <p class="text-sm text-ink-muted">{{ __('mistakes.class_handed_in', ['count' => $result['handedIn'], 'total' => $studentCount, 'since' => $since]) }}</p>

            @if ($result['questions']->isEmpty())
                <p class="card p-8 text-center text-sm text-ink-muted">{{ __('mistakes.class_no_mistake') }}</p>
            @else
                <ol class="space-y-3">
                    @foreach ($result['questions'] as $row)
                        @php
                            $question = $row['question'];
                            $marks = $question->type === QuestionType::Pronunciation;
                            $share = round($row['wrong'] / $result['handedIn'] * 100);
                        @endphp
                        <li wire:key="question-{{ $question->id }}" class="card p-4 sm:p-5">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm font-semibold">
                                <span class="tabular-nums">{{ __('mistakes.class_wrong', ['wrong' => $row['wrong'], 'total' => $result['handedIn']]) }} ({{ $share }}%)</span>
                                <span class="h-2 w-28 overflow-hidden rounded-full bg-line" aria-hidden="true"><span class="block h-full bg-bad" style="width: {{ $share }}%"></span></span>
                                @if ($row['unclear'] > 0)
                                    <span class="pill bg-warn-soft text-ink">{{ __('mistakes.class_unclear', ['count' => $row['unclear']]) }}</span>
                                @endif
                            </div>
                            <p lang="en" class="mt-2 text-lg font-semibold whitespace-pre-line"><x-marked :text="$question->prompt" :marks="$marks" /></p>
                            @if ($row['answers']->isNotEmpty())
                                <p class="mt-2 text-sm text-ink-muted">{{ __('mistakes.class_answers') }}:</p>
                                <ul class="mt-1 flex flex-wrap gap-2 text-sm" lang="en">
                                    @foreach ($row['answers'] as $given => $times)
                                        <li class="rounded-md border border-line px-2.5 py-1"><x-marked :text="(string) $given" :marks="$marks" /> <span class="text-ink-muted tabular-nums">× {{ $times }}</span></li>
                                    @endforeach
                                </ul>
                            @endif
                            {{-- Closed at first, so the page can be put on the class screen. --}}
                            <details class="mt-3 text-sm">
                                <summary class="cursor-pointer font-semibold text-brand-700">{{ __('mistakes.class_show_answer') }}</summary>
                                <p class="mt-1 font-semibold text-good"><x-marked :text="$question->answer" :marks="$marks" lang="en" /></p>
                                @if ($question->explanation_vi) <p class="mt-1 text-ink-muted">{{ $question->explanation_vi }}</p> @endif
                                @if ($question->passage_quote)
                                    <blockquote class="mt-2 border-l-4 border-(--skill,var(--color-line-strong)) pl-3 text-sm">
                                        <span class="text-ink-muted">{{ __('skills.quote_from_passage') }}:</span>
                                        <span lang="en" class="whitespace-pre-line">{{ $question->passage_quote }}</span>
                                    </blockquote>
                                @endif
                            </details>
                        </li>
                    @endforeach
                </ol>
            @endif
        @endif
    @endif
</div>
