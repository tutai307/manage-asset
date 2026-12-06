@php
    $student = auth()->user();
    $companion = $student->companion ?? App\Enums\Companion::Miu;
    $maxTurns = App\Models\Conversation::MAX_STUDENT_TURNS;

    // One clear next step: what the teacher is waiting for, then what was left half-way, then something new.
    $unfinished = $recentConversations->first(fn ($c) => $c->student_turns < $maxTurns);
    $nextAssignment = $pendingAssignments->first();
    $nextTopic = $suggestedTopics->first();

    [$nextText, $nextLabel, $nextUrl] = match (true) {
        $nextAssignment !== null => [__('dashboard.next_assignment', ['title' => $nextAssignment->exercise->title()]), __('dashboard.cta_assignment'), route('exercises.show', $nextAssignment->exercise)],
        $unfinished !== null => [__('dashboard.next_conversation', ['title' => $unfinished->scenario->title()]), __('dashboard.cta_continue'), route('conversations.show', $unfinished)],
        $nextTopic !== null => [__('dashboard.next_topic', ['title' => $nextTopic->title()]), __('dashboard.cta_topic'), route('topics.show', $nextTopic)],
        default => [__('dashboard.next_curriculum'), __('dashboard.cta_curriculum'), route('curriculum.index')],
    };
@endphp

