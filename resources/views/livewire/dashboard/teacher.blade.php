<div class="space-y-6">
    @php
        $kpis = $stats['kpis'];
        $tz = config('app.display_timezone');
        $date = fn (string $day, string $format = 'd/m') => Illuminate\Support\Carbon::parse($day, $tz)->format($format);
        // Fixed series order, checked for colour-blind separation; every series also has a legend and a table.
        $series = [
            'language' => ['label' => App\Enums\SkillType::Language->label(), 'color' => 'var(--color-skill-language)'],
            'roleplay' => ['label' => __('dashboard.series_roleplay'), 'color' => 'var(--color-brand-600)'],
            'reading' => ['label' => App\Enums\SkillType::Reading->label(), 'color' => 'var(--color-skill-reading)'],
            'listening' => ['label' => App\Enums\SkillType::Listening->label(), 'color' => 'var(--color-skill-listening)'],
            'writing' => ['label' => App\Enums\SkillType::Writing->label(), 'color' => 'var(--color-skill-writing)'],
            'speaking' => ['label' => App\Enums\SkillType::Speaking->label(), 'color' => 'var(--color-skill-speaking)'],
        ];
    @endphp

    <header class="page-header flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="page-title">{{ __('dashboard.staff_title') }}</h1>
            <p class="mt-1 text-sm text-ink-muted">{{ __('dashboard.hello') }}, {{ auth()->user()->name }}. {{ __('dashboard.staff_intro') }}</p>
        </div>
        <div class="flex items-center gap-2">
            <label for="class-filter" class="text-sm text-ink-muted">{{ __('dashboard.filter_class') }}</label>
            <select id="class-filter" wire:model.live="classroom" class="form-input w-48 py-1.5 text-sm">
                <option value="">{{ __('dashboard.filter_all') }}</option>
                @foreach ($stats['classes'] as $class)
                    <option value="{{ $class->id }}">{{ $class->name }}</option>
                @endforeach
            </select>
        </div>
    </header>

    @if ($stats['classes']->isEmpty())
        <div class="panel p-10 text-center">
            <p class="font-medium">{{ __('dashboard.staff_no_classes') }}</p>
            <p class="mt-1 text-sm text-ink-muted">{{ __('dashboard.staff_no_classes_hint') }}</p>
        </div>
    @else
        {{-- Headline figures. --}}
        <section aria-label="{{ __('dashboard.overview') }}" class="grid grid-cols-2 gap-4 lg:grid-cols-3 xl:grid-cols-6" wire:loading.class="opacity-60">
            @foreach ([
                ['users', __('dashboard.kpi_students'), $kpis['students'], null, null, null],
                ['fire', __('dashboard.kpi_active'), $kpis['activeWeek'], $kpis['activeShare'] === null ? null : __('dashboard.kpi_share', ['percent' => $kpis['activeShare']]), $kpis['activeWeek'] - $kpis['activePrev'], $kpis['activeSpark']],
                ['chart', __('dashboard.kpi_score'), $kpis['averageScore'] === null ? '—' : $kpis['averageScore'].'%', __('dashboard.kpi_score_hint'), null, null],
                ['check', __('dashboard.kpi_submissions'), $kpis['submissionsWeek'], __('dashboard.kpi_last_7'), $kpis['submissionsWeek'] - $kpis['submissionsPrev'], $kpis['submissionsSpark']],
                ['sparkles', __('dashboard.kpi_streakers'), $kpis['streakers'], __('dashboard.kpi_streakers_hint'), null, null],
                ['academic', __('dashboard.kpi_units'), $kpis['unitsDone'], __('dashboard.kpi_units_hint'), null, null],
            ] as [$icon, $label, $value, $hint, $delta, $spark])
                <div class="panel flex flex-col gap-3 p-4">
                    <div class="flex items-start justify-between gap-2">
                        <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-brand-50 text-brand-600"><x-icon :name="$icon" class="size-5" /></span>
                        @if ($delta !== null)
                            {{-- Change against the 7 days before: arrow and words, never colour alone. --}}
                            <span @class(['pill text-xs tabular-nums', 'bg-good-soft text-good' => $delta > 0, 'bg-bad-soft text-bad' => $delta < 0, 'bg-ground text-ink-muted' => $delta === 0])
                                title="{{ __('dashboard.kpi_delta_hint') }}">
                                {{ $delta > 0 ? '▲ +'.$delta : ($delta < 0 ? '▼ '.$delta : '= 0') }}
                            </span>
                        @endif
                    </div>
                    <div>
                        <p class="text-2xl font-bold tabular-nums">{{ $value }}</p>
                        <p class="text-sm font-medium text-ink-muted">{{ $label }}</p>
                        @if ($hint)
                            <p class="mt-0.5 text-xs text-ink-subtle">{{ $hint }}</p>
                        @endif
                    </div>
                    @if ($spark)
                        <x-chart.sparkline :values="$spark" class="mt-auto text-brand-500" />
                    @endif
                </div>
            @endforeach
        </section>

        <div class="grid gap-6 xl:grid-cols-3">
            <section class="panel xl:col-span-2" aria-labelledby="daily-title">
                <h2 id="daily-title" class="panel-title">{{ __('dashboard.chart_daily') }}</h2>
                <p class="panel-hint">{{ __('dashboard.chart_daily_hint', ['days' => App\Actions\Progress\BuildTeachingStats::DAYS]) }}</p>
                <x-chart.line class="mt-5" :label="__('dashboard.chart_daily')" :category="__('dashboard.table_date')" :value-label="__('dashboard.students')" :points="array_map(fn ($d) => [
                    'label' => $date($d['date']),
                    'value' => $d['active'],
                    'tip' => $date($d['date'], 'd/m/Y').': '.trans_choice('dashboard.students_count', $d['active'], ['count' => $d['active']]),
                ], $stats['daily'])" />
            </section>

            <section class="panel" aria-labelledby="bands-title">
                <h2 id="bands-title" class="panel-title">{{ __('dashboard.chart_bands') }}</h2>
                <p class="panel-hint">{{ __('dashboard.chart_bands_hint') }}</p>
                @php $bandTotal = array_sum($stats['bands']); @endphp
                @if ($bandTotal === 0)
                    <p class="mt-6 text-sm text-ink-muted">{{ __('dashboard.chart_no_scores') }}</p>
                @else
                    <x-chart.donut class="mt-5" :label="__('dashboard.chart_bands')" :category="__('dashboard.table_band')" :value-label="__('dashboard.students')"
                        :center="$kpis['averageScore'] === null ? '—' : $kpis['averageScore'].'%'" :caption="__('dashboard.donut_center')"
                        :segments="collect([...$stats['bands'], 'none' => max(0, $kpis['students'] - $bandTotal)])
                            ->map(fn ($count, $band) => ['label' => __('dashboard.band_'.$band), 'value' => $count, 'color' => 'var(--band-'.$band.')'])->all()" />
                @endif
            </section>
        </div>

        <div class="grid gap-6 xl:grid-cols-3">
            <section class="panel xl:col-span-2" aria-labelledby="weekly-title">
                <h2 id="weekly-title" class="panel-title">{{ __('dashboard.chart_weekly') }}</h2>
                <p class="panel-hint">{{ __('dashboard.chart_weekly_hint', ['weeks' => App\Actions\Progress\BuildTeachingStats::WEEKS]) }}</p>
                <x-chart.columns class="mt-5" :label="__('dashboard.chart_weekly')" :category="__('dashboard.table_week')" :series="$series"
                    :columns="array_map(fn ($w) => ['label' => $date($w['week']), 'values' => $w['counts']], $stats['weekly'])" />
            </section>

            <section class="panel" aria-labelledby="skills-title">
                <h2 id="skills-title" class="panel-title">{{ __('dashboard.chart_skills') }}</h2>
                <p class="panel-hint">{{ __('dashboard.chart_skills_hint') }}</p>
                <x-chart.bars class="mt-5" suffix="%" :rows="array_map(fn ($row) => [
                    'label' => $row['skill']->label(),
                    'value' => $row['percent'],
                    'note' => match (true) {
                        ! $row['available'] => __('dashboard.skill_not_offered'),
                        $row['skill'] === App\Enums\SkillType::Speaking => trans_choice('dashboard.conversations_count', $row['attempts'], ['count' => $row['attempts']]),
                        default => trans_choice('dashboard.attempts_count', $row['attempts'], ['count' => $row['attempts']]),
                    },
                    'color' => 'var(--color-skill-'.$row['skill']->value.')',
                ], $stats['skills'])" />
            </section>
        </div>

        {{-- Results: is learning improving, and where. --}}
        <h2 class="section-title pt-2">{{ __('dashboard.section_results') }}</h2>
        <div class="grid gap-6 xl:grid-cols-3">
            <section class="panel xl:col-span-2" aria-labelledby="trend-title">
                <h3 id="trend-title" class="panel-title">{{ __('dashboard.chart_trend') }}</h3>
                <p class="panel-hint">{{ __('dashboard.chart_trend_hint') }}</p>
                @php $trend = array_values(array_filter($stats['scoreTrend'], fn ($w) => $w['percent'] !== null)); @endphp
                @if (count($trend) < 2)
                    <p class="mt-6 text-sm text-ink-muted">{{ __('dashboard.chart_no_scores') }}</p>
                @else
                    <x-chart.line class="mt-5" :label="__('dashboard.chart_trend')" :category="__('dashboard.table_week')" :value-label="__('dashboard.col_score')" :max="100" :every="1" suffix="%" :points="array_map(fn ($w) => [
                        'label' => $date($w['week']),
                        'value' => $w['percent'],
                        'tip' => __('dashboard.week_of', ['date' => $date($w['week'])]).': '.$w['percent'].'% · '.$w['attempts'].' '.__('dashboard.submissions'),
                    ], $trend)" />
                @endif
            </section>

            <section class="panel" aria-labelledby="units-title">
                <h3 id="units-title" class="panel-title">{{ __('dashboard.chart_units') }}</h3>
                <p class="panel-hint">{{ __('dashboard.chart_units_hint') }}</p>
                @if ($stats['units'] === [])
                    <p class="mt-6 text-sm text-ink-muted">{{ __('dashboard.no_activity') }}</p>
                @else
                    <x-chart.columns class="mt-5" :label="__('dashboard.chart_units')" :category="__('dashboard.table_unit')"
                        :series="['done' => ['label' => __('dashboard.series_done'), 'color' => 'var(--color-brand-700)'], 'started' => ['label' => __('dashboard.series_started'), 'color' => 'var(--color-brand-300)']]"
                        :columns="array_map(fn ($u) => ['label' => __('dashboard.unit_label', ['number' => $u['number']]), 'short' => (string) $u['number'], 'values' => ['done' => $u['done'], 'started' => $u['started']]], $stats['units'])" />
                @endif
            </section>
        </div>

        <section class="panel" aria-labelledby="scatter-title">
            @php
                $r = $stats['practiceVsScore']['r'];
                $strength = $r === null ? null : ($r >= 0.5 ? 'strong' : ($r >= 0.25 ? 'some' : ($r <= -0.25 ? 'negative' : 'none')));
            @endphp
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 id="scatter-title" class="panel-title">{{ __('dashboard.chart_scatter') }}</h3>
                    <p class="panel-hint">{{ __('dashboard.chart_scatter_hint', ['days' => App\Actions\Progress\BuildTeachingStats::DAYS]) }}</p>
                </div>
                @if ($r !== null)
                    <p class="rounded-lg bg-brand-50 px-3 py-1.5 text-right text-xs text-brand-800">
                        <span class="block text-sm font-semibold tabular-nums">{{ __('dashboard.correlation', ['r' => number_format($r, 2, ',', '')]) }}</span>
                        {{ __('dashboard.correlation_'.$strength) }}
                    </p>
                @endif
            </div>
            @if ($stats['practiceVsScore']['points'] === [])
                <p class="mt-6 text-sm text-ink-muted">{{ __('dashboard.chart_no_scores') }}</p>
            @else
                <x-chart.scatter class="mt-5" :label="__('dashboard.chart_scatter')" :x-max="App\Actions\Progress\BuildTeachingStats::DAYS"
                    :x-label="__('dashboard.scatter_days')" :y-label="__('dashboard.scatter_score')"
                    :points="array_map(fn ($p) => ['x' => $p['days'], 'y' => $p['score']], $stats['practiceVsScore']['points'])" />
            @endif
        </section>

        {{-- Habits: when students practise. --}}
        <h2 class="section-title pt-2">{{ __('dashboard.section_habits') }}</h2>
        <section class="panel" aria-labelledby="rhythm-title">
            <h3 id="rhythm-title" class="panel-title">{{ __('dashboard.chart_rhythm') }}</h3>
            <p class="panel-hint">{{ __('dashboard.chart_rhythm_hint', ['weeks' => App\Actions\Progress\BuildTeachingStats::WEEKS]) }}</p>
            <x-chart.heatmap class="mt-5" :label="__('dashboard.chart_rhythm')" :category="__('dashboard.table_weekday')" :unit="__('dashboard.submissions')"
                :columns="array_map(fn ($h) => sprintf('%dh–%dh', $h, $h + 2), App\Actions\Progress\BuildTeachingStats::SLOTS)"
                :rows="collect($stats['rhythm'])->map(fn ($slots, $day) => ['label' => __('dashboard.weekday_'.$day), 'values' => array_values($slots)])->values()->all()" />
        </section>

        {{-- AM-056: badges students earned, and the ones earned most. --}}
        <section class="panel" aria-labelledby="badge-stats-title">
            <h3 id="badge-stats-title" class="panel-title">{{ __('achievements.stats_title') }}</h3>
            <p class="panel-hint">{{ __('achievements.stats_hint') }}</p>

            <div class="mt-5 grid gap-6 lg:grid-cols-3">
                <dl class="grid grid-cols-3 gap-3 lg:grid-cols-1">
                    @foreach ([
                        [__('achievements.stats_total'), $badgeStats['total'], null],
                        [__('achievements.stats_students'), $badgeStats['students'], '/ '.$badgeStats['studentCount']],
                        [__('achievements.stats_week'), $badgeStats['week'], null],
                    ] as [$label, $value, $suffix])
                        <div class="rounded-lg border border-line p-3">
                            <dt class="text-xs text-ink-muted">{{ $label }}</dt>
                            <dd class="mt-1 flex items-baseline gap-1">
                                <span class="text-xl font-semibold tabular-nums">{{ $value }}</span>
                                @if ($suffix)<span class="text-sm text-ink-subtle tabular-nums">{{ $suffix }}</span>@endif
                            </dd>
                        </div>
                    @endforeach
                </dl>

                <div class="lg:col-span-2">
                    <p class="mb-2 text-sm font-medium">{{ __('achievements.stats_top') }}</p>
                    @if ($badgeStats['top'] === [])
                        <p class="text-sm text-ink-muted">{{ __('achievements.stats_empty') }}</p>
                    @else
                        @php $most = max(1, ...array_column($badgeStats['top'], 'count')); @endphp
                        <table class="w-full text-sm">
                            <caption class="sr-only">{{ __('achievements.stats_top') }}</caption>
                            <thead class="sr-only">
                                <tr><th scope="col">{{ __('achievements.stats_badge') }}</th><th scope="col">{{ __('achievements.stats_count') }}</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($badgeStats['top'] as $row)
                                    <tr wire:key="top-badge-{{ $row['badge']->value }}">
                                        <th scope="row" class="w-1/2 py-1.5 pr-3 text-left font-normal">
                                            <span class="flex items-center gap-2">
                                                <x-achievement.medal :badge="$row['badge']" class="size-7 shrink-0" />
                                                <span class="truncate">{{ $row['badge']->name() }}</span>
                                            </span>
                                        </th>
                                        <td class="py-1.5">
                                            <div class="flex items-center gap-2">
                                                <div class="h-2 flex-1 rounded-full bg-ground">
                                                    <div class="h-full rounded-full bg-(--chart-1)" style="width: {{ round($row['count'] / $most * 100) }}%"></div>
                                                </div>
                                                <span class="w-8 text-right tabular-nums">{{ $row['count'] }}</span>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
        </section>

        {{-- Classes and grades side by side. --}}
        <h2 class="section-title pt-2">{{ __('dashboard.section_classes') }}</h2>
        @if (count($stats['classBands']) > 1)
            <section class="panel" aria-labelledby="class-bands-title">
                <h3 id="class-bands-title" class="panel-title">{{ __('dashboard.chart_class_bands') }}</h3>
                <p class="panel-hint">{{ __('dashboard.chart_class_bands_hint') }}</p>
                <x-chart.share-bars class="mt-5" :label="__('dashboard.chart_class_bands')" :category="__('dashboard.col_class')" :value-label="__('dashboard.col_score')"
                    :series="collect(['weak', 'average', 'fair', 'good', 'none'])->mapWithKeys(fn ($band) => [$band => ['label' => __('dashboard.band_'.$band), 'color' => 'var(--band-'.$band.')']])->all()"
                    :rows="array_map(fn ($row) => [
                        'label' => $row['label'],
                        'values' => $row['values'],
                        'value' => $row['averageScore'] === null ? null : $row['averageScore'].'%',
                        'emphasis' => $row['isGrade'],
                    ], $stats['classBands'])" />
            </section>
        @endif

        {{-- Class against class: the comparison a school leader asks for. --}}
        <section class="panel p-0" aria-labelledby="compare-title">
            <div class="p-5 pb-3">
                <h2 id="compare-title" class="panel-title">{{ __('dashboard.compare_title') }}</h2>
                <p class="panel-hint">{{ __('dashboard.compare_hint') }}</p>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('dashboard.col_class') }}</th>
                            <th scope="col" class="text-right">{{ __('dashboard.students') }}</th>
                            <th scope="col" class="w-1/5">{{ __('dashboard.col_active') }}</th>
                            <th scope="col" class="w-1/5">{{ __('dashboard.col_score') }}</th>
                            <th scope="col" class="text-right">{{ __('dashboard.col_units') }}</th>
                            <th scope="col" class="text-right">{{ __('dashboard.col_streak') }}</th>
                            <th scope="col"><span class="sr-only">{{ __('common.actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($stats['compare'] as $row)
                            <tr wire:key="compare-{{ $row['id'] }}">
                                <th scope="row" class="font-semibold">{{ $row['name'] }}</th>
                                <td class="text-right tabular-nums">{{ $row['students'] }}</td>
                                @foreach (['activeShare', 'averageScore'] as $key)
                                    <td>
                                        <div class="flex items-center gap-2">
                                            <div class="h-2 flex-1 rounded-full bg-ground">
                                                @if ($row[$key])
                                                    <div class="h-full rounded-full bg-(--chart-1)" style="width: {{ $row[$key] }}%"></div>
                                                @endif
                                            </div>
                                            <span class="w-10 text-right tabular-nums">{{ $row[$key] === null ? '—' : $row[$key].'%' }}</span>
                                        </div>
                                    </td>
                                @endforeach
                                <td class="text-right tabular-nums">{{ $row['unitsDone'] ?? '—' }}</td>
                                <td class="text-right tabular-nums">{{ $row['averageStreak'] ?? '—' }}</td>
                                <td class="text-right">
                                    <a href="{{ route('classrooms.progress', $row['id']) }}" class="btn-quiet">{{ __('dashboard.see_class') }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <div class="grid gap-6 xl:grid-cols-3">
            <section class="panel p-0" aria-labelledby="attention-title">
                <div class="flex items-baseline justify-between gap-3 p-5 pb-3">
                    <div>
                        <h2 id="attention-title" class="panel-title">{{ __('dashboard.attention_title') }}</h2>
                        <p class="panel-hint">{{ __('dashboard.attention_hint', ['days' => App\Actions\Progress\BuildTeachingStats::IDLE_DAYS]) }}</p>
                    </div>
                    <span class="pill bg-warn-soft text-warn"><x-icon name="alert" class="size-3.5" />{{ $stats['attention']->count() }}</span>
                </div>
                @if ($stats['attention']->isEmpty())
                    <p class="px-5 pb-5 text-sm text-ink-muted">{{ __('dashboard.attention_none') }}</p>
                @else
                    <ul class="max-h-80 divide-y divide-line overflow-y-auto border-t border-line">
                        @foreach ($stats['attention']->take(30) as $row)
                            <li wire:key="attention-{{ $row['id'] }}" class="flex items-center gap-3 px-5 py-2.5 text-sm">
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('classrooms.student', [$row['classroomId'], $row['id']]) }}" class="block truncate font-medium hover:text-brand-600">{{ $row['name'] }}</a>
                                    <p class="text-xs text-ink-subtle">{{ $row['classroom'] }}</p>
                                </div>
                                <span class="shrink-0 text-xs text-ink-muted">{{ $row['lastDay'] ? __('dashboard.last_studied', ['date' => $date($row['lastDay'])]) : __('dashboard.never_studied') }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="panel p-0" aria-labelledby="streaks-title">
                <div class="p-5 pb-3">
                    <h2 id="streaks-title" class="panel-title">{{ __('dashboard.top_streaks') }}</h2>
                    <p class="panel-hint">{{ __('dashboard.top_streaks_hint') }}</p>
                </div>
                @if ($stats['topStreaks']->isEmpty())
                    <p class="px-5 pb-5 text-sm text-ink-muted">{{ __('dashboard.top_streaks_none') }}</p>
                @else
                    <ol class="divide-y divide-line border-t border-line">
                        @foreach ($stats['topStreaks'] as $row)
                            <li wire:key="streak-{{ $row['id'] }}" class="flex items-center gap-3 px-5 py-2.5 text-sm">
                                <span class="grid size-6 shrink-0 place-items-center rounded-full bg-ground text-xs font-semibold tabular-nums">{{ $loop->iteration }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-medium">{{ $row['name'] }}</p>
                                    <p class="text-xs text-ink-subtle">{{ $row['classroom'] }}</p>
                                </div>
                                <span class="flex items-center gap-1 font-semibold tabular-nums"><x-icon name="fire" class="size-4 text-skill-language" />{{ trans_choice('dashboard.days_count', $row['streak'], ['count' => $row['streak']]) }}</span>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>

            <section class="panel p-0" aria-labelledby="recent-title">
                <div class="p-5 pb-3">
                    <h2 id="recent-title" class="panel-title">{{ __('dashboard.recent_activity') }}</h2>
                    <p class="panel-hint">{{ __('dashboard.recent_hint') }}</p>
                </div>
                @if ($recentActivity->isEmpty())
                    <p class="px-5 pb-5 text-sm text-ink-muted">{{ __('dashboard.no_activity') }}</p>
                @else
                    <ul class="divide-y divide-line border-t border-line">
                        @foreach ($recentActivity as $conversation)
                            <li wire:key="activity-{{ $conversation->id }}" class="flex items-center gap-3 px-5 py-2.5">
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
        </div>
    @endif
</div>
