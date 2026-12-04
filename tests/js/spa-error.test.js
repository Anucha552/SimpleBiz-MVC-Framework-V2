'use strict';

const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const scripts = path.join(__dirname, '../../public/assets/js/spa');
const tick = () => new Promise(resolve => setImmediate(resolve));

function harness(fetchImpl) {
    const listeners = {};
    const events = [];
    const fields = [{ name: '_csrf_token', value: 'old' }, { name: 'csrf_token', value: 'old' }];
    const meta = {
        content: 'old',
        getAttribute() { return this.content; },
        setAttribute(name, value) { if (name === 'content') this.content = value; }
    };
    const target = { innerHTML: 'original' };
    const location = {
        href: 'https://example.test/current',
        origin: 'https://example.test',
        assigned: [],
        assign(url) { this.assigned.push(url); }
    };
    const history = {
        state: null,
        pushState(state, unused, url) { this.state = state; location.href = url; },
        replaceState(state, unused, url) { this.state = state; location.href = url; }
    };
    const document = {
        title: '',
        head: { appendChild() {} },
        querySelector(selector) { return selector.startsWith('meta[') ? meta : target; },
        querySelectorAll() { return fields; },
        addEventListener(name, callback) { listeners[name] = callback; },
        dispatchEvent(event) { events.push(event); }
    };
    class Form {
        constructor() { this.attrs = { method: 'POST', action: '/save', 'data-spa-form': '' }; this.submits = 0; this.resets = 0; }
        getAttribute(name) { return this.attrs[name] ?? null; }
        hasAttribute(name) { return Object.hasOwn(this.attrs, name); }
        setAttribute(name, value) { this.attrs[name] = value; }
        removeAttribute(name) { delete this.attrs[name]; }
        submit() { this.submits++; }
        reset() { this.resets++; }
    }
    class FormDataMock {
        constructor(form) { this.data = new Map(form ? fields.map(field => [field.name, field.value]) : []); }
        has(name) { return this.data.has(name); }
        set(name, value) { this.data.set(name, value); }
        get(name) { return this.data.get(name); }
        forEach(callback) { this.data.forEach(callback); }
    }
    const window = {
        location, history, setTimeout, clearTimeout,
        addEventListener(name, callback) { listeners[name] = callback; },
        scrollTo() {}
    };
    const context = vm.createContext({
        window, document, URL, URLSearchParams, AbortController,
        FormData: FormDataMock, HTMLFormElement: Form, Element: class {},
        CustomEvent: class { constructor(type, options) { this.type = type; this.detail = options.detail; } },
        fetch: fetchImpl
    });
    for (const script of ['core.js', 'loader.js', 'router.js', 'forms.js']) {
        vm.runInContext(fs.readFileSync(path.join(scripts, script), 'utf8'), context);
    }
    const root = window.SimpleBizSpa;
    root.getTargetSelector = () => '#app-content';
    root.getSwapMode = () => 'innerHTML';
    root.getScrollMode = () => 'none';
    root.getLoadingSelector = () => '#app-content';
    root.confirmAction = () => true;
    root.shouldBypassLink = () => false;
    root.setElementLoading = () => {};
    root.setTriggerDisabled = () => {};
    root.parseHtml = () => ({
        title: 'Destination',
        querySelector(selector) {
            if (selector !== '#app-content') return null;
            return { cloneNode: () => ({ tagName: 'DIV', innerHTML: 'new content' }) };
        }
    });
    root.initRouter();
    root.initFormHandler();
    return { root, Form, FormDataMock, fields, meta, target, location, history, listeners, events };
}

function response(status, headers = {}, url = 'https://example.test/save', redirected = false) {
    const values = Object.fromEntries(Object.entries(headers).map(([key, value]) => [key.toLowerCase(), value]));
    return {
        ok: status >= 200 && status < 300, status, url, redirected,
        headers: { get(name) { return values[name.toLowerCase()] || null; } },
        async text() { return '<div>new content</div>'; }
    };
}

async function submit(h, form = new h.Form()) {
    let prevented = false;
    h.listeners.submit({ target: form, preventDefault() { prevented = true; }, stopPropagation() {} });
    await tick();
    await tick();
    assert.equal(prevented, true);
    return form;
}

test('failed POST and network errors preserve the form without a second submission', async () => {
    for (const result of [response(500), new TypeError('network secret')]) {
        let calls = 0;
        const h = harness(async () => { calls++; if (result instanceof Error) throw result; return result; });
        const form = await submit(h);
        assert.equal(calls, 1);
        assert.equal(form.submits, 0);
        assert.equal(form.resets, 0);
        assert.equal(form.hasAttribute('data-spa-busy'), false);
        assert.equal(h.target.innerHTML, 'original');
        const error = h.events.find(event => event.type === 'spa:error');
        assert.match(error.detail.message, /ผลการส่งข้อมูลอาจไม่แน่นอน/);
        assert.doesNotMatch(error.detail.message, /secret/);
    }
});

test('form preparation errors are reported without submitting', async () => {
    const h = harness(async () => { throw new Error('fetch should not run'); });
    h.root.getTargetSelector = () => { throw new Error('invalid configuration'); };
    const form = await submit(h);
    assert.equal(form.submits, 0);
    assert.equal(form.hasAttribute('data-spa-busy'), false);
    assert.equal(h.events.filter(event => event.type === 'spa:error').length, 1);
});

test('link failures stay on the page; failed back navigation loads the current URL', async () => {
    const h = harness(async () => response(404));
    const anchor = { href: 'https://example.test/missing', getAttribute: () => '/missing', hasAttribute: () => false };
    h.listeners.click({ target: { closest: () => anchor }, preventDefault() {}, stopPropagation() {} });
    await tick();
    assert.equal(h.location.href, 'https://example.test/current');
    assert.deepEqual(h.location.assigned, []);
    assert.equal(h.events.find(event => event.type === 'spa:error').detail.status, 404);
    h.location.href = 'https://example.test/older';
    h.listeners.popstate();
    await tick();
    assert.deepEqual(h.location.assigned, ['https://example.test/older']);
});

