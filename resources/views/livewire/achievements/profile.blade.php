@php $timezone = config('app.display_timezone'); @endphp

<div class="mx-auto max-w-3xl space-y-6">
    <section class="rise relative overflow-hidden rounded-[2rem] bg-brand-600 p-6 text-white shadow-[0_var(--lift)_0_var(--color-brand-800)] sm:p-8">
        <div class="relative z-10 flex flex-wrap items-center gap-5">
            @if ($student->companion)
                <x-companion :companion="$student->companion" class="size-24 shrink-0 sm:size-28" />
            @endif
            <div class="min-w-0 flex-1">
                <h1 class="text-2xl font-black sm:text-3xl">{{ $student->name }}</h1>
                <p class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-sm font-extrabold">
                    <x-icon name="fire" class="size-4" />
                    {{ __('achievements.profile_streak') }}: {{ trans_choice('achievements.profile_streak_value', $streak, ['count' => $streak]) }}
                </p>
                <p class="mt-2 text-sm font-bold text-brand-100">{{ __('achievements.profile_badges', ['count' => $badges->count()]) }}</p>
            </div>
        </div>
    </section>

    @if ($own)
        <p class="rounded-2xl bg-brand-50 p-3 text-sm font-semibold text-brand-800">{{ __('achievements.profile_mine') }}</p>
    @endif

    @if ($pinned->isNotEmpty())
        <section aria-labelledby="pinned-title">
            <h2 id="pinned-title" class="mb-3 text-lg font-black">{{ __('achievements.profile_pinned') }}</h2>
            <ul class="grid grid-cols-3 gap-3">
                @foreach ($pinned as $badge)
                    <li wire:key="pinned-{{ $badge->id }}" class="card flex flex-col items-center p-4 text-center">
                        <x-achievement.medal :badge="$badge->achievement" :emoji="$badge->emoji()" class="size-20" />
                        <p class="mt-2 text-sm leading-tight font-extrabold">{{ $badge->title() }}</p>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section aria-labelledby="badges-title">
        <h2 id="badges-title" class="mb-3 text-lg font-black">{{ __('achievements.profile_badges', ['count' => $badges->count()]) }}</h2>
        @if ($badges->isEmpty())
            <p class="card p-6 text-sm font-semibold text-ink-muted">{{ __('achievements.profile_none') }}</p>
        @else
            <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($badges as $badge)
                    <li wire:key="badge-{{ $badge->id }}" class="card flex flex-col items-center p-4 text-center">
                        <x-achievement.medal :badge="$badge->achievement" :emoji="$badge->emoji()" class="size-14" />
                        <p class="mt-2 text-sm leading-tight font-extrabold">{{ $badge->title() }}</p>
                        <p class="mt-1 text-[11px] font-bold text-ink-subtle">{{ __('achievements.earned_on', ['date' => $badge->earned_at->setTimezone($timezone)->format('d/m/Y')]) }}</p>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
