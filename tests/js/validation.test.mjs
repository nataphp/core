/**
 * The form's own error (`form.error` in the JSON) in its box at the top of
 * the form ([data-nata-form-error], drawn by {Form->open}).
 *
 * Run with: npm test (node --test, no browser: the DOM is faked).
 */
import { test } from 'node:test';
import assert from 'node:assert/strict';

globalThis.window = globalThis;
// No CSS here: no transition, so a box is hidden at once
globalThis.getComputedStyle = () => ({ transitionDuration: '0s' });

const { default: validation } = await import('../../frontend/src/js/form/validation.js');

function formWithBox() {
    const classes = new Set(['nata-form-error']);
    const message = { textContent: '' };
    const box = {
        hidden: false,
        offsetHeight: 0,
        classList: {
            add: c => classes.add(c),
            remove: c => classes.delete(c),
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
    assert.equal(box.hidden, false);
});

test('no error hides the box and empties it', () => {
    const { form, box, message } = formWithBox();
    validation.formError(form, 'Old error.');
    validation.check(form, { error: null, elements: {}, groups: {} });

    assert.equal(message.textContent, '');
    assert.ok(!box.classList.contains('nata-form-error--visible'));
    assert.equal(box.hidden, false, 'a live region stays in the accessibility tree; the CSS takes it out of the flow');
});

test('a box that came hidden (3.7.0 markup) is shown again', () => {
    const { form, box } = formWithBox();
    box.hidden = true;
    validation.formError(form, 'Could not save.');
    assert.equal(box.hidden, false);
});

test('a form without the box (an old template) is left alone', () => {
    const form = { querySelector: () => null, querySelectorAll: () => [] };
    assert.doesNotThrow(() => validation.formError(form, 'x'));
});

// --- Wizard steps -------------------------------------------------------------

function wizard(panesInvalid) {
    const steps = panesInvalid.map(() => {
        const classes = new Set();
        return { classList: { toggle: (c, on) => (on ? classes.add(c) : classes.delete(c)), contains: c => classes.has(c) } };
    });
    const panes = panesInvalid.map(invalid => ({ querySelector: () => (invalid ? {} : null) }));
    const form = {
        querySelector: () => null,
        querySelectorAll: sel => {
            if (sel === 'ul.form-wizard-steps-list li') return steps;
            if (sel === 'fieldset:not(.form-group)') return panes;
            return [];
        },
    };
    return { form, steps };
}

test('a step whose pane has a field with an error is marked', () => {
    const { form, steps } = wizard([false, true, false]);
    validation.check(form, { elements: {}, groups: {} });

    assert.deepEqual(steps.map(s => s.classList.contains('has-error')), [false, true, false]);
});

test('a step fixed in a later answer loses its mark', () => {
    const { form, steps } = wizard([true]);
    validation.steps(form);
    form.querySelectorAll = sel => (sel === 'ul.form-wizard-steps-list li' ? steps : [{ querySelector: () => null }]);
    validation.steps(form);

    assert.equal(steps[0].classList.contains('has-error'), false);
});
