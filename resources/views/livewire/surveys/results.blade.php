@php
    use App\Enums\SurveyQuestionType;

    $segment = [1 => 'bg-bad', 2 => 'bg-bad/45', 3 => 'bg-line-strong', 4 => 'bg-good/50', 5 => 'bg-good'];
    $levelTone = [1 => 'bg-bad-soft text-bad', 2 => 'bg-bad-soft text-bad', 3 => 'bg-ground text-ink-muted', 4 => 'bg-good-soft text-good', 5 => 'bg-good-soft text-good'];
    $rate = $results['audience'] > 0 ? (int) round($results['answered'] / $results['audience'] * 100) : 0;
@endphp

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

    <dl class="grid gap-4 sm:grid-cols-3">
        <div class="card p-4">
            <dt class="label-eyebrow">{{ __('surveys.answered_label') }}</dt>
            <dd class="mt-1 text-2xl font-bold tabular-nums">{{ $results['answered'] }} <span class="text-base font-medium text-ink-subtle">/ {{ $results['audience'] }}</span></dd>
        </div>
        <div class="card p-4">
            <dt class="label-eyebrow">{{ __('surveys.response_rate') }}</dt>
            <dd class="mt-1 text-2xl font-bold tabular-nums">{{ $rate }}%</dd>
            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-ground" aria-hidden="true">
                <span class="block h-full rounded-full bg-brand-600" style="width: {{ min(100, $rate) }}%"></span>
            </div>
        </div>
        <div class="card p-4">
            <dt class="label-eyebrow">{{ __('surveys.questions_label') }}</dt>
            <dd class="mt-1 text-2xl font-bold tabular-nums">{{ count($results['questions']) }}</dd>
        </div>
    </dl>

    @if ($scales->isNotEmpty())
        <section class="panel space-y-3">
            <div>
                <h2 class="panel-title">{{ __('surveys.summary_title') }}</h2>
                <p class="panel-hint">{{ __('surveys.summary_hint') }}</p>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <caption class="sr-only">{{ __('surveys.summary_title') }}</caption>
                    <thead>
                        <tr>
                            <th scope="col">{{ __('surveys.col_question') }}</th>
                            <th scope="col" class="text-right">{{ __('surveys.col_mean') }}</th>
                            <th scope="col">{{ __('surveys.col_level') }}</th>
                            <th scope="col" class="text-right">{{ __('surveys.col_agree') }}</th>
                            <th scope="col" class="text-right">{{ __('surveys.col_unsure') }}</th>
                            <th scope="col" class="text-right">{{ __('surveys.col_disagree') }}</th>
                            <th scope="col" class="text-right">{{ __('surveys.col_people') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($scales as $row)
                            <tr wire:key="summary-{{ $row['question']->id }}">
                                <td class="cell-wrap min-w-64">
                                    <a href="#question-{{ $row['question']->id }}" class="hover:text-brand-700 hover:underline">{{ $row['question']->position }}. {{ $row['question']->prompt }}</a>
                                </td>
                                <td class="text-right font-semibold tabular-nums">{{ number_format($row['mean'], 2) }}</td>
                                <td><span class="pill {{ $levelTone[$row['level']] }}">{{ __("surveys.scale.{$row['level']}") }}</span></td>
                                <td class="text-right tabular-nums">{{ $row['agree'] }}%</td>
                                <td class="text-right tabular-nums">{{ $row['unsure'] }}%</td>
                                <td class="text-right tabular-nums">{{ $row['disagree'] }}%</td>
                                <td class="text-right tabular-nums text-ink-muted">{{ $row['count'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($comparison && $comparison['rows'] !== [])
        <section class="panel space-y-3">
            <div>
                <h2 class="panel-title">{{ __('surveys.compare_title') }}</h2>
                <p class="panel-hint">{{ __('surveys.compare_hint', ['title' => $comparison['baseline']->title]) }}</p>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <caption class="sr-only">{{ __('surveys.compare_title') }}</caption>
                    <thead>
                        <tr>
                            <th scope="col">{{ __('surveys.col_question') }}</th>
                            <th scope="col" class="text-right">{{ __('surveys.col_before') }}</th>
                            <th scope="col" class="text-right">{{ __('surveys.col_after') }}</th>
                            <th scope="col" class="text-right">{{ __('surveys.col_change') }}</th>
                            <th scope="col" class="text-right">{{ __('surveys.col_agree_change') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($comparison['rows'] as $row)
                            <tr wire:key="compare-{{ $row['after']['question']->id }}">
                                <td class="cell-wrap min-w-64">{{ $row['prompt'] }}</td>
                                <td class="text-right tabular-nums">{{ $row['before']['mean'] === null ? '—' : number_format($row['before']['mean'], 2) }}</td>
                                <td class="text-right font-semibold tabular-nums">{{ $row['after']['mean'] === null ? '—' : number_format($row['after']['mean'], 2) }}</td>
                                <td class="text-right font-semibold tabular-nums">
                                    @if ($row['change'] === null)
                                        —
                                    @else
                                        <span aria-hidden="true">{{ $row['change'] > 0 ? '▲' : ($row['change'] < 0 ? '▼' : '•') }}</span>
                                        {{ ($row['change'] > 0 ? '+' : '').number_format($row['change'], 2) }}
                                    @endif
                                </td>
                                <td class="text-right tabular-nums text-ink-muted">{{ $row['before']['agree'] }}% → <span class="font-semibold text-ink">{{ $row['after']['agree'] }}%</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <h2 class="section-title pt-2">{{ __('surveys.details_title') }}</h2>

    @foreach ($results['questions'] as $row)
        @php($question = $row['question'])
        <section id="question-{{ $question->id }}" wire:key="result-{{ $question->id }}" class="card scroll-mt-6 space-y-3 p-5">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h3 class="font-semibold">{{ $question->position }}. {{ $question->prompt }}</h3>
                <p class="text-xs text-ink-subtle">
                    {{ $question->type->label() }} · {{ __('surveys.answers_count', ['count' => $row['count']]) }}
                    @if ($row['mean'] !== null) · <span class="font-semibold text-ink">{{ __('surveys.mean') }}: {{ number_format($row['mean'], 2) }}</span> @endif
                </p>
            </div>

            @if ($row['count'] === 0)
                <p class="text-sm text-ink-subtle">{{ __('surveys.no_answers') }}</p>
            @elseif ($question->type === SurveyQuestionType::Text)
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
                        <h4 class="mb-2 text-sm font-semibold">{{ __('surveys.text_answers') }}</h4>
                        <ul class="space-y-1.5 text-sm">
                            @foreach ($full as $answer)
                                <li wire:key="text-{{ $answer->id }}" class="rounded-md bg-ground px-3 py-2">{{ $answer->value }}</li>
                            @endforeach
                        </ul>
                        <div class="mt-3">{{ $full->links() }}</div>
                    </div>
                @endif
            @elseif ($question->type === SurveyQuestionType::Scale)
                @php($scaleTotal = max(1, array_sum($row['tally'])))
                <p class="text-sm">
                    <span class="font-semibold">{{ __('surveys.scale_summary', ['agree' => $row['agree'], 'unsure' => $row['unsure'], 'disagree' => $row['disagree']]) }}</span>
                    @if ($row['level'] !== null)
                        <span class="pill ml-1 {{ $levelTone[$row['level']] }}">{{ __("surveys.scale.{$row['level']}") }}</span>
                    @endif
                </p>
                <div class="flex h-4 overflow-hidden rounded-full bg-ground" aria-hidden="true">
                    @foreach ($row['tally'] as $point => $count)
                        @if ($count > 0)
                            <span class="{{ $segment[$point] }} h-full" style="width: {{ round($count / $scaleTotal * 100, 2) }}%" title="{{ $point }} · {{ __("surveys.scale.$point") }}: {{ $count }}"></span>
                        @endif
                    @endforeach
                </div>
                <dl class="grid grid-cols-2 gap-x-4 gap-y-1 text-xs sm:grid-cols-5">
                    @foreach ($row['tally'] as $point => $count)
                        <div class="flex items-center gap-1.5">
                            <span class="{{ $segment[$point] }} size-2.5 shrink-0 rounded-sm" aria-hidden="true"></span>
                            <dt class="truncate text-ink-muted" title="{{ __("surveys.scale.$point") }}">{{ $point }} · {{ __("surveys.scale.$point") }}</dt>
                            <dd class="ml-auto font-semibold tabular-nums sm:ml-1">{{ $count }} <span class="font-normal text-ink-subtle">({{ round($count / $scaleTotal * 100) }}%)</span></dd>
                        </div>
                    @endforeach
                </dl>
            @else
                @php($total = max(1, $row['count']))
                <dl class="space-y-1.5 text-sm">
                    @foreach ($row['tally'] as $label => $count)
                        <div class="grid grid-cols-[minmax(0,14rem)_1fr_3.5rem] items-center gap-3">
                            <dt class="truncate" title="{{ $label }}">{{ $label }}</dt>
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
