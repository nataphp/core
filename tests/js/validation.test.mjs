/**
 * The form's own error (`form.error` in the JSON) in its box at the top of
 * the form ([data-nata-form-error], drawn by {Form->open}).
 *
 * Run with: npm test (node --test, no browser: the DOM is faked).
 */
import { test } from 'node:test';
import assert from 'node:assert/strict';

globalThis.window = globalThis;

const { default: validation } = await import('../../frontend/src/js/form/validation.js');

function formWithBox() {
    const classes = new Set(['nata-form-error']);
    const message = { textContent: '' };
    const box = {
        classList: {
            toggle: (c, on) => (on ? classes.add(c) : classes.delete(c)),
            contains: c => classes.has(c),
        },
        querySelector: sel => (sel === '[data-nata-form-error-message]' ? message : null),
    };
    const form = {
        querySelector: sel => (sel === '[data-nata-form-error]' ? box : null),
        querySelectorAll: () => [],
    };
    return { form, box, message };
}

test('an error from the server is shown in the box', () => {
    const { form, box, message } = formWithBox();
    validation.check(form, { error: 'Could not save.', elements: {}, groups: {} });

    assert.equal(message.textContent, 'Could not save.');
    assert.ok(box.classList.contains('nata-form-error--visible'));
});

test('no error hides the box and empties it', () => {
    const { form, box, message } = formWithBox();
    validation.formError(form, 'Old error.');
    validation.check(form, { error: null, elements: {}, groups: {} });

    assert.equal(message.textContent, '');
    assert.ok(!box.classList.contains('nata-form-error--visible'));
});

test('a form without the box (an old template) is left alone', () => {
    const form = { querySelector: () => null, querySelectorAll: () => [] };
    assert.doesNotThrow(() => validation.formError(form, 'x'));
});
