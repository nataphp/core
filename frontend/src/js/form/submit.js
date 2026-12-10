/**
 * Form submission — replaces $.nata.ajax() + $.fn.serializeArray().
 *
 * Uses fetch() for AJAX and FormData for serialization.
 * Handles the full server JSON response: validation, redirect, clear, disable.
 */
import validation from './validation.js';
import pow from './pow.js';

const submit = {
    /**
     * Bind submit events to all form.nata elements.
     */
    init() {
        document.querySelectorAll('form.nata').forEach(form => {
            if (form.dataset.submitBound) {
                return;
            }
            form.dataset.submitBound = '1';

            // Track which submit button was clicked
            form.querySelectorAll('button[type="submit"]').forEach(btn => {
                btn.addEventListener('click', function () {
                    _markSubmitted(form, this);
                });
            });
            // Buttons outside the form (form="id")
            if (form.id) {
                document.querySelectorAll('button[type="submit"][form="' + form.id + '"]').forEach(btn => {
                    btn.addEventListener('click', function () {
                        _markSubmitted(form, this);
                    });
                });
            }

            form.addEventListener('submit', function (event) {
                // event.submitter also covers Enter in a field and a <button> without type
                if (event.submitter && event.submitter !== this) {
                    _markSubmitted(this, event.submitter);
                }
                const submitter = event.submitter || _getSubmittedButton(this);

                if (this.classList.contains('form-ajax') && !submitsNatively(submitter)) {
                    event.preventDefault();
                    submit.send(this);
                } else if (!_opensElsewhere(this, submitter)) {
                    // Non-AJAX: just show loading state on submit button
                    const btn = _getSubmitButton(this);
                    btn.forEach(b => _setLoading(b));
                }
            });
        });
    },

    /**
     * Send the form via fetch() and process the JSON response.
     *
     * @param {HTMLFormElement} form
     * @param {object} [options]
     */
    send(form, options) {
        options = options || {};

        // The bot protection's proof of work: wait for it, then send
        if (!pow.isReady(form)) {
            pow.ready(form).then(() => submit.send(form, options));
            return;
        }

        const allSubmitBtns = _getSubmitButton(form);
        const submittedBtn = _getSubmittedButton(form);
        const disabledClass = 'disabled';

        // Abort if already disabled
        if (allSubmitBtns.some(b => b.classList.contains(disabledClass))) {
            return;
        }

        // Disable all buttons; show loading on the one that was clicked
        allSubmitBtns.forEach(btn => {
            if (btn !== submittedBtn) {
                btn.classList.add(disabledClass);
                btn.setAttribute('disabled', 'disabled');
            }
        });
        if (submittedBtn) {
            _setLoading(submittedBtn);
        }

        form.classList.add('processing');
        form.dispatchEvent(new CustomEvent('nata:form:before:submit', { bubbles: true, detail: { options } }));

        let { url, method } = requestTarget(form, submittedBtn, options);
        const contentType = form.dataset.contentType || 'json';

        // Build request body
        let body;
        let headers = {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        };

        const formData = new FormData(form);

        // Append submitted button value if it has a name
        if (submittedBtn && submittedBtn.getAttribute('name') && submittedBtn.getAttribute('value')) {
            formData.append(submittedBtn.getAttribute('name'), submittedBtn.getAttribute('value'));
        }

        if (method === 'GET' || method === 'HEAD') {
            // fetch() refuses a body here: the fields go in the query string,
            // replacing the URL's own, as a native GET submission does
            url = _withQuery(url, new URLSearchParams(formData).toString());
            body = undefined;
        } else if (contentType === 'json') {
            body = JSON.stringify(_formDataToJson(formData));
            headers['Content-Type'] = 'application/json';
        } else {
            body = new URLSearchParams(formData).toString();
            headers['Content-Type'] = 'application/x-www-form-urlencoded';
        }

        fetch(url, {method, headers, body})
            .then(response => {
                if (!response.ok && response.status === 0) {
                    console.warn('Nata form: empty response from server');
                    return null;
                }
                /*
                 * Controller::redirect() answers an AJAX request with 201 and
                 * puts the destination in the Nata-Location HEADER, not in the
                 * body -- which is what nata.js has always read. Reading only
                 * the body meant a form that saved and redirected left the page
                 * exactly where it was, with nothing to tell the person who
                 * pressed the button that anything had happened.
                 */
                const location = response.headers.get('nata-location');
                if (location) {
                    return {redirect: location};
                }
                return response.text().then(text => {
                    if (!text || text.length === 0) {
                        console.warn('Nata form: empty response from server');
                        return null;
                    }
                    try {
                        return JSON.parse(text);
                    } catch (e) {
                        console.warn('Nata form: non-JSON response', text);
                        return null;
                    }
                });
            })
            .then(data => {
                if (!data) {
                    return;
                }

                // Redirect takes priority — don't process validation
                if (data.redirect) {
                    window.location.href = data.redirect;
                    return;
                }

                form.classList.remove('processing');
                form.dispatchEvent(new CustomEvent('nata:form:after:submit', { bubbles: true, detail: { data } }));

                if (!data.form) {
                    console.warn('Nata form: form object missing from server response');
                    return;
                }

                // Update CSRF/timestamp hidden field
                if (data.form.isValid && data.form.timestamp) {
                    const tsField = form.querySelector('input[type="hidden"][name$="[___timestamp]"]');
                    if (tsField) {
                        tsField.value = data.form.timestamp;
                    }
                }

                // Clear confirmPageLeave state if valid
                if (data.form.isValid && window.nata && window.nata.dom && window.nata.dom.confirmPageLeave) {
                    window.nata.dom.confirmPageLeave(false);
                }

                // Run validation display
                validation.check(form, data.form);

                // Scroll to first error
                const firstError = form.querySelector('.nata-form-error--visible, .has-error, .text-error');
                if (firstError && window.nata && window.nata.dom && window.nata.dom.scrollTo) {
                    window.nata.dom.scrollTo({ target: firstError });
                } else if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }

                // Clear form if server says so
                if (data.form.clear) {
                    form.reset();
                    form.querySelectorAll('.dz-preview').forEach(el => el.remove());
                }

                // Disable form if server says so
                if (data.form.disable) {
                    allSubmitBtns.forEach(b => b.classList.add(disabledClass));
                    form.querySelectorAll('input, select, textarea').forEach(el => {
                        el.setAttribute('disabled', 'disabled');
                    });
                }
            })
            .catch(err => {
                console.error('Nata form submit error:', err);
            })
            .finally(() => {
                // Restore button states
                if (submittedBtn) {
                    _resetLoading(submittedBtn);
                    submittedBtn.classList.remove('nata-form-submitted');
                }
                allSubmitBtns.forEach(btn => {
                    if (btn !== submittedBtn) {
                        btn.classList.remove(disabledClass);
                        btn.removeAttribute('disabled');
                    }
                });
            });
    }
};

