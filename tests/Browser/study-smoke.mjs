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

async function assertAlignment(page) {
    const layout = await page.evaluate(() => {
        const left = element => element.getBoundingClientRect().left;
        const column = document.querySelector('main > section');
        const back = document.querySelector('.context-back a');
        const nav = [...document.querySelectorAll('.study-nav a')];
        return {
            offset: back ? Math.abs(left(column) - left(back)) : 0,
            rows: new Set(nav.map(link => link.offsetTop)).size,
            motion: getComputedStyle(column).animationName,
            reduced: matchMedia('(prefers-reduced-motion: reduce)').matches,
        };
    });
    assert.ok(layout.offset < 1, 'Voltar acompanha a coluna do conteúdo');
    assert.equal(layout.rows, 1, 'A navegação principal ocupa uma linha');
    if (layout.reduced) assert.equal(layout.motion, 'none');
}

async function assertStudyReplay(page, button) {
    const form = await button.evaluate(el => ({
        action: el.form.action,
        data: Object.fromEntries(new FormData(el.form)),
    }));
    assert.match(form.data.request_id, /^[0-9a-f-]{36}$/);
    await button.click();
    await page.waitForURL(url => /\/(treino|simulados)\/[0-9a-f-]{36}$/.test(url.pathname));
    const replay = await page.context().request.post(form.action, { form: form.data, maxRedirects: 0 });
    assert.equal(replay.status(), 302);
    assert.equal(replay.headers().location, page.url());
}

async function assertPeriodError(page, submit) {
    const from = page.locator('#from');
    const through = page.locator('#through');
    await from.fill('2026-12-21');
    await through.fill('2026-12-20');
    await submit.press('Enter');
    await page.locator('#through-error').waitFor();
    assert.equal(await through.getAttribute('aria-describedby'), 'through-error');
    assert.equal(await from.inputValue(), '2026-12-21');
    assert.equal(await through.inputValue(), '2026-12-20');
    assert.match(await page.locator('#through-error').innerText(), /data final deve ser igual ou posterior/);
    await assertAccessible(page, 'período inválido');
    await through.fill('2026-12-21');
    await submit.press('Enter');
    await page.waitForURL(url => url.searchParams.get('through') === '2026-12-21');
    assert.equal(await page.locator('#through-error').count(), 0);
}

async function assertControlRow(page, selector) {
    const boxes = await page.locator(selector).evaluateAll(elements => elements.map(element => {
        const { top, bottom } = element.getBoundingClientRect();
        return { top, bottom };
    }));
    assert.equal(boxes.length, 2, selector);
    assert.ok(Math.abs(boxes[0].top - boxes[1].top) < 1 && Math.abs(boxes[0].bottom - boxes[1].bottom) < 1, selector);
}

async function assertExamMap(page) {
    const boxes = await page.locator('.exam-map-item').evaluateAll(buttons => buttons.map(button => {
        const { x, y, width, height } = button.getBoundingClientRect();
        return { x, y, width, height, fits: button.scrollWidth <= button.clientWidth && button.scrollHeight <= button.clientHeight };
    }));
    const first = boxes[0];
    const columns = boxes.filter(box => box.y === first.y).length;
    assert.ok(columns < boxes.length, 'O mapa ocupa mais de uma linha');
    for (const [index, box] of boxes.entries()) {
        assert.ok(box.width >= 44 && box.width === first.width && box.height === first.width && box.fits);
        assert.equal(box.x, boxes[index % columns].x, 'Os botões ficam alinhados por coluna');
        assert.equal(box.y, boxes[index - index % columns].y, 'Os botões ficam alinhados por linha');
    }
}

