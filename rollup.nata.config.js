import terser from '@rollup/plugin-terser';
import resolve from '@rollup/plugin-node-resolve';
import commonjs from '@rollup/plugin-commonjs';
import { createHash } from 'node:crypto';
import { readdirSync, readFileSync } from 'node:fs';

// Version of the CSS the bundles inject (frontend/src/js/assets.js): a hash of
// its sources, so the URLs change whenever a CSS file changes
const cssDir = 'frontend/src/css/form/';
const cssHash = createHash('sha256');
readdirSync(cssDir).filter((f) => f.endsWith('.css')).sort().forEach((f) => {
    cssHash.update(f).update(readFileSync(cssDir + f));
});
const intro = 'var __NATA_ASSETS__ = ' + JSON.stringify(cssHash.digest('hex').slice(0, 10)) + ';';

export default [
    {
        input: 'frontend/src/js/nata.js',
        output: {
            file: 'frontend/dist/nata.min.js',
            format: 'iife',
            intro,
            name: 'nata',
            sourcemap: true,
            plugins: [terser()]
        }
    },
    {
        input: 'frontend/src/js/form/form.js',
        context: 'window',
        plugins: [resolve(), commonjs()],
        output: {
            file: 'frontend/dist/nata.form.min.js',
            format: 'iife',
            intro,
            name: 'nataForm',
            sourcemap: true,
            plugins: [terser()]
        }
    },
    {
        // The form's proof of work alone (Form::botTrap() prints it)
        input: 'frontend/src/js/form/pow.global.js',
        context: 'window',
        output: {
            file: 'frontend/dist/nata.pow.min.js',
            format: 'iife',
            intro,
            name: 'nataPow',
            sourcemap: true,
            plugins: [terser()]
        }
    },
    {
        // Standalone global bundle: exposes window.Upload
        input: 'frontend/src/js/upload/upload.global.js',
        context: 'window',
        plugins: [resolve(), commonjs()],
        output: {
            file: 'frontend/dist/nata.upload.global.min.js',
            format: 'iife',
            intro,
            name: 'nataUpload',
            sourcemap: true,
            plugins: [terser()]
        }
    }
];
