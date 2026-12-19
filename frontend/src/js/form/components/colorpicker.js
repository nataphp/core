/**
 * Color picker component: the core's picker for the `color` element, in the
 * style of a desktop editor's: a saturation/brightness square, a hue strip,
 * the new and the current colour side by side, HSB, RGB and hexadecimal
 * fields, the screen's eyedropper (where the browser has one), the element's
 * swatches, and OK / Cancel.
 *
 * HTML (Nata\Form\Element\Color):
 *   <input type="text" data-nata-color value="#2563eb" data-swatches='["#2563eb","#16a34a"]'>
 *
 * The input keeps the value (`#rrggbb`, or empty): it can be typed in, and it
 * is what is posted. A click on it, or ArrowDown / Alt+ArrowDown, opens the
 * picker. Every move writes the input and fires `input`; closing with a new
 * value fires `change`. Enter or OK keeps the colour, Escape or Cancel puts
 * the first one back; a click outside keeps it. "None" empties the field and
 * shows only when it is not required.
 *
 * An `<input type="color" data-nata-color>` (rendered by an older core or by
 * an app) is turned into a text input first, keeping its value.
 *
 * The events are delegated from the document, so rows added by a group, an
 * htmx swap or a clone need nothing but init() to paint their swatch.
 */

const SELECTOR = 'input[data-nata-color]';

/**
 * A hexadecimal colour as `#rrggbb` in lowercase, or null.
 *
 * @param {string} value `#f00`, `F00`, `#FF0000`...
 * @returns {string|null}
 */
export function normalize(value) {
    const m = /^#?([0-9a-f]{3}|[0-9a-f]{6})$/i.exec(String(value ?? '').trim());
    if (!m) {
        return null;
    }
    let hex = m[1].toLowerCase();
    if (hex.length === 3) {
        hex = hex[0] + hex[0] + hex[1] + hex[1] + hex[2] + hex[2];
    }
    return '#' + hex;
}

/**
 * @param {string} hex Colour (any form normalize() takes)
 * @returns {{r: number, g: number, b: number}|null} 0-255 each
 */
export function hexToRgb(hex) {
    const n = normalize(hex);
    if (n === null) {
        return null;
    }
    return {
        r: parseInt(n.slice(1, 3), 16),
        g: parseInt(n.slice(3, 5), 16),
        b: parseInt(n.slice(5, 7), 16)
    };
}

/**
 * @param {{r: number, g: number, b: number}} rgb 0-255 each
 * @returns {string} `#rrggbb`
 */
export function rgbToHex({ r, g, b }) {
    return '#' + [r, g, b].map(c => _clamp(Math.round(c), 0, 255).toString(16).padStart(2, '0')).join('');
}

/**
 * @param {{r: number, g: number, b: number}} rgb 0-255 each
 * @returns {{h: number, s: number, v: number}} h 0-360, s and v 0-100
 */
export function rgbToHsv({ r, g, b }) {
    r /= 255;
    g /= 255;
    b /= 255;
    const max = Math.max(r, g, b);
    const d = max - Math.min(r, g, b);
    let h = 0;
    if (d !== 0) {
        if (max === r) {
            h = ((g - b) / d) % 6;
        } else if (max === g) {
            h = (b - r) / d + 2;
        } else {
            h = (r - g) / d + 4;
        }
        h *= 60;
        if (h < 0) {
            h += 360;
        }
    }
    return { h, s: max === 0 ? 0 : (d / max) * 100, v: max * 100 };
}

/**
 * @param {{h: number, s: number, v: number}} hsv h 0-360, s and v 0-100
 * @returns {{r: number, g: number, b: number}} 0-255 each, rounded
 */
export function hsvToRgb({ h, s, v }) {
    h = ((h % 360) + 360) % 360;
    s /= 100;
    v /= 100;
    const c = v * s;
    const x = c * (1 - Math.abs(((h / 60) % 2) - 1));
    const m = v - c;
    const [r, g, b] = h < 60 ? [c, x, 0] : h < 120 ? [x, c, 0] : h < 180 ? [0, c, x]
        : h < 240 ? [0, x, c] : h < 300 ? [x, 0, c] : [c, 0, x];
    return { r: Math.round((r + m) * 255), g: Math.round((g + m) * 255), b: Math.round((b + m) * 255) };
}

