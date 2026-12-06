<div class="space-y-8">
    <header class="page-header flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="page-title">{{ __('nav.dashboard') }}</h1>
            <p class="mt-1 text-sm text-ink-muted">{{ __('dashboard.hello') }}, {{ auth()->user()->name }}. {{ __('dashboard.teacher_intro') }}</p>
        </div>
        <a href="{{ route('classrooms.index') }}" class="btn-primary">{{ __('classrooms.create') }}</a>
    </header>

    <section aria-label="{{ __('dashboard.overview') }}">
        <x-stat-row :stats="[
            ['label' => __('dashboard.stat_classes'), 'value' => $stats['classes']],
            ['label' => __('dashboard.stat_students'), 'value' => $stats['students']],
            ['label' => __('dashboard.stat_roleplays_week'), 'value' => $stats['roleplays_week']],
            ['label' => __('dashboard.stat_active_week'), 'value' => $stats['active_week']],
        ]" />
    </section>

    <div class="grid gap-8 lg:grid-cols-5">
        <section class="lg:col-span-3">
            <h2 class="mb-3 section-title">{{ __('dashboard.recent_activity') }}</h2>

            @if ($recentActivity->isEmpty())
                <div class="card p-8 text-center">
                    <p class="font-medium">{{ __('dashboard.no_activity') }}</p>
                    <p class="mt-1 text-sm text-ink-muted">{{ __('dashboard.no_activity_hint') }}</p>
                </div>
            @else
                <ul class="card divide-y divide-line">
                    @foreach ($recentActivity as $conversation)
                        <li wire:key="activity-{{ $conversation->id }}" class="flex items-center gap-3 px-4 py-2.5">
                            <span class="grid size-7 shrink-0 place-items-center rounded-full bg-ground text-xs font-semibold text-ink-muted ring-1 ring-line" aria-hidden="true">
                                {{ mb_strtoupper(mb_substr(Illuminate\Support\Str::afterLast($conversation->user->name, ' '), 0, 1)) }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm"><span class="font-medium">{{ $conversation->user->name }}</span> · {{ $conversation->scenario->title() }}</p>
                                <p class="truncate text-xs text-ink-subtle">
                                    {{ $conversation->scenario->topic->title() }} ·
                                    {{ trans_choice('dashboard.turns', $conversation->student_turns, ['count' => $conversation->student_turns]) }}
                                </p>
                            </div>
                            <time class="shrink-0 text-xs text-ink-subtle" datetime="{{ $conversation->updated_at->toIso8601String() }}">
                                {{ $conversation->updated_at->locale(app()->getLocale())->diffForHumans(short: true) }}
                            </time>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="lg:col-span-2 space-y-6">
            <div>
                <div class="mb-3 flex items-baseline justify-between gap-4">
                    <h2 class="section-title">{{ __('classrooms.title') }}</h2>
                    <a href="{{ route('classrooms.index') }}" class="btn-quiet">{{ __('dashboard.see_all') }}</a>
                </div>

                @if ($classrooms->isEmpty())
                    <p class="card p-6 text-sm text-ink-muted">{{ __('classrooms.empty') }}</p>
                @else
                    <ul class="card divide-y divide-line">
                        @foreach ($classrooms as $classroom)
                            <li wire:key="class-{{ $classroom->id }}">
                                <a href="{{ route('classrooms.show', $classroom) }}" class="flex items-center justify-between gap-4 px-4 py-2.5 text-sm transition hover:bg-ground">
                                    <span class="font-semibold text-brand-700">{{ $classroom->name }}</span>
                                    <span class="text-ink-muted tabular-nums">{{ trans_choice('classrooms.student_total', $classroom->students_count, ['count' => $classroom->students_count]) }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <a href="{{ route('topics.index') }}" class="card flex items-center justify-between gap-4 px-4 py-3 text-sm transition hover:bg-ground">
                <span class="font-medium">{{ __('dashboard.topic_library') }}</span>
                <span class="text-ink-muted tabular-nums">{{ trans_choice('dashboard.published_topics', $publishedTopics, ['count' => $publishedTopics]) }}</span>
            </a>
        </section>
    </div>
</div>
