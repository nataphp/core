/**
 * Proof of work of the form's bot protection (Form botProtection `pow`).
 *
 * The server prints `<input type="hidden" name="_bp" value="<challenge>"
 * data-nata-pow="<bits>">`. As soon as the page loads, the browser looks for
 * the first nonce whose SHA-256 of "<challenge>:<nonce>" starts with `bits`
 * zero bits (in a Web Worker, or in small slices on the page when workers are
 * blocked) and sets the input to "<challenge>.<nonce>". It also waits the
 * form's minimum time (`data-nata-wait`, seconds). A form sent before that
 * waits for it, native or AJAX (htmx included), and goes on its own once
 * it is solved. Challenges added later (htmx swaps, AJAX) are found by a
 * MutationObserver.
 *
 * It is in nata.form.min.js and alone in nata.pow.min.js (which botTrap()
 * prints, for pages without nata.form): both share one state on `window`, so
 * a page with both binds once.
 */

const state = (typeof window !== 'undefined' && window.__nataPow)
    || {promises: new WeakMap(), bound: false};
if (typeof window !== 'undefined') {
    window.__nataPow = state;
}
const promises = state.promises;

/**
 * Find the first nonce from `start` (up to `count` tries) whose SHA-256 of
 * "<challenge>:<nonce>" starts with `bits` zero bits, or -1.
 *
 * Self-contained (no outer names): it is also the Web Worker's source.
 *
 * @param {string} challenge ASCII challenge
 * @param {number} bits Zero bits
 * @param {number} start First nonce
 * @param {number} count Nonces to try
 * @return {number}
 */
export function solvePow(challenge, bits, start, count) {
    const K = new Int32Array([
        0x428a2f98, 0x71374491, 0xb5c0fbcf, 0xe9b5dba5, 0x3956c25b, 0x59f111f1, 0x923f82a4, 0xab1c5ed5,
        0xd807aa98, 0x12835b01, 0x243185be, 0x550c7dc3, 0x72be5d74, 0x80deb1fe, 0x9bdc06a7, 0xc19bf174,
        0xe49b69c1, 0xefbe4786, 0x0fc19dc6, 0x240ca1cc, 0x2de92c6f, 0x4a7484aa, 0x5cb0a9dc, 0x76f988da,
        0x983e5152, 0xa831c66d, 0xb00327c8, 0xbf597fc7, 0xc6e00bf3, 0xd5a79147, 0x06ca6351, 0x14292967,
        0x27b70a85, 0x2e1b2138, 0x4d2c6dfc, 0x53380d13, 0x650a7354, 0x766a0abb, 0x81c2c92e, 0x92722c85,
        0xa2bfe8a1, 0xa81a664b, 0xc24b8b70, 0xc76c51a3, 0xd192e819, 0xd6990624, 0xf40e3585, 0x106aa070,
        0x19a4c116, 0x1e376c08, 0x2748774c, 0x34b0bcb5, 0x391c0cb3, 0x4ed8aa4a, 0x5b9cca4f, 0x682e6ff3,
        0x748f82ee, 0x78a5636f, 0x84c87814, 0x8cc70208, 0x90befffa, 0xa4506ceb, 0xbef9a3f7, 0xc67178f2
    ]);
    const W = new Int32Array(64);
    const prefix = challenge + ':';

    // SHA-256 of an ASCII string, as 8 signed 32-bit words
    function digest(message) {
        const length = message.length;
        const blocks = ((length + 8) >> 6) + 1;
        const words = new Int32Array(blocks * 16);
        for (let i = 0; i < length; i++) {
            words[i >> 2] |= message.charCodeAt(i) << (24 - (i & 3) * 8);
        }
        words[length >> 2] |= 0x80 << (24 - (length & 3) * 8);
        words[blocks * 16 - 1] = length * 8;

        let h0 = 0x6a09e667, h1 = 0xbb67ae85 | 0, h2 = 0x3c6ef372, h3 = 0xa54ff53a | 0;
        let h4 = 0x510e527f, h5 = 0x9b05688c | 0, h6 = 0x1f83d9ab, h7 = 0x5be0cd19;
        for (let block = 0; block < blocks; block++) {
            for (let t = 0; t < 16; t++) {
                W[t] = words[block * 16 + t];
            }
            for (let t = 16; t < 64; t++) {
                const x = W[t - 15];
                const y = W[t - 2];
                const s0 = ((x >>> 7) | (x << 25)) ^ ((x >>> 18) | (x << 14)) ^ (x >>> 3);
                const s1 = ((y >>> 17) | (y << 15)) ^ ((y >>> 19) | (y << 13)) ^ (y >>> 10);
                W[t] = (W[t - 16] + s0 + W[t - 7] + s1) | 0;
            }
            let a = h0, b = h1, c = h2, d = h3, e = h4, f = h5, g = h6, h = h7;
            for (let t = 0; t < 64; t++) {
                const S1 = ((e >>> 6) | (e << 26)) ^ ((e >>> 11) | (e << 21)) ^ ((e >>> 25) | (e << 7));
                const t1 = (h + S1 + ((e & f) ^ (~e & g)) + K[t] + W[t]) | 0;
                const S0 = ((a >>> 2) | (a << 30)) ^ ((a >>> 13) | (a << 19)) ^ ((a >>> 22) | (a << 10));
                const t2 = (S0 + ((a & b) ^ (a & c) ^ (b & c))) | 0;
                h = g; g = f; f = e; e = (d + t1) | 0;
                d = c; c = b; b = a; a = (t1 + t2) | 0;
            }
            h0 = (h0 + a) | 0; h1 = (h1 + b) | 0; h2 = (h2 + c) | 0; h3 = (h3 + d) | 0;
            h4 = (h4 + e) | 0; h5 = (h5 + f) | 0; h6 = (h6 + g) | 0; h7 = (h7 + h) | 0;
        }
        return [h0, h1, h2, h3, h4, h5, h6, h7];
    }

    for (let nonce = start; nonce < start + count; nonce++) {
        const words = digest(prefix + nonce);
        let zeros = 0;
        for (let i = 0; i < 8; i++) {
            const z = Math.clz32(words[i]);
            zeros += z;
            if (z < 32) {
                break;
            }
        }
        if (zeros >= bits) {
            return nonce;
        }
    }
    return -1;
}