/**
 * @param {number} n
 * @param {number} min
 * @param {number} max
 * @returns {number}
 */
function _clamp(n, min, max) {
    return Math.min(max, Math.max(min, n));
}

/**
 * Translate with the page's gettext helper (public/i18n), or keep the text.
 *
 * @param {string} text English source
 * @returns {string}
 */
function _t(text) {
    return typeof window.__ === 'function' ? window.__(text) : text;
}

/**
 * Paint the swatch of an input from its value (CSS variable and an "empty"
 * marker for the stylesheet).
 *
 * @param {HTMLInputElement} input
 */
function _paint(input) {
    const hex = normalize(input.value);
    if (hex) {
        input.style.setProperty('--nata-color', hex);
        input.removeAttribute('data-nata-color-empty');
    } else {
        input.style.removeProperty('--nata-color');
        input.setAttribute('data-nata-color-empty', '');
    }
}

/**
 * Turn a native colour input into a text one, keeping the value it was
 * rendered with (a type="color" cannot be empty: it reads "" as #000000).
 *
 * @param {HTMLInputElement} input
 */
function _toText(input) {
    if (input.type !== 'color') {
        return;
    }
    const value = input.getAttribute('value') ?? '';
    input.type = 'text';
    input.value = normalize(value) ?? '';
    input.setAttribute('maxlength', '7');
    input.setAttribute('autocomplete', 'off');
    input.setAttribute('spellcheck', 'false');
}

/** The picker's state, while it is open. */
const state = {
    /** @type {HTMLInputElement|null} */
    input: null,
    /** Value of the input when the picker opened. */
    original: '',
    /** The colour, as HSB, so the hue survives a grey. */
    hsv: { h: 0, s: 0, v: 100 },
    /** Whether the input is empty ("None"). */
    empty: false
};

/** @type {HTMLElement|null} */
let root = null;
/** @type {Record<string, HTMLElement>} */
let parts = {};
let listening = false;

/**
 * Create an element with a class and attributes.
 *
 * @param {string} tag
 * @param {string} className
 * @param {Record<string, string>} [attrs]
 * @returns {HTMLElement}
 */
function _el(tag, className, attrs = {}) {
    const el = document.createElement(tag);
    if (className) {
        el.className = className;
    }
    Object.entries(attrs).forEach(([k, v]) => el.setAttribute(k, v));
    return el;
}

/**
 * Build the picker (once; it moves to the input it opens for).
 *
 * @returns {HTMLElement}
 */