/**
 * Where and how the form is sent: the URL and method of the button that was
 * pressed (formaction, formmethod) win over the form's, and options over both.
 *
 * @param {HTMLFormElement} form
 * @param {HTMLElement|null} btn The submit button that was pressed
 * @param {object} [options] {url, method}
 * @return {{url: string, method: string}}
 */
export function requestTarget(form, btn, options) {
    options = options || {};
    let url = options.url;
    if (!url) {
        // btn.formAction comes already resolved against the page URL
        url = btn && btn.hasAttribute('formaction') ? btn.formAction : form.getAttribute('action');
    }
    const method = options.method
        || (btn && btn.getAttribute('formmethod'))
        || form.getAttribute('method')
        || 'POST';
    return { url, method: method.toUpperCase() };
}

/**
 * Whether the button sends the form the browser's way, without AJAX: when its
 * answer opens somewhere else (a formtarget other than _self) or when it asks
 * for it with data-nata-no-ajax.
 *
 * @param {HTMLElement|null} btn
 * @return {boolean}
 */
export function submitsNatively(btn) {
    if (!btn) {
        return false;
    }
    return btn.hasAttribute('data-nata-no-ajax') || _isElsewhere(btn.getAttribute('formtarget'));
}

/**
 * Whether the answer opens outside this page (another tab or frame): the
 * button must not then be left in its loading state.
 */
function _opensElsewhere(form, btn) {
    const target = btn && btn.hasAttribute('formtarget') ? btn.getAttribute('formtarget') : form.getAttribute('target');
    return _isElsewhere(target);
}

function _isElsewhere(target) {
    return !!target && target.toLowerCase() !== '_self';
}

/**
 * Replace the query string of a URL, keeping its fragment.
 */
function _withQuery(url, query) {
    url = url || '';
    const hashAt = url.indexOf('#');
    const hash = hashAt === -1 ? '' : url.slice(hashAt);
    const base = (hashAt === -1 ? url : url.slice(0, hashAt)).split('?')[0];
    return base + (query ? '?' + query : '') + hash;
}

/**
 * The submit button that was pressed, inside the form or outside it (form="id").
 *
 * @param {HTMLFormElement} form
 * @return {HTMLElement|null}
 */
function _getSubmittedButton(form) {
    return form.querySelector('.nata-form-submitted')
        || (form.id && document.querySelector('[form="' + form.id + '"].nata-form-submitted'))
        || null;
}

/**
 * Mark the button that was pressed and unmark the others.
 */
