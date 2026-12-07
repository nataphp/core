/**
 * Configurable toolbar of the editor element (Nata\Form\Element\Editor, 'toolbar').
 *
 * The textarea carries the configuration in data-editor-toolbar:
 *   { buttons: ['bold', 'italic', '|', 'link', 'bullet', 'ordered', 'blockquote', 'image'],
 *     headings: { 2: 'Title', 3: 'Subtitle' }, paragraph: null, label: null, classes: {} }
 *
 * The toolbar is built here (not by Quill): role="toolbar" with an accessible
 * name, one tab stop (arrow keys move between the controls), buttons with
 * translated aria-labels and aria-pressed, and a labelled select for the
 * paragraph style. Every part has a predictable class (nata-editor-*) plus the
 * classes of the configuration, and the default look (nata.editor.css) has no
 * specificity, so a form theme restyles it without !important.
 *
 * The 'image' button uploads like the upload element: the field's upload token
 * to the presign endpoint, then the file to the URL it gives. The image is put
 * in the text with data-nata-path/data-nata-store; the server moves it out of
 * uploads/tmp/ on a valid submission and sets its src.
 */

/** Buttons: Quill format, value, label (translated with window.__), icon key. */
export const BUTTONS = {
    bold: { format: 'bold', label: 'Bold', icon: 'bold' },
    italic: { format: 'italic', label: 'Italic', icon: 'italic' },
    underline: { format: 'underline', label: 'Underline', icon: 'underline' },
    strike: { format: 'strike', label: 'Strikethrough', icon: 'strike' },
    link: { format: 'link', label: 'Insert link', icon: 'link' },
    bullet: { format: 'list', value: 'bullet', label: 'Bulleted list', icon: 'list.bullet' },
    ordered: { format: 'list', value: 'ordered', label: 'Numbered list', icon: 'list.ordered' },
    blockquote: { format: 'blockquote', label: 'Quote', icon: 'blockquote' },
    'code-block': { format: 'code-block', label: 'Code block', icon: 'code-block' },
    image: { format: 'image', label: 'Insert image', icon: 'image' },
    clean: { format: null, label: 'Clear formatting', icon: 'clean' },
};

/**
 * Translate with the page's gettext helper (public/i18n), or keep the text.
 *
 * @param {string} text
 * @param {*} [args] Values for %s / %d.
 * @returns {string}
 */
export function t(text, args) {
    if (typeof window !== 'undefined' && typeof window.__ === 'function') {
        return window.__(text, args);
    }
    if (args === undefined || args === null) {
        return text;
    }
    const values = Array.isArray(args) ? args.slice() : [args];
    return String(text).replace(/%%|%[sd]/g, (m) => (m === '%%' ? '%' : String(values.length ? values.shift() : '')));
}

/**
 * The toolbar configuration of a textarea, or null for Quill's default toolbar.
 *
 * @param {{dataset: object}} textarea
 * @returns {object|null}
 */
export function readToolbarConfig(textarea) {
    const raw = textarea && textarea.dataset ? textarea.dataset.editorToolbar : null;
    if (!raw) {
        return null;
    }
    let config;
    try {
        config = JSON.parse(raw);
    } catch (_) {
        console.error('NataForm: invalid data-editor-toolbar', raw);
        return null;
    }
    if (!config || typeof config !== 'object') {
        return null;
    }
    const headings = {};
    Object.keys(config.headings || {}).forEach((level) => {
        const n = parseInt(level, 10);
        if (n >= 1 && n <= 6) {
            headings[n] = String(config.headings[level]);
        }
    });
    return {
        buttons: Array.isArray(config.buttons) ? config.buttons.filter((b) => b === '|' || BUTTONS[b]) : [],
        headings,
        paragraph: config.paragraph || null,
        label: config.label || null,
        classes: (config.classes && typeof config.classes === 'object') ? config.classes : {},
        upload: textarea.dataset.uploadToken ? {
            token: textarea.dataset.uploadToken,
            accept: String(textarea.dataset.uploadAccept || '').split(',').map((s) => s.trim().toLowerCase()).filter(Boolean),
            maxSize: parseInt(textarea.dataset.uploadMaxSize, 10) || 0,
            store: textarea.dataset.uploadStore || null,
            field: textarea.getAttribute ? textarea.getAttribute('name') : null,
        } : null,
    };
}

