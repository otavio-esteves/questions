let timer;
let tick;
let refreshPending = false;

function updateTimer() {
    clearTimeout(tick);
    timer = document.querySelector('[data-exam-remaining]');
    if (!timer) return;

    const deadline = performance.now() + Number(timer.dataset.examRemaining);

    function paint() {
        if (!timer.isConnected) return;

        const milliseconds = deadline - performance.now();
        const remaining = Math.max(0, Math.ceil(milliseconds / 1000));
        const minutes = Math.floor(remaining / 60).toString().padStart(2, '0');
        const seconds = (remaining % 60).toString().padStart(2, '0');
        const display = minutes + ':' + seconds;
        if (timer.textContent !== display) timer.textContent = display;
        if (remaining === 0) {
            refreshExam();
            return;
        }
        tick = setTimeout(paint, milliseconds - (remaining - 1) * 1000);
    }

    paint();
}

async function refreshExam() {
    const root = timer?.closest('[wire\\:id]');
    if (root && root.dataset.submissionPending !== 'true' && window.Livewire && !refreshPending) {
        refreshPending = true;
        try {
            await window.Livewire.find(root.getAttribute('wire:id')).$refresh();
        } catch {
            // A próxima reconexão ou ação volta a consultar o relógio do servidor.
        } finally {
            refreshPending = false;
        }
    }
}

document.addEventListener('DOMContentLoaded', updateTimer);
document.addEventListener('livewire:init', () => {
    window.Livewire.hook('morphed', updateTimer);
});
document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible' && timer?.isConnected) refreshExam();
});
window.addEventListener('online', () => {
    if (timer?.isConnected) refreshExam();
});
window.addEventListener('study-submission-settled', () => {
    if (timer?.isConnected && timer.textContent === '00:00') refreshExam();
});
