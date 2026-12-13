import assert from 'node:assert/strict';
import AxeBuilder from '@axe-core/playwright';
import { chromium, firefox } from 'playwright';

const engine = process.env.QUESTIONS_BROWSER === 'firefox' ? firefox : chromium;
const origin = new URL(process.env.QUESTIONS_BROWSER_URL ?? 'http://127.0.0.1:18081');
assert.ok(['127.0.0.1', 'localhost', '[::1]'].includes(origin.hostname), 'Use o servidor local de teste.');

async function loseSubmissionResponse(page, afterCommit) {
    let payload;
    await page.route('**/livewire-*/update', async route => {
        payload = route.request().postDataJSON().components[0];
        if (afterCommit) {
            const response = await route.fetch();
            assert.equal(response.status(), 200);
        }
        await route.abort('failed');
    }, { times: 1 });
    return () => payload;
}

async function retrySubmission(page, readOriginal) {
    const retry = page.getByRole('button', { name: 'Reenviar a mesma resposta' });
    await retry.waitFor();
    assert.equal(await page.getByRole('radio').first().isDisabled(), true);
    const sentAgain = page.waitForRequest(request => request.method() === 'POST' && request.url().includes('/livewire-'));
    await retry.click();
    assert.deepEqual((await sentAgain).postDataJSON().components[0], readOriginal());
}

async function assertReflow(page) {
    const layout = await page.evaluate(async () => {
        await document.fonts.ready;
        await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));

        const viewport = window.innerWidth;
        const documentWidth = document.documentElement.scrollWidth;
        const outside = documentWidth > viewport ? [...document.querySelectorAll('body *')]
            .filter(element => element.getBoundingClientRect().right > viewport)
            .slice(0, 8).map(element => `${element.localName}.${element.getAttribute('class') ?? ''}`) : [];

        return { viewport, documentWidth, outside };
    });
    assert.ok(layout.documentWidth <= layout.viewport, `A página ultrapassou a largura do viewport. ${JSON.stringify(layout)}`);
}

async function assertAccessible(page, checkpoint) {
    await assertReflow(page);
    assert.equal(await page.locator('html').getAttribute('lang'), 'pt-BR');
    const report = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
    const violations = report.violations.map(({ id, nodes }) => ({ id, targets: nodes.map(node => node.target) }));
    assert.deepEqual(violations, [], checkpoint);
}

