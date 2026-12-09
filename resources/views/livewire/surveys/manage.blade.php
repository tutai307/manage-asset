<div class="space-y-6">
    <header class="page-header flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="page-title">{{ __('surveys.manage_title') }}</h1>
            <p class="mt-1 text-sm text-ink-muted">{{ __('surveys.manage_subtitle') }}</p>
        </div>
        <a href="{{ route('surveys.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" /> {{ __('surveys.new') }}</a>
    </header>

    @error('status') <p class="rounded-md bg-bad-soft p-3 text-sm text-bad" role="alert">{{ $message }}</p> @enderror

    @if ($surveys->isEmpty())
        <p class="card p-8 text-center text-sm text-ink-muted">{{ __('surveys.none_manage') }}</p>
    @else
        <div class="card overflow-x-auto">
            <table class="data-table">
                <caption class="sr-only">{{ __('surveys.manage_title') }}</caption>
                <thead>
                    <tr>
                        <th scope="col" class="px-5 py-3 font-medium">{{ __('surveys.col_title') }}</th>
                        <th scope="col" class="px-5 py-3 font-medium">{{ __('surveys.col_audience') }}</th>
                        <th scope="col" class="px-5 py-3 font-medium">{{ __('surveys.col_status') }}</th>
                        <th scope="col" class="px-5 py-3 font-medium">{{ __('surveys.col_answered') }}</th>
                        <th scope="col" class="px-5 py-3"><span class="sr-only">{{ __('common.actions') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($surveys as $survey)
                        <tr wire:key="survey-{{ $survey->id }}">
                            <td class="px-5 py-3">
                                <p class="font-medium">{{ $survey->title }}</p>
                                <p class="text-xs text-ink-subtle">{{ __('surveys.questions_count', ['count' => $survey->questions_count]) }}</p>
                            </td>
                            <td class="px-5 py-3 text-ink-muted">{{ $survey->audience->label() }}</td>
                            <td class="px-5 py-3">
                                <span @class([
                                    'pill',
                                    'bg-ground text-ink-muted' => $survey->status === App\Enums\SurveyStatus::Draft,
                                    'bg-good-soft text-good' => $survey->status === App\Enums\SurveyStatus::Open,
                                    'bg-warn-soft text-warn' => $survey->status === App\Enums\SurveyStatus::Closed,
                                ])>{{ $survey->status->label() }}</span>
                            </td>
                            <td class="px-5 py-3 tabular-nums">{{ $survey->responses_count }}</td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                @if ($survey->isEditable())
                                    <a href="{{ route('surveys.edit', $survey) }}" class="btn-quiet">{{ __('surveys.edit') }}</a>
                                    <button type="button" class="btn-primary py-1.5" wire:click="changeStatus({{ $survey->id }}, 'open')"
                                        wire:confirm="{{ __('surveys.open_confirm', ['title' => $survey->title]) }}">{{ __('surveys.open') }}</button>
                                @elseif ($survey->isOpen())
                                    <button type="button" class="btn-secondary py-1.5" wire:click="changeStatus({{ $survey->id }}, 'closed')"
                                        wire:confirm="{{ __('surveys.close_confirm', ['title' => $survey->title]) }}">{{ __('surveys.close') }}</button>
                                @else
                                    <button type="button" class="btn-secondary py-1.5" wire:click="changeStatus({{ $survey->id }}, 'open')">{{ __('surveys.reopen') }}</button>
                                @endif
                                @unless ($survey->isEditable())
                                    <a href="{{ route('surveys.results', $survey) }}" class="btn-secondary py-1.5"><x-icon name="chart" class="size-4" /> {{ __('surveys.results') }}</a>
                                @endunless
                                <button type="button" class="btn-quiet" wire:click="duplicate({{ $survey->id }})">{{ __('surveys.duplicate') }}</button>
                                @can('delete', $survey)
                                    <button type="button" class="btn-quiet text-bad" wire:click="delete({{ $survey->id }})"
                                        wire:confirm="{{ __('surveys.delete_confirm', ['title' => $survey->title]) }}">{{ __('surveys.delete') }}</button>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div>{{ $surveys->links() }}</div>
    @endif
</div>
