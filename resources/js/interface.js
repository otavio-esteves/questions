function focusFragment() {
    const id = window.location.hash.slice(1);
    const target = document.getElementById(id);
    if (target && (id === 'start-study' || id.startsWith('choice-') || target.hasAttribute('data-return-focus'))) {
        if (target.matches('summary')) target.closest('details').open = true;
        target.focus({ preventScroll: true });
    }
}

focusFragment();
window.addEventListener('hashchange', focusFragment);
const studyHeading = document.querySelector('[data-study-room] [tabindex="-1"]');
if (studyHeading && !window.location.hash) studyHeading.focus({ preventScroll: true });
document.querySelector('[data-form-error-summary]')?.focus();

document.addEventListener('livewire:init', () => {
    window.Livewire.hook('morphed', ({ el }) => {
        for (const image of el.querySelectorAll('img[data-study-src][src=""]')) {
            image.src = image.dataset.studySrc;
        }
    });
});

document.addEventListener('alpine:init', () => {
    window.Alpine.data('popover', () => ({
        close() {
            this.$root.open = false;
        },

        escape(event) {
            if (!this.$root.open) return;

            event.preventDefault();
            event.stopPropagation();
            this.close();
            this.$root.querySelector('summary').focus();
        },

        leave(event) {
            if (event.relatedTarget && !this.$root.contains(event.relatedTarget)) this.close();
        },
    }));

    window.Alpine.data('catalogFilters', () => ({
        adjusted: false,
        edition: '',

        updateEdition(event) {
            this.edition = event.target.value;
            for (const field of this.$root.querySelectorAll('input[data-edition]')) {
                field.disabled = field.dataset.edition !== event.target.value;
            }
        },

        submit() {
            const selected = this.$refs.exam?.value;
            const day = this.$root.querySelector('[name="exam_day"]:not(:disabled)');
            this.$root.action = '#' + (/^ENEM [0-9]{4}$/.test(selected) && !day ? 'exam-days' : 'catalog-results');
        },

        init() {
            this.edition = this.$refs.exam?.value ?? '';
            this.$nextTick(() => this.update(true));
        },

        update(preserveSelection = false) {
            const { area, discipline, topic } = this.$refs;
            const adjust = (select, compatible) => {
                let removed = false;
                for (const option of select.options) {
                    if (!option.value) continue;
                    const valid = option.dataset.parents.split(' ').some(compatible);
                    if (!valid && option.selected) {
                        if (preserveSelection) continue;
                        select.value = '';
                        removed = true;
                    }
                    option.hidden = option.disabled = !valid;
                }
                return removed;
            };

            const removedDiscipline = adjust(discipline, parent => !area.value || parent === area.value);
            const removedTopic = adjust(topic, parent => {
                const [topicArea, topicDiscipline] = parent.split('/');
                return (!area.value || topicArea === area.value) && (!discipline.value || topicDiscipline === discipline.value);
            });
            this.adjusted = removedDiscipline || removedTopic;
        },
    }));

    window.Alpine.data('examDuration', () => ({
        untimed: false,
        init() {
            this.untimed = this.$refs.untimed?.checked ?? true;
        },

        keepDraft(event) {
            const link = event.target.closest('[data-exam-switch]');
            const { count, duration, untimed } = this.$refs;
            if (!link || link.hasAttribute('aria-current')) return;
            const url = new URL(link.href);
            const current = new URLSearchParams(window.location.search);
            if (!count) {
                for (const name of ['draft_count', 'draft_minutes', 'untimed']) {
                    if (current.has(name)) url.searchParams.set(name, current.get(name));
                }
                link.href = url.href;
                return;
            }
            for (const name of ['draft_count', 'draft_minutes', 'untimed']) url.searchParams.delete(name);
            if (count.value !== count.defaultValue || current.has('draft_count')) {
                url.searchParams.set('draft_count', count.value);
            }
            if (this.untimed && (untimed?.defaultChecked === false || current.has('untimed'))) {
                url.searchParams.set('untimed', '1');
            } else if (!this.untimed && (duration.value !== duration.defaultValue || current.has('draft_minutes'))) {
                url.searchParams.set('draft_minutes', duration.value);
            }
            link.href = url.href;
        },
    }));

    window.Alpine.data('studySubmission', () => ({
        missingAnswer: false,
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

            if (method === 'submit' && this.$wire.selection === null) {
                this.missingAnswer = true;
                this.$nextTick(() => this.$refs.practiceOptions.querySelector('input[name="selection"]').focus());
                return;
            }
            this.missingAnswer = false;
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

        focusPracticeResult(position) {
            const question = this.$root.querySelector('#practice-review-' + position);
            (question ?? this.$refs.title)?.focus();
        },

        focusExamReview() {
            this.$refs.map.open = true;
            this.$refs.mapTitle.focus();
        },

        focusExamAnswer() {
            const options = this.$refs.examOptions;
            const answer = options?.querySelector('input[name="exam-selection"]:checked')
                ?? options?.querySelector('input[name="exam-selection"]');
            (answer ?? this.$refs.title)?.focus();
        },

        get examDirty() {
            return (this.$wire.selection || null) !== this.$wire.savedSelection || this.$wire.marked !== this.$wire.savedMark;
        },

        warnAboutExamDraft(event) {
            if (this.examDirty) {
                event.preventDefault();
                event.returnValue = '';
            }
        },

        reload() {
            window.location.reload();
        },
    }));
});
