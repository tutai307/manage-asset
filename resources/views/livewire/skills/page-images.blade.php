<div class="space-y-3">
    @if ($pages->isNotEmpty())
        <p class="rounded-md bg-warn-soft px-3 py-2 text-sm">{{ __('skills.pages_hint') }}</p>
    @endif

    @foreach ($pages as $page)
        <figure wire:key="page-{{ $page->id }}" class="overflow-hidden rounded-md border border-line bg-surface">
            <figcaption class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 text-sm">
                <label class="flex items-center gap-2 font-medium">
                    <input type="checkbox" wire:click="toggle({{ $page->id }})" @checked($page->show_to_students) class="size-4">
                    {{ __('skills.page_n', ['number' => $loop->iteration]) }} · {{ __('skills.page_show') }}
                </label>
                <button type="button" wire:click="remove({{ $page->id }})" wire:confirm="{{ __('skills.page_remove_confirm') }}" class="btn-quiet text-bad hover:bg-bad-soft">{{ __('skills.page_remove') }}</button>
            </figcaption>
            <a href="{{ route('exercises.page', [$page->skill_exercise_id, $page]) }}" target="_blank" rel="noopener">
                <img src="{{ route('exercises.page', [$page->skill_exercise_id, $page]) }}" alt="{{ __('skills.page_n', ['number' => $loop->iteration]) }}" loading="lazy" class="min-h-40 w-full">
            </a>
        </figure>
    @endforeach

    <div class="rounded-md bg-surface p-3">
        <label for="page-files" class="block text-sm font-medium">{{ __('skills.pages_add') }}</label>
        <p class="mt-1 text-sm text-ink-muted">{{ __('skills.pages_add_hint') }}</p>
        <input wire:model="files" id="page-files" type="file" multiple accept="image/jpeg,image/png,image/webp,application/pdf" class="mt-2 block w-full text-sm">
        @foreach ($errors->all() as $message) <p class="mt-1.5 text-sm text-bad" role="alert">{{ $message }}</p> @endforeach
        <button type="button" wire:click="add" wire:loading.attr="disabled" wire:target="files, add" class="btn-secondary mt-3">
            <span wire:loading.remove wire:target="files, add">{{ __('skills.pages_save') }}</span>
            <span wire:loading wire:target="files, add">{{ __('skills.pages_saving') }}</span>
        </button>
    </div>
</div>