function _build() {
    root = _el('div', 'nata-colorpicker', { role: 'dialog', 'aria-label': _t('Color picker'), tabindex: '-1' });
    if (typeof root.showPopover === 'function') {
        root.setAttribute('popover', 'manual');
    }

    const main = _el('div', 'nata-colorpicker__main');

    const field = _el('div', 'nata-colorpicker__field', {
        role: 'slider', tabindex: '0', 'aria-label': _t('Saturation and brightness'),
        'aria-valuemin': '0', 'aria-valuemax': '100'
    });
    const fieldThumb = _el('div', 'nata-colorpicker__field-thumb');
    field.appendChild(fieldThumb);

    const hue = _el('div', 'nata-colorpicker__hue', {
        role: 'slider', tabindex: '0', 'aria-label': _t('Hue'), 'aria-orientation': 'vertical',
        'aria-valuemin': '0', 'aria-valuemax': '360'
    });
    const hueThumb = _el('div', 'nata-colorpicker__hue-thumb');
    hue.appendChild(hueThumb);

    const side = _el('div', 'nata-colorpicker__side');
    const compare = _el('div', 'nata-colorpicker__compare');
    const next = _el('div', 'nata-colorpicker__new', { title: _t('New') });
    const current = _el('button', 'nata-colorpicker__current', { type: 'button', title: _t('Current'), 'aria-label': _t('Current') });
    compare.append(next, current);
    side.appendChild(compare);

    const fields = _el('div', 'nata-colorpicker__fields');
    const numbers = {};
    [['h', 'H', '°', 360], ['s', 'S', '%', 100], ['v', 'B', '%', 100], ['r', 'R', '', 255], ['g', 'G', '', 255], ['b', 'B', '', 255]].forEach(([key, label, unit, max]) => {
        const wrap = _el('label', 'nata-colorpicker__number');
        const name = _el('span', 'nata-colorpicker__label');
        name.textContent = label;
        const input = _el('input', '', { type: 'text', inputmode: 'numeric', maxlength: '3', 'data-key': key, 'data-max': String(max), autocomplete: 'off' });
        const suffix = _el('span', 'nata-colorpicker__unit');
        suffix.textContent = unit;
        wrap.append(name, input, suffix);
        fields.appendChild(wrap);
        numbers[key] = input;
    });
    const hexWrap = _el('label', 'nata-colorpicker__number nata-colorpicker__hex');
    const hexName = _el('span', 'nata-colorpicker__label');
    hexName.textContent = '#';
    const hex = _el('input', '', { type: 'text', maxlength: '7', autocomplete: 'off', spellcheck: 'false', 'aria-label': _t('Hexadecimal') });
    hexWrap.append(hexName, hex);
    fields.appendChild(hexWrap);
    side.appendChild(fields);

    const dropper = _el('button', 'nata-colorpicker__eyedropper', { type: 'button', title: _t('Pick a color from the screen'), 'aria-label': _t('Pick a color from the screen') });
    dropper.innerHTML = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m2 22 1-1h3l9-9"/><path d="M3 21v-3l9-9"/><path d="m15 6 3.4-3.4a2.1 2.1 0 1 1 3 3L18 9l.4.4a2.1 2.1 0 1 1-3 3l-3.8-3.8a2.1 2.1 0 1 1 3-3l.4.4Z"/></svg>';
    dropper.hidden = typeof window.EyeDropper !== 'function';
    side.appendChild(dropper);

    main.append(field, hue, side);

    const swatches = _el('div', 'nata-colorpicker__swatches');

    const actions = _el('div', 'nata-colorpicker__actions');
    const none = _el('button', 'nata-colorpicker__none', { type: 'button' });
    none.textContent = _t('None');
    const spacer = _el('span', 'nata-colorpicker__spacer');
    const cancel = _el('button', 'nata-colorpicker__cancel', { type: 'button' });
    cancel.textContent = _t('Cancel');
    const ok = _el('button', 'nata-colorpicker__ok', { type: 'button' });
    ok.textContent = _t('OK');
    actions.append(none, spacer, cancel, ok);

    root.append(main, swatches, actions);
    parts = { field, fieldThumb, hue, hueThumb, next, current, hex, dropper, swatches, none, cancel, ok, ...numbers };

    _drag(field, (x, y) => {
        state.hsv.s = x * 100;
        state.hsv.v = (1 - y) * 100;
        _update();
    });
    _drag(hue, (x, y) => {
        state.hsv.h = y * 360;
        _update();
    });

    field.addEventListener('keydown', e => {
        const step = e.shiftKey ? 10 : 1;
        const moves = { ArrowLeft: ['s', -step], ArrowRight: ['s', step], ArrowDown: ['v', -step], ArrowUp: ['v', step] };
        if (moves[e.key]) {
            e.preventDefault();
            const [key, delta] = moves[e.key];
            state.hsv[key] = _clamp(state.hsv[key] + delta, 0, 100);
            _update();
        }
    });
    hue.addEventListener('keydown', e => {
        const step = e.shiftKey ? 10 : 1;
        const delta = { ArrowUp: -step, ArrowLeft: -step, ArrowDown: step, ArrowRight: step }[e.key];
        if (delta !== undefined) {
            e.preventDefault();
            state.hsv.h = _clamp(state.hsv.h + delta, 0, 360);
            _update();
        }
    });

    fields.addEventListener('input', e => {
        const target = e.target;
        if (target === hex) {
            const rgb = hexToRgb(hex.value);
            if (rgb) {
                state.hsv = rgbToHsv(rgb);
                _update(hex);
            }
            return;
        }
        const key = target.dataset.key;
        if (!key || !/^\d+$/.test(target.value)) {
            return;
        }
        const n = _clamp(parseInt(target.value, 10), 0, parseInt(target.dataset.max, 10));
        if ('hsv'.includes(key)) {
            state.hsv[key] = n;
        } else {
            const rgb = hsvToRgb(state.hsv);
            rgb[key] = n;
            state.hsv = rgbToHsv(rgb);
        }
        _update(target);
    });
    // A field left half-typed shows the colour again
    fields.addEventListener('focusout', () => _update());
    fields.addEventListener('keydown', e => {
        const target = e.target;
        const key = target.dataset?.key;
        if (key && (e.key === 'ArrowUp' || e.key === 'ArrowDown')) {
            e.preventDefault();
            const max = parseInt(target.dataset.max, 10);
            const n = _clamp((parseInt(target.value, 10) || 0) + (e.key === 'ArrowUp' ? 1 : -1) * (e.shiftKey ? 10 : 1), 0, max);
            target.value = String(n);
            target.dispatchEvent(new Event('input', { bubbles: true }));
        }
    });

    current.addEventListener('click', () => _setHex(state.original));
    dropper.addEventListener('click', () => {
        new window.EyeDropper().open().then(result => _setHex(result.sRGBHex)).catch(() => {});
    });
    swatches.addEventListener('click', e => {
        const swatch = e.target.closest('[data-value]');
        if (swatch) {
            _setHex(swatch.dataset.value);
        }
    });
    none.addEventListener('click', () => {
        state.empty = true;
        _write('');
        close(true);
    });
    cancel.addEventListener('click', () => close(false));
    ok.addEventListener('click', () => close(true));

    root.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
            e.preventDefault();
            e.stopPropagation();
            close(false, true);
        } else if (e.key === 'Enter' && !(e.target instanceof HTMLButtonElement)) {
            e.preventDefault();
            close(true, true);
        }
    });
    root.addEventListener('focusout', e => {
        if (state.input && e.relatedTarget && !root.contains(e.relatedTarget) && e.relatedTarget !== state.input) {
            close(true);
        }
    });

    return root;
}

