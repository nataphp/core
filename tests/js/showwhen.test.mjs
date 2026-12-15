/**
 * showWhen/hideWhen follow the value a controller has chosen. A list of
 * radios (also the segmented widget), a list of checkboxes and a yesno have
 * the condition's id on their [role=group] element, whose .value is
 * undefined: the dependent field stayed hidden whatever was picked. One
 * checkbox (a toggle) read its value whether checked or not.
 *
 * Run with: npm test (node --test, no browser: the DOM is faked).
 */
import { test } from 'node:test';
import assert from 'node:assert/strict';

globalThis.window = globalThis;

const classList = () => {
    const set = new Set();
    return {
        add: c => set.add(c),
        remove: c => set.delete(c),
        contains: c => set.has(c),
        toggle: (c, force) => (force ? set.add(c) : set.delete(c))
    };
};

function element(tagName, props = {}) {
    const el = {
        tagName,
        classList: classList(),
        dataset: {},
        listeners: {},
        children: [],
        previousElementSibling: null,
        addEventListener: (type, fn) => { (el.listeners[type] = el.listeners[type] || []).push(fn); },
        closest: () => el._formGroup || null,
        querySelectorAll: selector => {
            const checked = selector.includes(':checked');
            return el.children.filter(c => c.tagName === 'INPUT' && (c.type === 'radio' || c.type === 'checkbox') && (!checked || c.checked));
        },
        ...props
    };
    return el;
}

/**
 * A fake document holding the given elements; change() sets an input and
 * fires change on the controller (as the bubbling event does).
 */
function page(elements) {
    globalThis.document = {
        getElementById: id => elements.find(el => el.id === id) || null,
        querySelectorAll: selector => {
            const m = selector.match(/^\[data-([a-z-]+)\]:not\(\.(\w+)\)$/);
            if (m) {
                const key = m[1].replace(/-([a-z])/g, (_, c) => c.toUpperCase());
                return elements.filter(el => el.dataset[key] !== undefined && !el.classList.contains(m[2]));
            }
            const c = selector.match(/^\.(\w+):not\(\.(\w+)\)$/);
            return elements.filter(el => el.classList.contains(c[1]) && !el.classList.contains(c[2]));
        }
    };
}

function dependent(id, attr, conditions) {
    const formGroup = element('DIV');
    const el = element('INPUT', { id, type: 'text', _formGroup: formGroup });
    el.dataset[attr] = JSON.stringify(conditions);
    return { el, formGroup };
}

function radios(id, values, checked) {
    const group = element('DIV', { id });
    group.children = values.map(value => element('INPUT', { type: 'radio', name: 'test[' + id + ']', value, checked: value === checked }));
    return group;
}

function pick(group, value) {
    group.children.forEach(input => {
        if (input.type === 'radio') {
            input.checked = input.value === value;
        } else if (input.value === value) {
            input.checked = !input.checked;
        }
    });
    (group.listeners.change || []).forEach(fn => fn());
}

const { showWhen, hideWhen, controllerValues, conditionValue } = await import('../../frontend/src/js/form/showwhen.js');

test('showWhen follows a list of radios (and the segmented widget)', () => {
    const fulfilment = radios('test-fulfilment', ['pickup', 'delivery'], 'pickup');
    const address = dependent('test-address', 'showWhen', { fulfilment: { id: 'test-fulfilment', value: 'delivery' } });
    page([fulfilment, address.el]);

    showWhen.init();
    assert.equal(address.formGroup.classList.contains('hidden'), true, 'pickup: hidden');

    pick(fulfilment, 'delivery');
    assert.equal(address.formGroup.classList.contains('hidden'), false, 'delivery: shown');

    pick(fulfilment, 'pickup');
    assert.equal(address.formGroup.classList.contains('hidden'), true, 'pickup again: hidden');
});

test('showWhen with a radio already on the expected value shows at once', () => {
    const fulfilment = radios('test-fulfilment', ['pickup', 'delivery'], 'delivery');
    const address = dependent('test-address', 'showWhen', { fulfilment: { id: 'test-fulfilment', value: ['delivery', 'courier'] } });
    page([fulfilment, address.el]);

    showWhen.init();
    assert.equal(address.formGroup.classList.contains('hidden'), false);
});

test('hideWhen follows a yesno, with true as its "1"', () => {
    const news = radios('test-news', ['1', '0'], null);
    const reason = dependent('test-reason', 'hideWhen', { news: { id: 'test-news', value: true } });
    page([news, reason.el]);

    hideWhen.init();
    assert.equal(reason.formGroup.classList.contains('hidden'), false, 'nothing picked: visible');

    pick(news, '1');
    assert.equal(reason.formGroup.classList.contains('hidden'), true, 'yes: hidden');
});

test('a list of checkboxes matches any checked value', () => {
    const list = element('DIV', { id: 'test-extras' });
    list.children = ['a', 'b'].map(value => element('INPUT', { type: 'checkbox', name: 'test[extras][]', value, checked: false }));

    assert.deepEqual(controllerValues(list), []);
    list.children[1].checked = true;
    assert.deepEqual(controllerValues(list), ['b']);
    list.children[0].checked = true;
    assert.deepEqual(controllerValues(list), ['a', 'b']);
});

test('one checkbox (a toggle) is its value when checked, its hidden input when not', () => {
    const hidden = element('INPUT', { type: 'hidden', name: 'test[news]', value: '0' });
    const toggle = element('INPUT', { id: 'test-news', type: 'checkbox', name: 'test[news]', value: '1', checked: false, previousElementSibling: hidden });

    assert.deepEqual(controllerValues(toggle), ['0']);
    toggle.checked = true;
    assert.deepEqual(controllerValues(toggle), ['1']);

    const alone = element('INPUT', { type: 'checkbox', name: 'test[x]', value: '1', checked: false });
    assert.deepEqual(controllerValues(alone), []);
});

test('selects and text fields are their value', () => {
    const select = element('SELECT', { value: 'b' });
    assert.deepEqual(controllerValues(select), ['b']);

    const multiple = element('SELECT', { multiple: true, options: [{ value: 'a', selected: true }, { value: 'b', selected: false }, { value: 'c', selected: true }] });
    assert.deepEqual(controllerValues(multiple), ['a', 'c']);

    assert.deepEqual(controllerValues(element('INPUT', { type: 'text', value: 7 })), ['7']);
});

test('condition values are compared as posted', () => {
    assert.equal(conditionValue(true), '1');
    assert.equal(conditionValue(false), '0');
    assert.equal(conditionValue(3), '3');
    assert.equal(conditionValue('delivery'), 'delivery');
});
