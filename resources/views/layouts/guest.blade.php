<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>{{ $title ?? config('app.name') }} · {{ __('common.app_name') }}</title>

        {{-- Students sign in on the student interface, staff on the work one (AM-036, AM-037). --}}
        @php($learn = ! request()->routeIs('login.staff'))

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
    <body data-theme="{{ $learn ? 'learn' : 'work' }}" class="min-h-screen bg-ground font-sans text-ink antialiased">
        <div id="loading-bar" aria-hidden="true"></div>

        <div class="grid min-h-screen lg:grid-cols-[1fr_1.1fr]">
            @if ($learn)
                {{-- Students: a solid colour block with the four companions they will talk to. --}}
                <section class="hidden flex-col justify-between bg-brand-600 p-12 text-white lg:flex">
                    <a href="{{ route('landing') }}" class="flex w-fit items-center gap-2.5 rounded-2xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                        <span class="grid size-11 place-items-center rounded-2xl bg-white text-base font-black text-brand-700 shadow-[0_4px_0_var(--color-brand-800)]">EB</span>
                        <span class="text-xl font-black">{{ __('common.app_name') }}</span>
                    </a>

                    <div class="max-w-md">
                        <h2 class="text-4xl leading-tight font-black text-balance">{{ __('auth.hero_title') }}</h2>
                        <ul class="mt-6 space-y-2.5 text-base font-bold text-brand-100">
                            @foreach ([0, 1, 2] as $i)
                                <li class="flex gap-2.5">
                                    <x-icon name="check" class="mt-0.5 size-5 text-white" />
                                    {{ __("auth.hero_points.{$i}") }}
                                </li>
                            @endforeach
                        </ul>

                        <ul class="mt-10 grid grid-cols-4 gap-3" aria-hidden="true">
                            @foreach (App\Enums\Companion::cases() as $companion)
                                <li class="grid place-items-center rounded-3xl bg-brand-700 p-2 shadow-[0_4px_0_var(--color-brand-800)]">
                                    <x-companion :companion="$companion" class="size-full" />
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <p class="text-sm font-semibold text-brand-200">{{ __('auth.school_line') }}</p>
                </section>
            @else
                {{-- Staff: what the product does, in words, on a quiet surface. --}}
                <section class="hidden flex-col justify-between border-r border-line bg-surface p-12 lg:flex">
                    <a href="{{ route('landing') }}" class="flex w-fit items-center gap-2.5 rounded-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                        <span class="grid size-7 place-items-center rounded-md bg-ink text-[11px] font-bold text-white">EB</span>
                        <span class="text-sm font-semibold">{{ __('common.app_name') }}</span>
                    </a>

                    <div class="max-w-sm">
                        <h2 class="text-2xl leading-snug font-semibold text-balance">{{ __('auth.hero_title') }}</h2>
                        <ol class="mt-6 space-y-3 text-sm text-ink-muted">
                            @foreach ([0, 1, 2] as $i)
                                <li class="flex gap-3">
                                    <span class="w-4 shrink-0 font-semibold text-ink tabular-nums">{{ $i + 1 }}</span>
                                    {{ __("auth.hero_points.{$i}") }}
                                </li>
                            @endforeach
                        </ol>
                    </div>

                    <p class="text-xs text-ink-subtle">{{ __('auth.school_line') }}</p>
                </section>
            @endif

            {{-- The form --}}
            <main class="relative flex items-center justify-center px-4 py-12">
                <x-locale-switcher class="absolute top-4 right-4" />
                <div class="w-full max-w-sm">
                    {{ $slot }}
                </div>
            </main>
        </div>

        @livewireScripts
    </body>
</html>
