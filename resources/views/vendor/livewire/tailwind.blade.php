@php
    /*
     * Livewire's page links in the app's own style: separate rounded buttons on the page surface,
     * the current page in the brand colour. It replaces the package view, whose dark-mode classes
     * turned the buttons black on a light page when the device was set to dark mode.
     */
    if (! isset($scrollTo)) {
        $scrollTo = 'body';
    }

    $scrollIntoViewJsSnippet = ($scrollTo !== false)
        ? <<<JS
           (\$el.closest('{$scrollTo}') || document.querySelector('{$scrollTo}')).scrollIntoView()
        JS
        : '';

    $pageName = $paginator->getPageName();
    $button = 'inline-flex h-9 min-w-9 items-center justify-center rounded-lg border px-3 text-sm font-medium tabular-nums transition';
    $idle = $button.' border-line bg-surface text-ink-muted hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500';
    $disabled = $button.' cursor-default border-line bg-ground text-ink-subtle opacity-60';
    $current = $button.' border-brand-600 bg-brand-600 text-white shadow-sm';
    $chevron = fn (string $d) => '<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="'.$d.'"/></svg>';
@endphp

<div>
    @if ($paginator->hasPages())
        <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-ink-muted">
                {!! __('Showing') !!}
                <span class="font-semibold text-ink tabular-nums">{{ $paginator->firstItem() }}</span>–<span class="font-semibold text-ink tabular-nums">{{ $paginator->lastItem() }}</span>
                {!! __('of') !!}
                <span class="font-semibold text-ink tabular-nums">{{ $paginator->total() }}</span>
                {!! __('results') !!}
            </p>

            <div class="flex items-center gap-1.5">
                @if ($paginator->onFirstPage())
                    <span class="{{ $disabled }} px-2" aria-disabled="true" aria-label="{{ __('pagination.previous') }}">{!! $chevron('M12.5 15l-5-5 5-5') !!}</span>
                @else
                    <button type="button" wire:click="previousPage('{{ $pageName }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled"
                        dusk="previousPage{{ $pageName == 'page' ? '' : '.'.$pageName }}.after" class="{{ $idle }} px-2" aria-label="{{ __('pagination.previous') }}">{!! $chevron('M12.5 15l-5-5 5-5') !!}</button>
                @endif

                {{-- Page numbers on wider screens; phones keep just the arrows and the count above. --}}
                <span class="hidden items-center gap-1.5 sm:flex">
                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <span class="inline-flex h-9 min-w-6 items-end justify-center pb-1.5 text-sm text-ink-subtle" aria-disabled="true">{{ $element }}</span>
                        @endif

                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                <span wire:key="paginator-{{ $pageName }}-page{{ $page }}">
                                    @if ($page == $paginator->currentPage())
                                        <span class="{{ $current }}" aria-current="page">{{ $page }}</span>
                                    @else
                                        <button type="button" wire:click="gotoPage({{ $page }}, '{{ $pageName }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}"
                                            class="{{ $idle }}" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">{{ $page }}</button>
                                    @endif
                                </span>
                            @endforeach
                        @endif
                    @endforeach
                </span>
                <span class="text-sm text-ink-muted tabular-nums sm:hidden">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>

                @if ($paginator->hasMorePages())
                    <button type="button" wire:click="nextPage('{{ $pageName }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled"
                        dusk="nextPage{{ $pageName == 'page' ? '' : '.'.$pageName }}.after" class="{{ $idle }} px-2" aria-label="{{ __('pagination.next') }}">{!! $chevron('M7.5 5l5 5-5 5') !!}</button>
                @else
                    <span class="{{ $disabled }} px-2" aria-disabled="true" aria-label="{{ __('pagination.next') }}">{!! $chevron('M7.5 5l5 5-5 5') !!}</span>
                @endif
            </div>
        </nav>
    @endif
</div>
