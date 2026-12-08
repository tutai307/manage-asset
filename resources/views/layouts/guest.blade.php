<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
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

        <div class="grid min-h-screen lg:grid-cols-2">
            @if ($learn)
                {{-- Students: a solid colour block with the four companions they will talk to. --}}
                <section class="hidden flex-col bg-brand-600 p-12 text-white lg:flex 2xl:p-16">
                    <a href="{{ route('landing') }}" class="flex w-fit items-center gap-2.5 rounded-2xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                        <x-logo-mark raised inverse class="size-11" />
                        <span class="text-xl font-black">{{ __('common.app_name') }}</span>
                    </a>

                    <div class="mx-auto my-auto w-full max-w-xl py-8">
                        <h2 class="text-4xl leading-tight font-black text-balance 2xl:text-5xl">{{ __('auth.hero_title') }}</h2>
                        <ul class="mt-8 space-y-3.5 text-lg font-bold text-brand-100">
                            @foreach ([0, 1, 2] as $i)
                                <li class="flex gap-3">
                                    <x-icon name="check" class="mt-1 size-5 text-white" />
                                    {{ __("auth.hero_points.{$i}") }}
                                </li>
                            @endforeach
                        </ul>

                        <ul class="mt-10 grid grid-cols-4 gap-4 2xl:mt-12" aria-hidden="true">
                            @foreach (App\Enums\Companion::cases() as $companion)
                                <li class="grid place-items-center rounded-3xl bg-brand-700 p-2 shadow-[0_var(--lift)_0_var(--color-brand-800)]">
                                    <x-companion :companion="$companion" class="size-full" />
                                </li>
                            @endforeach
                        </ul>
                    </div>

                </section>
            @else
                {{-- Staff: what the work interface does for a teacher, on a solid colour block. --}}
                <section class="hidden flex-col bg-brand-700 p-12 text-white lg:flex 2xl:p-16">
                    <a href="{{ route('landing') }}" class="flex w-fit items-center gap-3 rounded-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                        <x-logo-mark inverse class="size-11" />
                        <span class="text-xl font-bold">{{ __('common.app_name') }}</span>
                    </a>

                    <div class="mx-auto my-auto w-full max-w-xl py-8">
                        <h2 class="text-4xl leading-tight font-bold text-balance 2xl:text-5xl">{{ __('auth.staff_hero_title') }}</h2>
                        <ul class="mt-8 space-y-5">
                            @foreach (['users', 'sparkles', 'book', 'chart'] as $i => $icon)
                                <li class="flex gap-4">
                                    <span class="grid size-11 shrink-0 place-items-center rounded-lg bg-brand-600 text-white">
                                        <x-icon :name="$icon" class="size-6" />
                                    </span>
                                    <span>
                                        <span class="block text-lg font-semibold 2xl:text-xl">{{ __("auth.staff_hero_points.{$i}.title") }}</span>
                                        <span class="mt-1 block text-base text-brand-100 2xl:text-lg">{{ __("auth.staff_hero_points.{$i}.text") }}</span>
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <p class="text-base text-brand-200">{{ __('auth.staff_hero_footer') }}</p>
                </section>
            @endif

            {{-- The form --}}
            <main class="relative flex items-center justify-center px-4 py-12 sm:px-8">
                <x-locale-switcher class="absolute top-4 right-4" />
                <div class="w-full max-w-md 2xl:max-w-lg">
                    {{ $slot }}
                </div>
            </main>
        </div>

        @livewireScripts
    </body>
</html>