/**
 * Pointer drag over an area: calls back with the position, 0-1 each way.
 *
 * @param {HTMLElement} area
 * @param {function(number, number): void} move
 */
function _drag(area, move) {
    const at = e => {
        const rect = area.getBoundingClientRect();
        move(_clamp((e.clientX - rect.left) / rect.width, 0, 1), _clamp((e.clientY - rect.top) / rect.height, 0, 1));
    };
    area.addEventListener('pointerdown', e => {
        if (e.button !== 0) {
            return;
        }
        e.preventDefault();
        area.focus();
        area.setPointerCapture?.(e.pointerId);
        at(e);
        const onMove = ev => at(ev);
        const onUp = () => {
            area.removeEventListener('pointermove', onMove);
            area.removeEventListener('pointerup', onUp);
            area.removeEventListener('pointercancel', onUp);
        };
        area.addEventListener('pointermove', onMove);
        area.addEventListener('pointerup', onUp);
        area.addEventListener('pointercancel', onUp);
    });
}

/**
 * Set the colour from a hexadecimal value (a swatch, the eyedropper, the
 * current colour).
 *
 * @param {string} value
 */
function _setHex(value) {
    const rgb = hexToRgb(value);
    if (rgb) {
        state.hsv = rgbToHsv(rgb);
        _update();
    }
}

/**
 * Write a value into the input and fire `input`.
 *
 * @param {string} value `#rrggbb` or ''
 */