/**
 * The Quill formats the toolbar allows: what is pasted keeps only these.
 * (Quill has one 'list' format for both kinds of list.)
 *
 * @param {object} config From readToolbarConfig().
 * @returns {string[]}
 */
export function formatsFor(config) {
    const formats = [];
    const add = (f) => {
        if (f && !formats.includes(f)) {
            formats.push(f);
        }
    };
    if (Object.keys(config.headings).length) {
        add('header');
    }
    config.buttons.forEach((b) => {
        if (b !== '|' && BUTTONS[b]) {
            add(BUTTONS[b].format);
        }
    });
    if (formats.includes('code-block')) {
        add('code');
    }
    return formats;
}

/**
 * The controls of the toolbar, in order: a style select (when there are
 * headings), buttons and separators, with their translated labels.
 *
 * @param {object} config From readToolbarConfig().
 * @returns {Array<object>}
 */
export function toolbarItems(config) {
    const items = [];
    const levels = Object.keys(config.headings).map(Number).sort((a, b) => a - b);
    if (levels.length) {
        items.push({
            type: 'select',
            label: t('Text style'),
            options: [{ value: '', label: config.paragraph || t('Paragraph') }]
                .concat(levels.map((level) => ({ value: String(level), label: config.headings[level] }))),
        });
    }
    config.buttons.forEach((name) => {
        if (name === '|') {
            // No separator at the start, at the end or twice
            if (items.length && items[items.length - 1].type !== 'separator') {
                items.push({ type: 'separator' });
            }
            return;
        }
        const button = BUTTONS[name];
        items.push({ type: 'button', name, format: button.format, value: button.value || null, label: t(button.label), icon: button.icon });
    });
    while (items.length && items[items.length - 1].type === 'separator') {
        items.pop();
    }
    return items;
}

/**
 * The heading level a line may keep: one of the toolbar's, the nearest to the
 * one it has (a pasted h1 becomes the first heading of the toolbar), or false.
 *
 * @param {number} level
 * @param {number[]} allowed
 * @returns {number|false}
 */
export function allowedHeading(level, allowed) {
    if (!allowed.length) {
        return false;
    }
    if (allowed.includes(level)) {
        return level;
    }
    return allowed.reduce((best, l) => (Math.abs(l - level) < Math.abs(best - level) ? l : best), allowed[0]);
}

/**
 * Keep only the toolbar's heading levels: Quill has one 'header' format for
 * all, so a pasted <h1> or "# " typed at the start of a line would stay.
 *
 * @param {object} quill
 * @param {object} config From readToolbarConfig().
 * @returns {void}
 */
export function restrictHeadings(quill, config) {
    const allowed = Object.keys(config.headings).map(Number).sort((a, b) => a - b);
    const fix = () => {
        quill.getLines().forEach((line) => {
            const level = line.formats().header;
            if (level && !allowed.includes(level)) {
                quill.formatLine(quill.getIndex(line), 1, 'header', allowedHeading(level, allowed), 'api');
            }
        });
    };
    quill.on('text-change', (delta, old, source) => {
        if (source !== 'api' || !quill._nataFixingHeadings) {
            quill._nataFixingHeadings = true;
            try {
                fix();
            } finally {
                quill._nataFixingHeadings = false;
            }
        }
    });
    fix();
}

/**
 * Whether a button is on for the formats of the selection (Quill getFormat()).
 *
 * @param {object} item A button of toolbarItems().
 * @param {object} formats
 * @returns {boolean}
 */
