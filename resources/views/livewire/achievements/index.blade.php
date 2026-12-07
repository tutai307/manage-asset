@php
    $percent = $total > 0 ? (int) round($earnedCount / $total * 100) : 0;
    $timezone = config('app.display_timezone');
@endphp

<div class="space-y-8">
    <section class="rise card flex flex-wrap items-center gap-5 p-5 sm:p-6">
        <span class="grid size-16 shrink-0 place-items-center rounded-2xl bg-skill-language-soft text-skill-language">
            <x-icon name="trophy" class="size-9" />
        </span>
        <div class="min-w-0 flex-1">
            <h1 class="text-2xl font-black sm:text-3xl">{{ __('achievements.title') }}</h1>
            <p class="mt-1 text-sm font-semibold text-ink-muted">{{ __('achievements.collection_intro') }}</p>
            <div class="mt-3 flex items-center gap-3">
                <div class="h-3 flex-1 overflow-hidden rounded-full bg-line" role="progressbar" aria-valuenow="{{ $earnedCount }}" aria-valuemin="0" aria-valuemax="{{ $total }}" aria-label="{{ __('achievements.title') }}">
                    <div class="h-full rounded-full bg-skill-language transition-all" style="width: {{ $percent }}%"></div>
                </div>
                <span class="text-sm font-extrabold tabular-nums">{{ __('achievements.earned_count', ['count' => $earnedCount, 'total' => $total]) }}</span>
            </div>
        </div>
        <div class="flex w-full flex-wrap gap-2 sm:w-auto sm:flex-col">
            <a href="{{ route('classmates.show', auth()->user()) }}" class="btn-secondary flex-1">{{ __('nav.my_profile') }}</a>
            <a href="{{ route('feed.index') }}" class="btn-secondary flex-1">{{ __('achievements.feed_title') }}</a>
        </div>
    </section>

    @foreach ($shelves as $shelf)
        <section aria-labelledby="shelf-{{ $shelf['group']->value }}">
            <h2 id="shelf-{{ $shelf['group']->value }}" class="mb-3 text-lg font-black">{{ $shelf['group']->label() }}</h2>

            <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($shelf['badges'] as $card)
                    @php
                        $badge = $card['badge'];
                        $held = $card['held'];
                        $hidden = $badge->isSecret() && ! $held;
                    @endphp
                    <li wire:key="badge-{{ $badge->value }}-{{ $held?->id ?? 'locked' }}"
                        @class(['card flex flex-col items-center p-4 text-center', 'border-dashed' => ! $held])>
                        <x-achievement.medal :badge="$badge" :earned="(bool) $held" :emoji="$held?->emoji()" class="size-16" />

                        <h3 class="mt-2 text-sm leading-tight font-extrabold">{{ $hidden ? __('achievements.secret_name') : ($held?->title() ?? $badge->name()) }}</h3>
                        <p class="mt-1 text-xs font-semibold text-ink-subtle">
                            @if ($held?->awarder)
                                {{ __('achievements.from_teacher', ['name' => $held->awarder->name, 'reason' => $held->awardReason()?->label()]) }}
                            @else
                                {{ $hidden ? __('achievements.secret_how') : $badge->how() }}
                            @endif
                        </p>

                        @if ($held)
                            <p class="mt-2 text-[11px] font-bold text-good">{{ __('achievements.earned_on', ['date' => $held->earned_at->setTimezone($timezone)->format('d/m/Y')]) }}</p>

                            <div class="mt-auto flex gap-1.5 pt-3">
                                <button type="button" wire:click="togglePin({{ $held->id }})"
                                    @class(['grid size-9 place-items-center rounded-full border transition', 'border-brand-600 bg-brand-50 text-brand-700' => $held->pinned_at, 'border-line text-ink-subtle hover:text-ink' => ! $held->pinned_at])
                                    aria-pressed="{{ $held->pinned_at ? 'true' : 'false' }}"
                                    title="{{ $held->pinned_at ? __('achievements.unpin') : __('achievements.pin') }}">
                                    <x-icon name="bookmark" class="size-4" />
                                    <span class="sr-only">{{ $held->pinned_at ? __('achievements.unpin') : __('achievements.pin') }}</span>
                                </button>
                                @if ($held->in_feed)
                                    <button type="button" wire:click="toggleFeed({{ $held->id }})"
                                        @class(['grid size-9 place-items-center rounded-full border transition', 'border-warn bg-warn/10 text-warn' => $held->hidden_by_student, 'border-line text-ink-subtle hover:text-ink' => ! $held->hidden_by_student])
                                        aria-pressed="{{ $held->hidden_by_student ? 'true' : 'false' }}"
                                        title="{{ $held->hidden_by_student ? __('achievements.show_in_feed') : __('achievements.hide_from_feed') }}">
                                        <x-icon :name="$held->hidden_by_student ? 'eye-slash' : 'eye'" class="size-4" />
                                        <span class="sr-only">{{ $held->hidden_by_student ? __('achievements.show_in_feed') : __('achievements.hide_from_feed') }}</span>
                                    </button>
                                @endif
                            </div>
                        @elseif (! $hidden && $badge->showsProgress())
                            <div class="mt-auto w-full pt-3">
                                <div class="h-2 overflow-hidden rounded-full bg-line" role="progressbar" aria-valuenow="{{ $card['value'] }}" aria-valuemin="0" aria-valuemax="{{ $card['target'] }}" aria-label="{{ $badge->name() }}">
                                    <div class="h-full rounded-full bg-brand-600" style="width: {{ (int) round($card['value'] / $card['target'] * 100) }}%"></div>
                                </div>
                                <p class="mt-1 text-[11px] font-bold text-ink-subtle tabular-nums">{{ __('achievements.progress', ['value' => $card['value'], 'target' => $card['target']]) }}</p>
                            </div>
                        @else
                            <p class="mt-auto pt-3 text-[11px] font-bold text-ink-subtle">{{ __('achievements.locked') }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
</div>