(async () => {
    const browser = await engine.launch({ executablePath: process.env.QUESTIONS_BROWSER_BINARY });
    try {
        for (const width of [320, 1280]) {
            const context = await browser.newContext({ viewport: { width, height: 740 }, colorScheme: width === 320 ? 'light' : 'dark', reducedMotion: width === 320 ? 'reduce' : 'no-preference', acceptDownloads: true });
            const page = await context.newPage();
            const errors = [];
            let mutations = 0;
            page.on('pageerror', error => errors.push(error.message));
            page.on('request', request => {
                if (request.method() === 'POST' && request.url().includes('/livewire-')) mutations++;
            });
            await page.addInitScript(() => document.addEventListener('securitypolicyviolation', event => { window.lastCspViolation = event.violatedDirective; }));
            await page.goto(origin.href);
            await page.getByRole('heading', { name: 'Estude no seu ritmo.' }).waitFor();
            for (const name of ['Começar a estudar', 'Explorar catálogo']) {
                const button = await page.getByRole('link', { name, exact: true }).boundingBox();
                assert.ok(button && Math.abs(button.x + button.width / 2 - width / 2) < 1, name + ' no eixo central da abertura');
            }
            assert.equal(await page.locator('html').evaluate(node => getComputedStyle(node).colorScheme), width === 320 ? 'light' : 'dark');
            await assertAccessible(page, 'página inicial');
            const csrf = await context.request.post(new URL('/treino', origin).href, {
                data: { count: 1 }, headers: { accept: 'application/json' }, maxRedirects: 0,
            });
            assert.equal(csrf.status(), 419, 'um formulário sem token CSRF deve ser recusado pelo servidor');
            await page.goto(new URL('/questoes', origin).href);
            await assertAccessible(page, 'catálogo');
            await assertControlRow(page, '.catalog-search input, .catalog-search button');
            await assertControlRow(page, '.question-list li:first-child button, .question-list li:first-child summary');
            const firstPractice = await page.getByRole('button', { name: 'Praticar esta questão', exact: true }).first().boundingBox();
            assert.ok(firstPractice.y + firstPractice.height <= 740, 'a primeira questão pode ser praticada na primeira tela');
            const card = page.locator('.question-list li').first();
            const description = await card.locator('button[type="submit"]').getAttribute('aria-describedby');
            assert.equal(description, await card.locator('p[id]').evaluateAll(nodes => nodes.map(node => node.id).join(' ')));
            assert.equal(await card.locator('.catalog-prompt').evaluate(node => node.scrollHeight <= node.clientHeight), true);
            if (width === 320) {
                await page.getByText('Refinar filtros', { exact: true }).click();
                const apply = page.getByRole('button', { name: 'Aplicar filtros' });
                assert.ok((await apply.boundingBox()).y < (await page.getByLabel('Área', { exact: true }).boundingBox()).y);
                await page.getByLabel('Disciplina', { exact: true }).selectOption('quimica');
                await page.getByLabel('Área', { exact: true }).selectOption('matematica');
                assert.equal(await page.getByLabel('Disciplina', { exact: true }).inputValue(), '');
                await page.getByText(/^Filtros incompatíveis/).waitFor();
                await page.getByRole('button', { name: 'Aplicar filtros' }).click();
                await page.getByRole('link', { name: /^Remover filtro Área/ }).waitFor();
                await page.waitForFunction(() => document.activeElement.id === 'catalog-results');
                await page.getByLabel('Buscar no enunciado').fill('divisível por quatro');
                await page.getByRole('button', { name: 'Buscar', exact: true }).click();
                await page.waitForURL(url => url.searchParams.get('q') === 'divisível por quatro');
                await page.getByRole('button', { name: 'Praticar esta questão', exact: true }).first().waitFor();
            }

            await page.goto(new URL('/questoes?area=ciencias-da-natureza', origin).href);
            await assertStudyReplay(page, page.getByRole('button', { name: 'Treinar 1 questão' }));
            await page.waitForURL('**/treino/*');
            const shortPractice = page.url();
            await page.goto(origin.href);
            await page.getByRole('link', { name: 'Começar a estudar' }).click();
            await page.waitForLoadState('domcontentloaded');
            const avatar = page.locator('.profile summary');
            await avatar.focus();
            await page.keyboard.press('Enter');
            await page.getByRole('link', { name: 'Fazer login' }).waitFor();
            await page.getByRole('link', { name: 'Criar conta' }).waitFor();
            await assertAccessible(page, 'menu da conta aberto');
            await page.keyboard.press('Escape');
            await page.waitForFunction(() => {
                const summary = document.querySelector('.profile summary');
                return document.activeElement === summary && !summary.closest('details').open;
            });
            await page.getByRole('heading', { name: 'O que você quer estudar?' }).waitFor();
            await assertAlignment(page);
            await page.getByRole('link', { name: 'Sessões', exact: true }).waitFor();
            const resume = page.getByRole('link', { name: 'Continuar treino' });
            await resume.click();
            await page.locator('[data-question-position="1"]').waitFor();
            assert.equal(page.url(), shortPractice);
            const beforeBlank = mutations;
            await page.getByRole('radio', { name: 'Deixar em branco' }).check();
            await page.getByRole('checkbox', { name: 'Marcar para conferir neste treino' }).press('Space');
            assert.equal(mutations, beforeBlank);
            await page.getByRole('button', { name: 'Avançar sem responder' }).click();
            const review = page.getByRole('button', { name: 'Ver correção da questão 1 · Marcada' });
            await review.waitFor();
            assert.equal(mutations, beforeBlank + 1);
            assert.equal(await page.locator('.score dd').innerText(), '0 / 1');
            assert.match(await review.innerText(), /★/);
            assert.equal(await page.locator('#practice-explanation').count(), 0);
            await review.press('Enter');
            await page.waitForFunction(() => document.activeElement.id === 'practice-explanation');
            await page.getByRole('button', { name: 'Voltar ao resultado' }).click();
            await page.waitForFunction(() => document.activeElement.id === 'practice-review-1');
            await page.getByRole('link', { name: 'Voltar aos resultados da busca' }).click();
            await page.waitForURL(url => url.searchParams.get('area') === 'ciencias-da-natureza' && url.hash === '#catalog-results');
            await page.getByRole('button', { name: 'Treinar 1 questão' }).click();
            await page.waitForURL('**/treino/*');
            const abandoned = page.url();
            await page.getByRole('link', { name: 'Sessões', exact: true }).click();
            await page.getByText('Encerrar sessão', { exact: true }).click();
            await page.getByRole('button', { name: 'Confirmar encerramento' }).click();
            await page.getByText(/^Sessão encerrada/).waitFor();
            await page.goto(abandoned);
            await page.getByRole('heading', { name: 'Treino encerrado' }).waitFor();
            assert.equal(await page.locator('.score').count(), 0);
            await assertAccessible(page, 'treino encerrado');
            await page.getByRole('link', { name: 'Estudar', exact: true }).click();
            await page.locator('header.site-header .brand').waitFor();
            await page.getByRole('link', { name: /^Entrevista/ }).click();
            await page.getByRole('heading', { name: 'Escolha a profissão' }).waitFor();
            await page.getByRole('link', { name: /^Desenvolvimento de software/ }).click();
            await page.getByRole('heading', { name: 'Escolha o tema' }).waitFor();
            await page.getByRole('link', { name: /^Algoritmos/ }).waitFor();
            await page.getByRole('link', { name: 'Voltar', exact: true }).click();
            await page.waitForFunction(() => document.activeElement.id === 'choice-desenvolvimento-de-software');
            await page.getByRole('link', { name: 'Voltar', exact: true }).click();
            await page.getByRole('link', { name: /^ENEM/ }).click();
            await page.getByRole('heading', { name: 'Por área' }).waitFor();
            await page.getByRole('link', { name: /^Matemática/ }).click();
            assert.match(page.url(), /estudar\/enem\/atividade\/matematica$/);
            const pathCatalog = await page.getByRole('link', { name: 'Ver questões' }).getAttribute('href');
            assert.equal(new URL(pathCatalog, origin).searchParams.get('exam_series'), 'enem');
            await page.getByRole('button', { name: /^Treinar \d+ questões/ }).click();
            assert.equal(await page.getByRole('dialog').count(), 0);
            const prompt = page.getByRole('heading', { name: /Qual destes números/ });
            await prompt.waitFor();
            assert.equal(await page.locator('[data-question-position="1"]').count(), 1);
            assert.equal(await page.locator('[data-study-math]').count(), 0);
            await assertAccessible(page, 'questão em treino');
            const priorPractice = mutations;
            await page.getByRole('button', { name: 'Enviar resposta' }).press('Enter');
            const guidance = page.locator('#practice-selection-error [role="alert"]');
            await guidance.waitFor();
            assert.match(await guidance.innerText(), /Selecione uma alternativa/);
            assert.equal(await page.getByRole('radio').first().evaluate(el => document.activeElement === el), true);
            assert.equal(mutations, priorPractice);
            await page.locator('summary[aria-label="Outras ações"]').press('Enter');
            await page.getByRole('button', { name: 'Não sei', exact: true, description: /Registra a tentativa/ }).waitFor();
            await page.getByRole('button', { name: 'Pular questão', exact: true, description: /sem registrar/ }).waitFor();
            await assertAccessible(page, 'outras ações abertas');
            await page.keyboard.press('Escape');
            await page.getByRole('radio').first().press('Space');
            await guidance.waitFor({ state: 'hidden' });
            assert.equal(await page.getByRole('radio').first().isChecked(), true);
            assert.equal(mutations, priorPractice);
            const lostPractice = width === 320 ? await loseSubmissionResponse(page, true) : null;
            await page.getByRole('button', { name: 'Enviar resposta' }).click();
            if (lostPractice) await retrySubmission(page, lostPractice);
            await page.getByRole('button', { name: 'Ver explicação', exact: true }).waitFor();
            assert.equal(await page.getByText('Ver enunciado').evaluate(el => el.closest('details').open), false);
            const feedback = await page.getByRole('button', { name: 'Ver explicação', exact: true }).boundingBox();
            assert.ok(feedback.y >= 0 && feedback.y + feedback.height <= 740);
            await page.waitForFunction(() => document.activeElement.id === 'practice-heading');
            assert.equal(await page.locator('#practice-explanation').count(), 0);
            assert.equal(await page.getByRole('heading', { name: 'Análise das alternativas' }).count(), 0);
            assert.equal(mutations, priorPractice + (lostPractice ? 2 : 1));
            await page.getByRole('button', { name: 'Ver explicação', exact: true }).click();
            await page.locator('main math').first().waitFor();
            await page.waitForFunction(() => document.activeElement.id === 'practice-explanation');
            await assertAccessible(page, 'feedback de treino');
            await page.getByRole('heading', { name: 'Análise das alternativas' }).waitFor();
            const questionOptions = page.locator('summary[aria-label="Opções da questão"]');
            await questionOptions.press('Enter');
            const reportLink = page.getByRole('link', { name: 'Denunciar questão' });
            const reportUrl = await reportLink.getAttribute('href');
            assert.equal((await context.request.get(reportUrl)).status(), 200);
            const next = page.getByRole('button', { name: 'Questão seguinte' });
            await next.click();
            await page.locator('[data-question-position="2"]').waitFor();
            const radio = page.locator('.practice-option input').last();
            await radio.check();
            const mark = page.getByRole('checkbox', { name: 'Marcar para conferir neste treino' });
            await mark.check();
            await page.getByRole('button', { name: 'Questão anterior' }).click();
            await page.getByRole('button', { name: 'Ver explicação', exact: true }).waitFor();
            await page.getByRole('button', { name: 'Questão seguinte' }).click();
            await page.locator('[data-question-position="2"]').waitFor();
            assert.equal(await radio.isChecked(), true, 'practice draft survives both arrows');
            assert.equal(await mark.isChecked(), true);
            const otherTab = await context.newPage();
            await otherTab.goto(page.url());
            await otherTab.getByRole('radio', { name: 'Deixar em branco' }).check();
            await otherTab.getByRole('button', { name: 'Avançar sem responder' }).click();
            await otherTab.locator('[data-question-position="3"]').waitFor();
            await otherTab.close();
            await page.getByRole('button', { name: 'Questão anterior' }).click();
            await page.locator('[data-question-position="1"]').waitFor();
            await next.click();
            await page.locator('[data-question-position="2"]').waitFor();
            await next.click();
            await page.locator('[data-question-position="3"]').waitFor();
            assert.equal(await page.locator('input[name="selection"]:checked').count(), 0);
            assert.equal(await mark.isChecked(), false);
            await radio.check();
            const lostAfterNavigation = await loseSubmissionResponse(page, true);
            await page.getByRole('button', { name: 'Enviar resposta' }).click();
            await retrySubmission(page, lostAfterNavigation);
            await page.getByRole('button', { name: 'Ver explicação', exact: true }).waitFor();
            await page.getByRole('link', { name: 'Voltar', exact: true }).click();
            await page.getByRole('link', { name: /^Matemática/ }).click();
            await page.getByRole('link', { name: 'Montar simulado' }).click();
            await page.waitForURL('**/entrar');
            await assertAccessible(page, 'login');
            await assertAlignment(page);
            await page.getByLabel('E-mail').fill('estudante@estudo.example.test');
            await page.getByLabel('Senha', { exact: true }).fill('senha-ficticia-do-laboratorio');
            await page.getByRole('button', { name: 'Entrar', exact: true }).click();
            await page.waitForURL(url => url.pathname === '/simulados' && url.searchParams.get('atividade') === 'matematica');
            await page.goto(new URL('/questoes?exam=ENEM+2099&exam_day=2', origin).href);
            await page.getByText('Refinar filtros', { exact: true }).click();
            await page.getByLabel('Assunto', { exact: true }).selectOption('divisibilidade');
            await page.getByRole('button', { name: 'Aplicar filtros' }).click();
            await page.getByRole('link', { name: 'Montar simulado' }).click();
            await page.getByLabel('Quantidade de questões').waitFor();
            assert.equal(new URL(page.url()).searchParams.get('topic'), 'divisibilidade');
            assert.equal(await page.getByLabel('Quantidade de questões').getAttribute('max'), '30');
            await page.goto(new URL('/provas', origin).href);
            const family = page.locator('#family-enem');
            await family.waitFor();
            await family.press('Enter');
            await page.waitForFunction(() => !document.querySelector('#family-enem').parentElement.open);
            await family.press('Enter');
            await page.waitForFunction(() => document.querySelector('#family-enem').parentElement.open);
            const motion = await family.evaluate(summary => {
                const group = summary.parentElement;
                const supportsHeight = CSS.supports('(interpolate-size: allow-keywords) and selector(details::details-content)');
                const animated = supportsHeight
                    ? getComputedStyle(group, '::details-content').transitionDuration !== '0s'
                    : getComputedStyle(group.querySelector('.paper-list')).animationName !== 'none';
                return { animated, reduced: matchMedia('(prefers-reduced-motion: reduce)').matches };
            });
            assert.equal(motion.animated, !motion.reduced, 'Expansão das provas respeita a preferência de movimento');
            await assertAccessible(page, 'cartões de provas');
            await page.getByRole('link', { name: /^ENEM 2099/ }).click();
            await page.waitForLoadState('load');
            await assertControlRow(page, '.day-picker a:nth-child(-n+2)');
            await page.getByRole('link', { name: '2º dia' }).click();
            await page.getByRole('link', { name: 'Montar simulado' }).click();
            await page.getByLabel('Quantidade de questões').waitFor();
            await page.getByLabel('Quantidade de questões').fill('5');
            await page.getByRole('checkbox', { name: 'Sem cronômetro' }).check();
            await page.getByRole('link', { name: '1º dia · Inglês' }).click();
            await page.getByRole('link', { name: '2º dia' }).click();
            assert.equal(await page.getByLabel('Quantidade de questões').inputValue(), '5');
            assert.equal(await page.getByRole('checkbox', { name: 'Sem cronômetro' }).isChecked(), true);
            await page.setViewportSize({ width: 768, height: 844 });
            await assertReflow(page);
            await assertControlRow(page, '#count, #duration');
            const overlap = await page.evaluate(() => {
                const profile = document.querySelector('.profile').getBoundingClientRect();
                const nav = document.querySelector('.study-nav').getBoundingClientRect();
                return profile.bottom > nav.top && profile.left < nav.right;
            });
            assert.equal(overlap, false, 'Perfil e navegação ocupam áreas distintas no tablet');
            await page.setViewportSize({ width, height: 740 });
            await page.goto(new URL('/estudar/enem', origin).href);
            await page.getByRole('link', { name: /^Matemática/ }).click();
            assert.match(page.url(), /estudar\/enem\/atividade\/matematica$/);
            await page.getByRole('button', { name: /^Treinar \d+ questões/ }).waitFor();
            await page.getByRole('link', { name: 'Montar simulado' }).click();
            assert.match(page.url(), /simulados\?/);
            await page.getByLabel('Quantidade de questões').fill('12');
            const untimed = page.getByRole('checkbox', { name: 'Sem cronômetro' });
            await untimed.check();
            assert.equal(await page.getByLabel('Tempo em minutos').isDisabled(), true);
            await untimed.uncheck();
            await page.getByLabel('Tempo em minutos').fill('5');
            await assertStudyReplay(page, page.getByRole('button', { name: 'Iniciar simulado' }));
            const timer = page.getByRole('timer');
            await timer.waitFor();
            assert.equal(await timer.getAttribute('aria-label'), 'Tempo restante');
            assert.equal(await timer.getAttribute('aria-live'), 'off');
            assert.match(await timer.innerText(), /^0[45]:[0-5][0-9]$/);
            const beforeTime = await timer.innerText();
            const beforeTimerRequest = mutations;
            await page.waitForFunction(time => document.querySelector('[data-exam-remaining]')?.textContent !== time, beforeTime);
            assert.equal(mutations, beforeTimerRequest);
            assert.equal(await page.getByText(/^Alternativa correta/).count(), 0);
            await assertAccessible(page, 'simulado com cronômetro');
            const answers = page.getByRole('radio');
            if (width === 1280) {
                const beforeDiscard = mutations;
                await answers.first().check();
                assert.equal(mutations, beforeDiscard);
                await page.getByRole('button', { name: 'Desfazer alterações' }).click();
                await page.waitForFunction(() => document.activeElement.name === 'exam-selection');
                assert.equal(await answers.first().isChecked(), false);
                assert.equal(mutations, beforeDiscard + 1);
            }
            const beforeChoice = mutations;
            await page.getByRole('radio', { name: 'Deixar em branco' }).check();
            await answers.nth(1).check();
            await page.getByText('Marcar para conferir neste simulado', { exact: true }).click();
            await page.getByText('Alterações ainda não salvas.').waitFor();
            assert.equal(mutations, beforeChoice);
            await page.getByRole('button', { name: 'Salvar e avançar' }).evaluate(button => button.scrollIntoView({ block: 'center' }));
            const bar = page.locator('.exam-bar');
            assert.ok((await bar.boundingBox()).y >= 0);
            assert.ok((await bar.boundingBox()).y <= 80);
            assert.ok((await timer.boundingBox()).y >= 0);
            for (const event of ['visibilitychange', 'online']) {
                await page.evaluate(name => new Promise(resolve => {
                    const stop = window.Livewire.hook('morphed', () => { stop(); resolve(); });
                    (name === 'online' ? window : document).dispatchEvent(new Event(name));
                }), event);
                assert.equal(await bar.getByText('Alterações ainda não salvas.').isVisible(), true);
                assert.equal(await page.getByRole('button', { name: 'Desfazer alterações' }).isVisible(), true);
                assert.equal(await answers.nth(1).isChecked(), true);
                assert.equal(await page.getByRole('checkbox', { name: 'Marcar para conferir neste simulado' }).isChecked(), true);
            }
            const beforeNetwork = mutations;
            const protectsDraft = await page.evaluate(() => !window.dispatchEvent(new Event('beforeunload', { cancelable: true })));
            assert.equal(protectsDraft, true);
            assert.equal(mutations, beforeNetwork);
            await page.getByRole('button', { name: 'Questão seguinte' }).press('Enter');
            await page.waitForFunction(() => document.activeElement.getAttribute('aria-labelledby') === 'save-warning');
            const warning = await page.locator('#save-warning').boundingBox();
            assert.ok(warning.y >= 0 && warning.y + warning.height <= 740);
            assert.equal(await answers.nth(1).isChecked(), true);
            assert.equal(mutations, beforeNetwork + 1);
            await page.getByRole('button', { name: 'Salvar alterações' }).click();
            await page.locator('#save-warning').waitFor({ state: 'detached' });
            await bar.getByText('Questão 1 salva.', { exact: true }).waitFor();
            assert.equal(await bar.locator('[data-question-position]').getAttribute('data-question-position'), '1');
            assert.ok((await bar.boundingBox()).y >= 0);
            assert.equal(await page.evaluate(() => window.dispatchEvent(new Event('beforeunload', { cancelable: true }))), true);
            assert.equal(mutations, beforeNetwork + 2);
            await page.getByRole('button', { name: 'Salvar e avançar' }).waitFor();
            await page.waitForFunction(() => !document.querySelector('[data-submission-pending="true"]'));
            const lostExam = width === 320 ? await loseSubmissionResponse(page, false) : null;
            await page.getByRole('button', { name: 'Salvar e avançar' }).click();
            if (lostExam) await retrySubmission(page, lostExam);
            await page.locator('[data-question-position="2"]').waitFor();
            await page.getByText('Questão 1 salva.', { exact: true }).waitFor();
            assert.equal(mutations, beforeNetwork + 2 + (lostExam ? 2 : 1));
            const examUrl = page.url();
            await page.getByRole('link', { name: 'Estudar', exact: true }).click();
            await page.locator('a[href$="' + new URL(examUrl).pathname + '"]').click();
            assert.equal(new URL(page.url()).pathname, new URL(examUrl).pathname);
            await page.locator('[data-question-position="2"]').waitFor();
            const map = page.getByText('Mapa do simulado', { exact: false });
            await map.click();
            const answered = page.getByRole('button', { name: /Questão 1 · Respondida · Marcada/ });
            const blank = page.getByRole('button', { name: /Questão 3 · Em branco/ });
            assert.match(await answered.innerText(), /✓.*★/);
            assert.match(await blank.innerText(), /–/);
            await assertExamMap(page);
            await assertAccessible(page, 'mapa do simulado');
            await blank.click();
            await page.locator('[data-question-position="3"]').waitFor();
            await page.reload();
            await page.locator('[data-question-position="3"]').waitFor();
            await page.getByRole('button', { name: 'Questão anterior' }).click();
            await page.locator('[data-question-position="2"]').waitFor();
            await page.reload();
            await page.locator('[data-question-position="2"]').waitFor();
            const finalize = page.getByRole('button', { name: 'Finalizar simulado', exact: true });
            await finalize.press('Enter');
            await page.waitForFunction(() => document.activeElement.getAttribute('aria-labelledby') === 'finish-heading');
            await page.keyboard.press('Tab');
            await page.waitForFunction(() => document.activeElement.textContent.trim() === 'Finalizar mesmo assim');
            await page.getByRole('button', { name: 'Revisar respostas' }).click();
            await page.waitForFunction(() => document.activeElement.tagName === 'SUMMARY' && document.activeElement.closest('details').open);
            await finalize.click();
            await page.getByRole('button', { name: 'Finalizar mesmo assim' }).click();
            await page.getByRole('heading', { name: 'Resultado do simulado' }).waitFor();
            await page.waitForFunction(() => document.activeElement.id === 'exam-heading');
            await assertAccessible(page, 'resultado do simulado');
            await page.getByText('Escolher questão para corrigir').click();
            await assertExamMap(page);
            await page.getByRole('button', { name: /Questão 3 · Em branco/ }).click();
            await page.locator('[data-question-position="3"]').waitFor();
            await page.getByText('Mapa da correção', { exact: true }).click();
            await page.getByRole('button', { name: /^Questão 1 · (Correta|Incorreta)/ }).click();
            await page.getByText(/^Alternativa correta/).waitFor();
            await page.getByText(/Revisão 1/).waitFor();
            await page.locator('main math').first().waitFor();
            await assertAccessible(page, 'correção do simulado');
            if (width === 320) {
                await questionOptions.click();
                await page.getByRole('link', { name: 'Denunciar questão' }).click();
                await page.getByRole('link', { name: 'Voltar à sessão' }).click();
                await page.locator('[data-question-position="1"]').waitFor();
                await page.waitForFunction(() => document.activeElement.id === 'exam-heading');
                await questionOptions.click();
                await page.getByRole('link', { name: 'Denunciar questão' }).click();
                await page.getByLabel('O que precisa ser verificado?').fill('Denúncia fictícia do percurso de teste.');
                await page.getByRole('button', { name: 'Enviar denúncia' }).click();
                await page.getByText('Denúncia enviada para análise.').waitFor();
                await page.locator('[data-question-position="1"]').waitFor();
                await page.waitForFunction(() => document.activeElement.id === 'exam-heading');
            }
            assert.equal(await page.evaluate(() => window.lastCspViolation ?? null), null);
            await page.locator('.profile summary').click();
            await page.getByRole('link', { name: 'Configurações' }).click();
            await page.getByRole('heading', { name: 'Configurações' }).waitFor();
            await assertAlignment(page);
            await page.getByLabel('Fuso horário').waitFor();
            await page.goto(new URL('/historico', origin).href);
            await page.getByRole('heading', { name: 'Histórico' }).waitFor();
            await assertAlignment(page);
            if (width === 320) {
                for (const mobileWidth of [320, 360, 390, 412, 460, 768]) {
                    await page.setViewportSize({ width: mobileWidth, height: 640 });
                    await assertReflow(page);
                    await assertAlignment(page);
                    const links = await page.locator('.study-nav a, .personal-nav a').evaluateAll(nodes => nodes.map(node => node.getBoundingClientRect()));
                    assert.ok(links.every(box => box.width >= 44 && box.height >= 44), 'Navegação com alvos de 44 px');
                }
                await page.setViewportSize({ width, height: 740 });
            }
            assert.equal(await page.getByLabel('Resultado registrado').isVisible(), false);
            await page.getByText('Filtrar histórico').press('Enter');
            await page.getByLabel('Resultado registrado').selectOption('correct');
            await page.getByRole('button', { name: 'Aplicar filtros' }).click();
            await page.waitForURL(url => url.searchParams.get('outcome') === 'correct');
            await page.getByText('Filtrar histórico').press('Enter');
            await assertPeriodError(page, page.getByRole('button', { name: 'Aplicar filtros' }));
            await page.getByRole('link', { name: 'Simulados', exact: true }).click();
            await page.locator('.study-nav a[aria-current="page"]').getByText('Meu estudo').waitFor();
            await page.goto(new URL('/revisoes', origin).href);
            await page.getByRole('heading', { name: 'Revisões' }).waitFor();
            await page.goto(new URL('/desempenho', origin).href);
            await page.getByRole('heading', { name: 'Desempenho' }).waitFor();
            await page.getByRole('heading', { name: 'Resumo do período' }).waitFor();
            await page.getByText('Alterar período').press('Enter');
            await page.getByRole('button', { name: 'Aplicar período' }).waitFor();
            await assertAccessible(page, 'período de desempenho');
            await assertPeriodError(page, page.getByRole('button', { name: 'Aplicar período' }));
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
            if (width === 320) {
                await page.locator('.profile summary').click();
                await page.getByRole('button', { name: 'Sair da conta' }).click();
                await page.goto(new URL('/entrar', origin).href);
                await page.getByLabel('E-mail').fill('author@editorial.example.test');
                await page.getByLabel('Senha', { exact: true }).fill('senha-ficticia-do-laboratorio');
                await page.getByRole('button', { name: 'Entrar', exact: true }).click();
                await page.waitForURL('**/conta');
                await page.goto(new URL('/editorial/novo', origin).href);
                await assertAccessible(page, 'novo rascunho editorial');
                const form = page.locator('#editorial-draft');
                await form.evaluate(node => { node.noValidate = true; });
                await page.getByRole('button', { name: 'Salvar rascunho' }).first().click();
                await page.waitForFunction(() => document.activeElement.id === 'erros-rascunho');
                await page.locator('#erros-rascunho a[href="#stem"]').click();
                await page.waitForFunction(() => document.activeElement.id === 'stem');
                await form.locator('#objective_id').selectOption({ index: 1 });
                await form.locator('#stem').fill('Questão fictícia de validação.');
                await form.locator('#explanation').fill('Explicação fictícia.');
                await form.locator('#options-0-text').fill('Café quente');
                await form.locator('#options-1-text').fill('CAFE\u0301  QUENTE');
                await form.locator('#options-0-explanation').fill('Primeira justificativa.');
                await form.locator('#options-1-explanation').fill('Segunda justificativa.');
                await form.locator('[name="correct"]').first().check();
                await form.locator('#reference_title').fill('Referência fictícia.');
                await form.locator('#reference_locator').fill('Localizador fictício.');
                await page.getByRole('button', { name: 'Salvar rascunho' }).first().click();
                await page.locator('#erros-rascunho a[href="#options-1-text"]').click();
                await page.waitForFunction(() => document.activeElement.id === 'options-1-text');
                assert.equal(await form.locator('#options-1-text').getAttribute('aria-invalid'), 'true');
                await assertAccessible(page, 'alternativa repetida');
            }
            assert.deepEqual(errors, []);
            console.log('PASS em ' + engine.name() + ' a ' + width + ' px. Navegação, treino, simulado, conta e acessibilidade automatizada.');
            await context.close();
        }
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
