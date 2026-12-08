@php
    $graduate = App\Actions\Classrooms\PromoteClassroom::GRADUATE;
    $new = App\Actions\Classrooms\PromoteClassroom::NEW_CLASS;
    $yearLabel = App\Services\SchoolYear::label($nextYear);
    $usesNew = in_array($new, $placements, true);
@endphp

<div class="space-y-6">
    <div>
        <a href="{{ route('classrooms.show', $classroom) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-ink-muted transition hover:text-ink">
            <x-icon name="arrow-left" class="size-4" /> {{ $classroom->nameWithYear() }}
        </a>
        <header class="mt-4 page-header">
            <h1 class="page-title">{{ __('classrooms.promote_title', ['name' => $classroom->name]) }}</h1>
            <p class="mt-1 text-sm text-ink-muted">{{ __('classrooms.promote_into', ['year' => $yearLabel]) }}</p>
        </header>
    </div>

    <form wire:submit="promote" class="space-y-6">
        <section class="panel">
            <h2 class="panel-title">{{ __('classrooms.promote_whole_class') }}</h2>
            <div class="mt-3 flex flex-wrap items-end gap-3">
                <div class="w-64">
                    <label for="place-all" class="mb-1.5 block text-sm font-medium">{{ __('classrooms.promote_place_all') }}</label>
                    <select id="place-all" class="form-input" x-on:change="$wire.placeAll($event.target.value)">
                        <option value="">—</option>
                        @include('livewire.classrooms.partials.promote-options')
                    </select>
                </div>
                @if ($usesNew)
                    <div class="w-48">
                        <label for="new-name" class="mb-1.5 block text-sm font-medium">{{ __('classrooms.promote_new_name') }}</label>
                        <input id="new-name" type="text" wire:model.blur="newClassName" class="form-input">
                        @error('newClassName') <p class="mt-1.5 text-sm text-bad">{{ $message }}</p> @enderror
                    </div>
                @endif
            </div>
        </section>

        <section class="card overflow-x-auto">
            <table class="data-table">
                <caption class="sr-only">{{ __('classrooms.promote_students') }}</caption>
                <thead>
                    <tr>
                        <th scope="col" class="px-5 py-3 font-medium">{{ __('classrooms.student') }}</th>
                        <th scope="col" class="px-5 py-3 font-medium">{{ __('classrooms.promote_goes_to') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $student)
                        <tr wire:key="student-{{ $student->id }}">
                            <td class="px-5 py-3 font-medium">{{ $student->name }}</td>
                            <td class="px-5 py-2">
                                <label for="place-{{ $student->id }}" class="sr-only">{{ __('classrooms.promote_goes_to') }}: {{ $student->name }}</label>
                                <select id="place-{{ $student->id }}" wire:model.live="placements.{{ $student->id }}" class="form-input w-56 py-1.5 text-sm">
                                    @include('livewire.classrooms.partials.promote-options')
                                </select>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="px-5 py-6 text-center text-sm text-ink-muted">{{ __('classrooms.no_students') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        @error('placements') <p class="text-sm text-bad">{{ $message }}</p> @enderror

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="promote"
                wire:confirm="{{ __('classrooms.promote_confirm', ['name' => $classroom->name]) }}">
                {{ __('classrooms.promote_button') }}
            </button>
            <p class="text-sm text-ink-muted">{{ __('classrooms.promote_after') }}</p>
        </div>
    </form>
</div>
