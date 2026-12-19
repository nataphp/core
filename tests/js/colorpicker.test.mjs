/**
 * The colour picker's conversions: hexadecimal, RGB and HSB.
 *
 * Run with: npm test (node --test, no browser).
 */
import { test } from 'node:test';
import assert from 'node:assert/strict';

globalThis.window = globalThis;

const { normalize, hexToRgb, rgbToHex, rgbToHsv, hsvToRgb } = await import('../../frontend/src/js/form/components/colorpicker.js');

test('normalize gives #rrggbb in lowercase, or null', () => {
    assert.equal(normalize('#F00'), '#ff0000');
    assert.equal(normalize('f00'), '#ff0000');
    assert.equal(normalize(' #2563EB '), '#2563eb');
    assert.equal(normalize('2563eb'), '#2563eb');
    assert.equal(normalize(''), null);
    assert.equal(normalize('#ggg'), null);
    assert.equal(normalize('#ff00'), null);
    assert.equal(normalize('red'), null);
    assert.equal(normalize(null), null);
});

test('hex and RGB', () => {
    assert.deepEqual(hexToRgb('#2563eb'), { r: 37, g: 99, b: 235 });
    assert.equal(hexToRgb('nope'), null);
    assert.equal(rgbToHex({ r: 37, g: 99, b: 235 }), '#2563eb');
    assert.equal(rgbToHex({ r: 300, g: -4, b: 0.4 }), '#ff0000');
});

test('RGB and HSB', () => {
    assert.deepEqual(rgbToHsv({ r: 255, g: 0, b: 0 }), { h: 0, s: 100, v: 100 });
    assert.deepEqual(rgbToHsv({ r: 0, g: 0, b: 0 }), { h: 0, s: 0, v: 0 });
    assert.deepEqual(rgbToHsv({ r: 255, g: 255, b: 255 }), { h: 0, s: 0, v: 100 });
    const blue = rgbToHsv({ r: 0, g: 0, b: 255 });
    assert.equal(blue.h, 240);
    assert.deepEqual(hsvToRgb({ h: 120, s: 100, v: 100 }), { r: 0, g: 255, b: 0 });
    assert.deepEqual(hsvToRgb({ h: 360, s: 100, v: 100 }), { r: 255, g: 0, b: 0 });
    assert.deepEqual(hsvToRgb({ h: 0, s: 0, v: 50 }), { r: 128, g: 128, b: 128 });
});

test('every colour comes back the same through HSB', () => {
    for (let i = 0; i < 2000; i++) {
        const hex = '#' + Math.floor(Math.random() * 0xffffff).toString(16).padStart(6, '0');
        assert.equal(rgbToHex(hsvToRgb(rgbToHsv(hexToRgb(hex)))), hex);
    }
});
