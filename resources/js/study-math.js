const mathOptions = {
    trust: false,
    strict: 'error',
    throwOnError: true,
    maxExpand: 100,
    maxSize: 10,
    output: 'mathml',
};
const rendered = new WeakMap();

async function renderMath(root) {
    const expressions = root.querySelectorAll('[data-study-math]');
    if (!expressions.length) return;

    const { default: katex } = await import('katex');

    for (const element of expressions) {
        const source = element.textContent;
        if (rendered.get(element) === source || element.querySelector(':scope > .katex')) continue;

        try {
            katex.render(source, element, { ...mathOptions, displayMode: element.dataset.studyMath === 'block' });
        } catch (error) {
            if (!(error instanceof katex.ParseError)) throw error;
        }
        rendered.set(element, source);
    }

}

document.addEventListener('DOMContentLoaded', () => renderMath(document));
document.addEventListener('livewire:init', () => {
    window.Livewire.hook('morphed', ({ el }) => renderMath(el));
});