test('marked CSRF rejection retries once with updated hidden fields and header', async () => {
    const calls = [];
    const h = harness(async (url, options) => {
        calls.push({ header: options.headers['X-CSRF-TOKEN'], first: options.body.get('_csrf_token'), legacy: options.body.get('csrf_token') });
        return calls.length === 1
            ? response(419, { 'X-SimpleBiz-CSRF-Rejected': '1', 'X-CSRF-TOKEN': 'new' })
            : response(200, { 'X-CSRF-TOKEN': 'new' }, 'https://example.test/result', true);
    });
    const form = await submit(h);
    assert.deepEqual(calls, [
        { header: 'old', first: 'old', legacy: 'old' },
        { header: 'new', first: 'new', legacy: 'new' }
    ]);
    assert.equal(h.meta.content, 'new');
    assert.deepEqual(h.fields.map(field => field.value), ['new', 'new']);
    assert.equal(h.target.innerHTML, 'new content');
    assert.equal(h.location.href, 'https://example.test/result');
    assert.equal(form.submits, 0);
    assert.equal(h.events.some(event => event.type === 'spa:error'), false);
});

test('419 without a verified new same-origin token is never retried', async () => {
    for (const result of [
        response(419, { 'X-CSRF-TOKEN': 'new' }),
        response(419, { 'X-SimpleBiz-CSRF-Rejected': '1', 'X-CSRF-TOKEN': 'old' }),
        response(419, { 'X-SimpleBiz-CSRF-Rejected': '1' }),
        response(419, { 'X-SimpleBiz-CSRF-Rejected': '1', 'X-CSRF-TOKEN': 'new' }, 'https://example.test/save', true),
        response(419, { 'X-SimpleBiz-CSRF-Rejected': '1', 'X-CSRF-TOKEN': 'new' }, 'https://other.test/save')
    ]) {
        let calls = 0;
        const h = harness(async () => { calls++; return result; });
        await submit(h);
        assert.equal(calls, 1);
        assert.equal(h.events.find(event => event.type === 'spa:error').detail.status, 419);
    }
});

test('a second CSRF rejection and non-FormData requests are not retried again', async () => {
    let calls = 0;
    const h = harness(async () => {
        calls++;
        return response(419, { 'X-SimpleBiz-CSRF-Rejected': '1', 'X-CSRF-TOKEN': calls === 1 ? 'new' : 'newer' });
    });
    await submit(h);
    assert.equal(calls, 2);
    assert.equal(h.meta.content, 'newer');
    assert.equal(h.events.filter(event => event.type === 'spa:error').length, 1);

    calls = 0;
    await assert.rejects(h.root.performRequest({
        url: '/save', method: 'POST', body: 'raw', headers: { 'X-CSRF-TOKEN': 'old' }
    }));
    assert.equal(calls, 1);
});

test('timeouts report uncertain form results instead of silently cancelling', async () => {
    const h = harness((url, options) => new Promise((resolve, reject) => {
        options.signal.addEventListener('abort', () => reject(Object.assign(new Error('aborted'), { name: 'AbortError' })));
    }));
    h.root.constants.requestTimeoutMs = 5;
    const form = new h.Form();
    h.listeners.submit({ target: form, preventDefault() {}, stopPropagation() {} });
    await new Promise(resolve => setTimeout(resolve, 30));
    assert.equal(form.submits, 0);
    assert.match(h.events.find(event => event.type === 'spa:error').detail.message, /ผลการส่งข้อมูลอาจไม่แน่นอน/);
    assert.equal(form.hasAttribute('data-spa-busy'), false);
});

test('superseded POST reports an uncertain outcome', async () => {
    let calls = 0;
    const h = harness((url, options) => {
        if (++calls === 2) return Promise.resolve(response(200));
        return new Promise((resolve, reject) => {
            options.signal.addEventListener('abort', () => reject(Object.assign(new Error('aborted'), { name: 'AbortError' })));
        });
    });
    const form = new h.Form();
    h.listeners.submit({ target: form, preventDefault() {}, stopPropagation() {} });
    await h.root.performRequest({ url: '/next', method: 'GET' });
    await tick();
    assert.equal(form.submits, 0);
    assert.equal(h.events.some(event => event.type === 'spa:abort'), true);
    assert.match(h.events.find(event => event.type === 'spa:error').detail.message, /ผลการส่งข้อมูลอาจไม่แน่นอน/);
});

test('error notification works without Bootstrap JavaScript and treats messages as text', () => {
    const listeners = {};
    const body = {};
    const button = { addEventListener(name, callback) { this.close = callback; } };
    const toast = {
        classList: { add(name) { toast.visible = name === 'show'; } },
        querySelector(selector) { return selector === '.toast-body' ? body : button; },
        remove() { this.removed = true; }
    };
    const container = { insertAdjacentHTML(position, html) { this.html = html; this.lastElementChild = toast; } };
    const document = {
        addEventListener(name, callback) { listeners[name] = callback; },
        getElementById() { return container; }
    };
    const window = { setTimeout() {} };
    vm.runInNewContext(fs.readFileSync(path.join(scripts, 'ui.js'), 'utf8'), { window, document });
    listeners['spa:error']({ detail: { message: '<img src=x>' } });
    assert.equal(toast.visible, true);
    assert.equal(body.textContent, '<img src=x>');
    assert.doesNotMatch(container.html, /<img/);
    button.close();
    assert.equal(toast.removed, true);
});
