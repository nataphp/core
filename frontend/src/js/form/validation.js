/**
 * Form validation — processes the server JSON response and updates error/valid states.
 *
 * Template convention (all themes must follow):
 *   Field wrapper:  <div class="... {id}[ nata-field--invalid]">
 *   Error container: <div id="{id}-error" class="nata-field-error[ nata-field-error--visible]"[ hidden]>
 *   (`hidden` while empty, so an empty box takes no room even without the
 *   core CSS; showBox()/hideBox() keep it in step with the class)
 *                        <span data-nata-form-error-message></span>
 *                    </div>
 *
 * JS toggles:
 *   .is-invalid             on the input control
 *   .nata-field--invalid    on the field wrapper  (.{id})
 *   .nata-field-error--visible  on the error container (#id-error)
 *   .has-error              on the closest .form-group (tab/wizard indicators)
 */
const validation = {
    /**
     * Show an error box: drop `hidden`, let the browser lay it out, then add
     * the visible class, so the opening transition still runs.
     *
     * @param {HTMLElement} box
     * @param {string} visibleClass
     */
    showBox(box, visibleClass) {
        if (box.hidden) {
            box.hidden = false;
            void box.offsetHeight;
        }
        box.classList.add(visibleClass);
    },

    /**
     * Hide an error box: remove the visible class and, once its closing
     * transition ends (at once without one), set `hidden`.
     *
     * @param {HTMLElement} box
     * @param {string} visibleClass
     */
    hideBox(box, visibleClass) {
        const wasVisible = box.classList.contains(visibleClass);
        box.classList.remove(visibleClass);
        const seconds = parseFloat(getComputedStyle(box).transitionDuration) || 0;
        if (!wasVisible || seconds === 0) {
            box.hidden = true;
            return;
        }
        box.addEventListener('transitionend', () => {
            if (!box.classList.contains(visibleClass)) {
                box.hidden = true;
            }
        }, { once: true });
    },
    /**
     * Process the full form validation response.
     *
     * @param {HTMLFormElement} form
     * @param {object} data  form.* from server JSON response
     */
    check(form, data) {
        if (!data) {
            return;
        }

        validation.element.check(form, data.elements);
        validation.group.check(form, data.groups);
        validation.formError(form, data.error);
        validation.steps(form);
    },

    /**
     * Wizard forms: a step (`ul.form-wizard-steps-list li`) has an error when
     * its pane, the <fieldset> of the same index, has a field with an error.
     * The panes are the template's <fieldset>s, not a field's own
     * (`.form-group`, a list of checkboxes).
     *
     * @param {HTMLFormElement} form
     */
    steps(form) {
        const steps = form.querySelectorAll('ul.form-wizard-steps-list li');
        if (steps.length === 0) {
            return;
        }
        const panes = form.querySelectorAll('fieldset:not(.form-group)');
        steps.forEach((step, index) => {
            const pane = panes[index];
            const invalid = !!pane && !!pane.querySelector('.nata-field--invalid, .panel-danger');
            step.classList.toggle('has-error', invalid);
        });
    },

    /**
     * Show the form's own error (`form.error`) in its box at the top of the
     * form, or hide the box when there is none.
     *
     * @param {HTMLFormElement} form
     * @param {string|null|undefined} error
     */
    formError(form, error) {
        const box = form.querySelector('[data-nata-form-error]');
        if (!box) {
            return;
        }
        const msgEl = box.querySelector('[data-nata-form-error-message]');
        if (msgEl) {
            msgEl.textContent = error || '';
        }
        // A live region (role="alert"): it stays in the accessibility tree,
        // never `hidden`, so the text set above is announced; the CSS takes it
        // out of the flow while it has no --visible class
        box.hidden = false;
        box.classList.toggle('nata-form-error--visible', !!error);
    },

    /**
     * Clear all validation messages from a form.
     *
     * @param {HTMLFormElement} form
     */
    clear(form) {
        validation.element.clearAll(form);
        validation.group.clearAll(form);
        validation.formError(form, null);
    },

    /**
     * Element validation methods.
     */
    element: {
        /**
         * Iterate elements map and mark each as valid/invalid.
         *
         * @param {HTMLFormElement} form
         * @param {object|null} elements  keyed by field name
         */
        check(form, elements) {
            if (!elements) {
                return;
            }

            for (const [, element] of Object.entries(elements)) {
                const ctrl = document.getElementById(element.id);
                if (ctrl) {
                    ctrl.dispatchEvent(new CustomEvent('nata:form:element:before:validation', {
                        bubbles: true,
                        detail: { element }
                    }));
                }

                validation.element.clear(form, element);
                if (element.error) {
                    validation.element.invalid(form, element);
                } else {
                    validation.element.valid(form, element);
                }

                if (ctrl) {
                    ctrl.dispatchEvent(new CustomEvent('nata:form:element:after:validation', {
                        bubbles: true,
                        detail: { element }
                    }));
                }
            }
        },

        /**
         * Mark a single element as valid (clear() already ran; nothing additional needed).
         */
        valid() {},

        /**
         * Mark a single element as invalid and display error message.
         *
         * @param {HTMLFormElement} form
         * @param {object} element  { id, error }
         */
        invalid(form, element) {
            const ctrl = document.getElementById(element.id);

            const wrapper = form.querySelector('.' + element.id);
            if (wrapper) {
                wrapper.classList.add('nata-field--invalid');
            }

            if (ctrl) {
                ctrl.classList.add('is-invalid');
                ctrl.setAttribute('aria-invalid', 'true');
            }

            const errorContainer = document.getElementById(element.id + '-error');
            if (errorContainer) {
                const errors = Array.isArray(element.error) ? element.error : [element.error];
                const msgEl = errorContainer.querySelector('[data-nata-form-error-message]');
                if (msgEl) {
                    msgEl.textContent = errors[0];
                }
                validation.showBox(errorContainer, 'nata-field-error--visible');

                // Mark parent .form-group (tab/wizard indicators)
                const formGroup = errorContainer.closest('.form-group') || errorContainer.closest('.input-group');
                if (formGroup) {
                    formGroup.classList.add('has-error');
                }

                // Tab pane errors
                const tabPane = errorContainer.closest('.tab-pane');
                if (tabPane && tabPane.id) {
                    const tabTrigger = document.querySelector('[data-toggle="tab"][href="#' + tabPane.id + '"]');
                    if (tabTrigger) {
                        tabTrigger.closest('li')?.classList.add('has-error');
                    }
                }
            }
        },

        /**
         * Clear error state from a single element.
         *
         * @param {HTMLFormElement} form
         * @param {object} element  { id }
         */
        clear(form, element) {
            const ctrl = document.getElementById(element.id);
            if (ctrl) {
                ctrl.classList.remove('is-invalid');
                ctrl.removeAttribute('aria-invalid');
            }

            const wrapper = form.querySelector('.' + element.id);
            if (wrapper) {
                wrapper.classList.remove('nata-field--invalid');
            }

            const errorContainer = document.getElementById(element.id + '-error');
            if (errorContainer) {
                const msgEl = errorContainer.querySelector('[data-nata-form-error-message]');
                if (msgEl) {
                    msgEl.textContent = '';
                }
                validation.hideBox(errorContainer, 'nata-field-error--visible');

                const formGroup = errorContainer.closest('.form-group');
                if (formGroup) {
                    formGroup.classList.remove('has-error');
                }
            }
        },

        /**
         * Clear all element errors in the form.
         *
         * @param {HTMLFormElement} form
         */
        clearAll(form) {
            form.querySelectorAll('[data-nata-form-error-message]').forEach(el => {
                el.textContent = '';
            });
            form.querySelectorAll('.nata-field-error--visible').forEach(el => {
                validation.hideBox(el, 'nata-field-error--visible');
            });
            form.querySelectorAll('.nata-field--invalid').forEach(el => {
                el.classList.remove('nata-field--invalid');
            });
            form.querySelectorAll('.is-invalid').forEach(el => {
                el.classList.remove('is-invalid');
            });
            form.querySelectorAll('.has-error').forEach(el => {
                el.classList.remove('has-error');
            });
        }
    },

    /**
     * Group validation methods.
     */
    group: {
        /**
         * Mark group rows as valid/invalid.
         *
         * @param {HTMLFormElement} form
         * @param {object|null} groups
         */
        check(form, groups) {
            if (!groups) {
                return;
            }

            for (const [, group] of Object.entries(groups)) {
                if (!group.rows) {
                    continue;
                }
                group.rows.forEach(row => {
                    const rowEl = document.getElementById(row.id);
                    if (!rowEl) {
                        return;
                    }
                    if (row.isValid === false) {
                        validation.group.error(rowEl);
                    } else {
                        validation.group.clear(rowEl);
                    }
                    // Recurse into row-level elements
                    validation.check(form, row);
                });
            }
        },

        /**
         * Mark a group row as errored.
         *
         * @param {HTMLElement} rowEl
         */
        error(rowEl) {
            rowEl.classList.remove('panel-default');
            rowEl.classList.add('panel-danger');
        },

        /**
         * Clear a group row's error state.
         *
         * @param {HTMLElement} rowEl
         */
        clear(rowEl) {
            rowEl.classList.add('panel-default');
            rowEl.classList.remove('panel-danger');
        },

        /**
         * Clear all group row errors.
         *
         * @param {HTMLFormElement} form
         */
        clearAll(form) {
            form.querySelectorAll('.panel-danger').forEach(el => {
                el.classList.remove('panel-danger');
                el.classList.add('panel-default');
            });
        }
    }
};

export default validation;
