function focusFragment() {
    const id = window.location.hash.slice(1);
    const target = document.getElementById(id);
    if (target && (id === 'start-study' || id.startsWith('choice-') || target.hasAttribute('data-return-focus'))) {
        target.focus({ preventScroll: true });
    }
}

focusFragment();
window.addEventListener('hashchange', focusFragment);
const studyHeading = document.querySelector('[data-study-room] [tabindex="-1"]');
if (studyHeading && !window.location.hash) studyHeading.focus({ preventScroll: true });
document.querySelector('[data-form-error-summary]')?.focus();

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

        updateEdition(event) {
            for (const field of this.$root.querySelectorAll('input[data-edition]')) {
                field.disabled = field.dataset.edition !== event.target.value;
            }
        },

        init() {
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

        warnAboutExamDraft(event) {
            const selection = this.$wire.selection || null;
            if (selection !== this.$wire.savedSelection || this.$wire.marked !== this.$wire.savedMark) {
                event.preventDefault();
                event.returnValue = '';
            }
        },

        reload() {
            window.location.reload();
        },
    }));
});