<div class="space-y-8 sm:space-y-10">
    {{-- Greeting: the student's own companion, their streak and the next step. --}}
    <section class="rise relative overflow-hidden rounded-[2rem] bg-brand-600 text-white shadow-[0_var(--lift)_0_var(--color-brand-800)]">
        <div class="relative z-10 max-w-xl px-6 py-7 sm:px-9 sm:py-9">
            <p @class([
                'pill mb-4 py-1 text-[13px] font-extrabold whitespace-normal',
                'bg-skill-language text-white' => $streak > 0,
                'bg-brand-700 text-brand-100' => $streak <= 0,
            ])>
                <x-icon name="fire" class="size-4" />
                {{ $streak > 0 ? trans_choice('dashboard.streak', $streak, ['count' => $streak]) : __('dashboard.streak_start') }}
            </p>

            <h1 class="text-3xl font-black tracking-tight sm:text-4xl">
                {{ __('dashboard.hello_name', ['name' => Illuminate\Support\Str::afterLast($student->name, ' ')]) }}
            </h1>
            <p class="mt-2 max-w-md text-base font-semibold text-brand-100 sm:text-lg">{{ $nextText }}</p>

            <a href="{{ $nextUrl }}"
                class="btn mt-6 bg-white px-6 text-base text-brand-700 shadow-[0_var(--lift)_0_var(--color-brand-800)] hover:bg-brand-50">
                {{ $nextLabel }}
                <x-icon name="arrow-right" class="size-5" />
            </a>
        </div>

        <x-companion :companion="$companion"
            class="pointer-events-none absolute -right-6 -bottom-8 size-44 opacity-90 sm:right-4 sm:bottom-[-1.5rem] sm:size-60 sm:opacity-100" />
    </section>

    {{-- Progress: four numbers, each in its own colour. --}}
    <section aria-label="{{ __('dashboard.your_progress') }}">
        <dl class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            @foreach ([
                ['brand', 'book', __('dashboard.stat_topics'), $stats['topics'], '/ '.$totalTopics],
                ['speaking', 'chat', __('dashboard.stat_roleplays'), $stats['roleplays'], null],
                ['writing', 'send', __('dashboard.stat_messages'), $stats['messages'], null],
                ['language', 'eye', __('dashboard.stat_reveals'), $stats['reveals'], null],
            ] as [$tone, $icon, $label, $value, $suffix])
                <div data-skill="{{ $tone }}" class="card flex items-center gap-3.5 p-4">
                    <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-(--skill-soft) text-(--skill)">
                        <x-icon :name="$icon" class="size-6" />
                    </span>
                    <div class="flex min-w-0 flex-col">
                        <dt class="order-2 text-[13px] leading-tight font-bold text-ink-muted">{{ $label }}</dt>
                        <dd class="order-1 flex items-baseline gap-1">
                            <span class="text-2xl font-black tabular-nums">{{ $value }}</span>
                            @if ($suffix)
                                <span class="text-sm font-bold text-ink-subtle tabular-nums">{{ $suffix }}</span>
                            @endif
                        </dd>
                    </div>
                </div>
            @endforeach
        </dl>
    </section>

    @if ($pendingAssignments->isNotEmpty())
        <section aria-labelledby="assigned-title">
            <div class="mb-3 flex items-center justify-between gap-4">
                <h2 id="assigned-title" class="flex items-center gap-2.5 text-xl font-black">
                    {{ __('assignments.student_title') }}
                    <span class="pill bg-bad text-white">{{ __('dashboard.assigned_count', ['count' => $pendingAssignments->count()]) }}</span>
                </h2>
                <a href="{{ route('assignments.index') }}" class="btn-quiet">{{ __('dashboard.see_all') }}</a>
            </div>
            <ul class="space-y-3">
                @foreach ($pendingAssignments as $assignment)
                    @php($skill = $assignment->exercise->skill)
                    <li wire:key="pending-{{ $assignment->id }}" data-skill="{{ $skill->value }}" class="card flex flex-wrap items-center gap-4 p-4">
                        <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-(--skill) text-white shadow-[0_var(--lift)_0_var(--skill-deep)]">
                            <x-icon :name="$skill->icon()" class="size-6" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-base font-extrabold">{{ $assignment->exercise->title() }}</p>
                            <p class="mt-0.5 flex flex-wrap items-center gap-2 text-sm">
                                <span class="pill bg-(--skill-soft) text-(--skill-deep)">{{ $skill->label() }}</span>
                                <span @class(['font-bold', 'text-bad' => $assignment->isOverdue(), 'text-ink-subtle' => ! $assignment->isOverdue()])>
                                    {{ $assignment->due_at ? __('assignments.due_on', ['date' => $assignment->due_at->setTimezone(config('app.display_timezone'))->format('d/m H:i')]) : __('assignments.no_due') }}
                                </span>
                            </p>
                        </div>
                        <a href="{{ route('exercises.show', $assignment->exercise) }}" class="btn-skill">{{ __('assignments.open') }}</a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="grid gap-8 lg:grid-cols-5">
        <section class="lg:col-span-3" aria-labelledby="continue-title">
            <div class="mb-3 flex items-center justify-between gap-4">
                <h2 id="continue-title" class="text-xl font-black">{{ __('dashboard.continue') }}</h2>
                <a href="{{ route('conversations.index') }}" class="btn-quiet">{{ __('dashboard.see_all') }}</a>
            </div>

            @if ($recentConversations->isEmpty())
                <div class="card flex flex-col items-center p-8 text-center">
                    <span class="grid size-14 place-items-center rounded-2xl bg-skill-speaking-soft text-skill-speaking">
                        <x-icon name="chat" class="size-7" />
                    </span>
                    <p class="mt-3 text-lg font-extrabold">{{ __('dashboard.no_conversations') }}</p>
                    <p class="mt-1 text-sm font-semibold text-ink-muted">{{ __('dashboard.no_conversations_hint') }}</p>
                    <a href="{{ route('topics.index') }}" class="btn-primary mt-5">{{ __('dashboard.start_learning') }}</a>
                </div>
            @else
                <ul class="space-y-3">
                    @foreach ($recentConversations as $conversation)
                        @php($progress = min(100, round($conversation->student_turns / $maxTurns * 100)))
                        <li wire:key="recent-{{ $conversation->id }}">
                            <a href="{{ route('conversations.show', $conversation) }}" class="card flex items-center gap-4 p-4 transition hover:border-brand-200 active:translate-y-(--lift) active:shadow-none">
                                <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-ground text-2xl" aria-hidden="true">{{ $conversation->scenario->topic->emoji }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-extrabold">{{ $conversation->scenario->title() }}</p>
                                    <p class="truncate text-sm font-semibold text-ink-subtle">
                                        {{ $conversation->scenario->topic->title() }} · {{ $conversation->updated_at->locale(app()->getLocale())->diffForHumans() }}
                                    </p>
                                    <div class="mt-2 flex items-center gap-2.5">
                                        <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-line" role="progressbar" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ __('roleplay.turns_label') }}">
                                            <div class="h-full rounded-full bg-skill-speaking" style="width: {{ $progress }}%"></div>
                                        </div>
                                        <span class="text-xs font-extrabold text-ink-subtle tabular-nums">{{ $conversation->student_turns }}/{{ $maxTurns }}</span>
                                    </div>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="lg:col-span-2" aria-labelledby="suggested-title">
            <h2 id="suggested-title" class="mb-3 text-xl font-black">{{ __('dashboard.suggested') }}</h2>

            @if ($suggestedTopics->isEmpty())
                <p class="card p-6 text-sm font-semibold text-ink-muted">{{ __('dashboard.all_topics_done') }}</p>
            @else
                <ul class="space-y-3">
                    @foreach ($suggestedTopics as $topic)
                        <li wire:key="suggested-{{ $topic->id }}">
                            <a href="{{ route('topics.show', $topic) }}" class="card flex items-center gap-4 p-4 transition hover:border-brand-200 active:translate-y-(--lift) active:shadow-none">
                                <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-brand-50 text-2xl" aria-hidden="true">{{ $topic->emoji }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-extrabold">{{ $topic->title() }}</p>
                                    <p class="text-sm font-semibold text-ink-subtle">{{ trans_choice('topics.pattern_count', $topic->sentence_patterns_count, ['count' => $topic->sentence_patterns_count]) }}</p>
                                </div>
                                <x-icon name="arrow-right" class="size-5 text-brand-600" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>
