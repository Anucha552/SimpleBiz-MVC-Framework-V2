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
    const bindings = { text: [], class: [] };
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
        querySelectorAll(selector) {
            if (selector === '[data-spa-text]') return bindings.text;
            if (selector === '[data-spa-key][data-spa-equals]') return bindings.class;
            return fields;
        },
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
        window, document, console, URL, URLSearchParams, AbortController,
        FormData: FormDataMock, HTMLFormElement: Form, Element: class {},
        CustomEvent: class { constructor(type, options) { this.type = type; this.detail = options.detail; } },
        fetch: fetchImpl
    });
    for (const script of ['core.js', 'loader.js', 'router.js', 'forms.js', 'api.js']) {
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
            return {
                querySelectorAll: () => [],
                cloneNode: () => ({ tagName: 'DIV', innerHTML: 'new content' })
            };
        }
    });
    root.initRouter();
    root.initFormHandler();
    return { root, Form, FormDataMock, fields, meta, target, location, history, listeners, events, window, bindings, document };
}

function setPageMeta(h, values) {
    const markers = values.map(value => ({ getAttribute: () => value }));
    h.root.parseHtml = () => ({
        title: 'Destination',
        querySelector(selector) {
            if (selector !== '#app-content') return null;
            return {
                querySelectorAll: () => markers,
                cloneNode: () => ({ tagName: 'DIV', innerHTML: 'new content' })
            };
        }
    });
}

test('page metadata follows successful navigation and back/forward, not partial loads', async () => {
    let url = 'https://example.test/my-drive/12';
    const h = harness(async () => response(200, {}, url));
    setPageMeta(h, ['{"page":"my-drive"}']);
    const anchor = { getAttribute: () => '/my-drive/12', hasAttribute: () => false };
    h.listeners.click({ target: { closest: () => anchor }, preventDefault() {}, stopPropagation() {} });
    await tick();
    assert.equal(h.events.find(event => event.type === 'spa:after-render').detail.pageMeta.page, 'my-drive');
    assert.equal(h.events.find(event => event.type === 'spa:after-render').detail.operation, 'navigation');

    h.events.length = 0;
    setPageMeta(h, ['{"page":"dashboard"}']);
    url = 'https://example.test/dashboard';
    h.location.href = url;
    h.listeners.popstate();
    await tick();
    assert.equal(h.events.find(event => event.type === 'spa:after-render').detail.pageMeta.page, 'dashboard');
    assert.equal(h.events.find(event => event.type === 'spa:after-render').detail.operation, 'history');

    h.events.length = 0;
    const partial = { getAttribute: name => name === 'href' ? '/fragment' : null,
        hasAttribute: name => name === 'data-spa-load' };
    h.listeners.click({ target: { closest: () => partial }, preventDefault() {}, stopPropagation() {} });
    await tick();
    assert.equal(h.events.find(event => event.type === 'spa:after-render').detail.pageMeta, null);
    assert.equal(h.events.find(event => event.type === 'spa:after-render').detail.operation, 'partial');
});

test('public navigation API sends metadata but load API does not', async () => {
    const h = harness(async () => response(200));
    setPageMeta(h, ['{"page":"my-drive"}']);
    await h.window.SimpleBiz.router.navigate('/my-drive');
    assert.equal(h.events.find(event => event.type === 'spa:after-render').detail.pageMeta.page, 'my-drive');
    h.events.length = 0;
    await h.window.SimpleBiz.router.load('/fragment');
    assert.equal(h.events.find(event => event.type === 'spa:after-render').detail.pageMeta, null);
});

test('missing metadata is compatible and invalid metadata cannot swap navigation content', async () => {
    const h = harness(async () => response(200));
    await h.root.performRequest({ url: '/old', pageNavigation: true });
    assert.equal(h.events.find(event => event.type === 'spa:after-render').detail.pageMeta, null);

    for (const values of [['{'], ['[]'], ['null'], ['{}', '{}']]) {
        h.target.innerHTML = 'original';
        h.events.length = 0;
        setPageMeta(h, values);
        await assert.rejects(h.root.performRequest({ url: '/bad', pageNavigation: true }));
        assert.equal(h.target.innerHTML, 'original');
        assert.equal(h.events.filter(event => event.type === 'spa:error').length, 1);
        assert.equal(h.events.some(event => event.type === 'spa:after-render'), false);
    }

    h.events.length = 0;
    await h.root.performRequest({ url: '/partial', method: 'POST' });
    assert.equal(h.target.innerHTML, 'new content');
    assert.equal(h.events.find(event => event.type === 'spa:after-render').detail.pageMeta, null);
    assert.equal(h.events.find(event => event.type === 'spa:after-render').detail.operation, null);
});

