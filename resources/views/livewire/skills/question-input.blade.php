{{--
    The answer field of one question, for the exercise page and the mistake notebook.
    $question, $model (the Livewire property it fills) and, optionally, $options in another order.
--}}
@if ($question->type === App\Enums\QuestionType::Matching)
    <select wire:model="{{ $model }}" lang="en" aria-label="{{ $question->prompt }}" class="form-input mt-3 sm:max-w-sm">
        <option value="">{{ __('skills.choose') }}</option>
        @foreach (($options ?? $question->options) as $option)
            <option value="{{ $option }}">{{ $option }}</option>
        @endforeach
    </select>
@elseif ($question->type === App\Enums\QuestionType::Reorder)
    {{-- Tap the words in order; the sentence built so far is the answer --}}
    <div x-data="{ words: @js($question->scrambledWords()), picked: [] }"
        x-init="$watch('picked', (p) => $wire.set('{{ $model }}', p.map((i) => words[i]).join(' '), false))">
        <p lang="en" class="mt-3 flex min-h-11 flex-wrap items-center gap-1.5 rounded-md border border-dashed border-line-strong px-3 py-2 learn:min-h-14 learn:rounded-2xl learn:border">
            <template x-for="(i, position) in picked" :key="position">
                <button type="button" x-on:click="picked.splice(position, 1)" x-text="words[i]"
                    class="rounded-md bg-(--skill) px-2.5 py-1 text-sm font-medium text-white learn:rounded-xl learn:px-3.5 learn:py-2 learn:text-base learn:font-extrabold learn:shadow-[0_var(--lift)_0_var(--skill-deep)]"></button>
            </template>
        </p>
        <div class="mt-2 flex flex-wrap items-center gap-1.5" lang="en">
            <template x-for="(word, i) in words" :key="i">
                <button type="button" x-show="! picked.includes(i)" x-on:click="picked.push(i)" x-text="word"
                    class="rounded-md border border-line bg-surface px-2.5 py-1 text-sm font-medium transition hover:border-(--skill) learn:rounded-xl learn:border learn:px-3.5 learn:py-2 learn:text-base learn:font-extrabold learn:shadow-[0_var(--lift)_0_var(--color-line)]"></button>
            </template>
            <button type="button" x-show="picked.length" x-on:click="picked = []" class="btn-quiet text-xs">{{ __('skills.reorder_clear') }}</button>
        </div>
    </div>
@elseif ($question->type->hasOptions())
    <div class="mt-3 grid gap-2" role="group">
        @foreach (($options ?? $question->options) as $option)
            <label class="flex cursor-pointer items-center gap-3 rounded-md border border-line px-3.5 py-2.5 text-sm transition hover:bg-ground has-checked:border-brand-600 has-checked:bg-brand-50 learn:rounded-2xl learn:border learn:px-4 learn:py-3.5 learn:text-base learn:font-bold learn:shadow-[0_var(--lift)_0_var(--color-line)] learn:has-checked:border-(--skill) learn:has-checked:bg-(--skill-soft) learn:has-checked:shadow-[0_var(--lift)_0_var(--skill)]">
                <input type="radio" wire:model="{{ $model }}" value="{{ $option }}"
                    name="question-{{ $question->id }}" class="size-4 accent-brand-600 learn:size-5 learn:accent-(--skill)">
                <x-marked :text="$option" :marks="$question->type === App\Enums\QuestionType::Pronunciation" lang="en" />
            </label>
        @endforeach
    </div>
@else
    <input type="text" wire:model="{{ $model }}" lang="en"
        aria-label="{{ __('skills.your_answer') }}"
        class="form-input mt-3" placeholder="{{ __('skills.type_answer') }}">
@endif
