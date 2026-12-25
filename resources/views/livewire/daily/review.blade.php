@use('App\Enums\DailyContentKind')
@use('App\Enums\DailyReviewStatus')
<div class="mx-auto max-w-4xl space-y-6">
    <a href="{{ route('daily.index', ['grade' => $shownGrade]) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-ink-muted transition hover:text-ink">
        <x-icon name="arrow-left" class="size-4" /> {{ __('daily.title') }}
    </a>

    <header class="page-header flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="page-title">{{ __('daily.review.title') }}</h1>
            <p class="mt-1 max-w-prose text-sm text-ink-muted">{{ __('daily.review.subtitle') }}</p>
        </div>
        <x-grade-picker :grades="App\Models\CurriculumUnit::GRADES" :grade="$shownGrade" :can-choose="true" />
    </header>

    <div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('daily.review.kinds') }}">
        @foreach (DailyContentKind::cases() as $kindOption)
            <button type="button" wire:click="show('{{ $kindOption->value }}')" aria-pressed="{{ $shownKind === $kindOption ? 'true' : 'false' }}"
                @class(['rounded-(--radius-control) border px-3 py-1.5 text-sm font-medium transition', 'border-brand-600 bg-brand-50 text-brand-700' => $shownKind === $kindOption, 'border-line bg-surface text-ink-muted hover:text-ink' => $shownKind !== $kindOption])>
                {{ $kindOption->label() }} <span class="tabular-nums">({{ $pendingByKind[$kindOption->value] ?? 0 }})</span>
            </button>
        @endforeach
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        @if ($shownKind !== DailyContentKind::Sound)
            <div>
                <label for="review-unit" class="mb-1.5 block text-sm font-medium">{{ __('daily.review.unit') }}</label>
                <select id="review-unit" wire:model.live="unit" class="form-input">
                    @foreach ($units as $option)
                        <option value="{{ $loop->first ? '' : $option->id }}">{{ $option->label() }} · {{ $option->title() }} ({{ __('daily.review.waiting', ['count' => $pendingByUnit[$option->id]]) }})</option>
                    @endforeach
                </select>
            </div>
        @else
            <p class="self-end text-sm text-ink-muted">{{ __('daily.review.sound_hint') }}</p>
        @endif
        <div>
            <label for="review-status" class="mb-1.5 block text-sm font-medium">{{ __('daily.review.show') }}</label>
            <select id="review-status" wire:model.live="status" class="form-input">
                @foreach (DailyReviewStatus::cases() as $option)
                    <option value="{{ $option->value }}">{{ $option->label() }}</option>
                @endforeach
                <option value="all">{{ __('daily.review.all') }}</option>
            </select>
        </div>
    </div>

    <p class="text-sm text-ink-muted">{{ __('daily.review.hint.'.$shownKind->value) }}</p>

    @if ($items->isEmpty())
        <p class="card p-8 text-center text-sm text-ink-muted">{{ __('daily.review.empty') }}</p>
    @else
        <ul class="space-y-3">
            @foreach ($items as $id => $item)
                @php $content = $item['content']; @endphp
                <li wire:key="review-{{ $id }}" class="card p-4 sm:p-5">
                    <div class="mb-2 flex flex-wrap items-center gap-2 text-xs font-semibold">
                        <span @class(['pill', 'bg-line text-ink-muted' => $item['status'] === DailyReviewStatus::Pending, 'bg-good-soft text-good' => $item['status'] === DailyReviewStatus::Approved, 'bg-bad-soft text-bad' => $item['status'] === DailyReviewStatus::Rejected])>{{ $item['status']->label() }}</span>
                        @if ($item['doubtful'] && $item['status'] === DailyReviewStatus::Pending)
                            <span class="pill inline-flex items-center gap-1 bg-warn-soft text-ink"><x-icon name="alert" class="size-3.5" /> {{ __('daily.review.doubtful') }}</span>
                        @endif
                        @if ($item['reviewer']) <span class="font-normal text-ink-subtle">{{ __('daily.review.by', ['name' => $item['reviewer']]) }}</span> @endif
                    </div>

                    @if ($editing === $id)
                        <form wire:submit="save" class="space-y-3">
                            @foreach ($form as $field => $value)
                                @php $long = in_array($field, ['options', 'explanation_vi'], true); @endphp
                                <div>
                                    <label for="form-{{ $field }}" class="mb-1 block text-sm font-medium">{{ __("daily.review.field.{$field}") }}</label>
                                    @if ($long)
                                        <textarea id="form-{{ $field }}" wire:model="form.{{ $field }}" rows="{{ $field === 'options' ? 4 : 2 }}" class="form-input"></textarea>
                                    @else
                                        <input id="form-{{ $field }}" type="text" wire:model="form.{{ $field }}" class="form-input">
                                    @endif
                                    @error("form.{$field}") <p class="mt-1 text-sm text-bad">{{ $message }}</p> @enderror
                                </div>
                            @endforeach
                            <div class="flex flex-wrap gap-2">
                                <button type="submit" class="btn-primary">{{ __('daily.review.save') }}</button>
                                <button type="button" wire:click="cancelEdit" class="btn-secondary">{{ __('daily.review.cancel') }}</button>
                            </div>
                        </form>
                    @else
                        @if ($shownKind === DailyContentKind::Grammar)
                            <p class="text-xs text-ink-subtle">{{ $content['point'] }}</p>
                            <p class="font-semibold whitespace-pre-line" lang="en">{{ $content['prompt'] }}</p>
                            <ul class="mt-2 flex flex-wrap gap-2 text-sm" lang="en">
                                @foreach ($content['options'] as $option)
                                    @php $right = $option === $content['answer']; @endphp
                                    <li @class(['inline-flex items-center gap-1 rounded-md border px-2.5 py-1', 'border-good bg-good-soft font-semibold text-good' => $right, 'border-line' => ! $right])>
                                        @if ($right) <x-icon name="check" class="size-4" /><span class="sr-only">{{ __('daily.right_answer') }}:</span> @endif {{ $option }}
                                    </li>
                                @endforeach
                            </ul>
                            @if (filled($content['explanation_vi'])) <p class="mt-2 text-sm text-ink-muted">{{ $content['explanation_vi'] }}</p> @endif
                        @elseif ($shownKind === DailyContentKind::Example)
                            <p><span class="font-semibold" lang="en">{{ $content['word'] }}</span> <span class="text-sm text-ink-muted">{{ $content['ipa'] }} · {{ $content['meaning_vi'] }}</span></p>
                            <p class="mt-1" lang="en">{{ $content['example_en'] }}</p>
                            <p class="text-sm text-ink-muted">{{ $content['example_vi'] }}</p>
                        @else
                            <p class="font-semibold">{{ App\Enums\SoundGroup::from($content['group'])->label() }}</p>
                            <p class="mt-1 text-sm text-ink-muted">{{ $content['tip_vi'] }}</p>
                            <ul class="mt-2 flex flex-wrap gap-2 text-sm" lang="en">
                                @foreach ($content['pairs'] ?? [] as $pair) <li class="rounded-md border border-line px-2.5 py-1">{{ implode(' / ', $pair) }}</li> @endforeach
                                @foreach ($content['words'] ?? [] as $word => $ending) <li class="rounded-md border border-line px-2.5 py-1">{{ $word }} {{ $ending }}</li> @endforeach
                            </ul>
                        @endif

                        <div class="mt-4 flex flex-wrap gap-2">
                            @if ($item['status'] !== DailyReviewStatus::Approved)
                                <button type="button" wire:click="approve('{{ $id }}')" wire:loading.attr="disabled" class="btn-primary">{{ __('daily.review.approve') }}</button>
                            @endif
                            @if ($shownKind->canBeEdited())
                                <button type="button" wire:click="edit('{{ $id }}')" class="btn-secondary">{{ __('daily.review.edit') }}</button>
                            @endif
                            @if ($item['status'] !== DailyReviewStatus::Rejected)
                                <button type="button" wire:click="reject('{{ $id }}')" wire:loading.attr="disabled" class="btn-quiet text-bad hover:bg-bad-soft">{{ __('daily.review.reject') }}</button>
                            @endif
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>

        @if (count($approvable) > 1 && $shownKind !== DailyContentKind::Sound && $editing === null)
            <button type="button" wire:click="approveShown({{ Js::from($approvable) }})" wire:loading.attr="disabled" class="btn-secondary"
                wire:confirm="{{ __('daily.review.approve_shown_confirm', ['count' => count($approvable)]) }}">{{ __('daily.review.approve_shown', ['count' => count($approvable)]) }}</button>
        @endif

        {{ $items->links() }}
    @endif
</div>
