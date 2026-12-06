/**
 * Values of data-* attributes as JavaScript values: "true", "false",
 * "null", numbers and JSON. Shared by nata.js and the standalone bundles
 * (the uploader), which must not depend on window.nata.
 */

/**
 * Parses a data-value attribute from a dataset.
 *
 * @param {string} value
 * @returns {boolean|null|number|string|object}
 */
export function parseDataValue(value) {
    if (value === "true") {
        return true;
    }
    if (value === "false") {
        return false;
    }
    if (value === "null") {
        return null;
    }
    // Only convert to number if it doesn't change the string representation
    if (value === +value + "") {
        return +value;
    }
    // Try JSON parse (handles objects, arrays)
    try {
        return JSON.parse(value);
    } catch (e) {}

    return value;
}

/**
 * Parses the dataset of an element into an object.
 *
 * @param {HTMLElement} el
 * @returns {object}
 */
export function parseDataset(el) {
    const result = {};
    for (const [key, value] of Object.entries(el.dataset)) {
        result[key] = parseDataValue(value);
    }
    return result;
}
