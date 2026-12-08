/**
 * The show-password button switches the input between password and text,
 * its icons and its state.
 *
 * Run with: npm test (node --test, no browser: the DOM is faked).
 */
import { test } from 'node:test';
import assert from 'node:assert/strict';

globalThis.window = globalThis;

const input = { type: 'password' };
const showIcon = { hidden: false };
const hideIcon = { hidden: true };
const button = {
    attrs: { 'aria-controls': 'user-password', 'aria-pressed': 'false', 'data-label-show': 'Show password', 'data-label-hide': 'Hide password', 'aria-label': 'Show password' },
    getAttribute(name) { return this.attrs[name] ?? null; },
    setAttribute(name, value) { this.attrs[name] = value; },
    querySelector: selector => (selector.includes('show-password-icon') ? showIcon : hideIcon)
};
globalThis.document = {
    getElementById: id => (id === 'user-password' ? input : null),
    addEventListener() {}
};

const { default: password } = await import('../../frontend/src/js/form/password.js');

test('shows the password, then hides it again', () => {
    password.toggle(button);
    assert.equal(input.type, 'text');
    assert.equal(button.attrs['aria-pressed'], 'true');
    assert.equal(button.attrs['aria-label'], 'Hide password');
    assert.equal(showIcon.hidden, true);
    assert.equal(hideIcon.hidden, false);

    password.toggle(button);
    assert.equal(input.type, 'password');
    assert.equal(button.attrs['aria-pressed'], 'false');
    assert.equal(button.attrs['aria-label'], 'Show password');
    assert.equal(showIcon.hidden, false);
    assert.equal(hideIcon.hidden, true);
});

test('a button without its input does nothing', () => {
    const lonely = { ...button, attrs: { ...button.attrs, 'aria-controls': 'nope' } };
    assert.doesNotThrow(() => password.toggle(lonely));
});
