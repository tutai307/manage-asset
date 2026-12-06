<div class="space-y-6">
    <header class="page-header">
        <h1 class="page-title">{{ __('assignments.student_title') }}</h1>
    </header>

    @if ($assignments->isEmpty())
        <div class="card flex flex-col items-center p-10 text-center">
            <span class="grid size-14 place-items-center rounded-2xl bg-good-soft text-good">
                <x-icon name="check" class="size-7" />
            </span>
            <p class="mt-3 font-bold text-ink-muted">{{ __('assignments.empty_student') }}</p>
        </div>
    @else
        <ul class="space-y-3">
            @foreach ($assignments as $assignment)
                @php($done = $assignment->my_attempts > 0)
                @php($skill = $assignment->exercise->skill)
                <li wire:key="assignment-{{ $assignment->id }}" data-skill="{{ $skill->value }}" class="card flex flex-wrap items-center gap-4 p-4">
                    <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-(--skill) text-white shadow-[0_var(--lift)_0_var(--skill-deep)]">
                        <x-icon :name="$skill->icon()" class="size-6" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-base font-extrabold">{{ $assignment->exercise->title() }}</p>
                        <p class="mt-1 flex flex-wrap items-center gap-2 text-sm">
                            <span class="pill bg-(--skill-soft) text-(--skill-deep)">{{ $skill->label() }}</span>
                            <span @class(['font-bold', 'text-bad' => ! $done && $assignment->isOverdue(), 'text-ink-subtle' => $done || ! $assignment->isOverdue()])>
                                {{ $assignment->due_at ? __('assignments.due_on', ['date' => $assignment->due_at->setTimezone(config('app.display_timezone'))->format('d/m/Y H:i')]) : __('assignments.no_due') }}
                            </span>
                        </p>
                    </div>

                    @if ($done)
                        <span class="pill bg-good text-white">
                            <x-icon name="check" class="size-3.5" />
                            {{ __('assignments.done') }} · {{ $assignment->my_best }}/{{ $assignment->my_max }}
                        </span>
                    @elseif ($assignment->isOverdue())
                        <span class="pill bg-bad text-white">{{ __('assignments.overdue') }}</span>
                    @else
                        <span class="pill bg-warn-soft text-warn">{{ __('assignments.not_done') }}</span>
                    @endif

                    <a href="{{ route('exercises.show', $assignment->exercise) }}" @class(['btn-skill' => ! $done, 'btn-secondary' => $done])>
                        {{ $done ? __('assignments.review') : __('assignments.open') }}
                    </a>
                </li>
            @endforeach
        </ul>

        {{ $assignments->links() }}
    @endif
</div>