export function isPressed(item, formats) {
    if (!item.format || item.format === 'image') {
        return false;
    }
    const current = formats[item.format];
    if (item.value) {
        return current === item.value;
    }
    return !!current;
}

/**
 * Why a file can not be sent with the 'image' button, or null.
 *
 * @param {{name: string, type: string, size: number}} file
 * @param {{accept: string[], maxSize: number}} rules
 * @returns {string|null}
 */
export function imageError(file, rules) {
    const extension = String(file.name || '').includes('.') ? String(file.name).split('.').pop().toLowerCase() : '';
    const mime = String(file.type || '').toLowerCase();
    if (!mime.startsWith('image/')) {
        return t('This type of image is not allowed.');
    }
    if (rules.accept.length && !rules.accept.some((type) => (type.includes('/')
        ? (type.endsWith('/*') ? mime.startsWith(type.slice(0, -1)) : mime === type)
        : type === extension))) {
        return t('This type of image is not allowed.');
    }
    if (rules.maxSize && file.size > rules.maxSize) {
        return t('The image is too big (maximum: %s).', humanSize(rules.maxSize));
    }
    return null;
}

/**
 * A size in bytes for people.
 *
 * @param {number} bytes
 * @returns {string}
 */
export function humanSize(bytes) {
    const units = ['B', 'KB', 'MB', 'GB'];
    let size = bytes;
    let unit = 0;
    while (size >= 1024 && unit < units.length - 1) {
        size /= 1024;
        unit++;
    }
    return (Math.round(size * 10) / 10) + ' ' + units[unit];
}

/**
 * A safe link: http(s), mailto, tel, a path or an anchor; a bare domain gets https://.
 *
 * @param {string} url
 * @returns {string|null}
 */
