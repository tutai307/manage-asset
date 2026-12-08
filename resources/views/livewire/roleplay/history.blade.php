<div class="space-y-6">
    <header class="page-header">
        <h1 class="page-title">{{ __('nav.conversations') }}</h1>
        <p class="mt-1 text-sm text-ink-muted learn:text-base learn:font-semibold">{{ trans_choice('history.subtitle', $conversations->total(), ['count' => $conversations->total()]) }}</p>
    </header>

    @if ($conversations->isEmpty())
        <div class="card flex flex-col items-center p-10 text-center">
            <span class="hidden size-14 place-items-center rounded-2xl bg-skill-speaking-soft text-skill-speaking learn:grid">
                <x-icon name="chat" class="size-7" />
            </span>
            <p class="font-medium learn:mt-3 learn:text-lg learn:font-black">{{ __('dashboard.no_conversations') }}</p>
            <p class="mt-1 text-sm text-ink-muted">{{ __('dashboard.no_conversations_hint') }}</p>
            <a href="{{ route('topics.index') }}" class="btn-primary mt-5">{{ __('dashboard.start_learning') }}</a>
        </div>
    @else
        <ul class="@learn space-y-3 @else card divide-y divide-line @endlearn" wire:loading.class="opacity-60">
            @foreach ($conversations as $conversation)
                @php($turns = $conversation->student_turns)
                @php($max = App\Models\Conversation::MAX_STUDENT_TURNS)
                @php($done = $turns >= $max)
                <li wire:key="conversation-{{ $conversation->id }}">
                    <a href="{{ route('conversations.show', $conversation) }}"
                        class="flex items-center gap-4 transition @learn card p-4 hover:border-brand-200 active:translate-y-(--lift) active:shadow-none @else px-4 py-3 hover:bg-ground @endlearn">
                        <span class="text-lg learn:grid learn:size-12 learn:shrink-0 learn:place-items-center learn:rounded-2xl learn:bg-ground learn:text-2xl" aria-hidden="true">{{ $conversation->scenario->topic->emoji }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium learn:text-base learn:font-extrabold">{{ $conversation->scenario->title() }}</p>
                            <p class="truncate text-xs text-ink-subtle learn:text-sm learn:font-semibold">
                                {{ $conversation->scenario->topic->title() }} ·
                                <time datetime="{{ $conversation->updated_at->toIso8601String() }}">{{ $conversation->updated_at->setTimezone(config('app.display_timezone'))->format('d/m/Y H:i') }}</time>
                            </p>
                        </div>
                        <span @class([
                            'pill hidden font-medium sm:inline-flex learn:font-extrabold',
                            'bg-good-soft text-good' => $done,
                            'bg-ground text-ink-muted' => ! $done,
                        ])>
                            {{ $done ? __('history.finished') : __('history.in_progress', ['used' => $turns, 'max' => $max]) }}
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>

        {{ $conversations->links() }}
    @endif
</div>
