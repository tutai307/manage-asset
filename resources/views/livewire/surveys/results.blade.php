<div class="space-y-6">
    <header class="page-header flex flex-wrap items-start justify-between gap-4">
        <div>
            <a href="{{ route('surveys.index') }}" class="inline-flex items-center gap-1 text-sm text-ink-muted hover:text-ink">
                <x-icon name="arrow-left" class="size-4" /> {{ __('surveys.back') }}
            </a>
            <h1 class="page-title mt-2">{{ $survey->title }}</h1>
            <p class="mt-1 text-sm text-ink-muted">
                {{ $survey->audience->label() }} · {{ $survey->status->label() }} ·
                <span class="font-semibold text-ink">{{ __('surveys.answered_of', ['answered' => $results['answered'], 'audience' => $results['audience']]) }}</span>
            </p>
        </div>
        <a href="{{ route('surveys.export', $survey) }}" class="btn-secondary"><x-icon name="download" class="size-4" /> {{ __('surveys.download_csv') }}</a>
    </header>

    @foreach ($results['questions'] as $row)
        @php($question = $row['question'])
        <section wire:key="result-{{ $question->id }}" class="card space-y-3 p-5">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="font-semibold">{{ $question->position }}. {{ $question->prompt }}</h2>
                <p class="text-xs text-ink-subtle">
                    {{ $question->type->label() }} · {{ __('surveys.answers_count', ['count' => $row['count']]) }}
                    @if ($row['mean'] !== null) · <span class="font-semibold text-ink">{{ __('surveys.mean') }}: {{ number_format($row['mean'], 2) }}</span> @endif
                </p>
            </div>

            @if ($row['count'] === 0)
                <p class="text-sm text-ink-subtle">{{ __('surveys.no_answers') }}</p>
            @elseif ($question->type === App\Enums\SurveyQuestionType::Text)
                <ul class="space-y-1.5 text-sm">
                    @foreach ($previews[$question->id] as $text)
                        <li class="rounded-md bg-ground px-3 py-2">{{ $text }}</li>
                    @endforeach
                </ul>
                @if ($row['count'] > App\Livewire\Surveys\Results::TEXT_PREVIEW && $questionId !== $question->id)
                    <button type="button" class="btn-quiet" wire:click="showAll({{ $question->id }})">{{ __('surveys.show_all') }}</button>
                @endif
                @if ($full && $questionId === $question->id)
                    <div class="border-t border-line pt-3">
                        <h3 class="mb-2 text-sm font-semibold">{{ __('surveys.text_answers') }}</h3>
                        <ul class="space-y-1.5 text-sm">
                            @foreach ($full as $answer)
                                <li wire:key="text-{{ $answer->id }}" class="rounded-md bg-ground px-3 py-2">{{ $answer->value }}</li>
                            @endforeach
                        </ul>
                        <div class="mt-3">{{ $full->links() }}</div>
                    </div>
                @endif
            @else
                @php($total = max(1, $row['count']))
                <dl class="space-y-1.5 text-sm">
                    @foreach ($row['tally'] as $label => $count)
                        <div class="grid grid-cols-[minmax(0,14rem)_1fr_3.5rem] items-center gap-3">
                            <dt class="truncate" title="{{ $question->type === App\Enums\SurveyQuestionType::Scale ? $label.' · '.__("surveys.scale.$label") : $label }}">
                                {{ $question->type === App\Enums\SurveyQuestionType::Scale ? $label.' · '.__("surveys.scale.$label") : $label }}
                            </dt>
                            <dd class="h-3 overflow-hidden rounded-full bg-ground" aria-hidden="true">
                                <span class="block h-full rounded-full bg-brand-600" style="width: {{ round($count / $total * 100, 1) }}%"></span>
                            </dd>
                            <dd class="text-right tabular-nums">{{ $count }} <span class="text-ink-subtle">({{ round($count / $total * 100) }}%)</span></dd>
                        </div>
                    @endforeach
                </dl>
                @if ($row['others'] > 0)
                    <p class="text-xs text-ink-subtle">{{ __('surveys.others_count', ['count' => $row['others']]) }}</p>
                @endif
            @endif
        </section>
    @endforeach
</div>