test('bindings update text and caller-selected classes on successful navigation', async () => {
    const h = harness(async () => response(200));
    function link(page, initial) {
        const attrs = { 'data-spa-key': 'page', 'data-spa-equals': page,
            'data-spa-class': 'custom-active', 'data-spa-aria-current': '' };
        return {
            classList: { value: initial, toggle(name, value) {
                assert.equal(name, 'custom-active');
                this.value = value;
            } },
            attrs,
            getAttribute(name) { return attrs[name] ?? null; },
            hasAttribute(name) { return Object.hasOwn(attrs, name); },
            setAttribute(name, value) { attrs[name] = value; },
            removeAttribute(name) { delete attrs[name]; }
        };
    }
    const links = [link('dashboard', true), link('dashboard', true),
        link('my-drive', false), link('my-drive', false)];
    h.bindings.class = links;
    const heading = { textContent: 'old', getAttribute: () => 'heading' };
    const absent = { textContent: 'keep', getAttribute: () => 'missing' };
    h.bindings.text = [heading, absent];
    setPageMeta(h, ['{"page":"my-drive","heading":"<img src=x>"}']);

    await h.window.SimpleBiz.router.load('/partial');
    assert.deepEqual(links.map(item => item.classList.value), [true, true, false, false]);
    assert.equal(heading.textContent, 'old');
    h.events.length = 0;
    await h.window.SimpleBiz.router.navigate('/my-drive');
    assert.deepEqual(links.map(item => item.classList.value), [false, false, true, true]);
    assert.deepEqual(links.map(item => item.attrs['aria-current']), [undefined, undefined, 'page', 'page']);
    assert.equal(heading.textContent, '<img src=x>');
    assert.equal(absent.textContent, 'keep');
    assert.ok(h.events.findIndex(event => event.type === 'spa:after-bind')
        < h.events.findIndex(event => event.type === 'spa:after-render'));
    assert.equal(h.events.find(event => event.type === 'spa:after-bind').detail.operation, 'navigation');
});

test('binding supports scalar values and reports invalid values without breaking navigation', async () => {
    const h = harness(async () => response(200));
    const number = { textContent: '', getAttribute: () => 'count' };
    const empty = { textContent: 'old', getAttribute: () => 'empty' };
    const invalid = { textContent: 'keep', getAttribute: () => 'nested' };
    h.bindings.text = [number, empty, invalid];
    setPageMeta(h, ['{"count":25,"empty":null,"nested":{}}']);
    await h.window.SimpleBiz.router.navigate('/new');
    assert.equal(number.textContent, '25');
    assert.equal(empty.textContent, '');
    assert.equal(invalid.textContent, 'keep');
    assert.equal(h.target.innerHTML, 'new content');
});

function bindElement(attrs) {
    const classes = new Set();
    return {
        attrs, textContent: 'old', classes,
        classList: { toggle(name, active) { active ? classes.add(name) : classes.delete(name); } },
        getAttribute(name) { return attrs[name] ?? null; },
        hasAttribute(name) { return Object.hasOwn(attrs, name); },
        setAttribute(name, value) { attrs[name] = value; },
        removeAttribute(name) { delete attrs[name]; },
        matches(selector) {
            return selector === '[data-spa-text]' ? this.hasAttribute('data-spa-text')
                : this.hasAttribute('data-spa-key') && this.hasAttribute('data-spa-equals');
        },
        querySelectorAll() { return []; }
    };
}

