@php
    $student = auth()->user();
    $companion = $student->speakingCompanion();
    $maxTurns = App\Models\Conversation::MAX_STUDENT_TURNS;
    $current = $program['current'];
    $currentUnit = $current['unit'] ?? null;
    $plan = $program['plan'];
    $unitCount = $program['units']->count();

    // AM-042: what the teacher is waiting for comes first, then today's task in the programme.
    $nextAssignment = $pendingAssignments->first();
    $firstTask = $plan[0] ?? null;

    [$nextText, $nextLabel, $nextUrl] = match (true) {
        $nextAssignment !== null => [__('dashboard.next_assignment', ['title' => $nextAssignment->exercise->title()]), __('dashboard.cta_assignment'), route('exercises.show', $nextAssignment->exercise)],
        $currentUnit !== null && $current['done'] => [__('dashboard.today_unit_done', ['unit' => $currentUnit->label()]), __('dashboard.cta_today'), $firstTask['url'] ?? route('curriculum.show', $currentUnit)],
        $currentUnit !== null => [__('dashboard.today_unit', ['unit' => $currentUnit->label(), 'title' => $currentUnit->title()]), __('dashboard.cta_today'), $firstTask['url'] ?? route('curriculum.show', $currentUnit)],
        default => [__('dashboard.next_curriculum'), __('dashboard.cta_curriculum'), route('curriculum.index')],
    };

    $unfinished = $recentConversations->first(fn ($c) => $c->student_turns < $maxTurns);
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

    {{-- AM-068: the student's own mistakes, due again today. --}}
    <a href="{{ route('mistakes.index') }}" data-skill="brand" class="card flex items-center gap-4 p-4 transition hover:border-(--skill) active:translate-y-(--lift) active:shadow-none">
        <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-(--skill) text-white shadow-[0_var(--lift)_0_var(--skill-deep)]">
            <x-icon name="bookmark" class="size-6" />
        </span>
        <span class="min-w-0 flex-1">
            <span class="block text-lg font-black">{{ __('mistakes.title') }}</span>
            <span class="block text-sm font-semibold text-ink-muted">{{ $mistakesDue > 0 ? __('mistakes.due_today', ['count' => $mistakesDue]) : __('mistakes.none_due') }}</span>
        </span>
        <x-icon name="arrow-right" class="size-5 text-(--skill-deep)" />
    </a>

    {{-- AM-066: the short daily round. --}}
    @if ($dailyDone !== null)
        <a href="{{ route('daily.index') }}" data-skill="brand" class="card flex items-center gap-4 p-4 transition hover:border-(--skill) active:translate-y-(--lift) active:shadow-none">
            <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-(--skill) text-white shadow-[0_var(--lift)_0_var(--skill-deep)]">
                <x-icon name="replay" class="size-6" />
            </span>
            <span class="min-w-0 flex-1">
                <span class="block text-lg font-black">{{ __('daily.title') }}</span>
                <span class="block text-sm font-semibold text-ink-muted">{{ $dailyDone > 0 ? __('daily.today_done', ['count' => $dailyDone]) : __('daily.subtitle') }}</span>
            </span>
            <x-icon name="arrow-right" class="size-5 text-(--skill-deep)" />
        </a>
    @endif

    {{-- Work the teacher assigned, nearest due date first. --}}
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
                    @php $skill = $assignment->exercise->skill; @endphp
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
        {{-- Today's tasks in the unit being studied. --}}
        <section class="lg:col-span-3" aria-labelledby="today-title">
            <div class="mb-3 flex items-baseline justify-between gap-4">
                <h2 id="today-title" class="text-xl font-black">{{ __('dashboard.today_title') }}</h2>
                @if ($currentUnit)
                    <span class="text-sm font-bold text-ink-subtle">{{ __('dashboard.today_in_unit', ['unit' => $currentUnit->label()]) }}</span>
                @endif
            </div>

            @if ($plan === [])
                <p class="card p-6 text-sm font-semibold text-ink-muted">{{ __('dashboard.today_nothing') }}</p>
            @else
                <ul class="space-y-3">
                    @foreach ($plan as $task)
                        @php
                            [$tone, $icon, $title, $hint] = match ($task['kind']) {
                                'words' => ['language', 'sparkles', __('dashboard.task_words', ['count' => $task['count']]), __('dashboard.task_words_hint')],
                                'quiz' => ['language', 'check', __('dashboard.task_quiz', ['stars' => $task['stars']]), __('dashboard.task_quiz_hint')],
                                'exercise' => [$task['exercise']->skill->value, $task['exercise']->skill->icon(), $task['exercise']->title(), __('dashboard.task_exercise_hint', ['skill' => $task['exercise']->skill->label()])],
                                'speaking' => ['speaking', 'chat', __('dashboard.task_speaking', ['title' => $task['topic']->title()]), __('dashboard.task_speaking_hint')],
                                'next_unit' => ['brand', 'academic', __('dashboard.task_next_unit', ['unit' => $task['unit']->label(), 'title' => $task['unit']->title()]), __('dashboard.task_next_unit_hint')],
                            };
                        @endphp
                        <li wire:key="task-{{ $loop->index }}" data-skill="{{ $tone }}">
                            <a href="{{ $task['url'] }}" class="card flex items-center gap-4 p-4 transition hover:border-(--skill) active:translate-y-(--lift) active:shadow-none">
                                <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-(--skill) text-white shadow-[0_var(--lift)_0_var(--skill-deep)]">
                                    <x-icon :name="$icon" class="size-6" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="font-extrabold">{{ $title }}</p>
                                    <p class="text-sm font-semibold text-ink-subtle">{{ $hint }}</p>
                                </div>
                                <x-icon name="arrow-right" class="size-5 text-(--skill-deep)" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Progress: four numbers about the programme. --}}
        <section class="lg:col-span-2" aria-label="{{ __('dashboard.your_progress') }}">
            <h2 class="mb-3 text-xl font-black">{{ __('dashboard.your_progress') }}</h2>
            <dl class="grid grid-cols-2 gap-3">
                @foreach ([
                    ['brand', 'academic', __('dashboard.stat_units'), $stats['units'], '/ '.$unitCount],
                    ['language', 'sparkles', __('dashboard.stat_words'), $stats['words'], null],
                    ['reading', 'check', __('dashboard.stat_exercises'), $stats['exercises'], null],
                    ['speaking', 'chat', __('dashboard.stat_roleplays'), $stats['roleplays'], null],
                ] as [$tone, $icon, $label, $value, $suffix])
                    <div data-skill="{{ $tone }}" class="card flex flex-col gap-2 p-4">
                        <span class="grid size-10 place-items-center rounded-xl bg-(--skill-soft) text-(--skill)">
                            <x-icon :name="$icon" class="size-5" />
                        </span>
                        <div class="flex flex-col">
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

            {{-- AM-053: the latest badges. --}}
            <a href="{{ route('achievements.index') }}" class="card mt-4 flex items-center gap-3 p-4 transition hover:border-brand-200" data-skill="language">
                @if ($latestBadges->isEmpty())
                    <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-(--skill-soft) text-(--skill)"><x-icon name="trophy" class="size-6" /></span>
                @else
                    <span class="flex shrink-0 -space-x-3">
                        @foreach ($latestBadges as $badge)
                            <x-achievement.medal :badge="$badge->achievement" :emoji="$badge->emoji()" class="size-11" />
                        @endforeach
                    </span>
                @endif
                <span class="min-w-0 flex-1">
                    <span class="block font-black">{{ __('achievements.title') }}</span>
                    <span class="block text-sm font-semibold text-ink-muted">{{ __('achievements.earned_count', ['count' => $badgeCount, 'total' => count(App\Enums\Achievement::earnable())]) }}</span>
                </span>
                <x-icon name="arrow-right" class="size-5 text-(--skill-deep)" />
            </a>

            {{-- The class streak race: who has practised the most days in a row. --}}
            @if ($race)
                <div class="card mt-4 p-4" data-skill="language" aria-labelledby="race-title">
                    <h3 id="race-title" class="flex items-center gap-2 font-black">
                        <x-icon name="fire" class="size-5 text-(--skill)" />
                        {{ __('dashboard.race_title', ['class' => $race['classroom']]) }}
                    </h3>

                    @if ($race['leaders']->isEmpty())
                        <p class="mt-2 text-sm font-semibold text-ink-muted">{{ __('dashboard.race_empty') }}</p>
                    @else
                        <ol class="mt-3 space-y-1.5">
                            @foreach ($race['leaders'] as $row)
                                <li wire:key="race-{{ $row['id'] }}" @class([
                                    'flex items-center gap-3 rounded-xl px-3 py-2 text-sm',
                                    'bg-(--skill-soft) font-extrabold' => $row['id'] === $race['me']['id'],
                                    'font-semibold' => $row['id'] !== $race['me']['id'],
                                ])>
                                    <span class="w-6 text-center font-black tabular-nums">{{ match ($row['rank']) { 1 => '🥇', 2 => '🥈', 3 => '🥉', default => $row['rank'] } }}</span>
                                    <a href="{{ route('classmates.show', $row['id']) }}" class="min-w-0 flex-1 truncate hover:underline">{{ $row['name'] }}@if ($row['id'] === $race['me']['id']) <span class="text-ink-subtle">({{ __('dashboard.race_you') }})</span>@endif</a>
                                    <span class="flex items-center gap-1 font-black tabular-nums text-(--skill-deep)"><x-icon name="fire" class="size-4" />{{ $row['streak'] }}</span>
                                </li>
                            @endforeach
                        </ol>
                    @endif

                    @unless ($race['leaders']->contains('id', $race['me']['id']))
                        <p class="mt-3 border-t border-line pt-3 text-sm font-semibold text-ink-muted">
                            {{ $race['me']['streak'] > 0
                                ? __('dashboard.race_me', ['rank' => $race['me']['rank'], 'total' => $race['total'], 'count' => $race['me']['streak']])
                                : __('dashboard.race_me_none') }}
                        </p>
                    @endunless
                </div>
            @endif
        </section>
    </div>

    {{-- The Global Success programme of the grade: where the student is. --}}
    @if ($unitCount > 0)
        <section aria-labelledby="program-title" class="card p-5 sm:p-6">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 id="program-title" class="text-xl font-black">{{ __('dashboard.program_title', ['grade' => $program['grade']]) }}</h2>
                    <p class="mt-1 text-sm font-semibold text-ink-muted">
                        {{ $program['setByTeacher'] && $currentUnit ? __('dashboard.program_set_by_teacher', ['unit' => $currentUnit->label()]) : __('dashboard.program_auto') }}
                        {{ __('dashboard.program_done_rule') }}
                    </p>
                </div>
                <a href="{{ route('curriculum.index') }}" class="btn-quiet">{{ __('dashboard.see_all') }}</a>
            </div>

            @php $percent = (int) round($program['doneCount'] / $unitCount * 100); @endphp
            <div class="mt-4 flex items-center gap-3">
                <div class="h-3 flex-1 overflow-hidden rounded-full bg-line" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ __('dashboard.stat_units') }}">
                    <div class="h-full rounded-full bg-good transition-all" style="width: {{ $percent }}%"></div>
                </div>
                <span class="text-sm font-extrabold tabular-nums">{{ $program['doneCount'] }}/{{ $unitCount }}</span>
            </div>

            <ol class="mt-5 grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($program['units'] as $row)
                    @php
                        $isCurrent = $currentUnit?->is($row['unit']);
                        $state = $row['done'] ? 'done' : ($isCurrent ? 'current' : 'todo');
                    @endphp
                    <li wire:key="unit-{{ $row['unit']->id }}">
                        <a href="{{ route('curriculum.show', $row['unit']) }}" @if ($isCurrent) aria-current="step" @endif
                            @class([
                                'flex h-full items-center gap-3 rounded-2xl border-2 p-3 transition hover:border-brand-600',
                                'border-good/40 bg-good/5' => $state === 'done',
                                'border-brand-600 bg-brand-50 shadow-[0_var(--lift)_0_var(--color-brand-600)]' => $state === 'current',
                                'border-line bg-surface' => $state === 'todo',
                            ])>
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-ground text-xl" aria-hidden="true">{{ $row['unit']->emoji }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-center gap-1.5 text-xs font-extrabold">
                                    {{ $row['unit']->label() }}
                                    @if ($state === 'done')
                                        <span class="inline-flex items-center gap-0.5 text-good"><x-icon name="check" class="size-3.5" /> {{ __('dashboard.unit_done') }}</span>
                                    @elseif ($state === 'current')
                                        <span class="text-brand-700">· {{ __('dashboard.unit_current') }}</span>
                                    @else
                                        <span class="sr-only">{{ __('dashboard.unit_todo') }}</span>
                                    @endif
                                </span>
                                <span class="block truncate text-sm font-bold">{{ $row['unit']->title() }}</span>
                                @if ($row['words'] > 0)
                                    <span class="block text-xs font-semibold text-ink-subtle tabular-nums">{{ __('dashboard.unit_words', ['known' => $row['known'], 'total' => $row['words']]) }}</span>
                                @endif
                            </span>
                        </a>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    {{-- Conversation topics: extra practice beyond the school programme. --}}
    <section aria-labelledby="practice-title">
        <div class="mb-3 flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
            <div>
                <h2 id="practice-title" class="text-lg font-black">{{ __('dashboard.practice_title') }}</h2>
                <p class="text-sm font-semibold text-ink-muted">{{ __('dashboard.practice_hint') }}</p>
            </div>
            <a href="{{ route('topics.index') }}" class="btn-quiet">{{ __('dashboard.see_all') }}</a>
        </div>

        <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @if ($unfinished)
                <li wire:key="practice-continue">
                    <a href="{{ route('conversations.show', $unfinished) }}" class="card flex h-full items-center gap-3 p-3.5 transition hover:border-brand-200">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-skill-speaking-soft text-xl" aria-hidden="true">{{ $unfinished->scenario->topic->emoji }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-extrabold">{{ __('dashboard.practice_continue', ['title' => $unfinished->scenario->title()]) }}</span>
                            <span class="block text-xs font-semibold text-ink-subtle tabular-nums">{{ $unfinished->student_turns }}/{{ $maxTurns }}</span>
                        </span>
                    </a>
                </li>
            @endif
            @foreach ($suggestedTopics as $topic)
                <li wire:key="suggested-{{ $topic->id }}">
                    <a href="{{ route('topics.show', $topic) }}" class="card flex h-full items-center gap-3 p-3.5 transition hover:border-brand-200">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-50 text-xl" aria-hidden="true">{{ $topic->emoji }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-extrabold">{{ $topic->title() }}</span>
                            <span class="block text-xs font-semibold text-ink-subtle">{{ trans_choice('topics.pattern_count', $topic->sentence_patterns_count, ['count' => $topic->sentence_patterns_count]) }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
</div>
