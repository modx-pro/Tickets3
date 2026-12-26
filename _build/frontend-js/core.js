/**
 * Front-end controller for Tickets3 (vanilla JS, no jQuery — #258).
 *
 * Public surface kept compatible: Tickets3.initialize/ticket/comment/
 * author/forms/utils/Message/Vote/Star/threadId/tpanel and the
 * documented custom events (also re-dispatched through jQuery when
 * the host page happens to load it).
 */
window.Tickets3 = {

    // --- small DOM/http helpers -------------------------------------

    /**
     * First element matching a CSS selector within an optional context.
     * @param {string} selector - CSS selector
     * @param {Element|Document} [context] - scope element (defaults to document)
     * @returns {Element|null}
     */
    findOne: function (selector, context) {
        return (context || document).querySelector(selector);
    },

    /**
     * All elements matching a CSS selector within an optional context.
     * @param {string} selector - CSS selector
     * @param {Element|Document} [context] - scope element (defaults to document)
     * @returns {Element[]} plain array snapshot
     */
    findAll: function (selector, context) {
        return Array.prototype.slice.call((context || document).querySelectorAll(selector));
    },

    /**
     * Delegated event listener: invokes the handler for the innermost
     * element matching the selector (closest), with `this` bound to it.
     * @param {string} types - space-separated event names
     * @param {string} selector - CSS selector matched via closest()
     * @param {Function} handler - called with the matched element as `this`
     */
    _on: function (types, selector, handler) {
        types.split(' ').forEach(function (type) {
            document.addEventListener(type, function (event) {
                let target = event.target && event.target.closest ? event.target.closest(selector) : null;
                if (target) {
                    handler.call(target, event);
                }
            });
        });
    },

    /**
     * Dispatches a Tickets3 custom event: natively as CustomEvent (detail
     * = argument array) and through jQuery when the host page loads it.
     * @param {string} name - event name (for example tickets3_ticket_save)
     * @param {Array} args - event arguments (form/button or response)
     */
    _trigger: function (name, args) {
        if (window.jQuery) {
            window.jQuery(document).trigger(name, args);
        }
        let event;
        try {
            event = new CustomEvent(name, {bubbles: true, detail: args});
        } catch (e) {
            event = document.createEvent('CustomEvent');
            event.initCustomEvent(name, true, false, args);
        }
        document.dispatchEvent(event);
    },

    /**
     * Appends fields to a URLSearchParams/FormData body, flattening
     * one level of nested objects as `key[subkey]`.
     * @param {URLSearchParams|FormData} body - target container
     * @param {Object} data - fields to append
     */
    _appendData: function (body, data) {
        Object.keys(data || {}).forEach(function (key) {
            const value = data[key];
            if (value !== null && typeof value === 'object' && !Array.isArray(value)) {
                Object.keys(value).forEach(function (subKey) {
                    body.append(key + '[' + subKey + ']', value[subKey]);
                });
            } else {
                body.append(key, value);
            }
        });
    },

    /**
     * POSTs JSON data to action.php (with the CSRF token) and invokes
     * the callback with the parsed response (failures become
     * {success: false}).
     * @param {Object} data - request fields (action, id, ...)
     * @param {Function} callback - receives the parsed JSON response
     */
    post: function (data, callback) {
        const body = new URLSearchParams();
        this._appendData(body, data);
        if (Tickets3Config.csrfToken) {
            body.append('csrf_token', Tickets3Config.csrfToken);
        }
        fetch(Tickets3Config.actionUrl, {
            method: 'POST',
            body: body,
            credentials: 'same-origin',
            headers: {'X-Requested-With': 'XMLHttpRequest'}
        }).then(function (response) {
            return response.text();
        }).then(function (text) {
            let parsed;
            try {
                parsed = JSON.parse(text);
            } catch (e) {
                parsed = {success: false, message: ''};
            }
            callback(parsed);
        }).catch(function () {
            callback({success: false, message: ''});
        });
    },

    /**
     * Syncs external rich editors (TinyMCE/CKEditor attached by
     * the site to the tickets3 textareas instead of the built-in
     * editor) back into their textareas before a submit. Without
     * this the form posts the stale textarea value (empty).
     * @param {HTMLFormElement} form
     */
    _syncExternalEditors: function (form) {
        try {
            if (window.tinymce && typeof window.tinymce.triggerSave === 'function') {
                window.tinymce.triggerSave();
            }
        } catch (e) {}
        try {
            if (window.CKEDITOR && CKEDITOR.instances) {
                Object.keys(CKEDITOR.instances).forEach(function (id) {
                    const instance = CKEDITOR.instances[id];
                    if (instance && typeof instance.updateElement === 'function') {
                        instance.updateElement();
                    }
                });
            }
        } catch (e) {}
    },

    /**
     * Clears an external rich editor bound to a textarea (after
     * a comment is saved and the plain textarea is reset), so
     * the next submit does not repost the previous content.
     * @param {HTMLTextAreaElement} textarea
     */
    _clearExternalEditor: function (textarea) {
        if (!textarea || !textarea.id) {
            return;
        }
        try {
            if (window.tinymce && typeof window.tinymce.get === 'function') {
                const tiny = window.tinymce.get(textarea.id);
                if (tiny && typeof tiny.setContent === 'function') {
                    tiny.setContent('');
                }
            }
        } catch (e) {}
        try {
            if (window.CKEDITOR && CKEDITOR.instances && CKEDITOR.instances[textarea.id]) {
                CKEDITOR.instances[textarea.id].setData('');
            }
        } catch (e) {}
    },

    /**
     * Submits a form to action.php via fetch/FormData (+ CSRF token).
     * @param {HTMLFormElement} form - form to serialize
     * @param {Object} extraData - additional fields (usually {action})
     * @param {Function} [beforeSubmit] - return false to abort
     * @param {Function} success - receives the parsed JSON response
     */
    submitForm: function (form, extraData, beforeSubmit, success) {
        if (beforeSubmit && beforeSubmit() === false) {
            return;
        }
        this._syncExternalEditors(form);
        const body = new FormData(form);
        this._appendData(body, extraData);
        if (Tickets3Config.csrfToken && !body.has('csrf_token')) {
            body.append('csrf_token', Tickets3Config.csrfToken);
        }
        fetch(Tickets3Config.actionUrl, {
            method: 'POST',
            body: body,
            credentials: 'same-origin',
            headers: {'X-Requested-With': 'XMLHttpRequest'}
        }).then(function (response) {
            return response.text();
        }).then(function (text) {
            let parsed;
            try {
                parsed = JSON.parse(text);
            } catch (e) {
                parsed = {success: false, message: ''};
            }
            success(parsed);
        }).catch(function () {
            success({success: false, message: ''});
        });
    },

    /** Runs syntax highlighting when prettify has been loaded. */
    _prettyPrint: function () {
        if (typeof window.prettyPrint === 'function') {
            window.prettyPrint();
        }
    },

    // Draft autosave replacing sisyphus: localStorage per form id.
/**
 * Draft autosave for the ticket form (localStorage), replacing
 * sisyphus: persists named fields except .disable-sisyphus ones,
 * restores on init, and is released after a successful save.
 */
    autosave: {
        _key: function (form) {
            return 'tickets3-draft-' + (form.id || 'form');
        },
/**
     * Restores a saved draft into the form and starts persisting
     * every input event.
     * @param {HTMLFormElement} form
     */
        init: function (form) {
            if (!form || !form.id) {
                return;
            }
            const self = this;
            try {
                const saved = window.localStorage.getItem(this._key(form));
                if (saved) {
                    let data = JSON.parse(saved);
                    Object.keys(data).forEach(function (name) {
                        const field = form.elements.namedItem(name);
                        if (field && field.dataset.autosave !== 'off' && !field.classList.contains('disable-sisyphus') && 'value' in field) {
                            field.value = data[name];
                        }
                    });
                }
            } catch (e) {}
            form.addEventListener('input', function () {
                let data = {};
                Array.prototype.forEach.call(form.elements, function (field) {
                    if (field.name && field.type !== 'submit' && field.type !== 'button'
                        && field.dataset.autosave !== 'off' && !field.classList.contains('disable-sisyphus')) {
                        data[field.name] = field.value;
                    }
                });
                try {
                    window.localStorage.setItem(self._key(form), JSON.stringify(data));
                } catch (e) {}
            });
        },
/**
     * Drops the saved draft for the form (after a successful save).
     * @param {HTMLFormElement} form
     */
        release: function (form) {
            if (!form) {
                return;
            }
            try {
                window.localStorage.removeItem(this._key(form));
            } catch (e) {}
        }
    }
};
