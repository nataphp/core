/**
 * The tooltip of the core (no CSS framework; see nata.form.css).
 *
 * The server renders `<span class="nata-tooltip">` with a
 * `<button class="nata-tooltip-button" aria-describedby="<id>">` and the
 * bubble `<span id="<id>" role="tooltip" class="nata-tooltip-bubble">`. CSS
 * shows the bubble on hover and on focus; this script adds what CSS cannot:
 *
 * - a click or a tap opens and closes it (touch screens have no hover);
 * - Escape closes it, also while hovered or focused (WCAG 1.4.13);
 * - a click elsewhere closes the open one;
 * - it turns below, or to a side, when it would leave the screen.
 *
 * One listener for the document, so rows added later work too.
 */

const OPEN = 'nata-tooltip--open';
const DISMISSED = 'nata-tooltip--dismissed';
const BELOW = 'nata-tooltip--below';
const START = 'nata-tooltip--start';
const END = 'nata-tooltip--end';

const tooltip = {
    /**
     * The tooltip of an event's target, if any.
     *
     * @param {EventTarget} target
     * @returns {HTMLElement|null}
     */
    of(target) {
        return target && target.closest ? target.closest('.nata-tooltip') : null;
    },

    /**
     * Turn the bubble to fit the screen: below when there is no room above,
     * to a side when it would leave the screen on the other.
     *
     * @param {HTMLElement} tip
     */
    place(tip) {
        const bubble = tip.querySelector('.nata-tooltip-bubble');
        if (!bubble) {
            return;
        }
        tip.classList.remove(BELOW, START, END);
        const rect = bubble.getBoundingClientRect();
        const width = window.innerWidth || document.documentElement.clientWidth;
        if (rect.top < 0) {
            tip.classList.add(BELOW);
        }
        if (rect.left < 0) {
            tip.classList.add(START);
        } else if (rect.right > width) {
            tip.classList.add(END);
        }
    },

    /**
     * Open a tooltip (and close the others).
     *
     * @param {HTMLElement} tip
     */
    open(tip) {
        tooltip.closeAll(tip);
        tip.classList.remove(DISMISSED);
        tooltip.place(tip);
        tip.classList.add(OPEN);
    },

    /**
     * Close a tooltip, also while hovered or focused.
     *
     * @param {HTMLElement} tip
     */
    close(tip) {
        tip.classList.remove(OPEN);
        tip.classList.add(DISMISSED);
    },

    /**
     * Open or close a tooltip (click, tap).
     *
     * @param {HTMLElement} tip
     */
    toggle(tip) {
        if (tip.classList.contains(OPEN)) {
            tooltip.close(tip);
        } else {
            tooltip.open(tip);
        }
    },

    /**
     * Close the open tooltips.
     *
     * @param {HTMLElement|null} except One to leave alone
     */
    closeAll(except = null) {
        document.querySelectorAll('.' + OPEN).forEach(tip => {
            if (tip !== except) {
                tip.classList.remove(OPEN);
            }
        });
    },

    /**
     * Listen once to the whole document.
     */
    init() {
        if (tooltip._bound) {
            return;
        }
        tooltip._bound = true;

        document.addEventListener('click', event => {
            const tip = tooltip.of(event.target);
            if (tip && event.target.closest('.nata-tooltip-button')) {
                event.preventDefault();
                tooltip.toggle(tip);
            } else if (!tip) {
                tooltip.closeAll();
            }
        });

        // Hover or focus: fit the screen; a dismissed one shows again
        const enter = event => {
            const tip = tooltip.of(event.target);
            if (tip && !(event.relatedTarget && tip.contains(event.relatedTarget))) {
                tip.classList.remove(DISMISSED);
                tooltip.place(tip);
            }
        };
        document.addEventListener('mouseover', enter);
        document.addEventListener('focusin', enter);

        document.addEventListener('keydown', event => {
            if (event.key !== 'Escape') {
                return;
            }
            const shown = document.querySelectorAll('.nata-tooltip:hover, .nata-tooltip:focus-within, .' + OPEN);
            shown.forEach(tip => tooltip.close(tip));
        });
    }
};

export default tooltip;
