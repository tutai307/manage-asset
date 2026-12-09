<div class="mx-auto max-w-3xl space-y-6">
    <header class="page-header">
        <a href="{{ route('surveys.index') }}" class="inline-flex items-center gap-1 text-sm text-ink-muted hover:text-ink">
            <x-icon name="arrow-left" class="size-4" /> {{ __('surveys.title') }}
        </a>
        <h1 class="page-title mt-2">{{ $survey->title }}</h1>
        @if ($survey->description)
            <p class="mt-2 text-sm whitespace-pre-line text-ink-muted">{{ $survey->description }}</p>
        @endif
    </header>

    @if ($answered)
        <p class="card p-8 text-center font-semibold text-ink-muted">{{ __('surveys.already_answered') }}</p>
    @elseif (! $survey->isOpen())
        <p class="card p-8 text-center font-semibold text-ink-muted">{{ __('surveys.not_available') }}</p>
    @else
        <form wire:submit="submit" class="space-y-4">
            @foreach ($questions as $question)
                @php($error = $errors->first("answers.{$question->id}"))
                <fieldset wire:key="q-{{ $question->id }}" @class(['card space-y-3 p-5', 'ring-2 ring-bad/50' => $error])
                    @if ($error) aria-invalid="true" aria-describedby="err-{{ $question->id }}" @endif>
                    <legend class="contents">
                        <span class="block font-bold">
                            {{ $question->position }}. {{ $question->prompt }}
                            @if ($question->required) <span class="text-bad" title="{{ __('surveys.required_mark') }}">*</span> @endif
                        </span>
                    </legend>

                    @switch($question->type)
                        @case(App\Enums\SurveyQuestionType::Scale)
                            <div class="grid gap-2 sm:grid-cols-5">
                                @foreach (App\Enums\SurveyQuestionType::SCALE_POINTS as $point)
                                    <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-line p-2.5 text-sm has-checked:border-brand-600 has-checked:bg-brand-50 sm:flex-col sm:text-center">
                                        <input type="radio" wire:model="answers.{{ $question->id }}" value="{{ $point }}" class="size-4 text-brand-600 focus:ring-brand-100">
                                        <span><span class="font-extrabold">{{ $point }}</span> · {{ __("surveys.scale.$point") }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @break

                        @case(App\Enums\SurveyQuestionType::SingleChoice)
                            <div class="space-y-2">
                                @foreach ($question->choices() as $choice)
                                    <label class="flex cursor-pointer items-center gap-2 text-sm">
                                        <input type="radio" wire:model="answers.{{ $question->id }}" value="{{ $choice }}" class="size-4 text-brand-600 focus:ring-brand-100">
                                        {{ $choice }}
                                    </label>
                                @endforeach
                            </div>
                            @break

                        @case(App\Enums\SurveyQuestionType::MultipleChoice)
                            <div class="space-y-2">
                                @foreach ($question->choices() as $choice)
                                    <label class="flex cursor-pointer items-center gap-2 text-sm">
                                        <input type="checkbox" wire:model="answers.{{ $question->id }}" value="{{ $choice }}" class="size-4 rounded border-line-strong text-brand-600 focus:ring-brand-100">
                                        {{ $choice }}
                                    </label>
                                @endforeach
                                @if ($question->allows_other)
                                    <label class="flex items-center gap-2 text-sm">
                                        <span class="shrink-0">{{ __('surveys.other') }}:</span>
                                        <input type="text" wire:model="others.{{ $question->id }}" maxlength="500" placeholder="{{ __('surveys.other_placeholder') }}" class="form-input">
                                    </label>
                                @endif
                            </div>
                            @break

                        @default
                            <textarea wire:model="answers.{{ $question->id }}" rows="3" maxlength="2000" placeholder="{{ __('surveys.text_placeholder') }}" class="form-input" aria-label="{{ $question->prompt }}"></textarea>
                    @endswitch

                    @if ($error) <p id="err-{{ $question->id }}" class="text-sm text-bad">{{ $error }}</p> @endif
                </fieldset>
            @endforeach

            @if ($errors->any())
                <p class="rounded-xl bg-bad-soft p-3 text-sm font-semibold text-bad" role="alert">{{ $errors->has('answers') ? $errors->first('answers') : __('surveys.errors_above') }}</p>
            @endif

            <button type="submit" wire:loading.attr="disabled" wire:target="submit" class="btn-primary w-full sm:w-auto">{{ __('surveys.submit') }}</button>
        </form>
    @endif
</div>
