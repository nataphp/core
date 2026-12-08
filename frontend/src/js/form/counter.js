/**
 * Character counter of a field with only a maximum length (`37/100`).
 *
 * The server renders `<span id="<id>-counter" data-nata-counter-for="<id>"
 * data-max="100" data-limit-class="…">`; this keeps it in step as the user
 * types or pastes. One listener for the document, so rows added later to a
 * group work too.
 */

/**
 * Length as the server counts it (a line break is one character).
 *
 * @param {string} value
 * @return {number}
 */
export function length(value) {
    return [...String(value).replace(/\r\n/g, '\n')].length;
}

const counter = {
    /**
     * Update the counter of a control, if it has one.
     *
     * @param {HTMLElement} control
     */
    update(control) {
        if (!control || !control.id) {
            return;
        }
        const el = document.getElementById(control.id + '-counter');
        if (!el || el.getAttribute('data-nata-counter-for') !== control.id) {
            return;
        }
        const max = parseInt(el.getAttribute('data-max'), 10);
        const count = length(control.value || '');
        el.textContent = count + '/' + max;

        const limitClasses = (el.getAttribute('data-limit-class') || '').split(/\s+/).filter(Boolean);
        const atLimit = max > 0 && count >= max;
        limitClasses.forEach(name => el.classList.toggle(name, atLimit));
    },

    /**
     * Listen once to the whole document.
     */
    init() {
        if (counter._bound) {
            return;
        }
        counter._bound = true;
        document.addEventListener('input', event => counter.update(event.target));
        document.querySelectorAll('[data-nata-counter-for]').forEach(el => {
            counter.update(document.getElementById(el.getAttribute('data-nata-counter-for')));
        });
    }
};

export default counter;
