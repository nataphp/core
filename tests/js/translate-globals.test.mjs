/**
 * The translation globals of nata.js (__(), __n()…) take their arguments one
 * by one or as a list, as in PHP.
 *
 * Run with: npm test (node --test, no browser: a minimal document stands in).
 */
import { test } from 'node:test';
import assert from 'node:assert/strict';

const listeners = {};
// Any element: every property is another one, and calling it gives one too.
const element = () => new Proxy(function () {}, {
    get: (target, key) => (key === Symbol.toPrimitive ? () => '' : element()),
    set: () => true,
    apply: () => element(),
});
globalThis.window = globalThis;
globalThis.document = {
    documentElement: { lang: 'en', dataset: {} },
    addEventListener: (type, fn) => { listeners[type] = fn; },
    createElement: () => element(),
    head: element(),
    body: element(),
    querySelector: () => null,
    querySelectorAll: () => [],
};
globalThis.i18n = { en: { default: { LC_MESSAGES: {} } } };

await import('../../frontend/src/js/nata.js');

test('arguments one by one', () => {
    assert.equal(window.__('%s and %s', 'Rita', 'Rui'), 'Rita and Rui');
    assert.equal(window.__n('%s file', '%s files', 3, 3), '3 files');
    assert.equal(window.__n('%s file of %s', '%s files of %s', 2, 2, 'Rita'), '2 files of Rita');
    assert.equal(window.__x('menu', '%s, %s', 'a', 'b'), 'a, b');
});

test('a list, one argument or none, as before', () => {
    assert.equal(window.__('%s and %s', ['Rita', 'Rui']), 'Rita and Rui');
    assert.equal(window.__('Hello %s', 'Rita'), 'Hello Rita');
    assert.equal(window.__('100%'), '100%');
});
