/**
 * Feedback the whole app shares (AM-036, AM-037): toasts, and a loading bar for every request.
 *
 * Anything can raise a toast by dispatching a window "notify" event — a Livewire component with
 * $this->dispatch('notify', message: '…', type: 'error'), or a script with window.toast(). Types
 * are success (the default), error and info.
 */
const TOAST_LIMIT = 4;
const DURATION_MS = { success: 4500, info: 4500, error: 8000 };

window.toast = (message, type = 'success') => {
    if (message) {
        window.dispatchEvent(new CustomEvent('notify', { detail: { message, type } }));
    }
};

window.toaster = () => ({
    toasts: [],
    next: 0,

    init() {
        // A message flashed before a redirect arrives with the page.
        if (this.$el.dataset.flash) {
            this.push({ message: this.$el.dataset.flash });
        }
    },

    push({ message, type = 'success' }) {
        if (!message) {
            return;
        }

        const duration = DURATION_MS[type] ?? DURATION_MS.success;
        const toast = { id: ++this.next, message, type, duration, remaining: duration, started: 0, timer: null };

        this.toasts.push(toast);
        if (this.toasts.length > TOAST_LIMIT) {
            this.dismiss(this.toasts[0].id);
        }
        this.resume(this.toasts[this.toasts.length - 1]);
    },

    // Hovering a toast holds it, so a slow reader does not lose it.
    pause(toast) {
        clearTimeout(toast.timer);
        toast.remaining -= Date.now() - toast.started;
    },

    resume(toast) {
        toast.started = Date.now();
        toast.timer = setTimeout(() => this.dismiss(toast.id), Math.max(toast.remaining, 1000));
    },

    dismiss(id) {
        const toast = this.toasts.find((t) => t.id === id);
        if (toast) {
            clearTimeout(toast.timer);
        }
        this.toasts = this.toasts.filter((t) => t.id !== id);
    },
});

/*
 * The loading bar. It appears only when a request takes longer than SHOW_AFTER_MS, so quick
 * actions do not flicker, and finishes when the last pending request has answered.
 */
const SHOW_AFTER_MS = 150;
let pending = 0;
let showTimer = null;

const bar = () => document.getElementById('loading-bar');

const started = () => {
    pending += 1;
    if (pending === 1) {
        showTimer = setTimeout(() => bar()?.setAttribute('data-active', ''), SHOW_AFTER_MS);
    }
};

const finished = () => {
    pending = Math.max(0, pending - 1);
    if (pending > 0) {
        return;
    }

    clearTimeout(showTimer);
    const el = bar();
    if (el?.hasAttribute('data-active')) {
        el.setAttribute('data-done', '');
        setTimeout(() => {
            el.removeAttribute('data-active');
            el.removeAttribute('data-done');
        }, 350);
    }
};

document.addEventListener('livewire:init', () => {
    window.Livewire.hook('request', ({ respond, fail }) => {
        started();

        let done = false;
        const finish = () => {
            if (!done) {
                done = true;
                finished();
            }
        };

        respond(finish);
        fail(() => {
            finish();
            window.toast(document.body.dataset.offline, 'error');
        });
    });
});
