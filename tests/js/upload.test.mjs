/**
 * NATAPHP-15: the uploader bundle without nata.min.js. It read el.dataset
 * as strings ("false" was true, so every uploader started disabled) and its
 * texts kept their placeholders ("Maximum: %s · Limit of %d").
 *
 * Run with: npm test (node --test, no browser).
 */
import { test, beforeEach } from 'node:test';
import assert from 'node:assert/strict';

globalThis.window = globalThis;
const { readConfig, translate, translatePlural } = await import('../../frontend/src/js/upload/Upload.js');
const { parseDataset } = await import('../../frontend/src/js/dataset.js');

beforeEach(() => {
    delete globalThis.nata;
    delete globalThis.__;
    delete globalThis.__n;
});

test('data attributes are parsed without window.nata', () => {
    const config = readConfig({ dataset: { disabled: 'false', maxFiles: '3', multiple: 'true', draggable: '1', files: '[{"name":"a.jpg"}]' } });

    assert.equal(config.disabled, false);
    assert.equal(config.maxFiles, 3);
    assert.equal(config.multiple, true);
    assert.equal(config.draggable, true);
    assert.deepEqual(config.files, [{ name: 'a.jpg' }]);
});

test('parseDataset keeps strings that are not values', () => {
    assert.deepEqual(parseDataset({ dataset: { name: 'photo', zero: '0', code: '007', none: 'null' } }), { name: 'photo', zero: 0, code: '007', none: null });
});

test('texts are formatted without the gettext helpers', () => {
    assert.equal(translate('Maximum: <strong>%s</strong>', '2 MB'), 'Maximum: <strong>2 MB</strong>');
    assert.equal(translate('Limit of <strong>%d</strong>', 5), 'Limit of <strong>5</strong>');
    assert.equal(translate('100%% done'), '100%% done');
    assert.equal(translate('%s of %d, 100%%', ['a', '7']), 'a of 7, 100%');
    assert.equal(translatePlural('Pick a file', 'Pick files', 2), 'Pick files');
});

test('the gettext helpers are used when on the page', () => {
    globalThis.__ = (text, args) => 'T:' + text + ':' + args;
    assert.equal(translate('Limit of %d', 5), 'T:Limit of %d:5');
});

test('the upload token is read as it is and sent with the presign request', () => {
    const token = '019af0f0-1234-7abc-8def-0123456789ab.eyJmaWVsZCI6InBob3RvIn0.c2lnbmF0dXJl';
    const config = readConfig({ dataset: { uploadToken: token, maxFiles: '1' } });

    assert.equal(config.uploadToken, token);
    assert.equal(readConfig({ dataset: {} }).uploadToken, null);
});