function _markSubmitted(form, btn) {
    form.querySelectorAll('.nata-form-submitted').forEach(b => b.classList.remove('nata-form-submitted'));
    if (form.id) {
        document.querySelectorAll('[form="' + form.id + '"].nata-form-submitted')
            .forEach(b => b.classList.remove('nata-form-submitted'));
    }
    btn.classList.add('nata-form-submitted');
}

/**
 * Get all submit buttons associated with a form.
 *
 * @param {HTMLFormElement} form
 * @return {HTMLElement[]}
 */
function _getSubmitButton(form) {
    const btns = Array.from(form.querySelectorAll('button[type="submit"]'));
    if (form.id) {
        document.querySelectorAll('button[type="submit"][form="' + form.id + '"]').forEach(btn => {
            if (!btns.includes(btn)) {
                btns.push(btn);
            }
        });
    }
    return btns;
}

/**
 * Set a button to loading state.
 * Stores original HTML so it can be restored later.
 *
 * @param {HTMLElement} btn
 */
function _setLoading(btn) {
    if (btn.dataset.originalHtml !== undefined) {
        return; // already loading
    }
    btn.dataset.originalHtml = btn.innerHTML;
    const loadingText = btn.dataset.loadingText
        || '<span class="loading loading-spinner loading-xs"></span> ' + (window.__ ? window.__('Please wait...') : 'Please wait...');
    btn.innerHTML = loadingText;
    btn.setAttribute('disabled', 'disabled');
}

/**
 * Restore a button from loading state.
 *
 * @param {HTMLElement} btn
 */
function _resetLoading(btn) {
    if (btn.dataset.originalHtml !== undefined) {
        btn.innerHTML = btn.dataset.originalHtml;
        delete btn.dataset.originalHtml;
    }
    btn.removeAttribute('disabled');
}

/**
 * Convert FormData to nested object using bracket notation keys.
 * Example:
 *   admin_venue[address][town][id] => { admin_venue: { address: { town: { id: ... } } } }
 *
 * @param {FormData} formData
 * @return {object}
 */
function _formDataToJson(formData) {
    const obj = {};

    formData.forEach((value, key) => {
        _appendNestedValue(obj, _parseFormKey(key), value);
    });

    return obj;
}

/**
 * Parse form field names that use bracket notation.
 * Example:
 *   "admin_venue[address][town][id]" => ["admin_venue", "address", "town", "id"]
 *   "tags[]" => ["tags", ""]
 *
 * @param {string} key
 * @return {string[]}
 */
function _parseFormKey(key) {
    const tokens = [];
    const pattern = /([^[\]]+)|\[(.*?)\]/g;
    let match = pattern.exec(key);

    while (match) {
        tokens.push(match[1] !== undefined ? match[1] : match[2]);
        match = pattern.exec(key);
    }

    return tokens;
}

/**
 * Append a value into an object using parsed form key tokens.
 *
 * @param {object} target
 * @param {string[]} tokens
 * @param {*} value
 */
function _appendNestedValue(target, tokens, value) {
    if (!tokens || tokens.length === 0) {
        return;
    }

    let cursor = target;

    for (let i = 0; i < tokens.length; i++) {
        const token = tokens[i];
        const isLast = i === tokens.length - 1;
        const nextToken = tokens[i + 1];

        if (token === '') {
            if (!Array.isArray(cursor)) {
                return;
            }

            if (isLast) {
                cursor.push(value);
                return;
            }

            const newNode = nextToken === '' ? [] : {};
            cursor.push(newNode);
            cursor = newNode;
            continue;
        }

        if (isLast) {
            /*
             * Last one wins, which is what PHP does with a repeated key that
             * has no [] on it. Collecting duplicates into an array instead
             * broke the framework's own checkbox: the themes render it as a
             * hidden companion carrying 0 followed by the box carrying 1, so
             * an ordinary checked checkbox arrived as ["0","1"] and every
             * scalar field behind it -- an integer column, most visibly --
             * received an array it had no way to read.
             *
             * A field that genuinely collects several values is named with [],
             * and that is handled by the empty-token branch above.
             */
            cursor[token] = value;
            return;
        }

        const shouldBeArray = nextToken === '';

        if (!Object.prototype.hasOwnProperty.call(cursor, token) || cursor[token] === null) {
            cursor[token] = shouldBeArray ? [] : {};
        } else if (shouldBeArray && !Array.isArray(cursor[token])) {
            cursor[token] = [cursor[token]];
        } else if (!shouldBeArray && (typeof cursor[token] !== 'object' || Array.isArray(cursor[token]))) {
            cursor[token] = {};
        }

        cursor = cursor[token];
    }
}

export default submit;