/**
 * Solve in a Web Worker (off the page's thread).
 *
 * @param {string} challenge
 * @param {number} bits
 * @return {Promise<number>}
 */
function _inWorker(challenge, bits) {
    return new Promise((resolve, reject) => {
        const source = 'const solve = ' + solvePow.toString() + ';\n'
            + 'onmessage = function (event) { postMessage(solve(event.data.challenge, event.data.bits, 0, 0x7fffffff)); };';
        const url = URL.createObjectURL(new Blob([source], {type: 'text/javascript'}));
        const worker = new Worker(url);
        worker.onmessage = event => {
            worker.terminate();
            URL.revokeObjectURL(url);
            resolve(event.data);
        };
        worker.onerror = event => {
            worker.terminate();
            URL.revokeObjectURL(url);
            if (event && event.preventDefault) {
                event.preventDefault();
            }
            reject(new Error('worker'));
        };
        worker.postMessage({challenge, bits});
    });
}

/**
 * Solve on the page, in slices, so it stays responsive (workers blocked by
 * a Content-Security-Policy, for example).
 *
 * @param {string} challenge
 * @param {number} bits
 * @return {Promise<number>}
 */
function _onPage(challenge, bits) {
    return new Promise(resolve => {
        let start = 0;
        const slice = () => {
            const nonce = solvePow(challenge, bits, start, 2000);
            if (nonce >= 0) {
                resolve(nonce);
            } else {
                start += 2000;
                setTimeout(slice, 0);
            }
        };
        slice();
    });
}

/**
 * Solve one input's challenge, once.
 *
 * @param {HTMLInputElement} input
 * @return {Promise<void>}
 */
function _solve(input) {
    if (!promises.has(input)) {
        const challenge = input.value;
        const bits = parseInt(input.dataset.nataPow, 10) || 0;
        // The form's minSeconds, counted from now (after the server's own
        // count began): a person who sends sooner waits, never caught as too fast
        const until = Date.now() + (parseFloat(input.dataset.nataWait) || 0) * 1000 + 250;
        let solving;
        try {
            solving = typeof Worker === 'function' && typeof Blob === 'function' && typeof URL.createObjectURL === 'function'
                ? _inWorker(challenge, bits).catch(() => _onPage(challenge, bits))
                : _onPage(challenge, bits);
        } catch (e) {
            solving = _onPage(challenge, bits);
        }
        promises.set(input, solving.then(nonce => {
            input.value = challenge + '.' + nonce;
            return new Promise(resolve => setTimeout(resolve, Math.max(0, until - Date.now())));
        }).then(() => {
            input.dataset.nataPowSolved = '1';
        }));
    }
    return promises.get(input);
}

/**
 * The proof-of-work inputs of a form.
 *
 * @param {HTMLFormElement} form
 * @return {HTMLInputElement[]}
 */
function _inputs(form) {
    return Array.from(form.querySelectorAll('input[data-nata-pow]'));
}

const pow = {
    solvePow,

    /**
     * Start solving every challenge on the page, and hold the forms sent
     * before theirs is solved.
     */
    init() {
        document.querySelectorAll('form input[data-nata-pow]').forEach(input => _solve(input));
        if (state.bound) {
            return;
        }
        state.bound = true;
        // Challenges that arrive later: htmx swaps, AJAX responses
        if (typeof MutationObserver === 'function') {
            new MutationObserver(mutations => {
                mutations.forEach(mutation => mutation.addedNodes.forEach(node => {
                    if (node.nodeType !== 1) {
                        return;
                    }
                    if (node.matches('input[data-nata-pow]')) {
                        _solve(node);
                    }
                    node.querySelectorAll('input[data-nata-pow]').forEach(input => _solve(input));
                }));
            }).observe(document.documentElement, {childList: true, subtree: true});
        }
        // Capture, before the form's own listeners (AJAX submission included)
        document.addEventListener('submit', event => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || pow.isReady(form)) {
                return;
            }
            event.preventDefault();
            event.stopImmediatePropagation();
            const submitter = event.submitter && event.submitter.form === form ? event.submitter : null;
            form.classList.add('nata-pow-waiting');
            pow.ready(form).then(() => {
                form.classList.remove('nata-pow-waiting');
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit(submitter || undefined);
                } else {
                    form.submit();
                }
            });
        }, true);
    },

    /**
     * Whether every challenge of the form is solved (true when it has none).
     *
     * @param {HTMLFormElement} form
     * @return {boolean}
     */
    isReady(form) {
        return _inputs(form).every(input => input.dataset.nataPowSolved === '1');
    },

    /**
     * Resolves when every challenge of the form is solved.
     *
     * @param {HTMLFormElement} form
     * @return {Promise<void>}
     */
    ready(form) {
        return Promise.all(_inputs(form).map(input => _solve(input))).then(() => undefined);
    }
};

export default pow;
