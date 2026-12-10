/**
 * Live validation: a changed field is checked with the server. The whole
 * form goes with `_validate_field`, files stay out, and only the last answer
 * of a field is shown.
 *
 * Run with: npm test (node --test, no browser: the DOM is faked).
 */
import { test, beforeEach } from 'node:test';
import assert from 'node:assert/strict';

globalThis.window = globalThis;

// FormData(form) reads the fake form's entries
class FakeFormData {
    constructor(form) {
        this._entries = form ? [...form.entries] : [];
    }
    entries() {
        return this._entries[Symbol.iterator]();
    }
    delete(key) {
        this._entries = this._entries.filter(([name]) => name !== key);
    }
    set(key, value) {
        this.delete(key);
        this._entries.push([key, value]);
    }
    get(key) {
        const entry = this._entries.find(([name]) => name === key);
        return entry ? entry[1] : null;
    }
}
globalThis.FormData = FakeFormData;
// No CSS here: no transition, so a box is hidden at once
globalThis.getComputedStyle = () => ({ transitionDuration: '0s' });

const marked = [];
globalThis.document = {
    getElementById: id => ({
        id,
        classList: { add: c => marked.push(['add', id, c]), remove: c => marked.push(['remove', id, c]), contains: () => false },
        setAttribute: (name, value) => marked.push(['attr', id, name, value]),
        removeAttribute: name => marked.push(['unattr', id, name]),
        dispatchEvent() {},
        querySelector: () => null,
        closest: () => null
    }),
    querySelectorAll: () => []
};

const { default: liveValidation } = await import('../../frontend/src/js/form/livevalidation.js');

const form = {
    entries: [['post[title]', 'Hi'], ['post[email]', 'a@b'], ['post[photo]', new File(['x'], 'x.jpg')], ['_csrfToken', 'T']],
    getAttribute: name => (name === 'action' ? '/posts/edit' : null),
    querySelector: () => null
};

const control = name => ({ getAttribute: attr => (attr === 'name' ? name : null), querySelector: () => null });

let requests;
beforeEach(() => {
    requests = [];
    marked.length = 0;
});

test('the whole form goes with the field to validate, without files', async () => {
    globalThis.fetch = (url, options) => {
        requests.push({ url, options });
        return Promise.resolve({ ok: true, json: () => ({ form: { elements: { 'post-email': { id: 'post-email', error: 'Already registered' } } } }) });
    };

    await liveValidation.validate(form, control('post[email]'));

    assert.equal(requests.length, 1);
    const { url, options } = requests[0];
    assert.equal(url, '/posts/edit');
    assert.equal(options.method, 'POST');
    assert.equal(options.headers['X-Requested-With'], 'XMLHttpRequest');
    assert.equal(options.body.get('_validate_field'), 'post[email]');
    assert.equal(options.body.get('post[title]'), 'Hi');
    assert.equal(options.body.get('_csrfToken'), 'T');
    assert.equal(options.body.get('post[photo]'), null);
    assert.ok(marked.some(([op, id, name, value]) => op === 'attr' && id === 'post-email' && name === 'aria-invalid' && value === 'true'));
});

test('a field without error is cleared', async () => {
    globalThis.fetch = () => Promise.resolve({ ok: true, json: () => ({ form: { elements: { 'post-email': { id: 'post-email', error: null } } } }) });

    await liveValidation.validate(form, control('post[email]'));

    assert.ok(marked.some(([op, id, name]) => op === 'unattr' && id === 'post-email' && name === 'aria-invalid'));
    assert.ok(!marked.some(([op]) => op === 'attr'));
});

test('only the last answer of a field is shown', async () => {
    const answers = [];
    globalThis.fetch = (url, options) => new Promise(resolve => {
        answers.push(() => resolve({ ok: true, json: () => ({ form: { elements: { 'post-email': { id: 'post-email', error: options.body.get('n') } } } }) }));
    });
    const email = control('post[email]');

    form.entries.push(['n', 'old']);
    const first = liveValidation.validate(form, email);
    form.entries[form.entries.length - 1] = ['n', 'new'];
    const second = liveValidation.validate(form, email);
    answers[1]();
    answers[0]();
    await Promise.all([first, second]);
    form.entries.pop();

    const errors = marked.filter(([op, , name]) => op === 'attr' && name === 'aria-invalid');
    assert.equal(errors.length, 1);
});

test('a server error or no JSON changes nothing', async () => {
    globalThis.fetch = () => Promise.resolve({ ok: false, json: () => ({}) });

    await liveValidation.validate(form, control('post[email]'));

    assert.equal(marked.length, 0);
});
