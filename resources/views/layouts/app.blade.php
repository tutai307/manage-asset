<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <title>{{ $title ?? config('app.name') }} · {{ __('common.app_name') }}</title>

        @php($user = auth()->user())
        {{-- The interface follows the role, not the page (AM-036, AM-037). --}}
        @php($learn = ! $user->role->canTeach()) {{-- Same rule as @learn in AppServiceProvider. --}}
        {{-- AM-054: congratulations from classmates the student has not opened yet light the bell. --}}
        {{-- Inline @php only: this file mixes no @php blocks with it, which Blade would merge. --}}
        @php($newCheers = $learn ? App\Models\AchievementCheer::query()->whereHas('achievement', fn ($q) => $q->where('user_id', $user->id))->where('user_id', '!=', $user->id)->when($user->cheers_seen_at, fn ($q, $seen) => $q->where('created_at', '>', $seen))->count() : 0)

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        @if ($learn)
            <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@500;600;700;800;900&display=swap" rel="stylesheet">
        @else
            <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
        @endif

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles
    </head>
    <body data-theme="{{ $learn ? 'learn' : 'work' }}" class="min-h-screen bg-ground font-sans text-ink antialiased" x-data="{ sidebarOpen: false }"
        data-speech-url="{{ $user->speakingCompanion()->speechUrl() }}" data-speech-rate="{{ $user->learningLevel()->speechRate() }}" data-speech-failed="{{ __('common.speech_failed') }}" data-offline="{{ __('common.offline') }}" x-on:keydown.escape.window="sidebarOpen = false">
        <div id="loading-bar" aria-hidden="true"></div>

        <div x-show="sidebarOpen" x-cloak x-transition.opacity x-on:click="sidebarOpen = false"
            class="fixed inset-0 z-30 bg-ink/30 lg:hidden"></div>

        <aside id="sidebar"
            @class([
                'fixed inset-y-0 left-0 z-40 flex flex-col transition-transform duration-200 lg:translate-x-0',
                'w-72 border-r border-line bg-surface' => $learn,
                'w-64 bg-brand-900 text-white' => ! $learn,
            ])
            x-bind:class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            aria-label="{{ __('common.main_nav') }}">

            <div @class(['flex items-center justify-between gap-3', 'px-5 pt-6 pb-4' => $learn, 'h-16 border-b border-white/10 px-4' => ! $learn])>
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 rounded-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                    @if ($learn)
                        <x-logo-mark raised class="size-11" />
                        <span class="text-xl font-black tracking-tight text-brand-700">{{ __('common.app_name') }}</span>
                    @else
                        <x-logo-mark inverse class="size-8" />
                        <span class="leading-tight">
                            <span class="block text-sm font-bold">{{ __('common.app_name') }}</span>
                            <span class="block text-[11px] text-white/60">{{ __('nav.staff_area') }}</span>
                        </span>
                    @endif
                </a>
                <button type="button" @class(['rounded-lg p-2 lg:hidden', 'text-ink-muted hover:bg-ground' => $learn, 'text-white/70 hover:bg-white/10' => ! $learn]) x-on:click="sidebarOpen = false" aria-label="{{ __('nav.close_menu') }}">
                    <x-icon name="x" />
                </button>
            </div>

            <nav @class(['min-h-0 flex-1 overflow-y-auto [scrollbar-width:thin]', 'space-y-1.5 px-4 py-3 [scrollbar-color:var(--color-line-strong)_transparent]' => $learn, 'space-y-3.5 px-2.5 py-3 [scrollbar-color:rgb(255_255_255/0.25)_transparent]' => ! $learn])>
                @if ($learn)
                    <x-nav-link :href="route('home')" icon="home" :active="request()->routeIs('home')">{{ __('nav.home') }}</x-nav-link>
                    <x-nav-link :href="route('mistakes.index')" icon="bookmark" :active="request()->routeIs('mistakes.*')">{{ __('nav.mistakes') }}</x-nav-link>
                    @if (config('features.daily_practice'))
                        <x-nav-link :href="route('daily.index')" icon="replay" :active="request()->routeIs('daily.*')">{{ __('nav.daily') }}</x-nav-link>
                    @endif
                    <x-nav-link :href="route('curriculum.index')" icon="academic" :active="request()->routeIs('curriculum.*')">{{ __('nav.curriculum') }}</x-nav-link>
                    <x-nav-link :href="route('flashcards.index')" icon="sparkles" :active="request()->routeIs('flashcards.*')">{{ __('nav.flashcards') }}</x-nav-link>
                    <x-nav-link :href="route('topics.index')" icon="book" :active="request()->routeIs('topics.*')">{{ __('nav.topics') }}</x-nav-link>
                    <x-nav-link :href="route('conversations.index')" icon="chat" :active="request()->routeIs('conversations.*')">{{ __('nav.conversations') }}</x-nav-link>
                    <x-nav-link :href="route('assignments.index')" icon="check" :active="request()->routeIs('assignments.*')">{{ __('nav.assigned') }}</x-nav-link>
                    <x-nav-link :href="route('achievements.index')" icon="trophy" :active="request()->routeIs('achievements.*')">{{ __('nav.achievements') }}</x-nav-link>
                    <x-nav-link :href="route('feed.index')" icon="user-group" :count="$newCheers" :active="request()->routeIs('feed.*', 'classmates.*')">{{ __('nav.class_feed') }}</x-nav-link>
                    <x-nav-link :href="route('surveys.index')" icon="pencil" :active="request()->routeIs('surveys.*')">{{ __('nav.surveys') }}</x-nav-link>
                @else
                    <x-nav-link :href="route('home')" icon="home" :active="request()->routeIs('home')">{{ __('nav.dashboard') }}</x-nav-link>

                    @can('viewAny', App\Models\Classroom::class)
                        <div class="space-y-0.5">
                            <p class="px-2.5 pb-1 text-[11px] font-semibold tracking-wider text-white/45 uppercase">{{ __('nav.section_teach') }}</p>
                            <x-nav-link :href="route('classrooms.index')" icon="user-group" :active="request()->routeIs('classrooms.*')">{{ __('nav.classrooms') }}</x-nav-link>
                            <x-nav-link :href="route('assignments.index')" icon="check" :active="request()->routeIs('assignments.*')">{{ __('nav.assignments') }}</x-nav-link>
                            @can('create', App\Models\SkillExercise::class)
                                <x-nav-link :href="route('exercises.create')" icon="plus" :active="request()->routeIs('exercises.create')">{{ __('nav.new_exercise') }}</x-nav-link>
                            @endcan
                            @can('manageTeachers', App\Models\User::class)
                                <x-nav-link :href="route('teachers.index')" icon="identification" :active="request()->routeIs('teachers.*')">{{ __('nav.teachers') }}</x-nav-link>
                            @endcan
                        </div>
                    @endcan

                    <div class="space-y-0.5">
                        <p class="px-2.5 pb-1 text-[11px] font-semibold tracking-wider text-white/45 uppercase">{{ __('nav.section_content') }}</p>
                        <x-nav-link :href="route('curriculum.index')" icon="academic" :active="request()->routeIs('curriculum.*')">{{ __('nav.curriculum') }}</x-nav-link>
                        <x-nav-link :href="route('flashcards.index')" icon="sparkles" :active="request()->routeIs('flashcards.*')">{{ __('nav.flashcards') }}</x-nav-link>
                        @if (config('features.daily_practice'))
                            <x-nav-link :href="route('daily.index')" icon="replay" :active="request()->routeIs('daily.*')">{{ __('nav.daily') }}</x-nav-link>
                        @endif
                        <x-nav-link :href="route('topics.index')" icon="book" :active="request()->routeIs('topics.*')">{{ __('nav.topics') }}</x-nav-link>
                        <x-nav-link :href="route('conversations.index')" icon="chat" :active="request()->routeIs('conversations.*')">{{ __('nav.conversations_staff') }}</x-nav-link>
                    </div>

                    <div class="space-y-0.5">
                        <p class="px-2.5 pb-1 text-[11px] font-semibold tracking-wider text-white/45 uppercase">{{ __('nav.section_research') }}</p>
                        <x-nav-link :href="route('surveys.index')" icon="pencil" :active="request()->routeIs('surveys.*')">{{ __('nav.surveys') }}</x-nav-link>
                    </div>
                @endif
            </nav>

            {{-- Account: one button that opens a short, labelled menu. --}}
            <div @class(['relative', 'p-4' => $learn, 'border-t border-white/10 p-2.5' => ! $learn]) x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                <div x-show="open" x-cloak x-transition.origin.bottom
                    @class([
                        'absolute inset-x-2.5 bottom-full z-10 mb-1 overflow-hidden bg-surface py-1 text-ink',
                        'rounded-2xl border border-line shadow-[0_var(--lift)_0_var(--color-line)]' => $learn,
                        'rounded-md border border-line shadow-lg' => ! $learn,
                    ])>
                    <div class="flex items-center justify-between gap-2 px-3 py-2">
                        <span class="text-xs font-medium text-ink-subtle">{{ __('common.language') }}</span>
                        <x-locale-switcher />
                    </div>
                    @if ($learn)
                        <a href="{{ route('companion.edit') }}" class="block px-3 py-2 text-sm hover:bg-ground">{{ __('companions.journey_menu') }}</a>
                    @endif
                    <a href="{{ route('account.password') }}" class="block px-3 py-2 text-sm hover:bg-ground">{{ __('nav.change_password') }}</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="block w-full px-3 py-2 text-left text-sm text-bad hover:bg-bad-soft">{{ __('auth.sign_out') }}</button>
                    </form>
                </div>

                <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-haspopup="true"
                    @class([
                        'flex w-full items-center gap-3 text-left transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600',
                        'rounded-2xl border border-line px-3 py-2.5 hover:bg-ground' => $learn,
                        'rounded-md px-2 py-1.5 hover:bg-white/8' => ! $learn,
                    ])>
                    @if ($learn && $user->companion)
                        {{-- AM-040: the student's companion travels with them on every page. --}}
                        <x-companion :companion="$user->companion" class="size-10 shrink-0" />
                    @else
                        <span @class([
                            'grid shrink-0 place-items-center rounded-full font-bold',
                            'size-10 bg-brand-100 text-base text-brand-700' => $learn,
                            'size-8 bg-white/15 text-xs text-white' => ! $learn,
                        ])>
                            {{ mb_strtoupper(mb_substr(Illuminate\Support\Str::afterLast($user->name, ' '), 0, 1)) }}
                        </span>
                    @endif
                    <span class="min-w-0 flex-1">
                        <span @class(['block truncate', 'text-sm font-extrabold' => $learn, 'text-[13px] font-medium' => ! $learn])>{{ $user->name }}</span>
                        <span @class(['block truncate text-xs', 'text-ink-subtle' => $learn, 'text-white/60' => ! $learn])>
                            {{ $learn && $user->level ? __('companions.journey_current', ['level' => $user->level->label()]) : $user->role->label() }}
                        </span>
                    </span>
                    <span class="sr-only">{{ __('nav.account_menu') }}</span>
                </button>
            </div>
        </aside>

        <div @class(['lg:pl-72' => $learn, 'lg:pl-64' => ! $learn])>
            <header @class([
                'sticky top-0 z-20 flex items-center gap-3 bg-surface px-4 lg:hidden',
                'border-b border-line py-3' => $learn,
                'h-14 border-b border-line' => ! $learn,
            ])>
                <button type="button" class="rounded-lg p-2 text-ink-muted hover:bg-ground" x-on:click="sidebarOpen = true"
                    aria-controls="sidebar" x-bind:aria-expanded="sidebarOpen" aria-label="{{ __('nav.open_menu') }}">
                    <x-icon name="menu" class="size-6" />
                </button>
                <span class="flex items-center gap-2">
                    <x-logo-mark :raised="$learn" @class(['size-8' => $learn, 'size-6' => ! $learn]) />
                    <span @class(['font-black text-brand-700' => $learn, 'text-sm font-semibold' => ! $learn])>{{ __('common.app_name') }}</span>
                </span>
                @if ($learn)
                    <a href="{{ route('feed.index') }}" class="relative ml-auto rounded-lg p-2 text-ink-muted hover:bg-ground" aria-label="{{ __('achievements.bell_label') }}{{ $newCheers > 0 ? ': '.$newCheers : '' }}">
                        <x-icon name="bell" class="size-6" />
                        @if ($newCheers > 0)
                            <span class="absolute top-0.5 right-0.5 grid h-4.5 min-w-4.5 place-items-center rounded-full bg-bad px-1 text-[10px] font-black text-white tabular-nums">{{ $newCheers > 99 ? '99+' : $newCheers }}</span>
                        @endif
                    </a>
                @endif
            </header>

            <main @class([
                'mx-auto px-4',
                'max-w-5xl pt-6 pb-28 sm:px-8 sm:pt-10 lg:pb-12' => $learn,
                'max-w-7xl py-6 sm:px-8 sm:py-8' => ! $learn,
            ])>
                {{ $slot }}
            </main>
        </div>

        @if ($learn)
            {{-- Phones: the five places a student goes most, always one tap away. --}}
            <nav class="fixed inset-x-0 bottom-0 z-20 grid grid-cols-5 border-t border-line bg-surface px-1 pt-1.5 pb-[max(0.375rem,env(safe-area-inset-bottom))] lg:hidden" aria-label="{{ __('common.main_nav') }}">
                @foreach ([
                    ['home', 'home', 'home', __('nav.home')],
                    ['curriculum.index', 'curriculum.*', 'academic', __('nav.short_curriculum')],
                    ['flashcards.index', 'flashcards.*', 'sparkles', __('nav.short_flashcards')],
                    ['topics.index', 'topics.*', 'book', __('nav.short_topics')],
                    ['assignments.index', 'assignments.*', 'check', __('nav.short_assigned')],
                ] as [$route, $pattern, $icon, $label])
                    @php($here = request()->routeIs($pattern))
                    <a href="{{ route($route) }}" @if ($here) aria-current="page" @endif
                        @class([
                            'flex flex-col items-center gap-0.5 rounded-xl py-1 text-[11px] font-extrabold transition',
                            'text-brand-700' => $here,
                            'text-ink-subtle hover:text-ink' => ! $here,
                        ])>
                        <span @class(['grid h-7 w-12 place-items-center rounded-full', 'bg-brand-100' => $here])>
                            <x-icon :name="$icon" class="size-5" />
                        </span>
                        {{ $label }}
                    </a>
                @endforeach
            </nav>
        @endif

        @if ($learn)
            <livewire:achievements.celebration />
        @endif

        {{-- AM-064: an open survey not answered yet; never over the survey pages themselves. --}}
        @if (App\Enums\SurveyAudience::for($user->role) && ! request()->routeIs('surveys.*'))
            <livewire:surveys.prompt />
        @endif

        <x-toaster />

        @livewireScripts
    </body>
</html>