(async () => {
    const browser = await engine.launch({ executablePath: process.env.QUESTIONS_BROWSER_BINARY });
    try {
        for (const width of [320, 1280]) {
            const context = await browser.newContext({ viewport: { width, height: 740 }, reducedMotion: width === 320 ? 'reduce' : 'no-preference', acceptDownloads: true });
            const page = await context.newPage();
            const errors = [];
            let mutations = 0;
            page.on('pageerror', error => errors.push(error.message));
            page.on('request', request => {
                if (request.method() === 'POST' && request.url().includes('/livewire-')) mutations++;
            });
            await page.addInitScript(() => document.addEventListener('securitypolicyviolation', event => { window.lastCspViolation = event.violatedDirective; }));
            await page.goto(origin.href);
            const csrf = await context.request.post(new URL('/treino', origin).href, {
                data: { count: 1 }, headers: { accept: 'application/json' }, maxRedirects: 0,
            });
            assert.equal(csrf.status(), 419, 'um formulário sem token CSRF deve ser recusado pelo servidor');
            await page.goto(new URL('/questoes', origin).href);
            await assertAccessible(page, 'catálogo');
            await page.goto(new URL('/questoes?area=ciencias-da-natureza', origin).href);
            await page.getByRole('button', { name: 'Começar treino' }).click();
            await page.getByRole('heading', { name: 'Ajustar quantidade de questões' }).waitFor();
            await assertAccessible(page, 'confirmação de treino menor');
            await page.getByRole('button', { name: 'Começar com 1 questão' }).press('Enter');
            await page.waitForURL('**/treino/*');
            await page.goto(origin.href);
            await page.getByRole('link', { name: 'Começar a estudar' }).click();
            await page.waitForLoadState('domcontentloaded');
            const avatar = page.locator('.profile summary');
            await avatar.focus();
            await page.keyboard.press('Enter');
            await page.getByRole('link', { name: 'Fazer login' }).waitFor();
            await page.keyboard.press('Escape');
            await page.waitForFunction(() => {
                const summary = document.querySelector('.profile summary');
                return document.activeElement === summary && !summary.closest('details').open;
            });
            await page.getByRole('heading', { name: 'O que você quer estudar?' }).waitFor();
            assert.deepEqual(await page.locator('.choice strong').allTextContents(), ['ENEM', 'Concurso X', 'Concurso Y', 'Entrevista']);
            assert.equal(await page.locator('header.site-header .brand').count(), 0);
            await page.getByRole('link', { name: /^Entrevista/ }).click();
            await page.getByRole('heading', { name: 'Escolha a profissão' }).waitFor();
            await page.getByRole('link', { name: 'Desenvolvimento de software' }).click();
            await page.getByRole('heading', { name: 'Escolha o tema' }).waitFor();
            await page.getByRole('button', { name: /^Algoritmos/ }).waitFor();
            await page.getByRole('link', { name: 'Voltar', exact: true }).click();
            await page.waitForFunction(() => document.activeElement.id === 'choice-desenvolvimento-de-software');
            await page.getByRole('link', { name: 'Voltar', exact: true }).click();
            await page.getByRole('link', { name: /^ENEM/ }).click();
            await page.getByRole('heading', { name: 'Escolha o simulado' }).waitFor();
            await page.getByRole('link', { name: /^Matemática/ }).click();
            assert.match(page.url(), /estudar\/enem\/atividade\/matematica$/);
            await page.getByRole('button', { name: 'Começar treino' }).click();
            const intro = page.getByRole('dialog');
            await intro.waitFor();
            if (width === 320) {
                assert.equal(await intro.locator('.study-spinner').evaluate(node => getComputedStyle(node).animationName), 'none');
                await page.keyboard.press('Enter');
            }
            await intro.waitFor({ state: 'hidden' });
            const prompt = page.getByRole('heading', { name: /Qual destes números/ });
            await prompt.waitFor();
            assert.equal(await page.locator('[data-question-position="1"]').count(), 1);
            assert.equal(await page.locator('[data-study-math]').count(), 0);
            await assertAccessible(page, 'questão em treino');
            const priorPractice = mutations;
            await page.getByRole('radio').first().press('Space');
            assert.equal(await page.getByRole('radio').first().isChecked(), true);
            assert.equal(mutations, priorPractice);
            const lostPractice = width === 320 ? await loseSubmissionResponse(page, true) : null;
            await page.getByRole('button', { name: 'Enviar resposta' }).click();
            if (lostPractice) await retrySubmission(page, lostPractice);
            await page.locator('main math').first().waitFor();
            await page.waitForFunction(() => document.activeElement.id === 'practice-heading');
            await assertAccessible(page, 'feedback de treino');
            assert.equal(mutations, priorPractice + (lostPractice ? 2 : 1));
            const next = page.getByRole('button', { name: 'Próxima questão' });
            assert.equal(await next.evaluate(node => getComputedStyle(node).backgroundColor), 'rgb(255, 255, 255)');
            await next.click();
            await page.locator('[data-question-position="2"]').waitFor();
            const radio = page.getByRole('radio').last();
            await radio.check();
            await page.getByRole('button', { name: 'Questão anterior' }).click();
            await page.locator('main math').first().waitFor();
            await page.getByRole('button', { name: 'Próxima questão' }).click();
            await page.locator('[data-question-position="2"]').waitFor();
            assert.equal(await radio.isChecked(), true, 'practice draft survives both arrows');
            await page.goto(new URL('/entrar', origin).href);
            await assertAccessible(page, 'login');
            await page.getByLabel('E-mail').fill('estudante@estudo.example.test');
            await page.getByLabel('Senha', { exact: true }).fill('senha-ficticia-do-laboratorio');
            await page.getByRole('button', { name: 'Entrar', exact: true }).click();
            await page.waitForURL('**/conta');
            await page.goto(new URL('/estudar/enem', origin).href);
            await page.getByRole('link', { name: /^Matemática/ }).click();
            assert.match(page.url(), /simulados\?/);
            await page.getByLabel('Quantidade de questões').fill('3');
            await page.getByLabel('Tempo em minutos').fill('5');
            await page.getByRole('button', { name: 'Iniciar simulado' }).click();
            await page.getByRole('button', { name: 'Pular', exact: true }).click();
            const timer = page.getByRole('timer');
            await timer.waitFor();
            assert.equal(await timer.getAttribute('aria-label'), 'Tempo restante');
            assert.equal(await timer.getAttribute('aria-live'), 'off');
            assert.match(await timer.innerText(), /^0[45]:[0-5][0-9]$/);
            const beforeTime = await timer.innerText();
            const beforeNetwork = mutations;
            await page.waitForFunction(time => document.querySelector('[data-exam-remaining]')?.textContent !== time, beforeTime);
            assert.equal(mutations, beforeNetwork);
            assert.equal(await page.getByText(/^Alternativa correta/).count(), 0);
            await assertAccessible(page, 'simulado com cronômetro');
            const answers = page.getByRole('radio');
            await answers.nth(1).check();
            await page.getByText('Marcar para revisar', { exact: true }).click();
            assert.equal(mutations, beforeNetwork);
            const lostExam = width === 320 ? await loseSubmissionResponse(page, false) : null;
            await page.getByRole('button', { name: 'Enviar resposta' }).click();
            if (lostExam) await retrySubmission(page, lostExam);
            await page.getByText('Resposta salva.', { exact: true }).waitFor();
            assert.equal(mutations, beforeNetwork + (lostExam ? 2 : 1));
            await page.locator('[data-question-position="2"]').waitFor();
            await page.reload();
            await page.locator('[data-question-position="2"]').waitFor();
            await page.getByRole('button', { name: 'Finalizar simulado' }).click();
            await page.getByText('Há questões em branco.', { exact: false }).waitFor();
            await page.getByRole('button', { name: 'Finalizar mesmo assim' }).click();
            await page.getByRole('heading', { name: 'Resultado do simulado' }).waitFor();
            await page.waitForFunction(() => document.activeElement.id === 'exam-heading');
            await assertAccessible(page, 'resultado do simulado');
            await page.getByRole('button', { name: 'Ver correção' }).click();
            await page.getByText(/^Alternativa correta/).waitFor();
            await page.getByText(/Revisão 1/).waitFor();
            await page.locator('main math').first().waitFor();
            await assertAccessible(page, 'correção do simulado');
            assert.equal(await page.evaluate(() => window.lastCspViolation ?? null), null);
            await page.locator('.profile summary').click();
            await page.getByRole('link', { name: 'Configurações' }).click();
            await page.getByRole('heading', { name: 'Configurações' }).waitFor();
            await page.getByLabel('Fuso horário').waitFor();
            await page.goto(new URL('/historico', origin).href);
            await page.getByRole('heading', { name: 'Histórico' }).waitFor();
            await page.goto(new URL('/revisoes', origin).href);
            await page.getByRole('heading', { name: 'Revisões' }).waitFor();
            await page.goto(new URL('/desempenho', origin).href);
            await page.getByRole('heading', { name: 'Desempenho' }).waitFor();
            await page.goto(new URL('/conta/dados', origin).href);
            await page.getByLabel('Senha', { exact: true }).fill('senha-ficticia-do-laboratorio');
            await page.getByRole('button', { name: 'Confirmar', exact: true }).click();
            await page.getByRole('heading', { name: 'Meus dados' }).waitFor();
            await assertAccessible(page, 'privacidade');
            await page.getByRole('button', { name: 'Solicitar arquivo JSON' }).click();
            const downloadPromise = page.waitForEvent('download');
            await page.getByRole('link', { name: 'Baixar meus dados' }).click();
            const download = await downloadPromise;
            assert.equal(download.suggestedFilename(), 'questions-dados.json');
            await page.goto(new URL('/conta/seguranca', origin).href);
            await page.getByRole('heading', { name: 'Verificação em duas etapas' }).waitFor();
            assert.deepEqual(errors, []);
            console.log('PASS em ' + engine.name() + ' a ' + width + ' px. Perfil, treino, KaTeX, simulado, conta e exportação.');
            await context.close();
        }
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
