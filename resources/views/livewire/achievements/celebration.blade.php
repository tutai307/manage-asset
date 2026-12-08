@php
    $student = auth()->user();
    $summary = $unseen->count() > App\Livewire\Achievements\Celebration::ONE_BY_ONE;
    $ids = $unseen->pluck('id')->all();
    $lines = $summary
        ? [__('achievement_lines.summary', [], 'en')]
        : $unseen->map(fn ($badge) => $badge->achievement->cheer())->all();
@endphp

<div data-celebration>
    @if ($unseen->isNotEmpty())
        {{-- A new key for a new set of badges, so Alpine starts the pop-up afresh. --}}
        <div wire:key="celebrate-{{ implode('-', $ids) }}"
            x-data="{
                show: true,
                step: 0,
                total: {{ $summary ? 1 : count($ids) }},
                lines: @js($lines),
                say() { window.speakEnglish(this.lines[this.step]) },
                next() {
                    if (this.step < this.total - 1) { this.step++; this.say(); return }
                    this.close()
                },
                close() {
                    this.show = false
                    window.stopSpeaking()
                    $wire.dismiss(@js($ids))
                },
            }"
            x-init="window.prefetchSpeech(lines); if (navigator.userActivation?.isActive) $nextTick(() => say())"
            x-show="show" x-on:keydown.escape.window="show && close()"
            class="fixed inset-0 z-50 grid place-items-center p-4" role="dialog" aria-modal="true" aria-labelledby="celebration-title">

            <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-show="show" x-transition.opacity x-on:click="close()"></div>

            {{-- Confetti: decorative, and left out under reduced motion (see app.css). --}}
            <div class="confetti" aria-hidden="true">
                @foreach (range(1, 28) as $i)
                    <span style="--x: {{ random_int(0, 100) }}%; --d: {{ random_int(0, 1200) / 1000 }}s; --r: {{ random_int(-200, 200) }}deg; --c: {{ ['#f5c542', '#2f5fc4', '#e0891f', '#16a34a', '#ec4899', '#5fd4f4'][$i % 6] }}"></span>
                @endforeach
            </div>

            <div x-show="show" x-trap.noscroll="show" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="scale-90 opacity-0" x-transition:enter-end="scale-100 opacity-100"
                class="card relative w-full max-w-md overflow-hidden p-6 text-center sm:p-8">

                @if ($summary)
                    <h2 id="celebration-title" class="text-2xl font-black text-brand-700">{{ __('achievements.popup_summary_title', ['count' => $unseen->count()]) }}</h2>
                    <p class="mt-2 text-sm font-semibold text-ink-muted">{{ __('achievements.popup_summary_intro') }}</p>

                    <ul class="mt-5 grid max-h-72 grid-cols-3 gap-3 overflow-y-auto sm:grid-cols-4">
                        @foreach ($unseen as $badge)
                            <li class="flex flex-col items-center gap-1">
                                <x-achievement.medal :badge="$badge->achievement" :emoji="$badge->emoji()" class="size-14" />
                                <span class="text-[11px] leading-tight font-extrabold">{{ $badge->title() }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="pill mx-auto bg-brand-100 text-brand-700">
                        {{ __('achievements.popup_title') }}
                        @if (count($ids) > 1)
                            <span class="tabular-nums" x-text="(step + 1) + '/' + total"></span>
                        @endif
                    </p>

                    @foreach ($unseen as $badge)
                        <div x-show="step === {{ $loop->index }}" @if (! $loop->first) x-cloak @endif>
                            <x-achievement.medal :badge="$badge->achievement" :emoji="$badge->emoji()" class="medal-pop mx-auto mt-4 size-32" />
                            <h2 @if ($loop->first) id="celebration-title" @endif class="mt-3 text-2xl font-black">{{ $badge->title() }}</h2>
                            <p class="mt-1 text-sm font-semibold text-ink-muted">
                                {{ $badge->awarder ? __('achievements.from_teacher', ['name' => $badge->awarder->name, 'reason' => $badge->awardReason()?->label()]) : $badge->achievement->how() }}
                            </p>
                            <p class="mt-1 text-xs font-bold tracking-wide text-ink-subtle uppercase">{{ $badge->achievement->tier()->label() }}</p>
                        </div>
                    @endforeach
                @endif

                {{-- The companion says the congratulation in English. --}}
                <div class="mt-5 flex items-center gap-3 rounded-2xl bg-ground p-3 text-left">
                    <x-companion :companion="$student->speakingCompanion()" class="size-14 shrink-0" />
                    <p class="min-w-0 flex-1 text-sm font-extrabold" lang="en" x-text="lines[step]">{{ $lines[0] }}</p>
                    <button type="button" x-on:click="say()" class="btn-secondary size-10 shrink-0 rounded-full p-0" aria-label="{{ __('achievements.popup_listen') }}" title="{{ __('achievements.popup_listen') }}">
                        <x-icon name="speaker" class="size-5" />
                    </button>
                </div>

                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    <a href="{{ route('achievements.index') }}" x-on:click="close()" class="btn-secondary">{{ __('achievements.popup_see_all') }}</a>
                    <button type="button" x-on:click="next()" class="btn-primary px-8"
                        x-text="step < total - 1 ? @js(__('achievements.popup_next')) : @js(__('achievements.popup_done'))">{{ __('achievements.popup_done') }}</button>
                </div>
            </div>
        </div>
    @endif
</div>
