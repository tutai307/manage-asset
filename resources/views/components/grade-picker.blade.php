@props(['grades', 'grade', 'canChoose'])

{{-- Teachers switch grade; a student only sees their own. --}}
@if ($canChoose)
    <div role="group" aria-label="{{ __('curriculum.choose_grade') }}" class="inline-flex rounded-md border border-line bg-surface p-0.5">
        @foreach ($grades as $g)
            <button type="button" wire:click="setGrade({{ $g }})" aria-pressed="{{ (int) $grade === $g ? 'true' : 'false' }}"
                @class([
                    'rounded px-3 py-1 text-sm transition',
                    'bg-ink font-medium text-white' => (int) $grade === $g,
                    'text-ink-muted hover:text-ink' => (int) $grade !== $g,
                ])>
                {{ __('curriculum.grade_short', ['grade' => $g]) }}
            </button>
        @endforeach
    </div>
@else
    <p class="pill bg-brand-600 px-4 py-1.5 text-sm font-extrabold text-white">{{ __('curriculum.grade_n', ['grade' => $grade]) }}</p>
@endif
