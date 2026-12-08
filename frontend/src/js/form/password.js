/**
 * The button that shows and hides a password (`show`, on by default).
 *
 * The server renders `<button class="btn-nata-form-toggle-show-password"
 * aria-controls="<id>" aria-pressed="false">` with two icons, the second
 * `hidden`. One listener for the document, so rows added later work too.
 */

const password = {
    /**
     * Show or hide the password of a button.
     *
     * @param {HTMLElement} button
     */
    toggle(button) {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        if (!input) {
            return;
        }
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', show ? 'true' : 'false');
        const label = button.getAttribute(show ? 'data-label-hide' : 'data-label-show');
        if (label) {
            button.setAttribute('aria-label', label);
        }
        const showIcon = button.querySelector('.nata-form-show-password-icon');
        const hideIcon = button.querySelector('.nata-form-hide-password-icon');
        if (showIcon) {
            showIcon.hidden = show;
        }
        if (hideIcon) {
            hideIcon.hidden = !show;
        }
    },

    /**
     * Listen once to the whole document.
     */
    init() {
        if (password._bound) {
            return;
        }
        password._bound = true;
        document.addEventListener('click', event => {
            const button = event.target.closest ? event.target.closest('.btn-nata-form-toggle-show-password') : null;
            if (button) {
                event.preventDefault();
                password.toggle(button);
            }
        });
    }
};

export default password;
