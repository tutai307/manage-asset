{{--
    The one notification mechanism (resources/js/feedback.js). Components dispatch "notify" with a
    message and an optional type; a message flashed as session('status') before a redirect shows
    here too. Errors stay on screen longer and are announced assertively.
--}}
<div x-data="toaster()" x-on:notify.window="push($event.detail)" data-flash="{{ session('status') }}"
    class="pointer-events-none fixed inset-x-4 bottom-4 z-50 flex flex-col items-stretch gap-2 sm:inset-x-auto sm:right-4 sm:w-96 learn:bottom-24 learn:lg:bottom-4">
    <template x-for="toast in toasts" :key="toast.id">
        <div x-bind:role="toast.type === 'error' ? 'alert' : 'status'"
            x-on:mouseenter="pause(toast)" x-on:mouseleave="resume(toast)"
            x-transition:enter="transition duration-200 ease-out"
            x-transition:enter-start="translate-y-2 opacity-0"
            x-transition:leave="transition duration-150 ease-in"
            x-transition:leave-end="opacity-0"
            class="toast pointer-events-auto relative flex items-start gap-3 overflow-hidden bg-surface text-sm
                rounded-md border border-line border-l-4 py-3 pr-2 pl-3 shadow-lg
                learn:rounded-2xl learn:border learn:border-l learn:py-3.5 learn:pl-4 learn:border-(--toast) learn:font-bold learn:shadow-[0_var(--lift)_0_var(--toast)]"
            x-bind:style="`--toast: var(--color-${toast.type === 'error' ? 'bad' : (toast.type === 'info' ? 'brand-600' : 'good')}); border-left-color: var(--toast)`">
            <span class="mt-px shrink-0 text-(--toast)">
                <template x-if="toast.type === 'success'"><x-icon name="check" class="size-5" /></template>
                <template x-if="toast.type === 'error'"><x-icon name="alert" class="size-5" /></template>
                <template x-if="toast.type === 'info'"><x-icon name="info" class="size-5" /></template>
            </span>
            <p class="min-w-0 flex-1 text-ink" x-text="toast.message"></p>
            <button type="button" x-on:click="dismiss(toast.id)" aria-label="{{ __('common.close') }}"
                class="-my-1 shrink-0 rounded p-1 text-ink-subtle transition hover:bg-ground hover:text-ink">
                <x-icon name="x" class="size-4" />
            </button>
            <span class="toast-timer absolute bottom-0 left-0 h-0.5 bg-(--toast) opacity-40" x-bind:style="`animation-duration: ${toast.duration}ms`" aria-hidden="true"></span>
        </div>
    </template>
</div>
