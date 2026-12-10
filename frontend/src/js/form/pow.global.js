/**
 * nata.pow.min.js: the proof of work of the form's bot protection alone, for
 * pages without nata.form.min.js. Form::botTrap() prints it with a form that
 * asks for the work; with nata.form on the page too, the two share one state.
 */
import pow from './pow.js';

window.nata = window.nata || {};
window.nata.pow = pow;

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => pow.init());
} else {
    pow.init();
}
