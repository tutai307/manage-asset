@php
    use App\Enums\DailyItemFormat;
    use App\Enums\DailyItemKind;

    $kind = DailyItemKind::from($question['kind']);
    $optionLang = $question['ask'] === 'heard' ? 'vi' : 'en';
    $promptLang = in_array($question['ask'], ['meaning', 'order'], true) ? 'vi' : 'en';
@endphp

<div class="mx-auto max-w-2xl space-y-6" data-skill="{{ $kind->tone() }}">
    <div class="flex items-center gap-4">
        <a href="{{ route('daily.index', auth()->user()->role->canTeach() ? ['grade' => $unit->grade] : []) }}" aria-label="{{ __('daily.leave') }}"
            class="grid size-10 shrink-0 place-items-center rounded-xl text-ink-muted transition hover:bg-line hover:text-ink">
            <x-icon name="x" class="size-6" />
        </a>
        <div class="h-3.5 flex-1 overflow-hidden rounded-full bg-line" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $count }}" aria-valuenow="{{ $done }}"
            aria-label="{{ __('daily.progress', ['done' => $done, 'total' => $count]) }}">
            <div class="h-full rounded-full bg-good transition-[width] duration-300" style="width: {{ round($done / $count * 100) }}%"></div>
        </div>
        <span class="text-sm font-semibold text-ink-muted tabular-nums learn:font-black" aria-hidden="true">{{ $done }}/{{ $count }}</span>
    </div>

    {{-- A new key per question and per state, so no choice is carried over to the next one. --}}
    <section wire:key="q-{{ $index }}-{{ $done }}-{{ count($session->queue) }}-{{ $feedback ? 'answered' : 'open' }}" class="card p-5 sm:p-7">
        <p class="flex flex-wrap items-center gap-2 text-sm text-ink-muted">
            <span class="pill bg-(--skill) py-1 text-white">{{ $kind->label() }}</span>
            <span>{{ $unit->label() }}</span>
        </p>
        <h1 class="mt-3 text-xl font-bold learn:text-2xl learn:font-black">{{ __('daily.ask.'.$question['ask']) }}</h1>

        @if ($question['prompt'] !== '')
            <p lang="{{ $promptLang }}" class="mt-3 text-lg font-semibold whitespace-pre-line learn:text-xl learn:font-extrabold">{{ $question['prompt'] }}</p>
        @endif
        @if ($question['hint'])
            <p lang="vi" class="mt-1 text-ink-muted">{{ $question['hint'] }}</p>
        @endif

        @if ($question['audio'])
            {{-- The spoken word is in the page, since the browser has to ask for its sound. --}}
            <button type="button" x-data x-on:click="speakEnglish(@js($question['audio']))" class="btn-skill mt-4 learn:px-6 learn:py-3.5 learn:text-base"
                @if ($format === DailyItemFormat::Listen && ! $feedback) x-init="speakEnglish(@js($question['audio']))" @endif>
                <x-icon name="speaker" class="size-5" /> {{ $format === DailyItemFormat::Record ? __('daily.listen_model') : __('daily.listen') }}
            </button>
        @endif

        @if ($feedback)
            {{-- The answered question: the options stay, with the right one and the student's marked in words. --}}
            <div class="mt-5 rounded-(--radius-control) p-4 {{ $feedback['correct'] ? 'bg-good-soft' : 'bg-bad-soft' }}" role="status">
                <p @class(['flex items-center gap-2 text-lg font-bold learn:font-black', 'text-good' => $feedback['correct'], 'text-bad' => ! $feedback['correct']])>
                    <x-icon :name="$feedback['correct'] ? 'check' : 'x'" class="size-6" />
                    {{ $feedback['correct'] ? __('daily.correct') : __('daily.wrong') }}
                </p>
                @unless ($feedback['correct'])
                    <p class="mt-2"><span class="text-ink-muted">{{ __('skills.your_answer') }}:</span> <span lang="{{ $optionLang }}">{{ $feedback['given'] }}</span></p>
                @endunless
                <p class="mt-1"><span class="text-ink-muted">{{ __('daily.right_answer') }}:</span> <strong lang="{{ $optionLang }}">{{ $question['answer'] }}</strong></p>
                @if ($question['explanation_vi'])
                    <p lang="vi" class="mt-2 text-sm text-ink-muted learn:text-base">{{ $question['explanation_vi'] }}</p>
                @endif
                @unless ($feedback['correct'])
                    <p class="mt-2 text-sm font-semibold">{{ __('daily.comes_back') }}</p>
                @endunless
            </div>
            <button type="button" wire:click="next" wire:loading.attr="disabled" x-data x-init="$nextTick(() => $el.focus())" class="btn-primary mt-5 w-full learn:py-3.5 learn:text-base">{{ __('daily.continue') }}</button>
        @elseif ($format === DailyItemFormat::Order)
            <div class="mt-5" x-data="{ tiles: @js($question['options']), chosen: [] }">
                <p class="text-sm font-semibold text-ink-muted">{{ __('daily.your_sentence') }}</p>
                <div class="mt-2 flex min-h-14 flex-wrap items-center gap-2 border-b border-line-strong pb-2" lang="en" aria-live="polite">
                    <template x-for="i in chosen" :key="i">
                        <button type="button" class="btn-secondary" x-text="tiles[i]" x-on:click="chosen = chosen.filter((c) => c !== i)"></button>
                    </template>
                    <span x-show="chosen.length === 0" lang="{{ app()->getLocale() }}" class="text-sm text-ink-subtle">{{ __('daily.tap_words') }}</span>
                </div>
                <div class="mt-4 flex min-h-12 flex-wrap gap-2" lang="en">
                    <template x-for="(tile, i) in tiles" :key="i">
                        <button type="button" class="btn-secondary disabled:opacity-30" x-text="tile" x-bind:disabled="chosen.includes(i)" x-on:click="chosen.push(i)"></button>
                    </template>
                </div>
                <button type="button" class="btn-primary mt-6 w-full learn:py-3.5 learn:text-base" x-bind:disabled="chosen.length !== tiles.length"
                    wire:loading.attr="disabled" x-on:click="$wire.answer({{ $index }}, chosen.map((i) => tiles[i]).join(' '))">{{ __('daily.check') }}</button>
            </div>
        @elseif ($format === DailyItemFormat::Record)
            <div class="mt-5 space-y-4" x-data="readAloud()">
                <div class="flex flex-wrap gap-3">
                    <button type="button" class="btn-secondary" x-show="! recording" x-on:click="start()"><x-icon name="microphone" class="size-5" /> {{ __('daily.record_start') }}</button>
                    <button type="button" class="btn-bad" x-show="recording" x-cloak x-on:click="stop()"><x-icon name="pause" class="size-5" /> {{ __('daily.record_stop') }}</button>
                    <button type="button" class="btn-secondary" x-show="url && ! recording" x-cloak x-on:click="play()"><x-icon name="replay" class="size-5" /> {{ __('daily.record_play') }}</button>
                </div>
                <p role="alert" x-show="blocked" x-cloak class="text-sm font-medium text-bad">{{ __('daily.record_blocked') }}</p>
                <p class="text-sm text-ink-muted">{{ __('daily.record_private') }}</p>
                <button type="button" wire:click="skip({{ $index }})" wire:loading.attr="disabled" class="btn-primary w-full learn:py-3.5 learn:text-base">{{ __('daily.record_done') }}</button>
            </div>
        @else
            <form class="mt-5" x-data="{ picked: null }" x-on:submit.prevent="picked !== null && $wire.answer({{ $index }}, picked)">
                <fieldset class="space-y-2.5">
                    <legend class="sr-only">{{ __('daily.ask.'.$question['ask']) }}</legend>
                    @foreach ($question['options'] as $option)
                        <label class="flex cursor-pointer items-center gap-3 rounded-(--radius-control) border border-line-strong px-4 py-3 transition hover:bg-ground has-checked:border-(--skill) has-checked:bg-(--skill-soft) has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-brand-600">
                            <input type="radio" name="option" value="{{ $option }}" x-model="picked" class="size-4 accent-(--skill)">
                            <span lang="{{ $optionLang }}" class="font-medium learn:text-lg learn:font-bold">{{ $option }}</span>
                        </label>
                    @endforeach
                </fieldset>
                <button type="submit" class="btn-primary mt-6 w-full learn:py-3.5 learn:text-base" x-bind:disabled="picked === null" wire:loading.attr="disabled">{{ __('daily.check') }}</button>
                @if ($format->canBeSkipped())
                    <button type="button" wire:click="skip({{ $index }})" wire:loading.attr="disabled" class="btn-quiet mt-3">{{ __('daily.cannot_hear') }}</button>
                @endif
            </form>
        @endif
    </section>
</div>
