const profile = document.querySelector('.profile');
if (profile) {
    document.addEventListener('click', event => {
        if (profile.open && !profile.contains(event.target)) profile.open = false;
    });
    profile.addEventListener('keydown', event => {
        if (event.key === 'Escape' && profile.open) {
            profile.open = false;
            profile.querySelector('summary').focus();
            event.preventDefault();
        }
    });
}

const returnFocus = window.location.hash.slice(1);
if (returnFocus === 'start-study' || returnFocus.startsWith('choice-')) {
    document.getElementById(returnFocus)?.focus({ preventScroll: true });
}

const entrance = document.querySelector('[data-study-entrance]');
if (entrance) {
    const room = document.querySelector('[data-study-room]');
    room.hidden = true;
    entrance.show();
    const end = setTimeout(() => entrance.close(), 1500);
    entrance.addEventListener('close', () => {
        clearTimeout(end);
        room.hidden = false;
        room.querySelector('h1, [role="heading"][aria-level="1"]')?.focus();
    }, { once: true });
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('studySubmission', () => ({
        pending: null,
        sending: false,
        retryable: false,
        reloadRequired: false,
        stopIntercepting: null,

        init() {
            this.stopIntercepting = this.$wire.$interceptRequest(({ request, onSend, onError, onFinish }) => {
                if (!this.sending) return;

                let timeout;
                onSend(() => { timeout = setTimeout(() => request.cancel(), 15000); });
                onFinish(() => clearTimeout(timeout));
                onError(({ preventDefault }) => preventDefault());
            });
        },

        destroy() {
            this.stopIntercepting?.();
        },

        get locked() {
            return this.pending !== null;
        },

        async send(method, ...parameters) {
            if (this.locked) return;

            this.pending = { method, parameters, selection: this.$wire.selection, marked: this.$wire.marked };
            await this.retry();
        },

        async retry() {
            if (this.sending || this.reloadRequired || !this.pending) return;

            const { method, parameters, selection, marked } = this.pending;
            this.sending = true;
            this.retryable = false;
            this.$wire.selection = selection;
            if (typeof marked === 'boolean') this.$wire.marked = marked;

            try {
                await this.$wire.$call(method, ...parameters);
                this.pending = null;
            } catch (error) {
                const status = error?.status;
                if (status === 422) {
                    this.pending = null;
                } else if (status && status < 500 && status !== 429 && status !== 408) {
                    this.reloadRequired = true;
                } else {
                    this.retryable = true;
                    this.$nextTick(() => this.$refs.retry?.focus());
                }
            } finally {
                this.sending = false;
                if (!this.pending) this.$dispatch('study-submission-settled');
            }
        },

        reload() {
            window.location.reload();
        },
    }));
});