function _write(value) {
    const input = state.input;
    if (!input || input.value === value) {
        return;
    }
    input.value = value;
    _paint(input);
    input.dispatchEvent(new Event('input', { bubbles: true }));
}

/**
 * Show the state in the picker and write it into the input.
 *
 * @param {HTMLElement|null} [typing] The field being typed in, left as it is
 * @param {boolean} [write] Write the colour into the input
 */
function _update(typing = null, write = true) {
    const { h, s, v } = state.hsv;
    const rgb = hsvToRgb(state.hsv);
    const hex = rgbToHex(rgb);
    state.empty = false;

    root.style.setProperty('--nata-colorpicker-hue', 'hsl(' + h + ' 100% 50%)');
    root.style.setProperty('--nata-colorpicker-new', hex);
    parts.fieldThumb.style.left = s + '%';
    parts.fieldThumb.style.top = (100 - v) + '%';
    parts.hueThumb.style.top = (h / 360 * 100) + '%';
    parts.field.setAttribute('aria-valuenow', String(Math.round(s)));
    parts.field.setAttribute('aria-valuetext', _t('Saturation') + ' ' + Math.round(s) + '%, ' + _t('Brightness') + ' ' + Math.round(v) + '%');
    parts.hue.setAttribute('aria-valuenow', String(Math.round(h)));
    parts.hue.setAttribute('aria-valuetext', Math.round(h) + '°');

    const values = { h: Math.round(h), s: Math.round(s), v: Math.round(v), ...rgb };
    ['h', 's', 'v', 'r', 'g', 'b'].forEach(key => {
        if (parts[key] !== typing) {
            parts[key].value = String(values[key]);
        }
    });
    if (parts.hex !== typing) {
        parts.hex.value = hex.slice(1);
    }

    if (write) {
        _write(hex);
    }
}

/**
 * Fill the swatches of the input (`data-swatches`, a JSON list).
 *
 * @param {HTMLInputElement} input
 */
function _swatches(input) {
    let list = [];
    try {
        list = JSON.parse(input.dataset.swatches || '[]');
    } catch (e) {
        list = [];
    }
    list = (Array.isArray(list) ? list : []).map(normalize).filter(Boolean);
    parts.swatches.replaceChildren(...list.map(hex => {
        const b = _el('button', 'nata-colorpicker__swatch', { type: 'button', 'data-value': hex, title: hex, 'aria-label': hex });
        b.style.setProperty('--nata-color', hex);
        return b;
    }));
    parts.swatches.hidden = list.length === 0;
}

/**
 * Place the picker under the input, or above it when there is no room
 * below, inside the window.
 */
function _place() {
    if (!state.input || !root) {
        return;
    }
    const rect = state.input.getBoundingClientRect();
    const box = root.getBoundingClientRect();
    const gap = 6;
    const vw = document.documentElement.clientWidth;
    const vh = window.innerHeight;
    let top = rect.bottom + gap;
    if (top + box.height > vh && rect.top - gap - box.height >= 0) {
        top = rect.top - gap - box.height;
    }
    const left = _clamp(rect.left, gap, Math.max(gap, vw - box.width - gap));
    root.style.top = Math.max(gap, top) + 'px';
    root.style.left = left + 'px';
}

/**
 * Open the picker for an input.
 *
 * @param {HTMLInputElement} input
 * @param {boolean} [focus] Move the focus into the picker (keyboard)
 */