export function normalizeLink(url) {
    const value = String(url || '').trim();
    if (value === '') {
        return null;
    }
    if (/^(https?:|mailto:|tel:)/i.test(value) || /^[/#?]/.test(value)) {
        return value;
    }
    if (/^[a-z][a-z0-9+.-]*:/i.test(value)) {
        // javascript:, data: and other schemes
        return null;
    }
    return 'https://' + value;
}

// ---------------------------------------------------------------------------
// DOM
// ---------------------------------------------------------------------------

/**
 * An element with the Nata class and the configured extra classes.
 *
 * @param {string} tag
 * @param {string} className
 * @param {string|undefined} extra
 * @returns {HTMLElement}
 */
function _el(tag, className, extra) {
    const el = document.createElement(tag);
    el.className = className + (extra ? ' ' + extra : '');
    return el;
}

let _uid = 0;

/**
 * Register the image format that keeps the upload attributes and shows a local
 * preview (blob:) until the server sets the final src.
 *
 * @param {object} Quill
 * @returns {void}
 */
export function registerImageFormat(Quill) {
    if (Quill._nataImageRegistered) {
        return;
    }
    const BaseImage = Quill.import('formats/image');
    const KEPT = ['data-nata-path', 'data-nata-store'];

    class NataImage extends BaseImage {
        static create(value) {
            const isObject = value && typeof value === 'object';
            const node = super.create(isObject ? value.src : value);
            if (isObject) {
                if (value.alt !== undefined && value.alt !== null) {
                    node.setAttribute('alt', value.alt);
                }
                if (value.path) {
                    node.setAttribute('data-nata-path', value.path);
                }
                if (value.store) {
                    node.setAttribute('data-nata-store', value.store);
                }
            }
            return node;
        }

        static formats(domNode) {
            const formats = super.formats(domNode);
            KEPT.forEach((name) => {
                if (domNode.hasAttribute(name)) {
                    formats[name] = domNode.getAttribute(name);
                }
            });
            return formats;
        }

        static sanitize(url) {
            return /^blob:/i.test(String(url)) ? url : super.sanitize(url);
        }

        format(name, value) {
            if (KEPT.includes(name)) {
                if (value) {
                    this.domNode.setAttribute(name, value);
                } else {
                    this.domNode.removeAttribute(name);
                }
                return;
            }
            super.format(name, value);
        }
    }

    Quill.register('formats/image', NataImage, true);
    Quill._nataImageRegistered = true;
}

/**
 * Load nata.editor.css (the toolbar's default look) before the page's own
 * stylesheets, so that a theme's rules win.
 *
 * @param {string} href
 * @returns {void}
 */
export function loadToolbarStyles(href) {
    if (document.querySelector('link[data-nata-editor-css]')) {
        return;
    }
    const link = document.createElement('link');
    link.rel = 'stylesheet';
    link.href = href;
    link.setAttribute('data-nata-editor-css', '');
    const first = document.head.querySelector('link[rel="stylesheet"], style');
    document.head.insertBefore(link, first);
}

/**
 * Build the toolbar of an editor and wire it to Quill.
 *
 * @param {object} quill Quill instance.
 * @param {HTMLTextAreaElement} textarea
 * @param {object} config From readToolbarConfig().
 * @param {object} Quill The Quill class (icons).
 * @returns {HTMLElement} The toolbar (already in the page, before the editor).
 */
export function buildToolbar(quill, textarea, config, Quill) {
    const classes = config.classes;
    const icons = Quill.import('ui/icons');
    if (Object.keys(config.headings).length) {
        restrictHeadings(quill, config);
    }
    const uid = (textarea.id || 'nata-editor') + '-' + (++_uid);

    const toolbar = _el('div', 'nata-editor-toolbar', classes.toolbar);
    toolbar.setAttribute('role', 'toolbar');
    toolbar.setAttribute('aria-label', config.label || t('Text formatting'));
    toolbar.setAttribute('aria-controls', quill.root.id);

    const status = _el('div', 'nata-editor-status', classes.status);
    status.setAttribute('role', 'status');
    status.setAttribute('aria-live', 'polite');

    const controls = [];
    const buttons = [];
    let group = null;
    const groupEl = () => {
        if (!group) {
            group = _el('div', 'nata-editor-toolbar__group', classes.group);
            toolbar.appendChild(group);
        }
        return group;
    };

    toolbarItems(config).forEach((item) => {
        if (item.type === 'separator') {
            const sep = _el('span', 'nata-editor-toolbar__separator', classes.separator);
            sep.setAttribute('role', 'separator');
            sep.setAttribute('aria-orientation', 'vertical');
            toolbar.appendChild(sep);
            group = null;
            return;
        }
        if (item.type === 'select') {
            const wrap = _el('div', 'nata-editor-toolbar__style', classes.style);
            const label = _el('label', 'nata-editor-toolbar__label', classes.label);
            const select = _el('select', 'nata-editor-toolbar__select', classes.select);
            select.id = uid + '-style';
            label.htmlFor = select.id;
            label.textContent = item.label;
            item.options.forEach((o) => {
                const option = document.createElement('option');
                option.value = o.value;
                option.textContent = o.label;
                select.appendChild(option);
            });
            select.addEventListener('change', () => {
                const range = quill.getSelection(true);
                if (range) {
                    quill.format('header', select.value ? parseInt(select.value, 10) : false, 'user');
                }
            });
            wrap.appendChild(label);
            wrap.appendChild(select);
            groupEl().appendChild(wrap);
            controls.push(select);
            item.el = select;
            return;
        }

        const button = _el('button', 'nata-editor-toolbar__button nata-editor-toolbar__button--' + item.name, classes.button);
        button.type = 'button';
        button.setAttribute('aria-label', item.label);
        button.title = item.label;
        if (item.format !== 'image' && item.format !== null) {
            button.setAttribute('aria-pressed', 'false');
        }
        const icon = item.icon.includes('.') ? (icons[item.icon.split('.')[0]] || {})[item.icon.split('.')[1]] : icons[item.icon];
        button.innerHTML = '<span class="nata-editor-toolbar__icon" aria-hidden="true">' + (icon || '') + '</span>';
        // The mouse does not take the focus out of the text (the selection stays)
        button.addEventListener('mousedown', (e) => e.preventDefault());
        button.addEventListener('click', () => _run(item, quill, textarea, config, status, button));
        groupEl().appendChild(button);
        controls.push(button);
        item.el = button;
        buttons.push(item);
    });

    // One tab stop: the arrow keys move between the controls (WAI-ARIA toolbar)
    controls.forEach((control, i) => control.setAttribute('tabindex', i === 0 ? '0' : '-1'));
    toolbar.addEventListener('keydown', (e) => {
        const index = controls.indexOf(document.activeElement);
        if (index === -1) {
            return;
        }
        let next = null;
        if (e.key === 'ArrowRight') {
            next = (index + 1) % controls.length;
        } else if (e.key === 'ArrowLeft') {
            next = (index - 1 + controls.length) % controls.length;
        } else if (e.key === 'Home') {
            next = 0;
        } else if (e.key === 'End') {
            next = controls.length - 1;
        }
        if (next === null) {
            return;
        }
        e.preventDefault();
        controls[index].setAttribute('tabindex', '-1');
        controls[next].setAttribute('tabindex', '0');
        controls[next].focus();
    });
    toolbar.addEventListener('focusin', (e) => {
        if (controls.includes(e.target)) {
            controls.forEach((c) => c.setAttribute('tabindex', c === e.target ? '0' : '-1'));
        }
    });

    // aria-pressed and the style select follow the selection
    const update = () => {
        const range = quill.getSelection() || quill.selection.savedRange;
        const formats = range ? quill.getFormat(range) : {};
        buttons.forEach((item) => {
            if (item.el.hasAttribute('aria-pressed')) {
                item.el.setAttribute('aria-pressed', isPressed(item, formats) ? 'true' : 'false');
            }
        });
        const select = controls.find((c) => c.tagName === 'SELECT');
        if (select) {
            const value = formats.header ? String(formats.header) : '';
            select.value = Array.from(select.options).some((o) => o.value === value) ? value : '';
        }
    };
    quill.on('editor-change', update);

    const container = quill.container;
    container.parentNode.insertBefore(toolbar, container);
    container.parentNode.insertBefore(status, container.nextSibling);

    toolbar._nataStatus = status;
    toolbar._nataSetDisabled = (disabled) => controls.forEach((c) => { c.disabled = disabled; });
    return toolbar;
}

/**
 * Run a button.
 *
 * @returns {void}
 */
function _run(item, quill, textarea, config, status, button) {
    const range = quill.getSelection(true);
    if (!range) {
        return;
    }
    if (item.name === 'clean') {
        quill.removeFormat(range.index, range.length, 'user');
        return;
    }
    if (item.format === 'link') {
        _link(quill, range, config, button);
        return;
    }
    if (item.format === 'image') {
        _chooseImage(quill, range, config, status, button);
        return;
    }
    const formats = quill.getFormat(range);
    if (item.value) {
        quill.format(item.format, formats[item.format] === item.value ? false : item.value, 'user');
    } else {
        quill.format(item.format, !formats[item.format], 'user');
    }
}

/**
 * Insert a link, or remove the one at the selection.
 *
 * @returns {void}
 */
function _link(quill, range, config, button) {
    const formats = quill.getFormat(range);
    if (formats.link) {
        if (range.length === 0) {
            // The whole link under the caret
            const [leaf, offset] = quill.getLeaf(range.index);
            const start = range.index - offset;
            quill.formatText(start, leaf.length(), 'link', false, 'user');
        } else {
            quill.format('link', false, 'user');
        }
        return;
    }
    ask({
        title: t('Insert link'),
        label: t('Link address'),
        type: 'url',
        confirm: t('Insert'),
        classes: config.classes,
        returnFocus: button,
    }).then((value) => {
        if (value === null) {
            quill.setSelection(range, 'silent');
            return;
        }
        const url = normalizeLink(value);
        if (!url) {
            return;
        }
        if (range.length === 0) {
            quill.insertText(range.index, value.trim(), 'link', url, 'user');
            quill.setSelection(range.index + value.trim().length, 0, 'user');
        } else {
            quill.formatText(range.index, range.length, 'link', url, 'user');
            quill.setSelection(range.index + range.length, 0, 'user');
        }
    });
}

/**
 * Ask for a text in a modal dialog (<dialog>).
 *
 * @param {{title: string, label: string, hint?: string, value?: string, type?: string, confirm: string, classes: object, returnFocus?: HTMLElement}} options
 * @returns {Promise<string|null>} The text, or null when cancelled.
 */
export function ask(options) {
    return new Promise((resolve) => {
        const classes = options.classes || {};
        const id = 'nata-editor-dialog-' + (++_uid);
        const dialog = _el('dialog', 'nata-editor-dialog', classes.dialog);
        dialog.setAttribute('aria-labelledby', id + '-title');

        const form = document.createElement('form');
        form.method = 'dialog';
        form.className = 'nata-editor-dialog__form';

        const title = _el('h2', 'nata-editor-dialog__title', classes.dialogTitle);
        title.id = id + '-title';
        title.textContent = options.title;

        const label = _el('label', 'nata-editor-dialog__label', classes.dialogLabel);
        label.htmlFor = id + '-input';
        label.textContent = options.label;

        const input = _el('input', 'nata-editor-dialog__input', classes.dialogInput);
        input.id = id + '-input';
        // An address without https:// (junta.pt) is accepted: type="url" would refuse it
        input.type = 'text';
        input.value = options.value || '';
        if (options.type === 'url') {
            input.inputMode = 'url';
            input.autocomplete = 'url';
            input.spellcheck = false;
            input.required = true;
        }

        form.appendChild(title);
        form.appendChild(label);
        form.appendChild(input);
        if (options.hint) {
            const hint = _el('p', 'nata-editor-dialog__hint', classes.dialogHint);
            hint.id = id + '-hint';
            hint.textContent = options.hint;
            input.setAttribute('aria-describedby', hint.id);
            form.appendChild(hint);
        }

        const actions = _el('div', 'nata-editor-dialog__actions', classes.dialogActions);
        const cancel = _el('button', 'nata-editor-dialog__button nata-editor-dialog__button--cancel', classes.dialogButton);
        cancel.type = 'button';
        cancel.textContent = t('Cancel');
        const confirm = _el('button', 'nata-editor-dialog__button nata-editor-dialog__button--confirm', classes.dialogConfirm || classes.dialogButton);
        confirm.type = 'submit';
        confirm.value = 'confirm';
        confirm.textContent = options.confirm;
        actions.appendChild(cancel);
        actions.appendChild(confirm);
        form.appendChild(actions);
        dialog.appendChild(form);

        let result = null;
        // Not submit the page's form: the dialog is in <body>
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            if (!form.reportValidity || form.reportValidity()) {
                result = input.value;
                dialog.close();
            }
        });
        cancel.addEventListener('click', () => dialog.close());
        dialog.addEventListener('close', () => {
            dialog.remove();
            if (options.returnFocus && options.returnFocus.isConnected) {
                options.returnFocus.focus();
            }
            resolve(result);
        });

        document.body.appendChild(dialog);
        dialog.showModal();
        input.focus();
    });
}

