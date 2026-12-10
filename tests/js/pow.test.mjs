/**
 * Proof of work of the form's bot protection: the browser's SHA-256 search
 * finds the same first nonce as a reference SHA-256 (Node's crypto, which
 * is the same hash PHP checks), and the worker source stands on its own.
 *
 * Run with: npm test (node --test, no browser).
 */
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { createHash } from 'node:crypto';
import { solvePow } from '../../frontend/src/js/form/pow.js';

function zeroBits(buffer) {
    let bits = 0;
    for (const byte of buffer) {
        if (byte === 0) {
            bits += 8;
            continue;
        }
        bits += Math.clz32(byte) - 24;
        break;
    }
    return bits;
}

function firstNonce(challenge, bits) {
    for (let nonce = 0; ; nonce++) {
        if (zeroBits(createHash('sha256').update(challenge + ':' + nonce).digest()) >= bits) {
            return nonce;
        }
    }
}

const challenge = 'a1b2c3d4e5f60718293a4b5c.12.' + 'f'.repeat(64);

test('finds the same first nonce as a reference SHA-256', () => {
    for (const bits of [1, 4, 8, 12]) {
        assert.equal(solvePow(challenge, bits, 0, 1e7), firstNonce(challenge, bits), bits + ' bits');
    }
});

test('messages of every length (one and two SHA-256 blocks)', () => {
    for (let length = 0; length < 130; length += 7) {
        const text = 'x'.repeat(length);
        assert.equal(solvePow(text, 6, 0, 1e6), firstNonce(text, 6), 'length ' + length);
    }
});

test('-1 when the slice has no answer, and a slice starts where asked', () => {
    const nonce = firstNonce(challenge, 10);
    assert.equal(solvePow(challenge, 10, 0, nonce), -1);
    assert.equal(solvePow(challenge, 10, nonce, 1), nonce);
});

test('the worker source stands on its own', () => {
    const solve = new Function('return ' + solvePow.toString())();
    assert.equal(solve(challenge, 8, 0, 1e6), firstNonce(challenge, 8));
});
