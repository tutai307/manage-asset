<div class="space-y-8">
    <header class="page-header">
        <h1 class="page-title">{{ __('teachers.title') }}</h1>
        <p class="mt-1 text-sm text-ink-muted">{{ __('teachers.subtitle') }} {{ __('teachers.assign_intro') }}</p>
    </header>

    @if ($credentials)
        {{-- Shown once, then gone: the only place these passwords are readable. --}}
        <section class="rounded-(--radius-card) border border-warn/40 bg-warn-soft p-5" data-leave-warning="{{ __('common.leave_warning') }}">
            <h2 class="section-title">{{ __('teachers.credentials_title') }}</h2>
            <p class="mt-1 text-sm text-ink-muted">{{ __('teachers.credentials_hint') }}</p>

            <div class="mt-4 overflow-x-auto">
                <table class="data-table">
                    <caption class="sr-only">{{ __('teachers.credentials_title') }}</caption>
                    <thead>
                        <tr>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('teachers.name') }}</th>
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

    @if ($teachers->isEmpty())
        <p class="card p-8 text-center text-sm text-ink-muted">{{ __('teachers.none') }}</p>
    @else
        <div class="card overflow-x-auto">
            <table class="data-table">
                <caption class="sr-only">{{ __('teachers.title') }}</caption>
                <thead>
                    <tr>
                        <th scope="col" class="px-5 py-3 font-medium">{{ __('teachers.name') }}</th>
                        <th scope="col" class="px-5 py-3 font-medium">{{ __('auth.username') }}</th>
                        <th scope="col" class="px-5 py-3 font-medium">{{ __('teachers.classes') }}</th>
                        <th scope="col" class="px-5 py-3"><span class="sr-only">{{ __('common.actions') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($teachers as $teacher)
                        <tr wire:key="teacher-{{ $teacher->id }}">
                            <td class="px-5 py-3 font-medium">{{ $teacher->name }}</td>
                            <td class="px-5 py-3 font-mono text-ink-muted">{{ $teacher->username }}</td>
                            {{-- AM-044: the classes each teacher works in, with the duty. --}}
                            <td class="px-5 py-3 text-ink-muted">
                                @forelse ($teacher->staffedClassrooms as $class)
                                    @php $classDuty = App\Enums\ClassDuty::from($class->pivot->duty); @endphp
                                    <span wire:key="duty-{{ $teacher->id }}-{{ $class->id }}-{{ $classDuty->value }}" class="pill mr-1 mb-1 bg-ground pr-1 text-ink">
                                        <a href="{{ route('classrooms.show', $class) }}" class="hover:text-brand-700">{{ $class->name }} · {{ $classDuty->label() }}</a>
                                        <button type="button" class="grid size-4 place-items-center rounded-full text-ink-subtle hover:bg-bad-soft hover:text-bad"
                                            wire:click="removeClass({{ $teacher->id }}, {{ $class->id }}, '{{ $classDuty->value }}')"
                                            wire:confirm="{{ __('classrooms.staff_remove_confirm', ['name' => $teacher->name, 'duty' => $classDuty->label()]) }}"
                                            aria-label="{{ __('teachers.unassign_label', ['class' => $class->name]) }}">
                                            <x-icon name="x" class="size-3" />
                                        </button>
                                    </span>
                                @empty
                                    <span class="text-ink-subtle">{{ __('teachers.no_classes') }}</span>
                                @endforelse
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <button type="button" wire:click="startAssigning({{ $teacher->id }})" class="btn-secondary py-1.5"
                                    aria-expanded="{{ $assigningId === $teacher->id ? 'true' : 'false' }}">
                                    <x-icon name="plus" class="size-4" /> {{ __('teachers.assign') }}
                                </button>
                                <button type="button"
                                    wire:click="resetPassword({{ $teacher->id }})"
                                    wire:confirm="{{ __('teachers.reset_password_confirm', ['name' => $teacher->name]) }}"
                                    class="btn-quiet"> {{ __('teachers.reset_password') }}
                                </button>
                            </td>
                        </tr>
                        @if ($assigningId === $teacher->id)
                            <tr wire:key="assign-{{ $teacher->id }}" class="bg-brand-50/50">
                                <td colspan="4" class="px-5 py-4">
                                    <form wire:submit="assignClass" class="flex flex-wrap items-end gap-3">
                                        <p class="w-full text-sm font-medium">{{ __('teachers.assign_for', ['name' => $teacher->name]) }}</p>
                                        <div class="w-40">
                                            <label for="classroomId" class="mb-1.5 block text-sm font-medium">{{ __('teachers.assign_class') }}</label>
                                            <select wire:model="classroomId" id="classroomId" class="form-input">
                                                <option value="">{{ __('teachers.assign_pick_class') }}</option>
                                                @foreach ($classrooms as $classroom)
                                                    <option value="{{ $classroom->id }}">{{ $classroom->name }}</option>
                                                @endforeach
                                            </select>
                                            @error('classroomId') <p class="mt-1.5 text-sm text-bad">{{ $message }}</p> @enderror
                                        </div>
                                        <div class="w-48">
                                            <label for="duty" class="mb-1.5 block text-sm font-medium">{{ __('classrooms.staff_duty') }}</label>
                                            <select wire:model="duty" id="duty" class="form-input">
                                                @foreach ($duties as $option)
                                                    <option value="{{ $option->value }}">{{ $option->label() }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <button type="submit" wire:loading.attr="disabled" wire:target="assignClass" class="btn-primary">{{ __('classrooms.staff_assign') }}</button>
                                        <button type="button" wire:click="startAssigning({{ $teacher->id }})" class="btn-quiet">{{ __('teachers.assign_done') }}</button>
                                        <p class="w-full text-xs text-ink-subtle">{{ __('classrooms.staff_homeroom_rule') }}</p>
                                    </form>
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>

        <div>{{ $teachers->links() }}</div>
    @endif
</div>