test('partial opt-in binds only its scope after a link request without changing history', async () => {
    const h = harness(async () => response(200));
    const status = bindElement({ 'data-spa-key': 'hasFiles', 'data-spa-equals': 'true',
        'data-spa-class': 'has-files', 'data-spa-aria-current': '' });
    const heading = bindElement({ 'data-spa-text': 'heading' });
    const outside = bindElement({ 'data-spa-text': 'heading' });
    status.querySelectorAll = selector => selector === '[data-spa-text]' ? [heading] : [];
    h.bindings.text = [outside];
    const query = h.document.querySelector;
    h.document.querySelector = selector => selector === '#file-status' ? status : query(selector);
    setPageMeta(h, ['{"hasFiles":true,"heading":"Updated"}']);
    const anchor = {
        getAttribute(name) { return name === 'href' ? '/fragment' : name === 'data-spa-bind' ? '#file-status' : null; },
        hasAttribute(name) { return name === 'data-spa-load'; }
    };
    h.listeners.click({ target: { closest: () => anchor }, preventDefault() {}, stopPropagation() {} });
    await tick();
    assert.equal(h.target.innerHTML, 'new content');
    assert.equal(h.location.href, 'https://example.test/current');
    assert.equal(status.classes.has('has-files'), true);
    assert.equal(status.attrs['aria-current'], 'page');
    assert.equal(heading.textContent, 'Updated');
    assert.equal(outside.textContent, 'old');
    const bind = h.events.find(event => event.type === 'spa:after-bind');
    assert.equal(bind.detail.partialMeta.hasFiles, true);
    assert.equal(bind.detail.pageMeta, null);
    assert.equal(h.events.find(event => event.type === 'spa:after-render').detail.partialMeta.heading, 'Updated');

    setPageMeta(h, ['{"hasFiles":false}']);
    h.listeners.click({ target: { closest: () => anchor }, preventDefault() {}, stopPropagation() {} });
    await tick();
    assert.equal(status.classes.has('has-files'), false);
    assert.equal(status.attrs['aria-current'], undefined);
    assert.equal(heading.textContent, 'Updated');
});

test('partial binding validates metadata and selectors and reports missing scope', async () => {
    const h = harness(async () => response(200));
    const query = h.document.querySelector;
    h.document.querySelector = selector => {
        if (selector === '[' || selector === '') throw new SyntaxError('invalid selector');
        if (selector === '#missing') return null;
        return query(selector);
    };
    for (const [selector, metadata] of [['[', ['{}']], ['#missing', ['{']], ['#missing', ['{}', '{}']]]) {
        h.target.innerHTML = 'original';
        h.events.length = 0;
        setPageMeta(h, metadata);
        await assert.rejects(h.root.performRequest({ url: '/fragment', operation: 'partial', bindSelector: selector }));
        assert.equal(h.target.innerHTML, 'original');
        assert.equal(h.events.filter(event => event.type === 'spa:error').length, 1);
    }
    h.events.length = 0;
    setPageMeta(h, ['{}']);
    await assert.rejects(h.root.performRequest({ url: '/fragment', operation: 'partial', bindSelector: '#missing' }));
    assert.equal(h.target.innerHTML, 'new content');
    assert.equal(h.events.filter(event => event.type === 'spa:error').length, 1);
    h.events.length = 0;
    setPageMeta(h, []);
    await h.root.performRequest({ url: '/fragment', operation: 'partial', bindSelector: '#missing' });
    assert.equal(h.events.some(event => event.type === 'spa:after-bind'), false);
});

test('partial binding locates a scope created by the swap and does not bind after HTTP failure', async () => {
    let status = 200;
    const h = harness(async () => response(status));
    const scope = bindElement({ 'data-spa-text': 'heading' });
    const query = h.document.querySelector;
    h.document.querySelector = selector => selector === '#new-scope'
        ? (h.target.innerHTML === 'new content' ? scope : null) : query(selector);
    setPageMeta(h, ['{"heading":"loaded"}']);
    await h.root.performRequest({ url: '/fragment', operation: 'partial', bindSelector: '#new-scope' });
    assert.equal(scope.textContent, 'loaded');

    status = 500;
    setPageMeta(h, ['{"heading":"should not bind"}']);
    await assert.rejects(h.root.performRequest({ url: '/fragment', operation: 'partial', bindSelector: '#new-scope' }));
    assert.equal(scope.textContent, 'loaded');
});

