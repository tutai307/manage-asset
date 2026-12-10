<div class="space-y-6">
    <a href="{{ route('assignments.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-ink-muted transition hover:text-ink">
        <x-icon name="arrow-left" class="size-4" /> {{ __('assignments.teacher_title') }}
    </a>

    <header class="flex flex-wrap items-start justify-between gap-4 page-header">
        <div>
            <p class="text-sm text-ink-muted">
                {{ $assignment->classroom->name }} ·
                <span @class(['text-bad' => $assignment->isOverdue()])>
                    {{ $assignment->due_at ? __('assignments.due_on', ['date' => $assignment->due_at->setTimezone(config('app.display_timezone'))->format('d/m/Y H:i')]) : __('assignments.no_due') }}
                </span>
            </p>
            <h1 class="page-title mt-1">{{ $assignment->exercise->title() }}</h1>
            <a href="{{ route('exercises.show', $assignment->exercise) }}" class="btn-quiet mt-1 -ml-2.5">
                @can('update', $assignment->exercise) {{ __('skills.edit') }} / {{ __('assignments.assign') }} @else {{ __('skills.view_exercise') }} @endcan
            </a>
        </div>
        <dl class="flex gap-6 text-right">
            <div>
                <dt class="label-eyebrow">{{ __('assignments.done') }}</dt>
                <dd class="text-2xl font-semibold tabular-nums">{{ $summary['done'] }}/{{ $total }}</dd>
            </div>
            <div>
                <dt class="label-eyebrow">{{ __('assignments.class_average') }}</dt>
                <dd class="text-2xl font-semibold tabular-nums">{{ $summary['average'] ?? '—' }}</dd>
            </div>
        </dl>
    </header>

    <div class="card overflow-x-auto">
        <table class="data-table">
            <thead>
                <tr>
                    <th scope="col" class="px-5 py-3 font-semibold">{{ __('assignments.student') }}</th>
                    <th scope="col" class="px-5 py-3 font-semibold">{{ __('assignments.best_score') }}</th>
                    <th scope="col" class="px-5 py-3 font-semibold">{{ __('assignments.attempts') }}</th>
                    <th scope="col" class="px-5 py-3 font-semibold">{{ __('assignments.last_attempt') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($students as $student)
                    @php($late = $student->first_at && $assignment->due_at && Illuminate\Support\Carbon::parse($student->first_at)->gt($assignment->due_at))
                    <tr wire:key="student-{{ $student->id }}">
                        <td class="px-5 py-3 font-medium">{{ $student->name }}</td>
                        <td class="px-5 py-3 tabular-nums">
                            @if ($student->attempts_count)
                                {{ $student->best_score }}/{{ $student->max_score }}
                                @if ($late)
                                    <span class="pill ml-1 bg-warn-soft font-medium text-warn">{{ __('assignments.late') }}</span>
                                @endif
                            @else
                                <span class="text-ink-subtle">{{ __('assignments.not_done') }}</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 tabular-nums">{{ $student->attempts_count }}</td>
                        <td class="px-5 py-3 text-ink-muted tabular-nums">
                            {{ $student->last_at ? Illuminate\Support\Carbon::parse($student->last_at)->setTimezone(config('app.display_timezone'))->format('d/m/Y H:i') : '—' }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{ $students->links() }}
</div>
