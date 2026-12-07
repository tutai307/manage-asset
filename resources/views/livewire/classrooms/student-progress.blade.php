<div class="space-y-8">
    <div>
        <a href="{{ route('classrooms.progress', $classroom) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-ink-muted transition hover:text-ink">
            <x-icon name="arrow-left" class="size-4" /> {{ __('classrooms.progress_title', ['name' => $classroom->name]) }}
        </a>
        <header class="mt-4 page-header">
            <h1 class="page-title">{{ $student->name }}</h1>
            <p class="mt-1 text-sm text-ink-muted">
                {{ __('classrooms.student_summary', ['done' => $program['doneCount'], 'units' => $program['units']->count(), 'words' => $summary['wordsKnown']]) }}
                · {{ trans_choice('classrooms.streak_days', $summary['streak'], ['count' => $summary['streak']]) }}
                · {{ __('classrooms.col_last_active') }}: {{ $summary['lastActive'] ? $summary['lastActive']->copy()->setTimezone(config('app.display_timezone'))->format('d/m/Y H:i') : __('classrooms.never_active') }}
            </p>
        </header>
    </div>

    <section aria-labelledby="units-title">
        <h2 id="units-title" class="mb-3 section-title">{{ __('classrooms.program_units') }}</h2>
        @if ($program['units']->isEmpty())
            <p class="card p-8 text-center text-sm text-ink-muted">{{ __('classrooms.no_units') }}</p>
        @else
            <div class="card overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">{{ __('classrooms.col_unit') }}</th>
                            <th scope="col" class="px-5 py-3 font-medium">{{ __('classrooms.col_words') }}</th>
                            <th scope="col" class="px-5 py-3 font-medium">{{ __('classrooms.col_quiz') }}</th>
                            <th scope="col" class="px-5 py-3 font-medium">{{ __('classrooms.col_status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($program['units'] as $item)
                            <tr wire:key="unit-{{ $item['unit']->id }}">
                                <td class="px-5 py-3"><span class="font-medium">{{ $item['unit']->label() }}</span> <span class="text-ink-muted">{{ $item['unit']->title() }}</span></td>
                                <td class="px-5 py-3 tabular-nums">{{ $item['known'] }}/{{ $item['words'] }}</td>
                                <td class="px-5 py-3 tabular-nums">{{ __('classrooms.stars', ['count' => $item['stars']]) }}</td>
                                <td class="px-5 py-3">
                                    @if ($item['done'])
                                        <span class="pill bg-good-soft text-good">{{ __('classrooms.unit_done') }}</span>
                                    @elseif ($program['current'] && $program['current']['unit']->is($item['unit']))
                                        <span class="pill bg-brand-50 text-brand-700">{{ __('classrooms.unit_current') }}</span>
                                    @else
                                        <span class="text-ink-subtle">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section aria-labelledby="marks-title">
        <h2 id="marks-title" class="mb-3 section-title">{{ __('classrooms.assignment_marks') }}</h2>
        @if ($assignments->isEmpty())
            <p class="card p-8 text-center text-sm text-ink-muted">{{ __('classrooms.no_assignments') }}</p>
        @else
            <div class="card overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">{{ __('classrooms.col_exercise') }}</th>
                            <th scope="col" class="px-5 py-3 font-medium">{{ __('classrooms.col_due') }}</th>
                            <th scope="col" class="px-5 py-3 font-medium">{{ __('classrooms.col_best') }}</th>
                            <th scope="col" class="px-5 py-3 font-medium">{{ __('classrooms.col_submitted') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($assignments as $assignment)
                            @php
                                $attempt = $attempts->get($assignment->skill_exercise_id);
                                $firstAt = $attempt ? Illuminate\Support\Carbon::parse($attempt->first_at) : null;
                                $late = $firstAt && $assignment->due_at && $firstAt->gt($assignment->due_at);
                            @endphp
                            <tr wire:key="assignment-{{ $assignment->id }}">
                                <td class="px-5 py-3"><span class="font-medium">{{ $assignment->exercise?->title() }}</span> <span class="text-ink-subtle">· {{ $assignment->exercise?->skill->label() }}</span></td>
                                <td class="px-5 py-3 text-ink-muted">{{ $assignment->due_at ? $assignment->due_at->copy()->setTimezone(config('app.display_timezone'))->format('d/m/Y H:i') : '—' }}</td>
                                <td class="px-5 py-3 tabular-nums">
                                    @if (! $attempt)
                                        <span class="text-ink-subtle">{{ __('classrooms.not_submitted') }}</span>
                                    @elseif ($attempt->best_score === null || ! $attempt->max_score)
                                        {{ __('classrooms.not_marked') }}
                                    @else
                                        {{ $attempt->best_score }}/{{ $attempt->max_score }}
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-ink-muted">
                                    @if ($firstAt)
                                        {{ $firstAt->copy()->setTimezone(config('app.display_timezone'))->format('d/m/Y H:i') }}
                                        @if ($late) <span class="pill bg-bad-soft text-bad">{{ __('classrooms.late') }}</span> @endif
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $assignments->links() }}</div>
        @endif
    </section>
    {{-- AM-055: badges the student holds, and the teacher badge with a preset reason. --}}
    <section aria-labelledby="badges-title" class="panel">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 id="badges-title" class="panel-title">{{ __('achievements.title') }} ({{ $badges->count() }})</h2>
                <p class="panel-hint">{{ __('achievements.award_intro') }}</p>
            </div>
            <a href="{{ route('classmates.show', $student) }}" class="btn-quiet">{{ __('achievements.profile_title', ['name' => $student->name]) }}</a>
        </div>

        @can('awardBadge', $student)
            <div class="mt-4 flex flex-wrap gap-2" role="group" aria-label="{{ __('achievements.award_title') }}">
                @foreach (App\Enums\AwardReason::cases() as $reason)
                    @php $given = in_array($reason->value, $givenReasons, true); @endphp
                    <button type="button" wire:click="award('{{ $reason->value }}')" @disabled($given)
                        @class(['btn-secondary h-9 text-sm', 'opacity-60' => $given])>
                        <span aria-hidden="true">{{ $reason->emoji() }}</span> {{ $reason->label() }}
                        @if ($given) <span class="pill bg-good-soft text-good">{{ __('achievements.award_has') }}</span> @endif
                    </button>
                @endforeach
            </div>
        @endcan

        @if ($badges->isNotEmpty())
            <ul class="mt-4 flex flex-wrap gap-3">
                @foreach ($badges as $badge)
                    <li wire:key="badge-{{ $badge->id }}" class="flex w-20 flex-col items-center gap-1 text-center" title="{{ $badge->achievement->how() }}">
                        <x-achievement.medal :badge="$badge->achievement" :emoji="$badge->emoji()" class="size-12" />
                        <span class="text-[11px] leading-tight font-medium">{{ $badge->title() }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
