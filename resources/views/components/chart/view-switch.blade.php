@props(['label'])

{{--
    The toolbar above a chart: switch between the chart and the same figures as a table, and, in
    the table, download them as a CSV file for Excel. The figure around it holds `view` in Alpine.
--}}
<div class="mb-4 flex items-center justify-end gap-2">
    <button type="button" x-show="view === 'table'" x-cloak
        x-on:click="downloadCsv($root.querySelector('.chart-data table'), @js($label))"
        class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-line bg-surface px-2.5 text-xs font-medium text-ink-muted transition hover:border-line-strong hover:text-ink">
        <x-icon name="download" class="size-3.5" /> {{ __('dashboard.download_csv') }}
    </button>

    <div role="group" aria-label="{{ __('dashboard.view_as') }}" class="inline-flex h-8 items-center rounded-lg border border-line bg-ground p-0.5 text-xs font-medium">
        @foreach (['chart' => ['chart', __('dashboard.view_chart')], 'table' => ['table', __('dashboard.view_table')]] as $mode => [$icon, $text])
            <button type="button" x-on:click="view = '{{ $mode }}'" :aria-pressed="view === '{{ $mode }}'"
                :class="view === '{{ $mode }}' ? 'bg-surface text-ink shadow-sm ring-1 ring-line' : 'text-ink-muted hover:text-ink'"
                class="inline-flex h-full items-center gap-1.5 rounded-md px-2.5 transition">
                <x-icon :name="$icon" class="size-3.5" /> {{ $text }}
            </button>
        @endforeach
    </div>
</div>
