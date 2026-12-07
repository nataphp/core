/**
 * The editor's configurable toolbar (data-editor-toolbar): which controls it
 * has, their labels (translated), the formats Quill keeps, and the checks of
 * the image button.
 *
 * Run with: npm test (node --test, no browser).
 */
import { test, beforeEach } from 'node:test';
import assert from 'node:assert/strict';

globalThis.window = globalThis;
const { readToolbarConfig, formatsFor, toolbarItems, isPressed, imageError, normalizeLink, humanSize } =
    await import('../../frontend/src/js/form/components/editor-toolbar.js');

/** A textarea with these data attributes. */
function textarea(dataset, name = 'body') {
    return { dataset, getAttribute: (attr) => (attr === 'name' ? name : null) };
}

const JUNTA = {
    headings: { 2: 'Título', 3: 'Subtítulo' },
    buttons: ['bold', 'italic', '|', 'link', 'bullet', 'ordered', 'blockquote', 'image'],
};

beforeEach(() => {
    delete globalThis.__;
});

test('without data-editor-toolbar the editor keeps Quill\'s toolbar', () => {
    assert.equal(readToolbarConfig(textarea({})), null);
    assert.equal(readToolbarConfig(textarea({ editorToolbar: '{not json' })), null);
});

test('the configuration is read, unknown buttons and heading levels are dropped', () => {
    const config = readToolbarConfig(textarea({
        editorToolbar: JSON.stringify({ headings: { 2: 'Título', 7: 'No', x: 'No' }, buttons: ['bold', 'video', '|', 'image'] }),
    }));

    assert.deepEqual(config.headings, { 2: 'Título' });
    assert.deepEqual(config.buttons, ['bold', '|', 'image']);
    assert.equal(config.upload, null);
});

test('the image button gets the field\'s upload token and rules', () => {
    const config = readToolbarConfig(textarea({
        editorToolbar: JSON.stringify(JUNTA),
        uploadToken: 'tok.en',
        uploadAccept: 'jpg, png,image/webp',
        uploadMaxSize: '2097152',
        uploadStore: 'local',
    }, 'Noticias[body]'));

    assert.deepEqual(config.upload, {
        token: 'tok.en', accept: ['jpg', 'png', 'image/webp'], maxSize: 2097152, store: 'local', field: 'Noticias[body]',
    });
});

test('the controls follow the configuration: style select, buttons, one separator', () => {
    const config = readToolbarConfig(textarea({ editorToolbar: JSON.stringify(JUNTA) }));
    const items = toolbarItems(config);

    assert.deepEqual(items.map((i) => i.type === 'button' ? i.name : i.type),
        ['select', 'bold', 'italic', 'separator', 'link', 'bullet', 'ordered', 'blockquote', 'image']);
    assert.deepEqual(items[0].options, [
        { value: '', label: 'Paragraph' },
        { value: '2', label: 'Título' },
        { value: '3', label: 'Subtítulo' },
    ]);
});

test('separators are never at the ends nor doubled', () => {
    const config = readToolbarConfig(textarea({ editorToolbar: JSON.stringify({ buttons: ['|', 'bold', '|', '|', 'italic', '|'] }) }));

    assert.deepEqual(toolbarItems(config).map((i) => i.type), ['button', 'separator', 'button']);
});

test('the labels go through the page\'s gettext (public/i18n)', () => {
    const pt = {
        'Text style': 'Estilo do texto', Paragraph: 'Parágrafo', Bold: 'Negrito', Italic: 'Itálico',
        'Insert link': 'Inserir ligação', 'Bulleted list': 'Lista com pontos', 'Numbered list': 'Lista numerada',
        Quote: 'Citação', 'Insert image': 'Inserir imagem',
    };
    globalThis.__ = (text) => pt[text] || text;
    const items = toolbarItems(readToolbarConfig(textarea({ editorToolbar: JSON.stringify(JUNTA) })));

    assert.equal(items[0].label, 'Estilo do texto');
    assert.equal(items[0].options[0].label, 'Parágrafo');
    assert.deepEqual(items.filter((i) => i.type === 'button').map((i) => i.label),
        ['Negrito', 'Itálico', 'Inserir ligação', 'Lista com pontos', 'Lista numerada', 'Citação', 'Inserir imagem']);
});

test('the paragraph label can come from the configuration', () => {
    const config = readToolbarConfig(textarea({ editorToolbar: JSON.stringify({ ...JUNTA, paragraph: 'Normal' }) }));

    assert.equal(toolbarItems(config)[0].options[0].label, 'Normal');
});

test('Quill keeps only the formats of the toolbar', () => {
    const config = readToolbarConfig(textarea({ editorToolbar: JSON.stringify(JUNTA) }));

    assert.deepEqual(formatsFor(config), ['header', 'bold', 'italic', 'link', 'list', 'blockquote', 'image']);
    assert.deepEqual(formatsFor(readToolbarConfig(textarea({ editorToolbar: '{"buttons":["code-block"]}' }))), ['code-block', 'code']);
});

test('aria-pressed follows the formats of the selection', () => {
    const items = toolbarItems(readToolbarConfig(textarea({ editorToolbar: JSON.stringify(JUNTA) })));
    const button = (name) => items.find((i) => i.name === name);
    const formats = { bold: true, list: 'ordered', link: 'https://example.pt' };

    assert.equal(isPressed(button('bold'), formats), true);
    assert.equal(isPressed(button('italic'), formats), false);
    assert.equal(isPressed(button('ordered'), formats), true);
    assert.equal(isPressed(button('bullet'), formats), false);
    assert.equal(isPressed(button('link'), formats), true);
    assert.equal(isPressed(button('image'), formats), false);
});

test('the image button checks the type and the size before sending', () => {
    const rules = { accept: ['jpg', 'png'], maxSize: 1024 * 1024 };

    assert.equal(imageError({ name: 'a.png', type: 'image/png', size: 10 }, rules), null);
    assert.equal(imageError({ name: 'a.PDF', type: 'application/pdf', size: 10 }, rules), 'This type of image is not allowed.');
    assert.equal(imageError({ name: 'a.gif', type: 'image/gif', size: 10 }, rules), 'This type of image is not allowed.');
    assert.equal(imageError({ name: 'a.jpg', type: 'image/jpeg', size: 2 * 1024 * 1024 }, rules), 'The image is too big (maximum: 1 MB).');
    assert.equal(imageError({ name: 'a.webp', type: 'image/webp', size: 10 }, { accept: ['image/*'], maxSize: 0 }), null);
});

test('links: http(s), mailto, tel and paths; a bare domain gets https; no javascript:', () => {
    assert.equal(normalizeLink('https://junta.pt'), 'https://junta.pt');
    assert.equal(normalizeLink('junta.pt/noticias'), 'https://junta.pt/noticias');
    assert.equal(normalizeLink('/noticias'), '/noticias');
    assert.equal(normalizeLink('mailto:geral@junta.pt'), 'mailto:geral@junta.pt');
    assert.equal(normalizeLink('javascript:alert(1)'), null);
    assert.equal(normalizeLink('  '), null);
    assert.equal(humanSize(1536), '1.5 KB');
});

test('a heading level outside the toolbar becomes the nearest one of it', async () => {
    const { allowedHeading } = await import('../../frontend/src/js/form/components/editor-toolbar.js');

    assert.equal(allowedHeading(1, [2, 3]), 2);
    assert.equal(allowedHeading(3, [2, 3]), 3);
    assert.equal(allowedHeading(6, [2, 3]), 3);
    assert.equal(allowedHeading(4, [2]), 2);
    assert.equal(allowedHeading(2, []), false);
});
