<div class="space-y-8">
    <div>
        <a href="{{ route('classrooms.show', $classroom) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-ink-muted transition hover:text-ink">
            <x-icon name="arrow-left" class="size-4" /> {{ __('classrooms.class_name', ['name' => $classroom->name]) }}
        </a>
        <header class="mt-4 page-header">
            <h1 class="page-title">{{ __('classrooms.progress_title', ['name' => $classroom->name]) }}</h1>
            <p class="mt-1 text-sm text-ink-muted">{{ __('classrooms.progress_hint', ['units' => $progress['unitCount'], 'assignments' => $progress['assignmentCount']]) }}</p>
            <p class="mt-3"><a href="{{ route('classrooms.mistakes', $classroom) }}" class="btn-secondary">{{ __('mistakes.class_open') }}</a></p>
        </header>
    </div>

    @if ($students->isEmpty())
        <p class="card p-8 text-center text-sm text-ink-muted">{{ __('classrooms.no_students') }}</p>
    @else
        <div class="card overflow-x-auto">
            <table class="data-table">
                <caption class="sr-only">{{ __('classrooms.progress_title', ['name' => $classroom->name]) }}</caption>
                <thead>
                    <tr>
                        <th scope="col" class="px-5 py-3 font-medium">{{ __('classrooms.student_name') }}</th>
                        <th scope="col" class="px-5 py-3 font-medium">{{ __('classrooms.col_units') }}</th>
                        <th scope="col" class="px-5 py-3 font-medium">{{ __('classrooms.col_words') }}</th>
                        <th scope="col" class="px-5 py-3 font-medium">{{ __('classrooms.col_assignments') }}</th>
                        <th scope="col" class="px-5 py-3 font-medium">{{ __('classrooms.col_score') }}</th>
                        <th scope="col" class="px-5 py-3 font-medium">{{ __('classrooms.col_streak') }}</th>
                        <th scope="col" class="px-5 py-3 font-medium">{{ __('classrooms.col_last_active') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($students as $student)
                        @php $row = $progress['rows'][$student->id]; @endphp
                        <tr wire:key="progress-{{ $student->id }}">
                            <td class="px-5 py-3 font-medium">
                                <a href="{{ route('classrooms.student', [$classroom, $student->id]) }}" class="hover:text-brand-600 hover:underline">{{ $student->name }}</a>
                            </td>
                            <td class="px-5 py-3 tabular-nums">{{ $row['unitsDone'] }}/{{ $progress['unitCount'] }}</td>
                            <td class="px-5 py-3 tabular-nums">{{ $row['wordsKnown'] }}</td>
                            <td class="px-5 py-3 tabular-nums">{{ $row['assignmentsDone'] }}/{{ $progress['assignmentCount'] }}</td>
                            <td class="px-5 py-3 tabular-nums">{{ $row['scorePercent'] === null ? '—' : $row['scorePercent'].'%' }}</td>
                            <td class="px-5 py-3 tabular-nums">{{ trans_choice('classrooms.streak_days', $row['streak'], ['count' => $row['streak']]) }}</td>
                            <td class="px-5 py-3 text-ink-muted">{{ $row['lastActive'] ? $row['lastActive']->copy()->setTimezone(config('app.display_timezone'))->format('d/m/Y H:i') : __('classrooms.never_active') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $students->links() }}</div>

        {{-- AM-066: what to go over in class; never names a student. --}}
        @if ($dailyMistakes !== null)
        <section class="panel" aria-labelledby="daily-mistakes">
            <h2 id="daily-mistakes" class="panel-title">{{ __('daily.class_title') }}</h2>
            <p class="panel-hint">{{ __('daily.class_hint', ['days' => App\Actions\Daily\BuildClassDailyMistakes::DAYS]) }}</p>
            @if ($dailyMistakes->isEmpty())
                <p class="mt-4 text-sm text-ink-muted">{{ __('daily.class_empty') }}</p>
            @else
                <div class="mt-4 overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col" class="px-3 py-2 font-medium">{{ __('daily.class_focus') }}</th>
                                <th scope="col" class="px-3 py-2 font-medium">{{ __('daily.class_kind') }}</th>
                                <th scope="col" class="px-3 py-2 font-medium">{{ __('daily.class_wrong') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($dailyMistakes as $row)
                                <tr>
                                    <td class="px-3 py-2">{{ $row['label'] }}</td>
                                    <td class="px-3 py-2 text-ink-muted">{{ $row['kind']->label() }}</td>
                                    <td class="px-3 py-2 tabular-nums">{{ $row['wrong'] }}/{{ $row['answers'] }} ({{ round($row['wrong'] / $row['answers'] * 100) }}%)</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
        @endif
    @endif
</div>
