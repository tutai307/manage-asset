<div data-survey-prompt>
    @if ($survey)
        <div wire:key="survey-prompt-{{ $survey->id }}" x-data="{ show: true }" x-show="show"
            class="fixed inset-0 z-50 grid place-items-center p-4" role="dialog" aria-modal="true" aria-labelledby="survey-prompt-title">
            <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm"></div>

            <div x-trap.noscroll="show" class="card relative w-full max-w-md p-6 text-center sm:p-8">
                <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-brand-100 text-brand-700">
                    <x-icon name="pencil" class="size-7" />
                </span>
                <h2 id="survey-prompt-title" class="mt-4 text-xl font-black">{{ __('surveys.prompt_title') }}</h2>
                <p class="mt-2 text-sm text-ink-muted">{{ __($student ? 'surveys.prompt_body_student' : 'surveys.prompt_body', ['title' => $survey->title]) }}</p>

                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    <button type="button" class="btn-secondary" x-on:click="show = false; $wire.later({{ $survey->id }})">{{ __('surveys.prompt_later') }}</button>
                    <a href="{{ route('surveys.show', $survey) }}" class="btn-primary px-8">{{ __('surveys.prompt_answer') }}</a>
                </div>
            </div>
        </div>
    @endif
</div>
