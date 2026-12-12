/**
 * WYSIWYG editor component — Quill.js (replaces Trumbowyg).
 *
 * HTML: <textarea class="form-text-editor" name="body" ...></textarea>
 *
 * Quill renders a sibling <div> as the editor; the original <textarea> is hidden.
 * On form submit (nata:form:before:submit), Quill content is synced back to the textarea.
 *
 * Group integration: before adding a new row, Quill instances are destroyed and
 * the textarea is restored so cloneNode() copies clean HTML.
 */
import { versioned } from '../../assets.js';
import { readToolbarConfig, formatsFor, buildToolbar, registerImageFormat, loadToolbarStyles, insertImage } from './editor-toolbar.js';

function _quillBase() {
    const b = document.documentElement.dataset.baseUrl || '';
    return b === '/' ? '' : b;
}
const QUILL_VENDOR = () => _quillBase() + '/nata/vendor/quill/';
const EDITOR_CSS = () => versioned(_quillBase() + '/nata/nata.editor.min.css');

const editor = {
    /**
     * Initialize Quill on all uninitiated .form-text-editor textareas.
     */
    init() {
        const textareas = document.querySelectorAll('textarea.form-text-editor:not(.set)');
        if (textareas.length === 0) {
            return;
        }

        _loadQuill(() => {
            textareas.forEach(textarea => {
                if (textarea.classList.contains('set')) {
                    return;
                }

                const initialContent = textarea.value || '';
                textarea.style.display = 'none';
                textarea.classList.add('set');

                // Create Quill container
                const container = document.createElement('div');
                container.className = 'nata-quill-editor';
                textarea.parentNode.insertBefore(container, textarea.nextSibling);

                // With data-editor-toolbar the toolbar is Nata's (editor-toolbar.js);
                // without it, Quill's default toolbar as before
                const toolbarConfig = readToolbarConfig(textarea);
                const options = {
                    theme: 'snow',
                    modules: {
                        toolbar: [
                            [{ header: [1, 2, 3, false] }],
                            ['bold', 'italic', 'underline', 'strike'],
                            ['link', 'blockquote', 'code-block'],
                            [{ list: 'ordered' }, { list: 'bullet' }],
                            ['clean']
                        ]
                    }
                };
                let toolbar = null;
                if (toolbarConfig) {
                    registerImageFormat(Quill);
                    loadToolbarStyles(EDITOR_CSS());
                    options.modules.toolbar = false;
                    // Only the formats of the toolbar: what is pasted keeps no other
                    options.formats = formatsFor(toolbarConfig);
                    // Images dropped or pasted are uploaded like the image button's
                    options.modules.uploader = {
                        handler(range, files) {
                            const file = Array.from(files).find(f => /^image\//.test(f.type));
                            if (file && toolbarConfig.upload && toolbar) {
                                insertImage(this.quill, range, file, toolbarConfig, toolbar._nataStatus, null);
                            }
                        }
                    };
                    container.classList.add('nata-editor');
                }

                const quill = new Quill(container, options);

                if (initialContent) {
                    quill.clipboard.dangerouslyPasteHTML(initialContent);
                }

                if (toolbarConfig) {
                    quill.root.id = quill.root.id || (textarea.id || 'nata-editor') + '-text';
                    toolbar = buildToolbar(quill, textarea, toolbarConfig, Quill);
                    textarea._nataToolbar = toolbar;
                }
                _linkToField(quill, textarea, toolbar);

                // Store reference
                textarea._quillInstance = quill;
                container._quillTextarea = textarea;

                // Sync on change
                quill.on('text-change', () => {
                    textarea.value = quill.root.innerHTML === '<p><br></p>' ? '' : quill.root.innerHTML;
                });
            });

            // Bind submit sync for all forms containing editors
            editor._bindSubmitSync();
            // Bind group events for editors inside groups
            editor._bindGroupEvents();
        });
    },

    /**
     * Sync all Quill editors to their textareas before form submission.
     */
    _bindSubmitSync() {
        document.querySelectorAll('form.nata').forEach(form => {
            if (form.dataset.editorSyncBound) {
                return;
            }
            form.dataset.editorSyncBound = '1';
            form.addEventListener('nata:form:before:submit', () => {
                form.querySelectorAll('textarea.form-text-editor.set').forEach(textarea => {
                    if (textarea._quillInstance) {
                        const html = textarea._quillInstance.root.innerHTML;
                        textarea.value = html === '<p><br></p>' ? '' : html;
                    }
                });
            });
        });
    },

    /**
     * Bind group lifecycle events to handle Quill in repeated rows.
     */
    _bindGroupEvents() {
        document.querySelectorAll('[data-group]').forEach(group => {
            if (group.dataset.groupEditorBound) {
                return;
            }
            if (group.querySelectorAll('textarea.form-text-editor').length === 0) {
                return;
            }
            group.dataset.groupEditorBound = '1';

            // Before adding a new row: destroy Quill so cloneNode copies clean DOM
            group.addEventListener('nata:form:group:before:clone', (event) => {
                const row = event.detail.row;
                row.querySelectorAll('textarea.form-text-editor.set').forEach(textarea => {
                    editor.destroy(textarea.parentNode);
                });
            });

            // After adding new row: re-init editors in new row
            group.addEventListener('nata:form:group:after:add', (event) => {
                const newRow = event.detail.newRow;
                newRow.querySelectorAll('textarea.form-text-editor').forEach(textarea => {
                    textarea.style.display = '';
                    textarea.classList.remove('set');
                });
                editor.init();
            });
        });
    },

    /**
     * Destroy Quill instance(s) within a container and restore textarea.
     *
     * @param {HTMLElement} container
     */
    destroy(container) {
        container.querySelectorAll('textarea.form-text-editor.set').forEach(textarea => {
            if (textarea._quillInstance) {
                delete textarea._quillInstance;
            }
            if (textarea._nataFieldObserver) {
                textarea._nataFieldObserver.disconnect();
                delete textarea._nataFieldObserver;
            }
            delete textarea._nataToolbar;
            textarea.style.display = '';
            textarea.classList.remove('set', 'trumbowyg-textarea');
        });

        container.querySelectorAll('.nata-quill-editor, .ql-toolbar, .ql-container, .nata-editor-toolbar, .nata-editor-status').forEach(el => el.remove());
    }
};

/**
 * Tie the text area (Quill's contenteditable) to the field, as the hidden
 * textarea was: the label names it (aria-labelledby; a click on the label
 * focuses it), the description and the error describe it (aria-describedby),
 * and aria-invalid, required and disabled follow the textarea's (the form
 * script changes them after an AJAX submission).
 *
 * @param {object} quill
 * @param {HTMLTextAreaElement} textarea
 * @param {HTMLElement|null} toolbar
 * @returns {void}
 */
function _linkToField(quill, textarea, toolbar) {
    const root = quill.root;
    root.setAttribute('role', 'textbox');
    root.setAttribute('aria-multiline', 'true');

    const label = textarea.id ? document.querySelector('label[for="' + CSS.escape(textarea.id) + '"]') : null;
    if (label) {
        if (!label.id) {
            label.id = textarea.id + '-label';
        }
        root.setAttribute('aria-labelledby', label.id);
        label.addEventListener('click', (e) => {
            e.preventDefault();
            quill.focus();
        });
    } else if (textarea.getAttribute('aria-label')) {
        root.setAttribute('aria-label', textarea.getAttribute('aria-label'));
    }

    const sync = () => {
        ['aria-describedby', 'aria-invalid'].forEach((name) => {
            const value = textarea.getAttribute(name);
            if (value === null || value === '') {
                root.removeAttribute(name);
            } else {
                root.setAttribute(name, value);
            }
        });
        if (textarea.required) {
            root.setAttribute('aria-required', 'true');
        } else {
            root.removeAttribute('aria-required');
        }
        quill.enable(!textarea.disabled);
        if (toolbar && toolbar._nataSetDisabled) {
            toolbar._nataSetDisabled(textarea.disabled);
        }
    };
    sync();

    if (typeof MutationObserver !== 'undefined') {
        const observer = new MutationObserver(sync);
        observer.observe(textarea, { attributes: true, attributeFilter: ['aria-describedby', 'aria-invalid', 'required', 'disabled'] });
        textarea._nataFieldObserver = observer;
    }
}

let _quillLoading = false;
let _quillCallbacks = [];
let _quillLoaded = false;

/**
 * Ensure Quill JS and its Snow CSS are loaded before running a callback.
 * Concurrent calls before load completes are queued and flushed together.
 *
 * @param {function(): void} cb  Called once Quill is available on window
 */
function _loadQuill(cb) {
    if (_quillLoaded && typeof Quill !== 'undefined') {
        cb();
        return;
    }

    _quillCallbacks.push(cb);

    if (_quillLoading) {
        return;
    }
    _quillLoading = true;

    const base = QUILL_VENDOR();

    // CSS
    if (!document.querySelector('link[href*="quill"]')) {
        const link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = base + 'quill.snow.css';
        document.head.appendChild(link);
    }

    // JS
    const script = document.createElement('script');
    script.src = base + 'quill.js';
    script.onload = () => {
        _quillLoaded = true;
        _quillLoading = false;
        _quillCallbacks.forEach(fn => fn());
        _quillCallbacks = [];
    };
    script.onerror = () => {
        console.error('NataForm: failed to load Quill from', base + 'quill.js');
        _quillLoading = false;
        _quillCallbacks = [];
    };
    document.head.appendChild(script);
}

export default editor;
