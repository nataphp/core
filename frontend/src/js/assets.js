/* global __NATA_ASSETS__ */

/**
 * Adds the version of the core's CSS to the URL of a file in /nata/, so a
 * browser or a CDN fetches it again when it changes (the URL itself does not).
 *
 * The version is a hash of frontend/src/css/form/*.css, set by the build
 * (rollup.nata.config.js): it changes with any CSS change, even between releases.
 *
 * @param {string} url URL of a file in /nata/.
 * @returns {string}
 */
export function versioned(url) {
    const version = typeof __NATA_ASSETS__ !== 'undefined' ? __NATA_ASSETS__ : '';
    return version ? url + (url.indexOf('?') === -1 ? '?' : '&') + 'v=' + version : url;
}