export function open(input, focus = false) {
    if (input.disabled || input.readOnly) {
        return;
    }
    if (state.input === input) {
        if (focus) {
            parts.field.focus();
        }
        return;
    }
    if (state.input) {
        close(true);
    }
    if (!root) {
        _build();
    }

    // Inside a modal <dialog> the rest of the page is inert: open there
    const host = input.closest('dialog') || document.body;
    if (root.parentNode !== host) {
        host.appendChild(root);
    }

    const value = normalize(input.value);
    state.input = input;
    state.original = value ?? '';
    state.empty = value === null;
    if (value) {
        state.hsv = rgbToHsv(hexToRgb(value));
    }

    root.style.setProperty('--nata-colorpicker-current', value ?? 'transparent');
    parts.current.toggleAttribute('data-empty', value === null);
    parts.none.hidden = input.required;
    _swatches(input);

    if (root.hasAttribute('popover')) {
        root.showPopover();
    } else {
        root.classList.add('is-open');
    }
    input.setAttribute('aria-expanded', 'true');

    // The fields show the colour; an empty input stays empty until a move
    const empty = state.empty;
    _update(null, !empty);
    state.empty = empty;
    _place();

    if (focus) {
        parts.field.focus();
    }
}

/**
 * Close the picker.
 *
 * @param {boolean} keep Keep the new colour (OK); false puts the first back
 * @param {boolean} [refocus] Give the focus back to the input
 */
export function close(keep, refocus = false) {
    const input = state.input;
    if (!input) {
        return;
    }
    if (!keep) {
        _write(state.original);
    }
    state.input = null;

    if (root.hasAttribute('popover')) {
        try {
            root.hidePopover();
        } catch (e) {
            // already hidden
        }
    } else {
        root.classList.remove('is-open');
    }
    input.setAttribute('aria-expanded', 'false');

    if (input.value !== state.original) {
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }
    if (refocus) {
        input.focus();
    }
}

/**
 * Listen on the document, once.
 */
function _listen() {
    if (listening) {
        return;
    }
    listening = true;

    document.addEventListener('click', e => {
        const input = e.target.closest?.(SELECTOR);
        if (input) {
            _toText(input);
            open(input);
        }
    });

    document.addEventListener('pointerdown', e => {
        if (state.input && root && !root.contains(e.target) && e.target !== state.input) {
            close(true);
        }
    }, true);

    document.addEventListener('keydown', e => {
        const input = e.target.closest?.(SELECTOR);
        if (!input) {
            return;
        }
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            open(input, true);
        } else if (e.key === 'Escape' && state.input === input) {
            e.preventDefault();
            close(false);
        } else if (e.key === 'Enter' && state.input === input) {
            e.preventDefault();
            close(true);
        }
    });

    // Typed in the input: the swatch and the open picker follow
    document.addEventListener('input', e => {
        const input = e.target.closest?.(SELECTOR);
        if (!input) {
            return;
        }
        _paint(input);
        if (state.input === input && e.isTrusted) {
            const rgb = hexToRgb(input.value);
            if (rgb) {
                state.hsv = rgbToHsv(rgb);
                _update(null, false);
            }
        }
    });

    // Leaving the input: `f00` becomes `#ff0000`
    document.addEventListener('change', e => {
        const input = e.target.closest?.(SELECTOR);
        if (input) {
            const hex = normalize(input.value);
            if (hex && hex !== input.value) {
                input.value = hex;
            }
            _paint(input);
        }
    }, true);

    document.addEventListener('focusout', e => {
        const input = e.target.closest?.(SELECTOR);
        if (input && state.input === input && e.relatedTarget && root && !root.contains(e.relatedTarget)) {
            close(true);
        }
    });

    document.addEventListener('reset', e => {
        setTimeout(() => e.target.querySelectorAll?.(SELECTOR).forEach(_paint));
    });

    window.addEventListener('resize', _place);
    window.addEventListener('scroll', _place, true);
}

const colorPicker = {
    normalize,
    open,
    close,

    /**
     * Paint the swatch of every colour input; listen for them once.
     * Safe to call again after new content (group rows, htmx swaps).
     */
    init() {
        const inputs = document.querySelectorAll(SELECTOR);
        if (inputs.length === 0) {
            return;
        }
        _listen();
        inputs.forEach(input => {
            _toText(input);
            input.setAttribute('aria-haspopup', 'dialog');
            if (!input.hasAttribute('aria-expanded')) {
                input.setAttribute('aria-expanded', 'false');
            }
            _paint(input);
        });
    }
};

export default colorPicker;