/**
 * Pick an image file and insert it.
 *
 * @returns {void}
 */
function _chooseImage(quill, range, config, status, button) {
    const upload = config.upload;
    if (!upload) {
        _say(status, t('Images can not be added to this text.'));
        return;
    }
    const input = document.createElement('input');
    input.type = 'file';
    input.accept = upload.accept.map((type) => (type.includes('/') ? type : '.' + type)).join(',') || 'image/*';
    input.addEventListener('change', () => {
        const file = input.files && input.files[0];
        if (file) {
            insertImage(quill, range, file, config, status, button);
        }
    });
    input.click();
}

/**
 * Upload an image, ask its alternative text and insert it at the range.
 * (Also for images dropped or pasted into the editor.)
 *
 * @returns {Promise<void>}
 */
export async function insertImage(quill, range, file, config, status, button) {
    const upload = config.upload;
    const error = imageError(file, upload);
    if (error) {
        _say(status, error);
        return;
    }

    _say(status, t('Uploading the image…'));
    let stored;
    try {
        stored = await uploadImage(file, upload);
    } catch (e) {
        _say(status, (e && e.message) || t('Could not upload the image.'));
        return;
    }
    _say(status, '');

    const alt = await ask({
        title: t('Insert image'),
        label: t('Image description (alternative text)'),
        hint: t('Describe the image for those who can not see it. Leave it empty if the image is only decorative.'),
        confirm: t('Insert'),
        classes: config.classes,
        returnFocus: button || quill.root,
    });
    if (alt === null) {
        quill.setSelection(range, 'silent');
        return;
    }

    quill.insertEmbed(range.index, 'image', {
        src: URL.createObjectURL(file),
        alt: alt.trim(),
        path: stored.path,
        store: stored.store,
    }, 'user');
    quill.setSelection(range.index + 1, 0, 'user');
    _say(status, t('Image inserted.'));
}

