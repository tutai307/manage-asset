<div class="space-y-8">
    <header class="page-header">
        <h1 class="page-title">{{ __('teachers.title') }}</h1>
        <p class="mt-1 text-sm text-ink-muted">{{ __('teachers.subtitle') }}</p>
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
                                    <a href="{{ route('classrooms.show', $class) }}" class="pill mr-1 mb-1 bg-ground text-ink hover:bg-brand-50">
                                        {{ $class->name }} · {{ App\Enums\ClassDuty::from($class->pivot->duty)->label() }}
                                    </a>
                                @empty
                                    <span class="text-ink-subtle">{{ __('teachers.no_classes') }}</span>
                                @endforelse
                            </td>
                            <td class="px-5 py-3 text-right">
                                <button type="button"
                                    wire:click="resetPassword({{ $teacher->id }})"
                                    wire:confirm="{{ __('teachers.reset_password_confirm', ['name' => $teacher->name]) }}"
                                    class="btn-quiet"> {{ __('teachers.reset_password') }}
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div>{{ $teachers->links() }}</div>
    @endif
</div>
