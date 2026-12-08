/**
 * Live field validation: a field is checked with the server when it changes,
 * before the form is submitted.
 *
 * Opt-in:
 *   • data-live-validate on the <form> (Form option `liveValidate`): every
 *     text-like field of the form (input, textarea);
 *   • data-live-validate="true" on a control (element option `liveValidate`):
 *     that field, of any kind (select, checkbox list…);
 *   • data-live-validate="false" on a control: never that one.
 *
 * On `change` (not on each key) the whole form is POSTed to its action with
 * `_validate_field=<field name>`: the other fields count (a conditional
 * `required`, a range, a group row). The action runs as on a submit, and
 * `$form->isValid()` validates only that field and returns false; the answer
 * is the usual JSON with that element only, shown as after a submit.
 *
 * A field is not checked before the user changed it, so an untouched
 * required field is not reported as empty. Files are not sent.
 */
import validation from './validation.js';

const TEXT_SELECTOR = 'input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]):not([type="file"]):not([type="submit"]):not([type="button"]), textarea';

const FIELD = '_validate_field';

const liveValidation = {
    /**
     * Bind the fields of every form that asks for it.
     */
    init() {
        document.querySelectorAll('form.nata').forEach(form => {
            const selector = form.hasAttribute('data-live-validate')
                ? TEXT_SELECTOR + ', [data-live-validate="true"]'
                : '[data-live-validate="true"]';

            form.querySelectorAll(selector).forEach(control => {
                if (control.dataset.liveValidateBound || control.closest('[data-live-validate="false"]')) {
                    return;
                }
                if (control.matches('[readonly], [disabled]')) {
                    return;
                }
                control.dataset.liveValidateBound = '1';
                liveValidation._bind(form, control);
            });
        });
    },

    /**
     * Check a control when it changes (`change` bubbles from the inputs of a
     * checkbox list or a radio group to their wrapper).
     *
     * @param {HTMLFormElement} form
     * @param {HTMLElement} control
     */
    _bind(form, control) {
        control.addEventListener('change', () => liveValidation.validate(form, control));
    },

    /**
     * Name sent as `_validate_field`: the control's, or that of the first
     * input inside it (a checkbox list).
     *
     * @param {HTMLElement} control
     * @return {string|null}
     */
    _name(control) {
        const named = control.getAttribute('name') ? control : control.querySelector('[name]:not([type="hidden"])');
        return named ? named.getAttribute('name') : null;
    },

    /**
     * POST the form with the field to validate and show its state.
     *
     * @param {HTMLFormElement} form
     * @param {HTMLElement} control
     * @return {Promise<void>}
     */
    validate(form, control) {
        const name = liveValidation._name(control);
        const url = form.getAttribute('action');
        if (!name || !url) {
            return Promise.resolve();
        }

        const body = new FormData(form);
        for (const [key, value] of [...body.entries()]) {
            if (typeof File !== 'undefined' && value instanceof File) {
                body.delete(key);
            }
        }
        body.set(FIELD, name);

        // Only the last answer for a control counts
        if (control._nataLiveAbort) {
            control._nataLiveAbort.abort();
        }
        const abort = typeof AbortController !== 'undefined' ? new AbortController() : null;
        control._nataLiveAbort = abort;

        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body,
            signal: abort ? abort.signal : undefined
        })
            .then(response => (response.ok ? response.json() : null))
            .catch(() => null)
            .then(data => {
                if (abort && abort.signal.aborted) {
                    return;
                }
                const elements = data && data.form && data.form.elements;
                if (elements && Object.keys(elements).length) {
                    validation.element.check(form, elements);
                }
            });
    }
};

export default liveValidation;
