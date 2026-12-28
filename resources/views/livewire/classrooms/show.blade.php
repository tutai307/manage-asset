<div class="space-y-8">
    <div>
        <a href="{{ route('classrooms.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-ink-muted transition hover:text-ink">
            <x-icon name="arrow-left" class="size-4" /> {{ __('classrooms.title') }}
        </a>
        <header class="mt-4 page-header">
            <h1 class="page-title">{{ __('classrooms.class_name', ['name' => $classroom->nameWithYear()]) }}</h1>
            <p class="mt-1 text-sm text-ink-muted">{{ trans_choice('classrooms.student_total', $students->total(), ['count' => $students->total()]) }}</p>
            {{-- AM-043: who works in this class, and the viewer's own duty. --}}
            <p class="mt-2 flex flex-wrap items-center gap-2 text-sm">
                @forelse ($staff as $member)
                    <span class="pill bg-ground text-ink">
                        {{ $member->name }} · {{ App\Enums\ClassDuty::from($member->pivot->duty)->label() }}
                    </span>
                @empty
                    <span class="text-ink-subtle">{{ __('classrooms.no_staff') }}</span>
                @endforelse
            </p>
            <p class="mt-3 flex flex-wrap gap-2">
                <a href="{{ route('classrooms.progress', $classroom) }}" class="btn-secondary">{{ __('classrooms.view_progress') }}</a>
                <a href="{{ route('classrooms.mistakes', $classroom) }}" class="btn-secondary">{{ __('mistakes.class_open') }}</a>
                <a href="{{ route('classrooms.feed', $classroom) }}" class="btn-secondary"><x-icon name="trophy" class="size-4" /> {{ __('achievements.feed_open') }}</a>
                @can('promote', $classroom)
                    <a href="{{ route('classrooms.promote', $classroom) }}" class="btn-secondary"><x-icon name="arrow-right" class="size-4" /> {{ __('classrooms.promote_button') }}</a>
                @endcan
            </p>
            @if ($classroom->isArchived())
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-line bg-ground p-3 text-sm">
                    <p class="text-ink-muted">{{ __('classrooms.archived_notice', ['year' => App\Services\SchoolYear::label($classroom->school_year ?? '')]) }}</p>
                    @can('deleteGraduates', $classroom)
                        @if ($graduates > 0)
                            <button type="button" wire:click="deleteGraduates" wire:confirm="{{ __('classrooms.delete_graduates_confirm', ['count' => $graduates]) }}" class="btn-quiet text-bad hover:bg-bad-soft">
                                {{ __('classrooms.delete_graduates', ['count' => $graduates]) }}
                            </button>
                        @endif
                    @endcan
                </div>
            @endif
            @if ($myDuties !== [] && ! $canTeach)
                <p class="mt-2 text-sm text-ink-muted">{{ __('classrooms.homeroom_view_only') }}</p>
            @endif
        </header>
    </div>

    {{-- AM-044: a school leader assigns English teachers and the homeroom teacher. --}}
    @if ($canAssignStaff)
        <section class="card p-5" aria-labelledby="staff-title">
            <h2 id="staff-title" class="section-title">{{ __('classrooms.staff') }}</h2>
            <p class="mt-1 text-sm text-ink-muted">{{ __('classrooms.staff_hint') }}</p>

            @if ($staff->isNotEmpty())
                <ul class="mt-4 divide-y divide-line rounded-(--radius-control) border border-line">
                    @foreach ($staff as $member)
                        @php $duty = App\Enums\ClassDuty::from($member->pivot->duty); @endphp
                        <li wire:key="staff-{{ $member->id }}-{{ $duty->value }}" class="flex items-center justify-between gap-3 px-4 py-2.5 text-sm">
                            <span><span class="font-medium">{{ $member->name }}</span> <span class="text-ink-subtle">· {{ $duty->label() }}</span></span>
                            <button type="button" class="btn-quiet shrink-0 whitespace-nowrap text-bad"
                                wire:click="removeStaff({{ $member->id }}, '{{ $duty->value }}')"
                                wire:confirm="{{ __('classrooms.staff_remove_confirm', ['name' => $member->name, 'duty' => $duty->label()]) }}">
                                {{ __('classrooms.staff_remove') }}
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif

            <form wire:submit="assignStaff" class="mt-4 flex flex-wrap items-end gap-3">
                <div class="min-w-56 flex-1">
                    <label for="staffUserId" class="mb-1.5 block text-sm font-medium">{{ __('classrooms.staff_teacher') }}</label>
                    <select wire:model="staffUserId" id="staffUserId" class="form-input">
                        <option value="">{{ __('classrooms.staff_pick_teacher') }}</option>
                        @foreach ($teachers as $teacher)
                            <option value="{{ $teacher->id }}">{{ $teacher->name }} ({{ $teacher->username }})</option>
                        @endforeach
                    </select>
                    @error('staffUserId') <p class="mt-1.5 text-sm text-bad">{{ $message }}</p> @enderror
                </div>
                <div class="w-48">
                    <label for="staffDuty" class="mb-1.5 block text-sm font-medium">{{ __('classrooms.staff_duty') }}</label>
                    <select wire:model="staffDuty" id="staffDuty" class="form-input">
                        @foreach ($duties as $duty)
                            <option value="{{ $duty->value }}">{{ $duty->label() }}</option>
                        @endforeach
                    </select>
                    @error('staffDuty') <p class="mt-1.5 text-sm text-bad">{{ $message }}</p> @enderror
                </div>
                <button type="submit" wire:loading.attr="disabled" wire:target="assignStaff" class="btn-primary">{{ __('classrooms.staff_assign') }}</button>
            </form>
            <p class="mt-2 text-xs text-ink-subtle">{{ __('classrooms.staff_homeroom_rule') }}</p>
        </section>
    @endif

    {{-- AM-042: the unit the class is studying; students' home pages plan their day around it. --}}
    <section class="card flex flex-wrap items-end gap-4 p-5" aria-labelledby="current-unit-title">
        <div class="min-w-60 flex-1">
            <h2 id="current-unit-title" class="section-title">{{ __('classrooms.current_unit') }}</h2>
            <p class="mt-1 text-sm text-ink-muted">{{ __('classrooms.current_unit_hint') }}</p>
        </div>
        <div class="w-full sm:w-80">
            <label for="current-unit" class="sr-only">{{ __('classrooms.current_unit') }}</label>
            <select id="current-unit" class="form-input" @disabled(! $canTeach)
                wire:change="setCurrentUnit($event.target.value)">
                <option value="">{{ __('classrooms.current_unit_none') }}</option>
                @foreach ($units as $unit)
                    <option value="{{ $unit->id }}" @selected($classroom->current_unit_id === $unit->id)>
                        @if ($classroom->grade === null){{ __('classrooms.grade_short', ['grade' => $unit->grade]) }} · @endif{{ $unit->label() }} — {{ $unit->title() }}
                    </option>
                @endforeach
            </select>
        </div>
    </section>

    @if ($credentials)
        {{-- Shown once, then gone: the only place these passwords are readable. --}}
        <section class="rounded-(--radius-card) border border-warn/40 bg-warn-soft p-5" data-leave-warning="{{ __('common.leave_warning') }}">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="section-title">{{ __('classrooms.credentials_title') }}</h2>
                    <p class="mt-1 text-sm text-ink-muted">{{ __('classrooms.credentials_hint') }}</p>
                </div>
                <button type="button" onclick="window.print()" class="btn-secondary"> {{ __('classrooms.print') }}
                </button>
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="data-table">
                    <caption class="sr-only">{{ __('classrooms.credentials_title') }}</caption>
                    <thead>
                        <tr>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('classrooms.student_name') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('auth.username') }}</th>
                            <th scope="col" class="py-2 font-medium">{{ __('auth.password_label') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($credentials as $i => $row)
                            <tr wire:key="credential-{{ $i }}">
                                <td class="py-2 pr-4">{{ $row['name'] }}</td>
                                <td class="py-2 pr-4 font-mono">{{ $row['username'] }}</td>
                                <td class="py-2 font-mono font-semibold">{{ $row['password'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($canManageStudents)
    <section class="card p-5">
        <h2 class="section-title">{{ __('classrooms.add_students') }}</h2>

        <form wire:submit="addStudents" class="mt-4 space-y-3">
            <label for="studentNames" class="block text-sm text-ink-muted">{{ __('classrooms.student_names_hint') }}</label>
            <textarea wire:model="studentNames" id="studentNames" rows="5" placeholder="Nguyễn Văn An&#10;Lê Thị Bình" class="form-input"></textarea>
            @error('studentNames') <p class="text-sm text-bad">{{ $message }}</p> @enderror

            <button type="submit" wire:loading.attr="disabled" wire:target="addStudents" class="btn-primary">
                {{ __('classrooms.add_students_button') }}
            </button>
        </form>
    </section>
    @endif

    <section>
        <h2 class="mb-3 section-title">
            {{ __('classrooms.students') }}
            <span class="font-normal text-ink-subtle tabular-nums">({{ $students->total() }})</span>
        </h2>

        @if ($students->isEmpty())
            <p class="card p-8 text-center text-sm text-ink-muted">{{ __('classrooms.no_students') }}</p>
        @else
            <div class="card overflow-x-auto">
                <table class="data-table">
                    <caption class="sr-only">{{ __('classrooms.students') }}</caption>
                    <thead>
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">{{ __('classrooms.student_name') }}</th>
                            <th scope="col" class="hidden px-5 py-3 font-medium sm:table-cell">{{ __('auth.username') }}</th>
                            <th scope="col" class="px-5 py-3"><span class="sr-only">{{ __('common.actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($students as $student)
                            <tr wire:key="student-{{ $student->id }}">
                                <td class="px-5 py-3 font-medium">
                                    <a href="{{ route('classrooms.student', [$classroom, $student->id]) }}" class="hover:text-brand-600 hover:underline">{{ $student->name }}</a>
                                    <span class="block font-mono text-xs font-normal text-ink-muted sm:hidden">{{ $student->username }}</span>
                                </td>
                                <td class="hidden px-5 py-3 font-mono text-ink-muted sm:table-cell">{{ $student->username }}</td>
                                <td class="px-5 py-3 text-right">
                                    <div class="flex flex-col items-end gap-1 sm:flex-row sm:justify-end">
                                    @if ($canManageStudents)
                                    <button type="button"
                                        wire:click="resetPassword({{ $student->id }})"
                                        wire:confirm="{{ __('classrooms.reset_password_confirm', ['name' => $student->name]) }}"
                                        class="btn-quiet"> {{ __('classrooms.reset_password') }}
                                    </button>
                                    @endif
                                    @if ($canRemoveStudents)
                                    <button type="button"
                                        wire:click="removeStudent({{ $student->id }})"
                                        wire:confirm="{{ __('classrooms.remove_student_confirm', ['name' => $student->name]) }}"
                                        class="btn-quiet text-bad hover:bg-bad-soft"> {{ __('classrooms.remove_student') }}
                                    </button>
                                    @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $students->links() }}</div>
        @endif
    </section>
</div>
