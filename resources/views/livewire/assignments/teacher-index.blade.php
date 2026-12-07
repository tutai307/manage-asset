<div class="space-y-6">
    <header class="page-header flex flex-wrap items-end justify-between gap-3">
        <h1 class="page-title">{{ __('assignments.teacher_title') }}</h1>
        @can('create', App\Models\SkillExercise::class)
            <a href="{{ route('exercises.create') }}" class="btn-primary">{{ __('skills.new_exercise') }}</a>
        @endcan
    </header>

    @if ($assignments->isEmpty())
        <p class="card p-8 text-center text-sm text-ink-muted">{{ __('assignments.empty_teacher') }}</p>
    @else
        <div class="card overflow-x-auto">
            <table class="data-table">
                <caption class="sr-only">{{ __('assignments.teacher_title') }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ __('assignments.col_exercise') }}</th>
                        <th scope="col">{{ __('assignments.col_class') }}</th>
                        <th scope="col">{{ __('assignments.due') }}</th>
                        <th scope="col" class="w-48">{{ __('assignments.col_progress') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($assignments as $assignment)
                        @php($done = (int) $assignment->students_done)
                        @php($total = (int) $assignment->students_total)
                        <tr wire:key="assignment-{{ $assignment->id }}" class="hover:bg-ground">
                            <td>
                                <a href="{{ route('assignments.show', $assignment) }}" class="font-medium text-ink hover:text-brand-700">{{ $assignment->exercise->title() }}</a>
                                <span class="block text-xs text-ink-subtle">{{ $assignment->exercise->skill->label() }}</span>
                            </td>
                            <td class="font-medium">{{ $assignment->classroom->name }}</td>
                            <td @class(['whitespace-nowrap tabular-nums', 'font-medium text-bad' => $assignment->isOverdue(), 'text-ink-muted' => ! $assignment->isOverdue()])>
                                {{ $assignment->due_at ? $assignment->due_at->setTimezone(config('app.display_timezone'))->format('d/m/Y H:i') : __('assignments.no_due') }}
                            </td>
                            <td>
                                <div class="flex items-center gap-2.5">
                                    <div class="h-1.5 flex-1 rounded-full bg-line" aria-hidden="true">
                                        <div class="h-full rounded-full bg-good" style="width: {{ $total ? round($done / $total * 100) : 0 }}%"></div>
                                    </div>
                                    <span class="text-xs whitespace-nowrap text-ink-muted tabular-nums">{{ __('assignments.completed', ['done' => $done, 'total' => $total]) }}</span>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $assignments->links() }}
    @endif
</div>
