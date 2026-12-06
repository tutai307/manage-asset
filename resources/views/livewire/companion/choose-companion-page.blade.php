@php
    $backdrop = [
        // One solid backdrop per companion, the same as on the call screen.
        'miu' => 'bg-skill-language-soft',
        'robo' => 'bg-skill-writing-soft',
        'dino' => 'bg-skill-reading-soft',
        'oli' => 'bg-skill-listening-soft',
    ];
@endphp

<div class="mx-auto max-w-4xl space-y-8">
    <header class="page-header">
        <h1 class="page-title">{{ __('companions.journey_title') }}</h1>
        <p class="mt-1 text-sm text-ink-muted">
            {{ $firstTime ? __('companions.journey_welcome') : __('companions.journey_intro') }}
        </p>
    </header>

    <form wire:submit="save" class="space-y-8">
        {{-- AM-040: the companion who reads everything and talks with the student --}}
        <fieldset class="card p-5">
            <legend class="sr-only">{{ __('companions.journey_pick_companion') }}</legend>
            <h2 class="section-title" aria-hidden="true">{{ __('companions.journey_pick_companion') }}</h2>
            @if ($firstTime)
                <p class="mt-1 text-sm text-ink-muted">{{ __('companions.journey_intro') }}</p>
            @endif

            <ul class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ($companions as $option)
                    <li wire:key="journey-{{ $option->value }}" class="flex flex-col gap-2">
                        <label
                            class="flex h-full cursor-pointer flex-col items-center rounded-(--radius-card) border p-3 text-center transition has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-brand-600 {{ $backdrop[$option->value] }}"
                            x-bind:class="$wire.companion === @js($option->value)
                                ? 'border-brand-600 shadow-[0_var(--lift)_0_var(--color-brand-600)]'
                                : 'border-line shadow-[0_var(--lift)_0_var(--color-line)] hover:border-line-strong'">
                            <input type="radio" wire:model="companion" value="{{ $option->value }}" class="sr-only">
                            <x-companion :companion="$option" class="size-24" />
                            <span class="mt-2 font-semibold learn:text-lg learn:font-black">{{ $option->name() }}</span>
                            <span class="text-xs text-ink-muted">{{ $option->tagline() }}</span>
                            <span x-show="$wire.companion === @js($option->value)" x-cloak class="pill mt-2 bg-brand-600 text-white">{{ __('companions.chosen') }}</span>
                        </label>
                        <button type="button" class="btn-quiet justify-center text-sm"
                            x-on:click="speakEnglish(@js(__('companions.journey_sample', ['name' => ucfirst($option->value)])), {
                                url: @js($option->speechUrl()),
                                rate: speechRateFor($wire.level),
                            })">
                            <x-icon name="speaker" class="size-4" /> {{ __('companions.journey_listen') }}
                        </button>
                    </li>
                @endforeach
            </ul>
            @error('companion') <p class="mt-3 text-sm text-bad">{{ $message }}</p> @enderror
        </fieldset>

        {{-- AM-041: the level the student picks for themselves --}}
        <fieldset class="card p-5"
            x-data="{ rates: @js(collect($levels)->mapWithKeys(fn ($l) => [$l->value => $l->speechRate()])) }"
            x-init="window.speechRateFor = (level) => rates[level] ?? 1">
            <legend class="sr-only">{{ __('companions.journey_pick_level') }}</legend>
            <h2 class="section-title" aria-hidden="true">{{ __('companions.journey_pick_level') }}</h2>
            <p class="mt-1 text-sm text-ink-muted">{{ __('companions.journey_level_hint') }}</p>

            <ul class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($levels as $option)
                    <li wire:key="level-{{ $option->value }}">
                        <label
                            class="flex h-full cursor-pointer flex-col rounded-(--radius-card) border bg-surface p-4 transition has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-brand-600"
                            x-bind:class="$wire.level === @js($option->value)
                                ? 'border-brand-600 bg-brand-50 shadow-[0_var(--lift)_0_var(--color-brand-600)]'
                                : 'border-line shadow-[0_var(--lift)_0_var(--color-line)] hover:border-line-strong'">
                            <input type="radio" wire:model="level" value="{{ $option->value }}" class="sr-only">
                            <span class="flex items-center gap-1" aria-hidden="true">
                                @foreach ($levels as $step)
                                    <span @class([
                                        'h-2 w-5 rounded-full',
                                        'bg-brand-600' => $loop->index <= $loop->parent->index,
                                        'bg-line' => $loop->index > $loop->parent->index,
                                    ])></span>
                                @endforeach
                            </span>
                            <span class="mt-3 font-semibold learn:text-lg learn:font-black">{{ $option->label() }}</span>
                            <span class="mt-1 text-sm text-ink-muted">{{ $option->description() }}</span>
                        </label>
                    </li>
                @endforeach
            </ul>
            @error('level') <p class="mt-3 text-sm text-bad">{{ $message }}</p> @enderror
        </fieldset>

        <div class="flex justify-end">
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="btn-primary">
                {{ $firstTime ? __('companions.journey_start') : __('companions.journey_save') }}
            </button>
        </div>
    </form>
</div>
