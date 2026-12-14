const assert = require('node:assert/strict');
const { setTimeout: pause } = require('node:timers/promises');

const target = new URL(process.env.QUESTIONS_BENCHMARK_URL ?? 'http://127.0.0.1:18085');
assert.ok(['127.0.0.1', 'localhost', '[::1]'].includes(target.hostname), 'Use o servidor de teste local.');

const config = {
    users: Number(process.argv[2] ?? 20),
    seconds: Number(process.argv[3] ?? 300),
};
assert.ok(Number.isInteger(config.users) && config.users >= 1 && config.users <= 20, 'Informe de 1 a 20 contas da fixture.');
assert.ok(Number.isInteger(config.seconds) && config.seconds > 0, 'Informe uma duração positiva em segundos.');

const catalogPath = '/questoes?area=ciencias-da-natureza';
const latencies = new Map();
const failures = new Map();
let submitted = 0;

function decodeAttribute(value) {
    return value.replaceAll('&quot;', '"').replaceAll('&#039;', "'")
        .replaceAll('&lt;', '<').replaceAll('&gt;', '>').replaceAll('&amp;', '&');
}

function summarize(samples) {
    samples.sort((a, b) => a - b);
    const percentile = ratio => Number(samples[Math.ceil(samples.length * ratio) - 1].toFixed(1));

    return { count: samples.length, p50: percentile(.50), p95: percentile(.95), p99: percentile(.99) };
}

function client() {
    const cookies = new Map();
    return async function send(path, label, { expected = 200, ...options } = {}) {
        if (label) {
            await pause(3400 + Math.random() * 2200);
        }

        const url = new URL(path, target);
        assert.equal(url.origin, target.origin);

        const start = performance.now();
        const cookie = [...cookies].map(([key, value]) => key + '=' + value).join('; ');
        const response = await fetch(url, {
            ...options,
            redirect: 'manual',
            headers: { cookie, referer: target.href, ...options.headers },
            signal: AbortSignal.timeout(10000),
        });
        for (const value of response.headers.getSetCookie()) {
            const pair = value.split(';', 1)[0];
            const index = pair.indexOf('=');
            cookies.set(pair.slice(0, index), pair.slice(index + 1));
        }
        const body = await response.text();
        if (response.status !== expected) {
            throw new Error((label ?? url.pathname) + ' retornou HTTP ' + response.status);
        }

        if (label) {
            const samples = latencies.get(label) ?? [];
            samples.push(performance.now() - start);
            latencies.set(label, samples);
        }

        return { response, body };
    };
}

function form(values) {
    return { method: 'POST', body: new URLSearchParams(values), expected: 302 };
}

function csrf(html) {
    return html.match(/name="_token" value="([^"]+)"/)?.[1];
}

function attribute(html, name) {
    return html.match(new RegExp(name + '="([^"]+)"'))?.[1];
}

function livewireUpdate(token, snapshot, method, updates) {
    return {
        method: 'POST',
        headers: { 'content-type': 'application/json', 'x-livewire': 'true', accept: 'application/json' },
        body: JSON.stringify({ _token: token, components: [{ snapshot, updates, calls: [{ path: '', method, params: [] }] }] }),
    };
}

async function login(account) {
    const send = client();
    const { body } = await send('/entrar');
    await send('/entrar', null, form({
        _token: csrf(body),
        email: 'carga-' + account + '@estudo.example.test',
        password: 'senha-ficticia-do-laboratorio',
    }));

    return send;
}

async function iteration(send) {
    const { body: catalog } = await send(catalogPath, 'catalog');
    const { response: started } = await send('/treino', 'start', form({
        _token: csrf(catalog), count: '1', area: 'ciencias-da-natureza',
    }));
    const { body: question } = await send(started.headers.get('location'), 'prompt');
    const snapshot = attribute(question, 'wire:snapshot');
    const token = attribute(question, 'data-csrf');
    const updateUrl = attribute(question, 'data-update-uri');
    const option = question.match(/type="radio" value="([0-9a-f-]{36})"/)?.[1];
    assert.ok(snapshot && token && updateUrl && option, 'Enunciado incompleto.');

    const { body: answer } = await send(updateUrl, 'submit', livewireUpdate(token, decodeAttribute(snapshot), 'submit', { selection: option }));
    const component = JSON.parse(answer).components[0];
    assert.match(component.effects.html, /Resposta (correta|incorreta)/);
    submitted++;

    await send(updateUrl, 'finish', livewireUpdate(token, component.snapshot, 'next', {}));
    await send('/desempenho', 'performance');
    await send('/historico', 'history');
}

async function run() {
    const sessions = [];
    for (let account = 1; account <= config.users; account += 4) {
        const group = Array.from({ length: Math.min(4, config.users - account + 1) }, (_, offset) => login(account + offset));
        sessions.push(...await Promise.all(group));
    }
    await Promise.all(sessions.map(send => send(catalogPath)));

    const until = performance.now() + config.seconds * 1000;
    await Promise.all(sessions.map(async (send, index) => {
        await pause(index * 40);
        while (performance.now() < until) {
            try {
                await iteration(send);
            } catch (error) {
                const key = error.message.slice(0, 120);
                failures.set(key, (failures.get(key) ?? 0) + 1);
            }
            await pause(250);
        }
    }));

    const ms = Object.fromEntries([...latencies].map(([name, samples]) => [name, summarize(samples)]));
    console.log(JSON.stringify({ config, submitted, failures: Object.fromEntries(failures), ms }, null, 2));
    if (submitted === 0 || failures.size > 0) {
        process.exitCode = 1;
    }
}

run().catch(error => {
    console.error(error.message);
    process.exitCode = 1;
});