/**
 * Send a file like the upload element: SHA-256, presign request with the
 * field's token, then the file to the URL (PUT, or POST with the policy fields).
 *
 * @param {File} file
 * @param {{token: string, store: string|null, field: string|null}} upload
 * @returns {Promise<{path: string, store: string}>}
 * @throws {Error} With a message for people.
 */
export async function uploadImage(file, upload) {
    const digest = await crypto.subtle.digest('SHA-256', await file.arrayBuffer());
    const sha256 = Array.from(new Uint8Array(digest)).map((b) => b.toString(16).padStart(2, '0')).join('');
    const extension = String(file.name).includes('.') ? '.' + String(file.name).split('.').pop().toLowerCase() : null;

    const res = await fetch(_routerUrl('/upload/presigned-form-upload-url'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': _csrfToken() || '' },
        body: JSON.stringify({
            name: file.name,
            field: upload.field,
            type: file.type,
            mime: file.type,
            size: file.size,
            extension,
            store: upload.store,
            sha256,
            token: upload.token,
        }),
    });
    let data = null;
    try {
        data = await res.json();
    } catch (_) {
        data = null;
    }
    if (!res.ok || !data || data.error || !data.url) {
        throw new Error((data && data.error) || t('Could not upload the image.'));
    }

    const sameOrigin = new URL(data.url, window.location.href).origin === window.location.origin;
    let sent;
    if (data.fields && typeof data.fields === 'object') {
        const body = new FormData();
        Object.keys(data.fields).forEach((key) => body.append(key, data.fields[key]));
        body.append('file', file);
        sent = await fetch(data.url, { method: 'POST', body, headers: sameOrigin ? { 'X-CSRF-Token': _csrfToken() || '' } : {} });
    } else {
        const headers = { 'Content-Type': file.type || 'application/octet-stream' };
        if (sameOrigin) {
            headers['X-CSRF-Token'] = _csrfToken() || '';
        }
        sent = await fetch(data.url, { method: 'PUT', body: file, headers });
    }
    if (!sent.ok) {
        throw new Error(t('Could not upload the image.'));
    }
    return { path: data.path, store: data.store };
}

function _say(status, message) {
    if (status) {
        status.textContent = message;
    }
}

function _csrfToken() {
    return (window.nata && window.nata.cookie) ? window.nata.cookie('csrfToken') : undefined;
}

function _routerUrl(path) {
    if (window.nata && window.nata.router) {
        return window.nata.router.url(path);
    }
    const base = document.documentElement.dataset.baseUrl || '';
    return (base === '/' ? '' : base) + path;
}
