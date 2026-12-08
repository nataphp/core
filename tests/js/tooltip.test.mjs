/**
 * The tooltip opens and closes by click, closes by Escape and turns to fit
 * the screen.
 *
 * Run with: npm test (node --test, no browser: the DOM is faked).
 */
import { test } from 'node:test';
import assert from 'node:assert/strict';

globalThis.window = globalThis;
globalThis.innerWidth = 400;

function classList() {
    const set = new Set();
    return {
        add: (...names) => names.forEach(n => set.add(n)),
        remove: (...names) => names.forEach(n => set.delete(n)),
        contains: name => set.has(name),
        has: name => set.has(name)
    };
}

function makeTip(rect) {
    const bubble = { getBoundingClientRect: () => rect };
    return { classList: classList(), querySelector: () => bubble };
}

let tips = [];
const listeners = {};
globalThis.document = {
    documentElement: { clientWidth: 400 },
    querySelectorAll: selector => tips.filter(tip =>
        selector.split(',').some(part => {
            const name = part.trim().replace(/^\.nata-tooltip:(hover|focus-within)$/, '');
            return name !== '' && tip.classList.contains(name.slice(1));
        })),
    addEventListener: (type, fn) => { listeners[type] = fn; }
};

const { default: tooltip } = await import('../../frontend/src/js/form/tooltip.js');

test('a click opens it and a second closes it', () => {
    const tip = makeTip({ top: 100, left: 100, right: 200 });
    tips = [tip];
    tooltip.toggle(tip);
    assert.ok(tip.classList.contains('nata-tooltip--open'));
    tooltip.toggle(tip);
    assert.ok(!tip.classList.contains('nata-tooltip--open'));
    assert.ok(tip.classList.contains('nata-tooltip--dismissed'), 'Closed even while hovered');
});

test('opening one closes the other', () => {
    const a = makeTip({ top: 100, left: 100, right: 200 });
    const b = makeTip({ top: 100, left: 100, right: 200 });
    tips = [a, b];
    tooltip.open(a);
    tooltip.open(b);
    assert.ok(!a.classList.contains('nata-tooltip--open'));
    assert.ok(b.classList.contains('nata-tooltip--open'));
});

test('it turns below and to the sides to fit the screen', () => {
    const top = makeTip({ top: -10, left: 100, right: 200 });
    tooltip.place(top);
    assert.ok(top.classList.contains('nata-tooltip--below'));

    const left = makeTip({ top: 100, left: -20, right: 80 });
    tooltip.place(left);
    assert.ok(left.classList.contains('nata-tooltip--start'));

    const right = makeTip({ top: 100, left: 350, right: 450 });
    tooltip.place(right);
    assert.ok(right.classList.contains('nata-tooltip--end'));

    const fits = makeTip({ top: 100, left: 100, right: 200 });
    fits.classList.add('nata-tooltip--below');
    tooltip.place(fits);
    assert.ok(!fits.classList.contains('nata-tooltip--below'), 'Placed again from scratch');
});

test('Escape closes the open one', () => {
    tooltip.init();
    const tip = makeTip({ top: 100, left: 100, right: 200 });
    tips = [tip];
    tooltip.open(tip);
    listeners.keydown({ key: 'Escape' });
    assert.ok(!tip.classList.contains('nata-tooltip--open'));
    assert.ok(tip.classList.contains('nata-tooltip--dismissed'));
});

test('hovering again shows a dismissed one', () => {
    const tip = makeTip({ top: 100, left: 100, right: 200 });
    tip.classList.add('nata-tooltip--dismissed');
    tip.contains = () => false;
    listeners.mouseover({ target: { closest: () => tip }, relatedTarget: null });
    assert.ok(!tip.classList.contains('nata-tooltip--dismissed'));
});
