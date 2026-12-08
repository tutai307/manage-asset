<div class="space-y-8">
    <a href="{{ route('topics.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-ink-muted transition hover:text-ink learn:font-extrabold">
        <x-icon name="arrow-left" class="size-4" /> {{ __('topics.title') }}
    </a>

    <header class="flex items-start gap-4 page-header">
        <span class="text-3xl learn:grid learn:size-20 learn:shrink-0 learn:place-items-center learn:rounded-3xl learn:bg-brand-50 learn:text-5xl" aria-hidden="true">{{ $topic->emoji }}</span>
        <div class="min-w-0">
            <h1 class="page-title">{{ $topic->title() }}</h1>
            @if ($topic->title() !== $topic->title_en)
                <p lang="en" class="text-sm text-ink-subtle learn:font-bold">{{ $topic->title_en }}</p>
            @endif
            @if ($topic->description())
                <p class="mt-2 max-w-prose text-sm text-ink-muted learn:text-base learn:font-semibold">{{ $topic->description() }}</p>
            @endif
        </div>
    </header>

    <div class="grid gap-10 lg:grid-cols-5">
        <section class="lg:col-span-3">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                <h2 class="section-title">{{ __('topics.patterns') }}</h2>

                <div role="group" aria-label="{{ __('topics.support.label') }}" class="inline-flex rounded-md border border-line bg-surface p-0.5 learn:rounded-2xl learn:border learn:p-1">
                    @foreach ($levels as $level)
                        <button type="button" wire:click="setSupportLevel('{{ $level->value }}')"
                            aria-pressed="{{ $supportLevel === $level ? 'true' : 'false' }}"
                            @class([
                                'rounded px-3 py-1 text-sm transition learn:rounded-xl learn:px-3.5 learn:py-1.5 learn:font-extrabold',
                                'bg-ink font-medium text-white learn:bg-brand-600' => $supportLevel === $level,
                                'text-ink-muted hover:text-ink' => $supportLevel !== $level,
                            ])>
                            {{ $level->label() }}
                        </button>
                    @endforeach
                </div>
            </div>

            <ol class="card divide-y divide-line">
                @foreach ($topic->sentencePatterns as $pattern)
                    <li wire:key="pattern-{{ $pattern->id }}" class="flex items-start gap-3 px-4 py-3 learn:py-4">
                        <button type="button" x-on:click="speakEnglish(@js($pattern->english))"
                            aria-label="{{ __('topics.listen', ['sentence' => $pattern->english]) }}"
                            class="mt-0.5 grid size-8 shrink-0 place-items-center rounded-md text-ink-subtle transition hover:bg-brand-50 hover:text-brand-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 learn:size-11 learn:rounded-2xl learn:bg-skill-listening learn:text-white learn:shadow-[0_var(--lift)_0_var(--color-skill-listening-deep)] learn:hover:bg-skill-listening learn:hover:text-white learn:active:translate-y-(--lift) learn:active:shadow-none">
                            <x-icon name="speaker" class="size-4 learn:size-5" />
                        </button>

                        <div class="min-w-0 flex-1">
                            <p lang="en" class="font-medium learn:text-lg learn:font-extrabold">{{ $pattern->english }}</p>

                            @if ($supportLevel === App\Enums\SupportLevel::Full || in_array($pattern->id, $revealed, true))
                                <p lang="vi" class="text-sm text-ink-muted learn:font-semibold">{{ $pattern->vietnamese }}</p>
                                @if ($pattern->note_vi)
                                    <p lang="vi" class="mt-1 text-xs text-ink-subtle">{{ $pattern->note_vi }}</p>
                                @endif
                            @else
                                @if ($supportLevel === App\Enums\SupportLevel::Partial)
                                    <p lang="vi" class="text-sm text-ink-subtle">{{ Illuminate\Support\Str::words($pattern->vietnamese, 2, ' …') }}</p>
                                @endif
                                <button type="button" wire:click="reveal({{ $pattern->id }})" class="mt-0.5 text-sm font-medium text-brand-700 transition hover:underline learn:mt-1.5 learn:rounded-full learn:bg-brand-50 learn:px-3 learn:py-1 learn:font-extrabold learn:no-underline">
                                    {{ __('topics.reveal') }}
                                </button>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="lg:col-span-2" data-skill="speaking">
            <h2 class="section-title">{{ __('roleplay.title') }}</h2>
            <p class="mt-1 mb-3 text-sm text-ink-muted">{{ __('roleplay.intro') }}</p>

            <div class="space-y-4">
                @forelse ($topic->roleplayScenarios as $scenario)
                    <article wire:key="scenario-{{ $scenario->id }}" class="card p-5">
                        <h3 class="font-semibold learn:text-lg learn:font-black">{{ $scenario->title() }}</h3>
                        @if ($scenario->title() !== $scenario->title_en)
                            <p lang="en" class="text-sm text-ink-subtle">{{ $scenario->title_en }}</p>
                        @endif
                        <p class="mt-2 text-sm text-ink-muted">{{ $scenario->situation() }}</p>
                        <button type="button" wire:click="startRoleplay({{ $scenario->id }})" wire:loading.attr="disabled" wire:target="startRoleplay" class="@learn btn-skill @else btn-primary @endlearn mt-4 w-full">
                            {{ __('roleplay.start') }}
                        </button>
                    </article>
                @empty
                    <p class="card p-6 text-sm text-ink-muted">{{ __('roleplay.no_scenarios') }}</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
