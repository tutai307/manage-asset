<div class="mx-auto max-w-4xl space-y-8">
    <header class="page-header">
        <h1 class="page-title">{{ __('account.change_password') }}</h1>
        <p class="mt-1 text-sm text-ink-muted">{{ __('account.change_password_hint') }}</p>
    </header>

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
        <form wire:submit="save" class="card space-y-5 p-6 sm:p-8"
            x-data="{
                show: false,
                get current() { return $wire.current_password ?? '' },
                get fresh() { return $wire.password ?? '' },
                get again() { return $wire.password_confirmation ?? '' },
            }">
            @foreach ([
                ['current_password', 'account.current_password_label', 'current-password'],
                ['password', 'account.new_password_label', 'new-password'],
                ['password_confirmation', 'account.confirm_password', 'new-password'],
            ] as [$field, $label, $autocomplete])
                <div>
                    <label for="{{ $field }}" class="mb-1.5 block text-sm font-semibold">{{ __($label) }}</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3 grid place-items-center text-ink-subtle" aria-hidden="true">
                            <x-icon name="key" class="size-4" />
                        </span>
                        <input wire:model="{{ $field }}" id="{{ $field }}" x-bind:type="show ? 'text' : 'password'" type="password"
                            autocomplete="{{ $autocomplete }}"
                            @if ($errors->has($field)) aria-invalid="true" aria-describedby="{{ $field }}-error" @endif
                            @class(['form-input pr-11 pl-9', 'border-bad!' => $errors->has($field)])>
                        @if ($loop->first)
                            <button type="button" x-on:click="show = ! show" x-bind:aria-pressed="show"
                                x-bind:aria-label="show ? @js(__('account.hide_password')) : @js(__('account.show_password'))"
                                x-bind:title="show ? @js(__('account.hide_password')) : @js(__('account.show_password'))"
                                class="absolute inset-y-0 right-1.5 my-auto grid size-8 place-items-center rounded-md text-ink-subtle transition hover:bg-ground hover:text-ink">
                                <x-icon name="eye" class="size-4" x-bind:class="show ? 'text-brand-600' : ''" />
                            </button>
                        @endif
                    </div>
                    @error($field) <p id="{{ $field }}-error" class="mt-1.5 text-sm text-bad">{{ $message }}</p> @enderror
                </div>
            @endforeach

            {{-- The rules the server checks, ticked off while typing --}}
            <ul class="space-y-1.5 rounded-(--radius-control) bg-ground px-4 py-3 text-sm" aria-live="polite">
                @foreach ([
                    ['fresh.length >= 8', 'account.rule_length'],
                    ['fresh.length > 0 && fresh !== current', 'account.rule_different'],
                    ['fresh.length > 0 && fresh === again', 'account.rule_match'],
                ] as [$passes, $rule])
                    <li class="flex items-center gap-2 transition" x-bind:class="({{ $passes }}) ? 'text-good font-semibold' : 'text-ink-muted'">
                        <span class="grid size-5 shrink-0 place-items-center rounded-full border transition"
                            x-bind:class="({{ $passes }}) ? 'border-good bg-good text-white' : 'border-line-strong'" aria-hidden="true">
                            <x-icon name="check" class="size-3" x-show="{{ $passes }}" />
                        </span>
                        {{ __($rule) }}
                    </li>
                @endforeach
            </ul>

            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="btn-primary w-full justify-center sm:w-auto">
                <span wire:loading.remove wire:target="save">{{ __('account.save_password') }}</span>
                <span wire:loading wire:target="save">{{ __('account.save_password') }}…</span>
            </button>
        </form>

        <aside class="card space-y-4 p-6">
            @learn
                @if (auth()->user()->companion)
                    <x-companion :companion="auth()->user()->companion" class="mx-auto size-24" />
                @endif
            @endlearn
            <h2 class="section-title">{{ __('account.tips_title') }}</h2>
            <ul class="space-y-3 text-sm text-ink-muted">
                <li class="flex gap-2.5"><x-icon name="info" class="mt-0.5 size-4 shrink-0 text-brand-600" /> {{ __('account.tip_1') }}</li>
                <li class="flex gap-2.5"><x-icon name="info" class="mt-0.5 size-4 shrink-0 text-brand-600" /> {{ __('account.tip_2') }}</li>
                @learn
                    <li class="flex gap-2.5"><x-icon name="info" class="mt-0.5 size-4 shrink-0 text-brand-600" /> {{ __('account.tip_3') }}</li>
                @endlearn
            </ul>
        </aside>
    </div>
</div>
