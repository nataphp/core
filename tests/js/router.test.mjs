/**
 * router.url(): without <html data-base-url> it failed with "can't access
 * property 'replace'" (base() returned undefined), which broke the editor's
 * image upload. The app is now taken to be at the root.
 *
 * Run with: npm test (node --test, no browser: a minimal document stands in).
 */
import { test, beforeEach } from 'node:test';
import assert from 'node:assert/strict';
import { router } from '../../frontend/src/js/router.js';

/** console.warn calls. */
let warnings;

/**
 * A page with this data-base-url (undefined: without the attribute).
 *
 * @param {string|undefined} baseUrl
 */
function page(baseUrl) {
    const dataset = {};
    if (baseUrl !== undefined) {
        dataset.baseUrl = baseUrl;
    }
    globalThis.document = { documentElement: { dataset } };
    globalThis.location = { protocol: 'https:', hostname: 'app.test', href: 'https://app.test/news/new' };
}

beforeEach(() => {
    warnings = [];
    console.warn = (...args) => warnings.push(args.join(' '));
});

test('without data-base-url the app is at the root, with a warning', () => {
    page(undefined);

    assert.equal(router.url('/upload/presigned-form-upload-url'), '/upload/presigned-form-upload-url');
    assert.equal(router.base(true), 'https://app.test');
    assert.equal(warnings.length > 0, true);
});

test('an empty data-base-url (app at the root) is not warned about', () => {
    page('');

    assert.equal(router.url('/upload/presigned-form-upload-url'), '/upload/presigned-form-upload-url');
    assert.deepEqual(warnings, []);
});

test('a base path is kept', () => {
    page('/sub');

    assert.equal(router.url('/upload/presigned-form-upload-url'), '/sub/upload/presigned-form-upload-url');
});
