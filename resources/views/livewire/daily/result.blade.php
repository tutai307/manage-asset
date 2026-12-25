<div class="mx-auto max-w-2xl space-y-6">
    <section class="card overflow-hidden">
        <div class="rise flex items-center gap-4 bg-brand-600 px-5 py-6 text-white sm:px-7">
            @learn
                <x-companion :companion="auth()->user()->speakingCompanion()" class="size-24 shrink-0 sm:size-28" />
            @endlearn
            <div class="min-w-0">
                <h1 class="text-2xl font-black">{{ __('daily.result_title') }}</h1>
                @if ($total > 0)
                    <p class="mt-1 text-lg font-bold tabular-nums">{{ __('daily.result_score', ['score' => $score, 'total' => $total]) }}</p>
                @endif
                @learn
                    <p class="mt-2 flex items-center gap-1.5 text-sm font-bold"><x-icon name="fire" class="size-5" /> {{ trans_choice('daily.streak', $streak, ['count' => $streak]) }}</p>
                @endlearn
            </div>
        </div>

        <div class="p-5 sm:px-7">
            @if ($missed->isNotEmpty())
                <h2 class="section-title">{{ __('daily.result_missed') }}</h2>
                <p class="mt-1 text-sm text-ink-muted">{{ __('daily.result_missed_hint') }}</p>
                <ul class="mt-3 divide-y divide-line">
                    @foreach ($missed as $question)
                        <li class="py-3">
                            <p class="font-semibold whitespace-pre-line">{{ $question['prompt'] ?: __('daily.ask.'.$question['ask']) }}</p>
                            <p class="mt-0.5"><span class="text-ink-muted">{{ __('daily.right_answer') }}:</span> <strong class="text-good">{{ $question['answer'] }}</strong></p>
                            @if ($question['explanation_vi'])
                                <p lang="vi" class="mt-0.5 text-sm text-ink-muted">{{ $question['explanation_vi'] }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @elseif ($total > 0)
                <p class="font-semibold">{{ __('daily.result_perfect') }}</p>
            @endif

            <div class="mt-5 flex flex-wrap gap-3">
                <button type="button" wire:click="again" wire:loading.attr="disabled" class="btn-primary">{{ __('daily.again') }}</button>
                <a href="{{ route('daily.index', auth()->user()->role->canTeach() ? ['grade' => $unit->grade] : []) }}" class="btn-secondary">{{ __('daily.back') }}</a>
            </div>
        </div>
    </section>
</div>
