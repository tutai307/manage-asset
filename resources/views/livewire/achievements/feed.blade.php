@php
    $me = auth()->user();
    $staff = $classroom !== null;
    $cheersOff = ! $staff && $classrooms->isNotEmpty() && $classrooms->every(fn ($c) => ! $c->cheers_enabled);
@endphp

<div class="mx-auto max-w-2xl space-y-6">
    <header class="rise">
        @if ($staff)
            <a href="{{ route('classrooms.show', $classroom) }}" class="btn-quiet -ml-2 mb-2"><x-icon name="arrow-left" class="size-4" /> {{ $classroom->name }}</a>
        @endif
        <h1 class="text-2xl font-black sm:text-3xl">{{ $staff ? __('achievements.feed_open') : __('achievements.feed_title') }}</h1>
        <p class="mt-1 text-sm font-semibold text-ink-muted">
            {{ $staff ? __('achievements.feed_intro_staff', ['class' => $classroom->name]) : __('achievements.feed_intro') }}
        </p>

        @if ($staff)
            <label class="mt-4 flex items-center justify-between gap-4 rounded-lg border border-line bg-surface p-3 text-sm font-medium">
                {{ __('achievements.feed_cheers_toggle') }}
                <button type="button" role="switch" aria-checked="{{ $classroom->cheers_enabled ? 'true' : 'false' }}" wire:click="toggleCheers"
                    @class(['relative h-6 w-11 shrink-0 rounded-full transition', 'bg-brand-600' => $classroom->cheers_enabled, 'bg-line-strong' => ! $classroom->cheers_enabled])>
                    <span @class(['absolute top-0.5 size-5 rounded-full bg-white shadow transition-all', 'left-[1.375rem]' => $classroom->cheers_enabled, 'left-0.5' => ! $classroom->cheers_enabled])></span>
                    <span class="sr-only">{{ __('achievements.feed_cheers_toggle') }}</span>
                </button>
            </label>
        @elseif ($classrooms->isNotEmpty())
            <p class="mt-2 flex flex-wrap gap-1.5">
                @foreach ($classrooms as $class)
                    <span class="pill bg-brand-100 text-brand-700">{{ __('achievements.feed_class', ['class' => $class->name]) }}</span>
                @endforeach
            </p>
        @endif
    </header>

    {{-- Congratulations received since the last visit. --}}
    @if ($inbox->isNotEmpty())
        <section class="card border-skill-language p-4 sm:p-5" aria-labelledby="inbox-title" data-skill="language">
            <h2 id="inbox-title" class="flex items-center gap-2 font-black">
                <x-icon name="bell" class="size-5 text-(--skill)" />
                {{ __('achievements.inbox_title') }}
                <span class="pill bg-(--skill) text-white">{{ trans_choice('achievements.inbox_count', $inbox->count(), ['count' => $inbox->count()]) }}</span>
            </h2>
            <ul class="mt-3 space-y-1.5 text-sm font-semibold">
                @foreach ($inbox as $item)
                    <li wire:key="inbox-{{ $item->id }}" class="flex items-start gap-2">
                        <span aria-hidden="true">{{ $item->reaction()?->emoji() ?? '💬' }}</span>
                        <span>
                            @if ($item->reaction())
                                {{ __('achievements.inbox_line_reaction', ['name' => $item->user->name, 'emoji' => $item->reaction()->emoji(), 'badge' => $item->achievement->title()]) }}
                            @else
                                {{ __('achievements.inbox_line_cheer', ['name' => $item->user->name, 'badge' => $item->achievement->title(), 'text' => '']) }}
                                <span class="font-extrabold" lang="en">{{ $item->message()?->english() }}</span>
                            @endif
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if (! $staff && $classrooms->isEmpty())
        <p class="card p-6 text-sm font-semibold text-ink-muted">{{ __('achievements.feed_no_class') }}</p>
    @else
        @if ($cheersOff)
            <p class="rounded-2xl bg-warn-soft p-3 text-sm font-semibold text-ink-muted">{{ __('achievements.feed_off') }}</p>
        @endif

        @forelse ($posts as $post)
            @php
                $mine = $post->user_id === $me->id;
                $reactions = $post->cheers->where('kind', App\Models\AchievementCheer::REACTION);
                $messages = $post->cheers->where('kind', App\Models\AchievementCheer::CHEER);
                $myReaction = $reactions->firstWhere('user_id', $me->id)?->value;
                $myCheer = $messages->firstWhere('user_id', $me->id)?->message();
                $canCheer = ! $mine && $cheerable->has($post->user_id);
                $people = $post->cheers->pluck('user_id')->unique()->count();
            @endphp
            <article wire:key="post-{{ $post->id }}" @class(['card p-4 sm:p-5', 'opacity-60' => $post->hidden_by_teacher])>
                <div class="flex items-center gap-3">
                    @if ($post->user->companion)
                        <x-companion :companion="$post->user->companion" class="size-10 shrink-0" />
                    @else
                        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-100 font-black text-brand-700">{{ mb_strtoupper(mb_substr(Illuminate\Support\Str::afterLast($post->user->name, ' '), 0, 1)) }}</span>
                    @endif
                    <p class="min-w-0 flex-1 text-sm leading-snug">
                        <a href="{{ route('classmates.show', $post->user) }}" class="font-extrabold hover:text-brand-700 hover:underline">{{ $mine ? __('achievements.feed_you') : $post->user->name }}</a>
                        <span class="font-semibold text-ink-muted">{{ $post->awarder ? __('achievements.feed_given', ['teacher' => $post->awarder->name]) : __('achievements.feed_earned') }}</span>
                        <span class="block text-xs font-semibold text-ink-subtle">{{ $post->earned_at->diffForHumans() }}</span>
                    </p>
                    @if ($staff)
                        <button type="button" wire:click="moderate({{ $post->id }})" class="btn-secondary h-8 shrink-0 px-2.5 text-xs">
                            <x-icon :name="$post->hidden_by_teacher ? 'eye' : 'eye-slash'" class="size-4" />
                            {{ $post->hidden_by_teacher ? __('achievements.feed_show') : __('achievements.feed_hide') }}
                        </button>
                    @endif
                </div>

                <div class="mt-3 flex items-center gap-4 rounded-2xl bg-ground p-3">
                    <x-achievement.medal :badge="$post->achievement" :emoji="$post->emoji()" class="size-16 shrink-0" />
                    <div class="min-w-0">
                        <p class="font-black">{{ $post->title() }}</p>
                        <p class="text-xs font-semibold text-ink-muted">{{ $post->achievement->how() }}</p>
                        <p class="mt-1 text-[11px] font-bold tracking-wide text-ink-subtle uppercase">{{ $post->achievement->tier()->label() }}</p>
                    </div>
                </div>

                {{-- What classmates said: emoji counts and preset cheers. --}}
                @if ($post->cheers->isNotEmpty())
                    <div class="mt-3 flex flex-wrap items-center gap-1.5 text-sm">
                        @foreach (App\Enums\CheerReaction::cases() as $reaction)
                            @php $count = $reactions->where('value', $reaction->value)->count(); @endphp
                            @if ($count > 0)
                                <span class="pill bg-ground font-bold text-ink" title="{{ $reactions->where('value', $reaction->value)->pluck('user.name')->implode(', ') }}">{{ $reaction->emoji() }} {{ $count }}</span>
                            @endif
                        @endforeach
                        <span class="text-xs font-semibold text-ink-subtle">{{ trans_choice('achievements.feed_cheers_count', $people, ['count' => $people]) }}</span>
                    </div>
                    @if ($messages->isNotEmpty())
                        <ul class="mt-2 space-y-1">
                            @foreach ($messages as $message)
                                <li wire:key="cheer-{{ $message->id }}" class="text-sm">
                                    <span class="font-extrabold">{{ $message->user_id === $me->id ? __('achievements.feed_you') : $message->user->name }}:</span>
                                    <span class="font-bold" lang="en">{{ $message->message()?->english() }}</span>
                                    <span class="text-xs font-semibold text-ink-subtle">· {{ $message->message()?->vietnamese() }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @endif

                @if ($canCheer)
                    <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-line pt-3">
                        <div class="flex gap-1" role="group" aria-label="{{ __('achievements.feed_react') }}">
                            @foreach (App\Enums\CheerReaction::cases() as $reaction)
                                <button type="button" wire:click="react({{ $post->id }}, '{{ $reaction->value }}')"
                                    aria-pressed="{{ $myReaction === $reaction->value ? 'true' : 'false' }}" title="{{ $reaction->label() }}"
                                    @class(['grid size-10 place-items-center rounded-full text-xl transition hover:scale-110 active:scale-95', 'bg-brand-100 ring-2 ring-brand-600' => $myReaction === $reaction->value, 'bg-ground' => $myReaction !== $reaction->value])>
                                    <span aria-hidden="true">{{ $reaction->emoji() }}</span>
                                    <span class="sr-only">{{ $reaction->label() }}</span>
                                </button>
                            @endforeach
                        </div>

                        <div class="relative ml-auto" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                            <button type="button" x-on:click="open = ! open" :aria-expanded="open" class="btn-secondary h-10 text-sm">
                                <x-icon name="chat" class="size-4" />
                                {{ $myCheer ? __('achievements.feed_your_cheer', ['text' => $myCheer->english()]) : __('achievements.feed_cheer') }}
                            </button>
                            <div x-show="open" x-cloak x-transition.origin.bottom.right
                                class="absolute right-0 bottom-full z-30 mb-1 max-h-72 w-64 overflow-y-auto rounded-2xl border border-line bg-surface py-1 shadow-lg">
                                <p class="px-3 py-1.5 text-xs font-bold text-ink-subtle">{{ __('achievements.feed_cheer_pick') }}</p>
                                @foreach (App\Enums\CheerMessage::cases() as $preset)
                                    <button type="button" wire:click="cheer({{ $post->id }}, '{{ $preset->value }}')" x-on:click="open = false"
                                        @class(['block w-full px-3 py-2 text-left hover:bg-ground', 'bg-brand-50' => $myCheer === $preset])>
                                        <span class="block text-sm font-extrabold" lang="en">{{ $preset->english() }}</span>
                                        <span class="block text-xs font-semibold text-ink-subtle">{{ $preset->vietnamese() }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
            </article>
        @empty
            <p class="card p-6 text-center text-sm font-semibold text-ink-muted">{{ __('achievements.feed_empty') }}</p>
        @endforelse

        {{ $posts->links() }}
    @endif
</div>
