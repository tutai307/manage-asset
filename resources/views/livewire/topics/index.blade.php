<div class="space-y-6">
    <header class="page-header flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="page-title">{{ __('topics.title') }}</h1>
            <p class="mt-1 text-sm text-ink-muted learn:text-base learn:font-semibold">{{ __('topics.subtitle') }}</p>
        </div>

        <div class="relative w-full sm:w-64">
            <label for="topic-search" class="sr-only">{{ __('topics.search') }}</label>
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-subtle" />
            <input wire:model.live.debounce.400ms="search" id="topic-search" type="search" placeholder="{{ __('topics.search') }}" class="form-input pl-9">
        </div>
    </header>

    @learn
        <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" wire:loading.class="opacity-60">
            @forelse ($topics as $topic)
                @php($done = $topic->roleplay_scenarios_count > 0 && $topic->practised_scenarios_count >= $topic->roleplay_scenarios_count)
                @php($progress = $topic->roleplay_scenarios_count > 0 ? round($topic->practised_scenarios_count / $topic->roleplay_scenarios_count * 100) : 0)
                <li wire:key="topic-{{ $topic->id }}">
                    <a href="{{ route('topics.show', $topic) }}" class="card flex h-full flex-col p-5 transition hover:border-brand-200 active:translate-y-(--lift) active:shadow-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                        <div class="flex items-start justify-between gap-3">
                            <span @class(['grid size-14 place-items-center rounded-2xl text-3xl', 'bg-good-soft' => $done, 'bg-brand-50' => ! $done]) aria-hidden="true">{{ $topic->emoji }}</span>
                            @if ($done)
                                <span class="pill bg-good text-white">
                                    <x-icon name="check" class="size-3.5" />
                                    {{ __('topics.completed') }}
                                </span>
                            @endif
                        </div>

                        <h2 class="mt-4 text-lg leading-snug font-black text-pretty">{{ $topic->title() }}</h2>
                        @if ($topic->title() !== $topic->title_en)
                            <p lang="en" class="text-sm font-bold text-ink-subtle">{{ $topic->title_en }}</p>
                        @endif

                        <p class="mt-2 text-sm font-semibold text-ink-muted">
                            {{ trans_choice('topics.pattern_count', $topic->sentence_patterns_count, ['count' => $topic->sentence_patterns_count]) }}
                            ·
                            {{ trans_choice('topics.scenario_count', $topic->roleplay_scenarios_count, ['count' => $topic->roleplay_scenarios_count]) }}
                        </p>

                        <div class="mt-auto flex items-center gap-2.5 pt-5">
                            <div class="h-3 flex-1 overflow-hidden rounded-full bg-line" role="progressbar" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ __('topics.progress') }}">
                                <div @class(['h-full rounded-full', 'bg-good' => $done, 'bg-brand-500' => ! $done]) style="width: {{ $progress }}%"></div>
                            </div>
                            <span class="text-xs font-black text-ink-subtle tabular-nums">{{ $topic->practised_scenarios_count }}/{{ $topic->roleplay_scenarios_count }}</span>
                        </div>
                    </a>
                </li>
            @empty
                <li class="card col-span-full p-10 text-center font-bold text-ink-muted">
                    {{ $search !== '' ? __('topics.no_results') : __('topics.empty') }}
                </li>
            @endforelse
        </ul>
    @else
        <div class="card overflow-x-auto" wire:loading.class="opacity-60">
            <table class="data-table">
                <caption class="sr-only">{{ __('topics.title') }}</caption>
                <thead>
                    <tr>
                        <th scope="col" class="px-4 py-2.5 font-medium">{{ __('topics.col_topic') }}</th>
                        <th scope="col" class="px-4 py-2.5 text-right font-medium">{{ __('topics.col_patterns') }}</th>
                        <th scope="col" class="px-4 py-2.5 text-right font-medium">{{ __('topics.col_scenarios') }}</th>
                        <th scope="col" class="px-4 py-2.5 font-medium">{{ __('topics.col_status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($topics as $topic)
                        <tr wire:key="topic-{{ $topic->id }}" class="hover:bg-ground">
                            <td class="cell-wrap min-w-56 px-4 py-2.5">
                                <a href="{{ route('topics.show', $topic) }}" class="flex flex-wrap items-center gap-x-2.5 gap-y-0.5 font-medium hover:text-brand-700">
                                    <span aria-hidden="true">{{ $topic->emoji }}</span>
                                    <span>{{ $topic->title() }}</span>
                                    @if ($topic->title() !== $topic->title_en)
                                        <span lang="en" class="font-normal text-ink-subtle">{{ $topic->title_en }}</span>
                                    @endif
                                </a>
                            </td>
                            <td class="px-4 py-2.5 text-right tabular-nums">{{ $topic->sentence_patterns_count }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums">{{ $topic->roleplay_scenarios_count }}</td>
                            <td class="px-4 py-2.5">
                                <span @class([
                                    'pill font-medium',
                                    'bg-good-soft text-good' => $topic->status->isVisibleToStudents(),
                                    'bg-warn-soft text-warn' => ! $topic->status->isVisibleToStudents(),
                                ])>{{ $topic->status->label() }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-10 text-center text-ink-muted">{{ $search !== '' ? __('topics.no_results') : __('topics.empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endlearn

    {{ $topics->links() }}
</div>
