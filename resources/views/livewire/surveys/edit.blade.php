<div class="space-y-6">
    <header class="page-header">
        <a href="{{ route('surveys.index') }}" class="inline-flex items-center gap-1 text-sm text-ink-muted hover:text-ink">
            <x-icon name="arrow-left" class="size-4" /> {{ __('surveys.back') }}
        </a>
        <h1 class="page-title mt-2">{{ __($survey ? 'surveys.edit_title' : 'surveys.create_title') }}</h1>
    </header>

    <form wire:submit="save" class="space-y-6">
        <section class="card space-y-4 p-5">
            <div>
                <label for="title" class="mb-1.5 block text-sm font-medium">{{ __('surveys.field_title') }}</label>
                <input wire:model="title" id="title" type="text" maxlength="200" class="form-input" required>
                @error('title') <p class="mt-1.5 text-sm text-bad">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="description" class="mb-1.5 block text-sm font-medium">{{ __('surveys.field_description') }}</label>
                <textarea wire:model="description" id="description" rows="3" maxlength="2000" class="form-input"></textarea>
                @error('description') <p class="mt-1.5 text-sm text-bad">{{ $message }}</p> @enderror
            </div>
            <div class="w-56">
                <label for="audience" class="mb-1.5 block text-sm font-medium">{{ __('surveys.field_audience') }}</label>
                <select wire:model="audience" id="audience" class="form-input">
                    @foreach ($audiences as $option)
                        <option value="{{ $option->value }}">{{ $option->label() }}</option>
                    @endforeach
                </select>
                @error('audience') <p class="mt-1.5 text-sm text-bad">{{ $message }}</p> @enderror
            </div>
        </section>

        <section class="space-y-3">
            <h2 class="section-title">{{ __('surveys.questions') }}</h2>
            @error('questions') <p class="text-sm text-bad">{{ $message }}</p> @enderror

            @foreach ($questions as $i => $question)
                <div wire:key="question-{{ $i }}" class="card space-y-3 p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm font-semibold">{{ __('surveys.question_n', ['n' => $i + 1]) }}</p>
                        <div class="flex items-center gap-1">
                            <button type="button" class="btn-quiet" wire:click="moveQuestion({{ $i }}, -1)" @disabled($loop->first) aria-label="{{ __('surveys.move_up') }}" title="{{ __('surveys.move_up') }}">↑</button>
                            <button type="button" class="btn-quiet" wire:click="moveQuestion({{ $i }}, 1)" @disabled($loop->last) aria-label="{{ __('surveys.move_down') }}" title="{{ __('surveys.move_down') }}">↓</button>
                            <button type="button" class="btn-quiet text-bad" wire:click="removeQuestion({{ $i }})" aria-label="{{ __('surveys.remove_question') }}" title="{{ __('surveys.remove_question') }}">
                                <x-icon name="trash" class="size-4" />
                            </button>
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-[12rem_1fr]">
                        <div>
                            <label for="type-{{ $i }}" class="mb-1.5 block text-sm font-medium">{{ __('surveys.field_type') }}</label>
                            <select wire:model.live="questions.{{ $i }}.type" id="type-{{ $i }}" class="form-input">
                                @foreach ($types as $type)
                                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="prompt-{{ $i }}" class="mb-1.5 block text-sm font-medium">{{ __('surveys.field_prompt') }}</label>
                            <input wire:model="questions.{{ $i }}.prompt" id="prompt-{{ $i }}" type="text" maxlength="500" class="form-input">
                            @error("questions.$i.prompt") <p class="mt-1.5 text-sm text-bad">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    @if (App\Enums\SurveyQuestionType::from($question['type'])->hasOptions())
                        <div>
                            <label for="options-{{ $i }}" class="mb-1.5 block text-sm font-medium">{{ __('surveys.field_options') }}</label>
                            <textarea wire:model="questions.{{ $i }}.options" id="options-{{ $i }}" rows="4" class="form-input"></textarea>
                            @error("questions.$i.options") <p class="mt-1.5 text-sm text-bad">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <div class="flex flex-wrap gap-5 text-sm">
                        <label class="inline-flex items-center gap-2">
                            <input wire:model="questions.{{ $i }}.required" type="checkbox" class="size-4 rounded border-line-strong text-brand-600 focus:ring-brand-100">
                            {{ __('surveys.field_required') }}
                        </label>
                        @if ($question['type'] === App\Enums\SurveyQuestionType::MultipleChoice->value)
                            <label class="inline-flex items-center gap-2">
                                <input wire:model="questions.{{ $i }}.allows_other" type="checkbox" class="size-4 rounded border-line-strong text-brand-600 focus:ring-brand-100">
                                {{ __('surveys.field_allows_other') }}
                            </label>
                        @endif
                    </div>
                </div>
            @endforeach

            @if (count($questions) < App\Livewire\Surveys\Edit::MAX_QUESTIONS)
                <button type="button" wire:click="addQuestion" class="btn-secondary"><x-icon name="plus" class="size-4" /> {{ __('surveys.add_question') }}</button>
            @endif
        </section>

        <div class="flex gap-3">
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="btn-primary">{{ __('surveys.save') }}</button>
            <a href="{{ route('surveys.index') }}" class="btn-quiet">{{ __('surveys.back') }}</a>
        </div>
    </form>
</div>
