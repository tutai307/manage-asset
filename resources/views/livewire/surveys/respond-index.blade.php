<div class="space-y-6">
    <header class="page-header">
        <h1 class="page-title">{{ __('surveys.title') }}</h1>
        <p class="mt-1 text-sm text-ink-muted">{{ __(auth()->user()->role->canTeach() ? 'surveys.respond_subtitle' : 'surveys.respond_subtitle_student') }}</p>
    </header>

    @if ($surveys->isEmpty())
        <div class="card flex flex-col items-center p-10 text-center">
            <span class="grid size-14 place-items-center rounded-2xl bg-good-soft text-good">
                <x-icon name="check" class="size-7" />
            </span>
            <p class="mt-3 font-bold text-ink-muted">{{ __('surveys.none_respond') }}</p>
        </div>
    @else
        <ul class="space-y-3">
            @foreach ($surveys as $survey)
                <li wire:key="survey-{{ $survey->id }}" class="card flex flex-wrap items-center gap-4 p-4">
                    <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-brand-100 text-brand-700">
                        <x-icon name="pencil" class="size-6" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-base font-extrabold">{{ $survey->title }}</p>
                        <p class="mt-1 text-sm text-ink-subtle">{{ __('surveys.questions_count', ['count' => $survey->questions_count]) }}</p>
                    </div>
                    @if ($survey->answered)
                        <span class="pill bg-good text-white"><x-icon name="check" class="size-3.5" /> {{ __('surveys.done') }}</span>
                    @else
                        <span class="pill bg-warn-soft text-warn">{{ __('surveys.not_done') }}</span>
                        <a href="{{ route('surveys.show', $survey) }}" class="btn-primary">{{ __('surveys.start') }}</a>
                    @endif
                </li>
            @endforeach
        </ul>

        {{ $surveys->links() }}
    @endif
</div>
