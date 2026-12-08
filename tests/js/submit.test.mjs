/**
 * AJAX submission and the button that was pressed: its formaction and
 * formmethod choose where and how the form goes, and a formtarget (or
 * data-nata-no-ajax) leaves the submission to the browser.
 *
 * Run with: npm test (node --test, no browser: the DOM is faked).
 */
import { test, beforeEach } from 'node:test';
import assert from 'node:assert/strict';

globalThis.window = globalThis;

class FakeFormData {
    constructor(form) {
        this._entries = form ? [...form.entries] : [];
    }
    append(key, value) {
        this._entries.push([key, value]);
    }
    forEach(fn) {
        this._entries.forEach(([key, value]) => fn(value, key));
    }
    [Symbol.iterator]() {
        return this._entries[Symbol.iterator]();
    }
}
globalThis.FormData = FakeFormData;
globalThis.CustomEvent = class { constructor(type, init) { this.type = type; this.detail = init && init.detail; } };

const classList = () => {
    const set = new Set();
    return { add: c => set.add(c), remove: c => set.delete(c), contains: c => set.has(c) };
};

function button(attrs = {}) {
    const el = {
        attrs: { type: 'submit', ...attrs },
        classList: classList(),
        dataset: {},
        innerHTML: 'Save',
        hasAttribute: name => name in el.attrs,
        getAttribute: name => (name in el.attrs ? el.attrs[name] : null),
        setAttribute: (name, value) => { el.attrs[name] = value; },
        removeAttribute: name => { delete el.attrs[name]; },
        addEventListener: (type, fn) => { el.listeners[type] = fn; },
        listeners: {}
    };
    // The browser resolves formaction against the page URL
    if ('formaction' in attrs) {
        el.formAction = new URL(attrs.formaction, 'https://example.test/news/edit/1').href;
    }
    return el;
}

function form(attrs, buttons, outside = []) {
    const el = {
        attrs: { action: '/news/edit/1', method: 'post', ...attrs },
        id: attrs.id || '',
        entries: [['news[title]', 'Hi'], ['_csrfToken', 'T']],
        classList: classList(),
        dataset: {},
        getAttribute: name => (name in el.attrs ? el.attrs[name] : null),
        querySelector: sel => (sel === '.nata-form-submitted' ? buttons.find(b => b.classList.contains('nata-form-submitted')) || null : null),
        querySelectorAll: sel => {
            if (sel === 'button[type="submit"]') {
                return buttons;
            }
            if (sel === '.nata-form-submitted') {
                return buttons.filter(b => b.classList.contains('nata-form-submitted'));
            }
            return [];
        },
        addEventListener: (type, fn) => { el.listeners[type] = fn; },
        dispatchEvent() {},
        listeners: {}
    };
    el.classList.add('nata');
    el.classList.add('form-ajax');
    el.outside = outside;
    return el;
}

let forms = [];
let outsideButtons = [];
globalThis.document = {
    querySelectorAll: sel => {
        if (sel === 'form.nata') {
            return forms;
        }
        if (sel.startsWith('button[type="submit"][form=')) {
            return outsideButtons;
        }
        if (sel.endsWith('.nata-form-submitted')) {
            return outsideButtons.filter(b => b.classList.contains('nata-form-submitted'));
        }
        return [];
    },
    querySelector: sel => (sel.endsWith('.nata-form-submitted')
        ? outsideButtons.find(b => b.classList.contains('nata-form-submitted')) || null
        : null)
};

const { default: submit, requestTarget, submitsNatively } = await import('../../frontend/src/js/form/submit.js');

let requests;
beforeEach(() => {
    requests = [];
    forms = [];
    outsideButtons = [];
    globalThis.fetch = (url, options) => {
        requests.push({ url, options });
        return new Promise(() => {});
    };
});

function press(f, btn) {
    let prevented = false;
    btn.listeners.click && btn.listeners.click.call(btn);
    f.listeners.submit.call(f, { submitter: btn, preventDefault: () => { prevented = true; } });
    return prevented;
}

test('without formaction or formmethod the form decides', () => {
    const f = form({}, []);
    assert.deepEqual(requestTarget(f, button()), { url: '/news/edit/1', method: 'POST' });
    assert.deepEqual(requestTarget(f, null), { url: '/news/edit/1', method: 'POST' });
});

test('the formaction and formmethod of the button win', () => {
    const f = form({}, []);
    const btn = button({ formaction: '?acao=rascunho', formmethod: 'get' });
    assert.deepEqual(requestTarget(f, btn), { url: 'https://example.test/news/edit/1?acao=rascunho', method: 'GET' });
});

test('options win over the button', () => {
    const f = form({}, []);
    const btn = button({ formaction: '/b', formmethod: 'get' });
    assert.deepEqual(requestTarget(f, btn, { url: '/c', method: 'put' }), { url: '/c', method: 'PUT' });
});

test('a formtarget other than _self, or data-nata-no-ajax, submits natively', () => {
    assert.equal(submitsNatively(button({ formtarget: '_blank' })), true);
    assert.equal(submitsNatively(button({ 'data-nata-no-ajax': '' })), true);
    assert.equal(submitsNatively(button({ formtarget: '_self' })), false);
    assert.equal(submitsNatively(button()), false);
    assert.equal(submitsNatively(null), false);
});

test('each button sends to its own formaction', () => {
    const draft = button({ formaction: '?acao=rascunho' });
    const publish = button({ formaction: '?acao=publicar' });
    const f = form({}, [draft, publish]);
    forms = [f];
    submit.init();

    assert.equal(press(f, publish), true);
    assert.equal(requests[0].url, 'https://example.test/news/edit/1?acao=publicar');
    assert.equal(requests[0].options.method, 'POST');
});

test('a button outside the form (form="id") sends to its formaction', () => {
    const trash = button({ formaction: '/news/trash/1', form: 'actions' });
    outsideButtons = [trash];
    const f = form({ id: 'actions' }, []);
    forms = [f];
    submit.init();

    assert.equal(press(f, trash), true);
    assert.equal(requests[0].url, 'https://example.test/news/trash/1');
});

test('formmethod="get" puts the fields in the query string, without a body', () => {
    const search = button({ formaction: '/news?page=2#list', formmethod: 'get' });
    const f = form({}, [search]);
    forms = [f];
    submit.init();

    press(f, search);
    assert.equal(requests[0].options.method, 'GET');
    assert.equal(requests[0].options.body, undefined);
    assert.equal(requests[0].url, 'https://example.test/news?news%5Btitle%5D=Hi&_csrfToken=T#list');
});

test('a button with formtarget is left to the browser, without a spinner', () => {
    const preview = button({ formaction: '/news/preview', formtarget: '_blank' });
    const f = form({}, [preview]);
    forms = [f];
    submit.init();

    assert.equal(press(f, preview), false);
    assert.equal(requests.length, 0);
    assert.equal(preview.dataset.originalHtml, undefined);
    assert.equal(preview.hasAttribute('disabled'), false);
});

test('pressing another button unmarks the one outside the form', () => {
    const inside = button();
    const outside = button({ form: 'actions' });
    outsideButtons = [outside];
    const f = form({ id: 'actions' }, [inside]);
    forms = [f];
    submit.init();

    outside.listeners.click.call(outside);
    inside.listeners.click.call(inside);
    assert.equal(outside.classList.contains('nata-form-submitted'), false);
    assert.equal(inside.classList.contains('nata-form-submitted'), true);
});