test('overlapping partial requests cannot overwrite newer binding for the same scope', async () => {
    const pending = [];
    const h = harness(() => new Promise(resolve => pending.push(resolve)));
    const scope = bindElement({ 'data-spa-text': 'heading' });
    const query = h.document.querySelector;
    h.document.querySelector = selector => selector === '#status' ? scope : query(selector);
    const first = h.root.performRequest({ url: '/first', targetSelector: '#one', operation: 'partial', bindSelector: '#status' });
    const second = h.root.performRequest({ url: '/second', targetSelector: '#two', operation: 'partial', bindSelector: '#status' });
    setPageMeta(h, ['{"heading":"new"}']);
    pending[1](response(200));
    await second;
    setPageMeta(h, ['{"heading":"old"}']);
    pending[0](response(200));
    await first;
    assert.equal(scope.textContent, 'new');
    assert.equal(h.events.filter(event => event.type === 'spa:after-bind').length, 1);
});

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

test('marked authentication failure opens login as a full page for navigation and history', async () => {
    const h = harness(async () => response(401, {
        'X-SimpleBiz-Auth-Required': '1',
        'X-SimpleBiz-Auth-Redirect': '/signin'
    }));
    const anchor = { getAttribute: () => '/protected', hasAttribute: () => false };
    h.listeners.click({ target: { closest: () => anchor }, preventDefault() {}, stopPropagation() {} });
    await tick();
    assert.deepEqual(h.location.assigned, ['https://example.test/signin']);
    assert.equal(h.target.innerHTML, 'original');
    assert.equal(h.events.some(event => event.type === 'spa:after-render'), false);
    assert.equal(h.events.some(event => event.type === 'spa:error'), false);

    h.location.assigned.length = 0;
    h.listeners.popstate();
    await tick();
    assert.deepEqual(h.location.assigned, ['https://example.test/signin']);
    assert.equal(h.events.some(event => event.type === 'spa:error'), false);

    h.location.assigned.length = 0;
    await assert.rejects(h.window.SimpleBiz.router.load('/fragment'), error => error.cancelled === true);
    assert.deepEqual(h.location.assigned, ['https://example.test/signin']);
});

test('authentication failure never retries a form and untrusted responses do not redirect', async () => {
    let calls = 0;
    const h = harness(async () => {
        calls++;
        return response(401, {
            'X-SimpleBiz-Auth-Required': '1',
            'X-SimpleBiz-Auth-Redirect': '/login'
        });
    });
    const form = await submit(h);
    assert.equal(calls, 1);
    assert.equal(form.submits, 0);
    assert.equal(form.resets, 0);
    assert.equal(h.events.some(event => event.type === 'spa:error'), false);
    assert.deepEqual(h.location.assigned, ['https://example.test/login']);

    for (const result of [
        response(401),
        response(401, { 'X-SimpleBiz-Auth-Required': '1', 'X-SimpleBiz-Auth-Redirect': 'https://other.test/login' }),
        response(401, { 'X-SimpleBiz-Auth-Required': '1', 'X-SimpleBiz-Auth-Redirect': 'http://[' }),
        response(401, { 'X-SimpleBiz-Auth-Required': '1', 'X-SimpleBiz-Auth-Redirect': '/login' }, 'https://other.test/save'),
        response(401, { 'X-SimpleBiz-Auth-Required': '1', 'X-SimpleBiz-Auth-Redirect': '/login' }, 'https://example.test/save', true)
    ]) {
        const other = harness(async () => result);
        await assert.rejects(other.root.performRequest({ url: '/protected' }));
        assert.deepEqual(other.location.assigned, []);
        assert.equal(other.events.find(event => event.type === 'spa:error').detail.status, 401);
    }
});

test('relative login locations resolve against the requested URL and ordinary redirects still render', async () => {
    const h = harness(async () => response(401, {
        'X-SimpleBiz-Auth-Required': '1',
        'X-SimpleBiz-Auth-Redirect': 'login'
    }, 'https://example.test/admin/protected'));
    await assert.rejects(h.root.performRequest({ url: '/admin/protected' }));
    assert.deepEqual(h.location.assigned, ['https://example.test/admin/login']);

    const redirected = harness(async () => response(200, {}, 'https://example.test/destination', true));
    await redirected.root.performRequest({ url: '/source', pushHistory: true });
    assert.equal(redirected.target.innerHTML, 'new content');
    assert.equal(redirected.location.href, 'https://example.test/destination');
    assert.deepEqual(redirected.location.assigned, []);
});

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
