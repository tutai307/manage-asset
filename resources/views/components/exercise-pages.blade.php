@props(['exercise'])

{{-- The pages of the original test the teacher shows to students; a page opens large when tapped. --}}
@php($pages = $exercise->pageImages()->listed()->where('show_to_students', true)->get())
@if ($pages->isNotEmpty())
    <div {{ $attributes }} x-data="{ page: null }">
        <p class="text-sm font-bold">{{ __('skills.pages_title') }}</p>
        <ul class="mt-2 flex gap-2 overflow-x-auto pb-1">
            @foreach ($pages as $page)
                <li class="shrink-0">
                    <button type="button" x-on:click="page = @js(route('exercises.page', [$exercise, $page])); $refs.viewer.showModal()"
                        class="block overflow-hidden rounded-md border border-line bg-surface transition hover:border-(--skill)">
                        <img src="{{ route('exercises.page', [$exercise, $page]) }}" alt="{{ __('skills.page_n', ['number' => $loop->iteration]) }}" loading="lazy" class="h-32 w-24 object-cover object-top">
                    </button>
                </li>
            @endforeach
        </ul>
        <dialog x-ref="viewer" x-on:click.self="$el.close()" aria-label="{{ __('skills.pages_title') }}" class="m-auto max-h-[94dvh] w-[min(96vw,56rem)] overflow-auto rounded-lg bg-white p-0 backdrop:bg-black/70">
            <div class="sticky top-0 flex justify-end gap-2 bg-white/95 p-2">
                <a x-bind:href="page" target="_blank" rel="noopener" class="btn-quiet">{{ __('skills.page_open') }}</a>
                <button type="button" x-on:click="$refs.viewer.close()" class="btn-secondary">{{ __('common.close') }}</button>
            </div>
            <img x-bind:src="page" alt="{{ __('skills.pages_title') }}" class="w-full">
        </dialog>
    </div>
@endif
