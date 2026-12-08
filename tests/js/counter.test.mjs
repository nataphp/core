/**
 * Character counter of a field with only a maximum length: it follows what
 * is typed or pasted and marks the limit.
 *
 * Run with: npm test (node --test, no browser: the DOM is faked).
 */
import { test } from 'node:test';
import assert from 'node:assert/strict';

globalThis.window = globalThis;

function classList() {
    const set = new Set();
    return { set, toggle: (name, on) => (on ? set.add(name) : set.delete(name)) };
}

const counterEl = {
    textContent: '0/5',
    classList: classList(),
    attrs: { 'data-nata-counter-for': 'post-title', 'data-max': '5', 'data-limit-class': 'text-error font-bold' },
    getAttribute(name) { return this.attrs[name] ?? null; }
};
globalThis.document = {
    getElementById: id => (id === 'post-title-counter' ? counterEl : null),
    addEventListener() {},
    querySelectorAll: () => []
};

const { default: counter, length } = await import('../../frontend/src/js/form/counter.js');

test('the count follows the value', () => {
    counter.update({ id: 'post-title', value: 'abc' });
    assert.equal(counterEl.textContent, '3/5');
    assert.equal(counterEl.classList.set.size, 0);
});

test('the limit is marked and unmarked', () => {
    counter.update({ id: 'post-title', value: 'abcde' });
    assert.equal(counterEl.textContent, '5/5');
    assert.ok(counterEl.classList.set.has('text-error'));
    assert.ok(counterEl.classList.set.has('font-bold'));

    counter.update({ id: 'post-title', value: 'ab' });
    assert.equal(counterEl.classList.set.size, 0);
});

test('a control without counter is ignored', () => {
    counter.update({ id: 'post-other', value: 'x' });
    counter.update({ value: 'x' });
    assert.equal(counterEl.textContent, '2/5');
});

test('characters are counted as the server counts them', () => {
    assert.equal(length('a\r\nb'), 3);
    assert.equal(length('ção'), 3);
    assert.equal(length('👍'), 1);
});
