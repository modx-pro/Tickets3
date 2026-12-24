/**
 * Front-end controller for Tickets (vanilla JS, no jQuery — #258).
 *
 * Public surface kept compatible: Tickets.initialize/ticket/comment/
 * author/forms/utils/Message/Vote/Star/threadId/tpanel and the
 * documented custom events (also re-dispatched through jQuery when
 * the host page happens to load it).
 */
window.Tickets = {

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
     * Dispatches a Tickets custom event: natively as CustomEvent (detail
     * = argument array) and through jQuery when the host page loads it.
     * @param {string} name - event name (for example tickets_ticket_save)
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
        if (TicketsConfig.csrfToken) {
            body.append('csrf_token', TicketsConfig.csrfToken);
        }
        fetch(TicketsConfig.actionUrl, {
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
     * the site to the tickets textareas instead of the built-in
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
        if (TicketsConfig.csrfToken && !body.has('csrf_token')) {
            body.append('csrf_token', TicketsConfig.csrfToken);
        }
        const self = this;
        fetch(TicketsConfig.actionUrl, {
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
            return 'tickets-draft-' + (form.id || 'form');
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
                        && field.dataset.autosave !== 'off' && field.dataset.autosave !== 'off' && !field.classList.contains('disable-sisyphus')) {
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
    },

/**
 * Registers all delegated listeners and first-load DOM setup
 * (editor toolbars, timers, autosave, comment counts).
 */
    initialize: function () {
        // Optional syntax highlighting, loaded lazily (was $.getScript).
        if (typeof window['prettyPrint'] != 'function') {
            const script = document.createElement('script');
            script.src = TicketsConfig.jsUrl + 'lib/prettify/prettify.js';
            script.onload = function () {
                Tickets._prettyPrint();
            };
            document.head.appendChild(script);
            const link = document.createElement('link');
            link.rel = 'stylesheet';
            link.type = 'text/css';
            link.href = TicketsConfig.jsUrl + 'lib/prettify/prettify.css';
            document.head.appendChild(link);
        }

        const delegate = function (types, selector, handler) {
            Tickets._on(types, selector, handler);
        };

        // Forms listeners
        delegate('click', '[data-preview-placeholder] a', function (e) {
            e.preventDefault();
            e.stopPropagation();
        });
        delegate('change', '[data-action="subscribe-thread"]', function () {
            let thread_id = Tickets.threadId(this);
            const threadInput = Tickets.findOne(thread_id + ' [name="thread"]');
            Tickets.comment.subscribe(threadInput);
        });
        delegate('change', '[data-action="subscribe-section"]', function () {
            Tickets.ticket.subscribe(this.dataset.id);
        });
        delegate('change', '[data-action="subscribe-author"]', function () {
            Tickets.author.subscribe(this.dataset.id);
        });
        delegate('submit', '[data-ticket-form]', function (e) {
            e.preventDefault();
            e.stopPropagation();
            Tickets.ticket.save(this, this.querySelector('[type="submit"]'));
        });
        delegate('submit', '[data-comment-form]', function (e) {
            e.preventDefault();
            e.stopPropagation();
            Tickets.comment.save(this, this.querySelector('[type="submit"]'), Tickets.threadId(this));
        });
        // Preview and submit
        delegate('click', '[data-ticket-form] [data-action="ticket-preview"]', function (e) {
            Tickets.ticket.preview(this.form, this);
            e.preventDefault();
            e.stopPropagation();
        });
        delegate('click', '[data-ticket-form] [data-action="ticket-save"]', function (e) {
            Tickets.ticket.save(this.form, this);
            e.preventDefault();
            e.stopPropagation();
        });
        // Delete
        delegate('click', '[data-ticket-form] [data-action="ticket-delete"]', function (e) {
            const confirm_text = this.getAttribute('data-confirm');
            const param = this.dataset.value;
            if (confirm(confirm_text)) {
                Tickets.ticket.delete(this.form, this, param);
            }
            e.preventDefault();
            e.stopPropagation();
        });
        delegate('click', '[data-comment-form] [data-action="comment-preview"], [data-comment-form] [data-action="comment-save"]', function (e) {
            let thread_id = Tickets.threadId(this);
            if (this.dataset.action === 'comment-preview') {
                Tickets.comment.preview(this.form, this, thread_id);
            } else {
                Tickets.comment.save(this.form, this, thread_id);
            }
            e.preventDefault();
            e.stopPropagation();
        });
        // Hotkeys
        delegate('keydown', '[data-ticket-form], [data-comment-form]', function (e) {
            if (e.key === 'Enter' || e.keyCode == 13) {
                if (e.shiftKey && (e.ctrlKey || e.metaKey)) {
                    if (this.requestSubmit) {
                        this.requestSubmit();
                    } else {
                        this.dispatchEvent(new Event('submit', {bubbles: true, cancelable: true}));
                    }
                } else if ((e.ctrlKey || e.metaKey)) {
                    const previewButton = this.querySelector('[data-action="ticket-preview"], [data-action="comment-preview"]');
                    if (previewButton) {
                        previewButton.click();
                    }
                }
            }
        });
        // Show and hide forms
        delegate('click', '[data-action="comment-create"]', function (e) {
            Tickets.forms.comment(Tickets.threadId(this));
            e.preventDefault();
            e.stopPropagation();
        });
        delegate('click', '[data-action="reply"], [data-action="edit"]', function (e) {
            const commentEl = this.closest('[data-comment-id]');
            const id = commentEl ? commentEl.dataset.commentId : null;
            if (this.dataset.action === 'reply') {
                Tickets.forms.reply(id);
            } else if (this.dataset.action === 'edit') {
                Tickets.forms.edit(id);
            }
            e.preventDefault();
            e.stopPropagation();
        });
        // Votes and rating: one data-action hook for both targets;
        // the vote container carries data-vote-target/data-id.
        delegate('click', '[data-action="vote"]', function (e) {
            const holder = this.closest('[data-vote-target]');
            const target = holder ? holder.dataset.voteTarget : '';
            const id = holder ? holder.dataset.id : null;
            const value = parseInt(this.dataset.value, 10) || 0;
            if (target && Tickets.Vote[target]) {
                Tickets.Vote[target].vote(this, holder, id, value);
            }
            e.preventDefault();
            e.stopPropagation();
        });
        // Stars
        delegate('click', '[data-action="star"]', function (e) {
            const holder = this.closest('[data-star-target]');
            const target = holder ? holder.dataset.starTarget : '';
            const id = this.dataset.id;
            if (target && Tickets.Star[target]) {
                Tickets.Star[target].star(this, holder, id);
            }
            e.preventDefault();
            e.stopPropagation();
        });

        const initEditor = function (textarea, settings) {
            if (textarea && window.TicketsEditor) {
                TicketsEditor.init(textarea, settings || {});
            }
        };

        const initDomReady = function () {
            if (TicketsConfig.enable_editor == true) {
                initEditor(document.querySelector('[data-ticket-editor]'), TicketsConfig.editor && TicketsConfig.editor.ticket);
                Tickets.findAll('[data-thread]').forEach(function (thread) {
                    const textarea = thread.querySelector('[data-comment-form] textarea');
                    if (textarea) {
                        initEditor(textarea, TicketsConfig.editor && TicketsConfig.editor.comment);
                    }
                });
            }

            Tickets.findAll('[data-thread]').forEach(function (thread) {
                const count = thread.querySelectorAll('[data-comment-id]').length;
                Tickets.findAll('[data-comment-total]', thread).forEach(function (element) {
                    element.textContent = count;
                });
            });

            if (window.location.hash === '#comments' || window.location.hash === '#first_unread') {
                let target = document.querySelector('[data-first-unread]');
                if (!target) {
                    target = document.querySelector('.comment--new');
                }
                if (!target) {
                    target = document.querySelector('[data-comments-list]');
                }
                if (target) {
                    Tickets.utils.goto(target.id || 'comments');
                }
            }

            const ticketForm = document.querySelector('[data-ticket-form]');
            if (ticketForm && ticketForm.dataset.mode === 'create') {
                Tickets.autosave.init(ticketForm);
            }

            // Auto hide new comment button
            Tickets.findAll('[data-thread]').forEach(function (thread) {
                const form = thread.querySelector('[data-comment-form]');
                const link = thread.querySelector('[data-comment-create-link]');
                if (!form || !link) {
                    return;
                }
                const visible = !!(form.offsetWidth || form.offsetHeight || form.getClientRects().length);
                if (visible) {
                    link.style.display = 'none';
                } else {
                    form.style.display = 'none';
                    link.style.display = '';
                }
            });
        };
        // Scripts loaded after DOMContentLoaded (defer/async/host
        // optimizers) must still initialize.
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initDomReady);
        } else {
            initDomReady();
        }

        // Link to parent comment (scoped to current thread)
        delegate('click', '[data-action="goto-parent"]', function (e) {
            let thread_id = Tickets.threadId(this);
            const id = this.dataset.id;
            let parent = this.dataset.parent;
            if (parent && id) {
                Tickets.utils.goto('comment-' + parent);
                const down = document.querySelector(thread_id + ' #comment-' + parent + ' [data-comment-down]');
                if (down) {
                    down.style.display = '';
                    const downLink = down.querySelector('[data-action="goto-child"]');
                    if (downLink) {
                        downLink.dataset.child = id;
                    }
                }
            }
            e.preventDefault();
            e.stopPropagation();
        });

        // Link to child comment (scoped to current thread)
        delegate('click', '[data-action="goto-child"]', function (e) {
            const child = this.dataset.child;
            if (child) {
                Tickets.utils.goto('comment-' + child);
            }
            this.dataset.child = '';
            if (this.parentElement) {
                this.parentElement.style.display = 'none';
            }
            e.preventDefault();
            e.stopPropagation();
        });
    },

    ticket: {
/**
         * Renders a ticket preview via ticket/preview.
         * @param {HTMLFormElement} form
         * @param {HTMLElement} [button] - clicked button (may be null)
         */
        preview: function (form, button) {
            Tickets._trigger('tickets_before_ticket_preview', [form, button]);
            Tickets.submitForm(form, {action: 'ticket/preview'}, function () {
                if (button) button.disabled = true;
                return true;
            }, function (response) {
                Tickets._trigger('tickets_ticket_preview', [response]);
                const element = document.querySelector('[data-preview-placeholder="ticket"]');
                if (element) {
                    if (response.success) {
                        element.innerHTML = response.data.preview;
                        element.style.display = '';
                        Tickets._prettyPrint();
                    } else {
                        element.innerHTML = '';
                        element.style.display = 'none';
                        Tickets.Message.error(response.message);
                    }
                }
                if (button) button.disabled = false;
            });
        },

/**
         * Deletes or restores a ticket via ticket/delete|undelete.
         * @param {HTMLFormElement} form
         * @param {HTMLElement} [button] - clicked button (may be null)
         * @param {string} action - delete or undelete
         */
        delete: function (form, button, action) {
            Tickets.submitForm(form, {action: 'ticket/' + action}, function () {
                if (button) button.disabled = true;
                return true;
            }, function (response) {
                Tickets._trigger('tickets_ticket_' + action, [response]);
                if (response.success) {
                    if (response.message) {
                        Tickets.Message.success(response.message);
                    }
                    if (response.data.redirect) {
                        document.location.href = response.data.redirect;
                    }
                } else {
                    Tickets.Message.error(response.message);
                }
                if (button) button.disabled = false;
            });
        },

/**
         * Saves a ticket (draft/save/publish chosen by button name).
         * @param {HTMLFormElement} form
         * @param {HTMLElement} [button] - clicked button (may be null)
         */
        save: function (form, button) {
            Tickets._trigger('tickets_before_ticket_save', [form, button]);
            let action = 'ticket/';
            switch (button ? button.name : '') {
                case 'draft':
                    action += 'draft';
                    break;
                case 'save':
                    action += 'save';
                    break;
                default:
                    action += 'publish';
                    break;
            }

            const setButtonsDisabled = function (disabled) {
                Tickets.findAll('input[type="submit"], input[type="button"]', form).forEach(function (input) {
                    input.disabled = disabled;
                });
            };

            Tickets.submitForm(form, {action: action}, function () {
                setButtonsDisabled(true);
                Tickets.findAll('[data-error]', form).forEach(function (element) {
                    element.textContent = '';
                });
                return true;
            }, function (response) {
                Tickets._trigger('tickets_ticket_save', [response]);
                const createForm = document.querySelector('[data-ticket-form]');

                if (response.success) {
                    if (createForm && createForm.dataset.mode === 'create') {
                        Tickets.autosave.release(createForm);
                    }
                    if (response.message) {
                        Tickets.Message.success(response.message);
                    }
                    if (action == 'ticket/save') {
                        setButtonsDisabled(false);
                        if (response.data && response.data['content']) {
                            const editor = document.querySelector('[data-ticket-editor]');
                            if (editor) {
                                editor.value = response.data['content'];
                            }
                        }
                        Tickets.findAll('[data-upload-list] .file--deleted', form).forEach(function (element) {
                            element.remove();
                        });
                    } else if (response.data && response.data.redirect) {
                        document.location.href = response.data.redirect;
                    }
                } else {
                    setButtonsDisabled(false);
                    Tickets.Message.error(response.message);
                    if (response.data) {
                        for (let index in response.data) {
                            if (!Object.prototype.hasOwnProperty.call(response.data, index)) {
                                continue;
                            }
                            const field = response.data[index];
                            const input = form.querySelector('[name="' + field.field + '"]');
                            let elem = input ? input.parentElement.querySelector('[data-error]') : null;
                            if (!elem) {
                                elem = document.getElementById(field.field + '-error');
                            }
                            if (elem) {
                                elem.textContent = field.message;
                            }
                        }
                    }
                }
            });
        },

/**
         * Toggles subscription to a ticket section.
         * @param {number|string} section - section id
         */
        subscribe: function (section) {
            if (section) {
                Tickets.post({action: 'section/subscribe', section: section}, function (response) {
                    if (response.success) {
                        Tickets.Message.success(response.message);
                    } else {
                        Tickets.Message.error(response.message);
                    }
                });
            }
        }
    },

    comment: {
/**
         * Renders a comment preview via comment/preview.
         * @param {HTMLFormElement} form
         * @param {HTMLElement} [button] - clicked button (may be null)
         * @param {string} [thread_id] - CSS selector of the thread container
         */
        preview: function (form, button, thread_id) {
            thread_id = thread_id || Tickets.threadId(form) || '';
            Tickets._trigger('tickets_before_comment_preview', [form, button]);
            Tickets.submitForm(form, {action: 'comment/preview'}, function () {
                if (button) button.disabled = true;
                return true;
            }, function (response) {
                Tickets._trigger('tickets_comment_preview', [response]);
                if (button) button.disabled = false;
                const placeholder = document.querySelector(thread_id + ' [data-preview-placeholder="comment"]');
                if (response.success) {
                    if (placeholder) {
                        placeholder.innerHTML = response.data.preview;
                        placeholder.style.display = '';
                    }
                    Tickets._prettyPrint();
                } else {
                    Tickets.Message.error(response.message);
                }
            });
            return false;
        },

/**
         * Saves a comment via comment/save and inserts the result.
         * @param {HTMLFormElement} form
         * @param {HTMLElement} [button] - clicked button (may be null)
         * @param {string} [thread_id] - CSS selector of the thread container
         */
        save: function (form, button, thread_id) {
            thread_id = thread_id || Tickets.threadId(form) || '';
            Tickets._trigger('tickets_before_comment_save', [form, button]);
            Tickets.submitForm(form, {action: 'comment/save'}, function () {
                clearInterval(window.timer);
                Tickets.findAll('[data-error]', form).forEach(function (element) {
                    element.textContent = '';
                });
                if (button) button.disabled = true;
                return true;
            }, function (response) {
                if (button) button.disabled = false;
                Tickets._trigger('tickets_comment_save', [response]);
                if (response.success) {
                    Tickets.forms.comment(thread_id, false);
                    const placeholder = document.querySelector(thread_id + ' [data-preview-placeholder="comment"]');
                    if (placeholder) {
                        placeholder.innerHTML = '';
                        placeholder.style.display = 'none';
                    }
                    const editor = form.querySelector('[data-comment-editor]');
                    if (editor) {
                        editor.value = '';
                        Tickets._clearExternalEditor(editor);
                    }
                    Tickets.findAll(thread_id + ' [data-comment-actions] a, ' + thread_id + ' [data-comment-actions] button').forEach(function (link) {
                        link.style.display = '';
                    });

                    // autoPublish = 0
                    if (response.data && !response.data.length && !response.data.comment && response.message) {
                        Tickets.Message.info(response.message);
                    } else if (response.data && response.data.comment) {
                        Tickets.comment.insert(thread_id, response.data.comment);
                        const holder = document.createElement('div');
                        holder.innerHTML = response.data.comment;
                        const inserted = holder.querySelector('[id]');
                        Tickets.utils.goto(inserted ? inserted.id : '');
                    }

                    Tickets.comment.getlist(thread_id);
                    Tickets._prettyPrint();
                } else {
                    Tickets.Message.error(response.message);
                    if (response.data) {
                        const errors = [];
                        for (let index in response.data) {
                            if (!Object.prototype.hasOwnProperty.call(response.data, index)) {
                                continue;
                            }
                            const field = response.data[index];
                            const input = form.querySelector('[name="' + field.field + '"]');
                            let elem = input ? input.parentElement.querySelector('[data-error]') : null;
                            if (!elem) {
                                elem = document.getElementById(field.field + '-error');
                            }
                            if (elem) {
                                elem.textContent = field.message;
                            } else if (field.field && field.message) {
                                errors.push(field.field + ': ' + field.message);
                            }
                        }
                        if (errors.length) {
                            Tickets.Message.error(errors.join('<br/>'));
                        }
                    }
                }
                if (response.data && response.data.captcha) {
                    const captchaInput = form.querySelector('input[name="captcha"]');
                    const captchaLabel = document.querySelector(thread_id + ' [data-captcha-label]');
                    if (captchaInput) {
                        captchaInput.value = '';
                        captchaInput.focus();
                    }
                    if (captchaLabel) {
                        captchaLabel.textContent = response.data.captcha;
                    }
                }
            });
            return false;
        },

/**
         * Polls for new comments in a thread and inserts them,
         * re-polling while the server reports has_more.
         * @param {string} [thread_id] - CSS selector of the thread container
         * @returns {boolean}
         */
        getlist: function (thread_id) {
            thread_id = thread_id || '';
            const form = document.querySelector(thread_id + ' [data-comment-form]');
            const thread = form ? form.querySelector('[name="thread"]') : null;
            if (!thread) {
                return false;
            }
            Tickets.tpanel.start(thread_id);
            const fetchBatch = function () {
                Tickets.post({action: 'comment/getlist', thread: thread.value}, function (response) {
                    const comments = (response.data && response.data.comments) || {};
                    for (let key in comments) {
                        if (Object.prototype.hasOwnProperty.call(comments, key)) {
                            Tickets.comment.insert(thread_id, comments[key], true);
                        }
                    }
                    const root = Tickets.tpanel.root(thread_id);
                    const count = root.querySelectorAll('[data-comment-id]').length;
                    Tickets.findAll('[data-comment-total]', root).forEach(function (element) {
                        element.textContent = count;
                    });

                    // Server bounds each fetch (has_more): keep polling
                    // until the unseen backlog is drained (#255).
                    if (response.data && response.data.has_more && Object.keys(comments).length > 0) {
                        fetchBatch();
                        return;
                    }
                    Tickets.tpanel.stop(thread_id);
                });
            };
            fetchBatch();
            return true;
        },

/**
         * Inserts or replaces a comment HTML node in its thread tree,
         * preserving children when replacing.
         * @param {string|Object} thread_id - container selector, or the HTML string itself
         * @param {string} [data] - comment HTML
         * @param {boolean} [remove] - drop the existing node and re-insert fresh
         */
        insert: function (thread_id, data, remove) {
            if (typeof thread_id === 'object' || (typeof thread_id === 'string' && thread_id.indexOf('<') === 0)) {
                remove = data;
                data = thread_id;
                thread_id = '';
            }
            thread_id = thread_id || '';
            const scope = thread_id ? document.querySelector(thread_id) : document;
            const wrapper = document.createElement('div');
            wrapper.innerHTML = String(data).trim();
            const comment = wrapper.firstElementChild;
            if (!comment) {
                return;
            }
            let parent = comment.getAttribute('data-parent');
            const id = comment.getAttribute('id');
            const exists = id ? document.getElementById(id) : null;
            let children = '';

            if (exists) {
                const newParentID = exists.dataset.newparent;
                if (newParentID) {
                    comment.setAttribute('data-newparent', newParentID);
                }
                if (remove) {
                    const list = exists.querySelector('[data-comment-children]');
                    children = list ? list.innerHTML : '';
                    exists.remove();
                } else {
                    exists.outerHTML = comment.outerHTML;
                    return;
                }
            }

            const commentsRoot = scope.querySelector('[data-comments-list]');
            if (!commentsRoot) {
                return;
            }
            if (!TicketsConfig.thread_tree) {
                if (TicketsConfig.formBefore) {
                    commentsRoot.insertBefore(comment, commentsRoot.firstChild);
                } else {
                    commentsRoot.appendChild(comment);
                }
            } else if (parent == 0 && TicketsConfig.formBefore) {
                commentsRoot.insertBefore(comment, commentsRoot.firstChild);
            } else if (parent == 0) {
                commentsRoot.appendChild(comment);
            } else {
                const pcomm = scope.querySelector('#comment-' + parent);
                if (!pcomm) {
                    commentsRoot.appendChild(comment);
                } else {
                    if (pcomm.dataset.parent != pcomm.dataset.newparent) {
                        parent = pcomm.dataset.newparent;
                        comment.setAttribute('data-newparent', parent);
                    } else if (TicketsConfig.thread_depth) {
                        let level = 0;
                        let ancestor = pcomm.parentElement;
                        while (ancestor) {
                            if (ancestor.dataset && ancestor.dataset.commentId !== undefined) {
                                level++;
                            }
                            ancestor = ancestor.parentElement;
                        }
                        if (level > 0 && level >= (TicketsConfig.thread_depth - 1)) {
                            parent = pcomm.dataset.parent;
                            comment.setAttribute('data-newparent', parent);
                        }
                    }
                    const targetList = scope.querySelector('#comment-' + parent + ' > [data-comment-children]')
                        || scope.querySelector('#comment-' + parent + ' > div > [data-comment-children]');
                    if (targetList) {
                        targetList.appendChild(comment);
                    } else {
                        commentsRoot.appendChild(comment);
                    }
                }
            }

            if (children) {
                const inserted = document.getElementById(id);
                const insertedList = inserted ? inserted.querySelector('[data-comment-children]') : null;
                if (insertedList) {
                    insertedList.innerHTML = children;
                }
            }
        },

/**
         * Toggles subscription to a comment thread.
         * @param {Element} thread - hidden thread input element
         */
        subscribe: function (thread) {
            if (thread) {
                Tickets.post({action: 'comment/subscribe', thread: thread.value}, function (response) {
                    if (response.success) {
                        Tickets.Message.success(response.message);
                    } else {
                        Tickets.Message.error(response.message);
                    }
                });
            }
        }
    },

    author: {
/**
         * Toggles subscription to an author.
         * @param {number|string} author - author id
         */
        subscribe: function (author) {
            if (author) {
                Tickets.post({action: 'author/subscribe', author: author}, function (response) {
                    if (response.success) {
                        Tickets.Message.success(response.message);
                    } else {
                        Tickets.Message.error(response.message);
                    }
                });
            }
        }
    },

    forms: {
/**
         * Opens the comment form as a reply to the given comment.
         * @param {number|string} comment_id
         * @returns {boolean}
         */
        reply: function (comment_id) {
            let thread_id = Tickets.threadId('#comment-' + comment_id);
            const newLink = document.querySelector(thread_id + ' [data-comment-create-link]');
            if (newLink) {
                newLink.style.display = '';
            }

            clearInterval(window.timer);
            const form = document.querySelector(thread_id + ' [data-comment-form]');
            if (!form) {
                return false;
            }
            let time = form.querySelector('[data-comment-time]');
            if (time) {
                time.textContent = '';
            }
            Tickets.findAll(thread_id + ' [data-comment-actions] a, ' + thread_id + ' [data-comment-actions] button').forEach(function (link) {
                link.style.display = '';
            });

            const placeholder = document.querySelector(thread_id + ' [data-preview-placeholder="comment"]');
            if (placeholder) {
                placeholder.style.display = 'none';
            }
            const replyParentInput = form.querySelector('input[name="parent"]');
            const replyIdInput = form.querySelector('input[name="id"]');
            if (replyParentInput) replyParentInput.value = comment_id;
            if (replyIdInput) replyIdInput.value = 0;
            if (!TicketsConfig.thread_tree && !TicketsConfig.enable_editor) {
                const bodyEl = document.querySelector(thread_id + ' #comment-' + comment_id + ' [data-comment-body]');
                const parentText = bodyEl ? bodyEl.textContent.trim() : '';
                if (parentText) {
                    const encoder = document.createElement('div');
                    encoder.textContent = parentText;
                    const quote = '<blockquote>' + encoder.innerHTML + '</blockquote>\n\n';
                    const editor = form.querySelector('textarea[name="text"]');
                    editor.value = quote + editor.value;
                }
            }
            if (typeof Tickets.StartPlupload != 'undefined') {
                Tickets.findAll(thread_id + ' [data-upload-list] [data-file-id]').forEach(function (element) {
                    element.remove();
                });
                if (Tickets.Uploader && Tickets.Uploader.destroy) {
                    Tickets.Uploader.destroy();
                }
                Tickets.StartPlupload();
            }

            const reply = document.querySelector(thread_id + ' #comment-' + comment_id + ' [data-comment-actions]');
            if (reply && reply.parentNode) {
                reply.parentNode.insertBefore(form, reply.nextSibling);
            }
            form.style.display = '';
            if (reply) {
                Tickets.findAll('a, button', reply).forEach(function (link) {
                    link.style.display = 'none';
                });
            }
            let ancestor = reply ? reply.parentElement : null;
            while (ancestor) {
                if (ancestor.dataset && ancestor.dataset.commentId !== undefined) {
                    ancestor.classList.remove('comment--new');
                }
                ancestor = ancestor.parentElement;
            }

            const commentEditor = form.querySelector('[data-comment-editor]');
            if (commentEditor) {
                commentEditor.value = '';
                Tickets._clearExternalEditor(commentEditor);
                commentEditor.focus();
            }
            return false;
        },

/**
         * Resets and shows the comment form for a new top-level comment.
         * @param {string} [thread_id] - CSS selector of the thread container
         * @param {boolean} [focus] - focus the editor afterwards
         * @returns {boolean}
         */
        comment: function (thread_id, focus) {
            if (typeof thread_id === 'boolean' || thread_id === undefined) {
                focus = thread_id;
                thread_id = '';
            }
            thread_id = thread_id || '';
            if (focus !== false) {
                focus = true;
            }
            clearInterval(window.timer);

            const newLink = document.querySelector(thread_id + ' [data-comment-create-link]');
            if (newLink) {
                newLink.style.display = 'none';
            }

            const form = document.querySelector(thread_id + ' [data-comment-form]');
            if (!form) {
                return false;
            }
            let time = form.querySelector('[data-comment-time]');
            if (time) {
                time.textContent = '';
            }
            Tickets.findAll(thread_id + ' [data-comment-actions] a, ' + thread_id + ' [data-comment-actions] button').forEach(function (link) {
                link.style.display = '';
            });

            const placeholder = document.querySelector(thread_id + ' [data-preview-placeholder="comment"]');
            if (placeholder) {
                placeholder.style.display = 'none';
            }
            const parentInput = form.querySelector('input[name="parent"]');
            const idInput = form.querySelector('input[name="id"]');
            if (parentInput) parentInput.value = 0;
            if (idInput) idInput.value = 0;
            if (typeof Tickets.StartPlupload != 'undefined') {
                Tickets.findAll(thread_id + ' [data-upload-list] [data-file-id]').forEach(function (element) {
                    element.remove();
                });
                if (Tickets.Uploader && Tickets.Uploader.destroy) {
                    Tickets.Uploader.destroy();
                }
                Tickets.StartPlupload();
            }
            const formPlaceholder = document.querySelector(thread_id + ' [data-comment-form-placeholder]');
            if (formPlaceholder && formPlaceholder.parentNode) {
                formPlaceholder.parentNode.insertBefore(form, formPlaceholder.nextSibling);
            }
            form.style.display = '';

            const commentEditor = form.querySelector('[data-comment-editor]');
            if (commentEditor) {
                commentEditor.value = '';
                Tickets._clearExternalEditor(commentEditor);
                if (focus) {
                    commentEditor.focus();
                }
            }
            return false;
        },

/**
         * Loads a comment via comment/get and opens the form for editing.
         * @param {number|string} comment_id
         * @returns {boolean}
         */
        edit: function (comment_id) {
            let thread_id = Tickets.threadId('#comment-' + comment_id);
            const newLink = document.querySelector(thread_id + ' [data-comment-create-link]');
            if (newLink) {
                newLink.style.display = '';
            }

            const threadInput = document.querySelector(thread_id + ' [data-comment-form] [name="thread"]');
            const formKeyInput = document.querySelector(thread_id + ' [data-comment-form] [name="form_key"]');
            const thread = threadInput ? threadInput.value : '';
            const form_key = formKeyInput ? formKeyInput.value : '';
            Tickets.post({action: 'comment/get', id: comment_id, thread: thread, form_key: form_key}, function (response) {
                if (!response.success) {
                    Tickets.Message.error(response.message);
                } else {
                    clearInterval(window.timer);
                    Tickets.findAll(thread_id + ' [data-comment-actions] a, ' + thread_id + ' [data-comment-actions] button').forEach(function (link) {
                        link.style.display = '';
                    });
                    const form = document.querySelector(thread_id + ' [data-comment-form]');
                    if (!form) {
                        return;
                    }
                    const placeholder = document.querySelector(thread_id + ' [data-preview-placeholder="comment"]');
                    if (placeholder) {
                        placeholder.style.display = 'none';
                    }
                    const editParentInput = form.querySelector('input[name="parent"]');
                    const editIdInput = form.querySelector('input[name="id"]');
                    if (editParentInput) editParentInput.value = 0;
                    if (editIdInput) editIdInput.value = comment_id;
                    if (typeof Tickets.StartPlupload != 'undefined') {
                        const filesBox = document.querySelector(thread_id + ' [data-comment-files]');
                        if (filesBox && response.data.files) {
                            filesBox.innerHTML = response.data.files;
                        }
                        if (Tickets.Uploader && Tickets.Uploader.destroy) {
                            Tickets.Uploader.destroy();
                        }
                        Tickets.StartPlupload(comment_id);
                    }

                    const reply = document.querySelector(thread_id + ' #comment-' + comment_id + ' [data-comment-actions]');
                    const timeLeft = form.querySelector('[data-comment-time]');

                    if (timeLeft) {
                        timeLeft.textContent = '';
                    }
                    if (reply && reply.parentNode) {
                        reply.parentNode.insertBefore(form, reply.nextSibling);
                    }
                    form.style.display = '';
                    if (reply) {
                        Tickets.findAll('a, button', reply).forEach(function (link) {
                            link.style.display = 'none';
                        });
                    }

                    const commentEditor = form.querySelector('[data-comment-editor]');
                    if (commentEditor) {
                        commentEditor.value = response.data.raw || '';
                        commentEditor.focus();
                    }
                    const nameInput = form.querySelector('[name="name"]');
                    if (response.data.name && nameInput) {
                        nameInput.value = response.data.name;
                    }
                    const emailInput = form.querySelector('[name="email"]');
                    if (response.data.email && emailInput) {
                        emailInput.value = response.data.email;
                    }

                    let time = response.data.time;
                    window.timer = setInterval(function () {
                        if (time > 0) {
                            time -= 1;
                            if (timeLeft) {
                                timeLeft.textContent = Tickets.utils.timer(time);
                            }
                        } else {
                            clearInterval(window.timer);
                            if (timeLeft) {
                                timeLeft.textContent = '';
                            }
                        }
                    }, 1000);
                }
            });

            return false;
        }
    },

    utils: {
        timer: function (diff) {
            const totalDays = Math.floor(diff / (60 * 60 * 24));
            const totalHours = Math.floor(diff / (60 * 60));
            const totalMinutes = Math.floor(diff / (60));
            const totalSeconds = Math.floor(diff);

            const days = totalDays;
            const hours = totalHours - totalDays * 24;
            const minutes = totalMinutes - totalHours * 60;
            const seconds = totalSeconds - totalMinutes * 60;

            const result = [];

            if (hours > 0) {
                result.push(hours ? this.addzero(hours) : '00');
            }
            result.push(minutes ? this.addzero(minutes) : '00');
            result.push(seconds ? this.addzero(seconds) : '00');

            return result.join(':');
        },

        addzero: function (n) {
            return (n < 10) ? '0' + n : n;
        },

        goto: function (id) {
            const element = id ? document.getElementById(id) : null;
            if (element) {
                element.scrollIntoView({behavior: 'smooth', block: 'start'});
            }
        }
    }
};


Tickets.Message = {
    _container: null,
    /**
     * Lazily creates the aria-live toast container.
     * @returns {HTMLElement}
     */
    _ensure: function () {
        if (!this._container) {
            const container = document.createElement('div');
            container.id = 'tickets-messages';
            container.className = 'messages';
            container.setAttribute('aria-live', 'polite');
            container.setAttribute('role', 'status');
            document.body.appendChild(container);
            this._container = container;
        }
        return this._container;
    },
    /**
     * Shows a toast. Message HTML is server-generated (field errors
     * are joined with <br/>), same trust level as the jGrowl era.
     * @param {string} message
     * @param {string} kind - success|error|info (messages__item--<kind>)
     */
    _show: function (message, kind) {
        if (!message) {
            return;
        }
        const box = this._ensure();
        const element = document.createElement('div');
        element.className = 'messages__item messages__item--' + kind;
        element.setAttribute('data-message', '');
        // Server messages may legitimately contain <br/> (field error
        // lists are joined with it); same trust level as jGrowl had.
        element.innerHTML = message;
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'messages__close';
        close.setAttribute('data-action', 'message-close');
        close.textContent = '×';
        close.setAttribute('aria-label', TicketsConfig.close_all_message || 'Close');
        close.addEventListener('click', function () {
            element.remove();
            Tickets.Message._syncCloser();
        });
        element.appendChild(close);
        box.appendChild(element);
        setTimeout(function () {
            if (element.parentNode) {
                element.remove();
            }
            Tickets.Message._syncCloser();
        }, 6000);
        this._syncCloser();
    },
    /** Shows the close-all button while more than one toast is open. */
    _syncCloser: function () {
        if (!this._container) {
            return;
        }
        let closer = this._container.querySelector('[data-messages-close-all]');
        const toasts = this._container.querySelectorAll('[data-message]').length;
        if (toasts > 1 && !closer) {
            closer = document.createElement('button');
            closer.type = 'button';
            closer.className = 'messages__close-all';
            closer.setAttribute('data-messages-close-all', '');
            closer.textContent = TicketsConfig.close_all_message || 'Close all';
            const self = this;
            closer.addEventListener('click', function () {
                self.close();
            });
            this._container.appendChild(closer);
        } else if (toasts <= 1 && closer) {
            closer.remove();
        }
    },
    /** @param {string} message */
    success: function (message) {
        this._show(message, 'success');
    },
    /** @param {string} message */
    error: function (message) {
        this._show(message, 'error');
    },
    /** @param {string} message */
    info: function (message) {
        this._show(message, 'info');
    },
    /** Dismisses all toasts. */
    close: function () {
        if (this._container) {
            this._container.innerHTML = '';
        }
    }
};


Tickets.Vote = {

    comment: {
        /**
         * Votes for a comment. Holder is the [data-vote-target] element.
         * @param {HTMLElement} link - the clicked vote button
         * @param {HTMLElement|string|number} holder - vote container, or legacy id
         * @param {number|string} [id] - comment id (legacy signature)
         * @param {number} [value] - 1|-1 (legacy signature)
         */
        vote: function (link, holder, id, value) {
            if (value === undefined) {
                value = id;
                id = holder;
                holder = link.closest ? link.closest('[data-vote-target]') : null;
            }
            if (!holder || holder.classList.contains('vote--inactive')) {
                return false;
            }
            const rating = holder.querySelector('[data-vote-value]');
            Tickets.post({action: 'comment/vote', id: id, value: value}, function (response) {
                if (response.success) {
                    link.classList.add('vote__button--voted');
                    holder.classList.remove('vote--active');
                    holder.classList.add('vote--inactive');
                    if (rating) {
                        rating.textContent = response.data.rating;
                        rating.setAttribute('title', response.data.title);
                        rating.classList.remove('vote__value--positive', 'vote__value--negative');
                        if (response.data.status == 1) {
                            rating.classList.add('vote__value--positive');
                        } else if (response.data.status == -1) {
                            rating.classList.add('vote__value--negative');
                        }
                    }
                } else {
                    Tickets.Message.error(response.message);
                }
            });

            return true;
        }
    },
    ticket: {
        /**
         * Votes for a ticket. Holder is the [data-vote-target] element.
         * @param {HTMLElement} link - the clicked vote button
         * @param {HTMLElement|string|number} holder - vote container, or legacy id
         * @param {number|string} [id] - ticket id (legacy signature)
         * @param {number} [value] - 1|-1|0 (legacy signature)
         */
        vote: function (link, holder, id, value) {
            if (value === undefined) {
                value = id;
                id = holder;
                holder = link.closest ? link.closest('[data-vote-target]') : null;
            }
            if (!holder || holder.classList.contains('vote--inactive')) {
                return false;
            }
            Tickets.post({action: 'ticket/vote', id: id, value: value}, function (response) {
                if (response.success) {
                    link.classList.add('vote__button--voted');
                    holder.classList.remove('vote--active');
                    holder.classList.add('vote--inactive');
                    let rating = holder.querySelector('[data-vote-value]');
                    if (!rating) {
                        // Active state renders the refrain button in
                        // place of the value; create the value span
                        // now (CSS shows it in the inactive state).
                        rating = document.createElement('span');
                        rating.className = 'vote__value';
                        rating.setAttribute('data-vote-value', '');
                        const refrain = holder.querySelector('.vote__button--refrain');
                        if (refrain) {
                            holder.insertBefore(rating, refrain);
                        } else {
                            holder.insertBefore(rating, link);
                        }
                    }
                    rating.textContent = response.data.rating;
                    rating.setAttribute('title', response.data.title);
                    rating.classList.remove('vote__value--positive', 'vote__value--negative');
                    if (response.data.status == 1) {
                        rating.classList.add('vote__value--positive');
                    } else if (response.data.status == -1) {
                        rating.classList.add('vote__value--negative');
                    }
                } else {
                    Tickets.Message.error(response.message);
                }
            });

            return true;
        }
    }
};


Tickets.Star = {

    comment: {
        /**
         * Toggles a star on a comment author.
         * @param {HTMLElement} link - the clicked star button
         * @param {HTMLElement|string|number} holder - star container, or legacy id
         * @param {number|string} [id] - comment id (legacy signature)
         */
        star: function (link, holder, id) {
            if (id === undefined) {
                id = holder;
            }
            Tickets.post({action: 'comment/star', id: id}, function (response) {
                if (response.success) {
                    const stared = link.dataset.state !== 'stared';
                    link.dataset.state = stared ? 'stared' : 'unstared';
                    link.classList.toggle('star__button--stared', stared);
                    link.classList.toggle('star__button--unstared', !stared);
                } else {
                    Tickets.Message.error(response.message);
                }
            });

            return true;
        }
    },
    ticket: {
        /**
         * Toggles a star on a ticket.
         * @param {HTMLElement} link - the clicked star button
         * @param {HTMLElement|string|number} holder - star container, or legacy id
         * @param {number|string} [id] - ticket id (legacy signature)
         */
        star: function (link, holder, id) {
            if (id === undefined) {
                id = holder;
                holder = link.closest ? link.closest('[data-star-target]') : null;
            }
            const count = holder ? holder.querySelector('[data-star-count]') : null;
            Tickets.post({action: 'ticket/star', id: id}, function (response) {
                if (response.success) {
                    const stared = link.dataset.state !== 'stared';
                    link.dataset.state = stared ? 'stared' : 'unstared';
                    link.classList.toggle('star__button--stared', stared);
                    link.classList.toggle('star__button--unstared', !stared);
                    if (count) {
                        count.textContent = response.data.stars;
                    }
                } else {
                    Tickets.Message.error(response.message);
                }
            });

            return true;
        }
    }
};



/**
 * CSS selector for the comments thread containing an element.
 * @param {Element} element
 * @returns {string} `#thread-id` or an empty string
 */
Tickets.threadId = function (element) {
    if (typeof element === 'string') {
        element = document.querySelector(element);
    }
    const holder = element && element.closest ? element.closest('[data-thread]') : null;
    const id = holder ? holder.id : '';
    if (!id) {
        return '';
    }
    return '#' + String(id).replace(/^#/, '');
};

Tickets.tpanel = {
    wrapper: '[data-tpanel]',
    refresh: '[data-action="tpanel-refresh"]',
    new_comments: '[data-action="tpanel-new"]',
    class_new: 'comment--new',

    /**
     * @param {string} [thread_id]
     * @returns {Element|null} thread element, or the first thread when empty
     */
    root: function (thread_id) {
        return thread_id ? document.querySelector(thread_id) : document.querySelector('[data-thread]');
    },

    /**
     * @param {string} [thread_id]
     * @returns {Element[]} affected thread roots (all threads when empty)
     */
    _roots: function (thread_id) {
        if (thread_id) {
            const root = document.querySelector(thread_id);
            return root ? [root] : [];
        }
        return Tickets.findAll('[data-thread]');
    },

/**
     * Binds the tpanel refresh/new-comments controls once.
     */
    initialize: function () {
        if (TicketsConfig.tpanel) {
            Tickets.findAll(this.wrapper).forEach(function (element) {
                element.style.display = 'block';
            });
            this.stop('');
        }

        document.addEventListener('click', function (event) {
            const refreshEl = event.target.closest ? event.target.closest(Tickets.tpanel.refresh) : null;
            if (!refreshEl) {
                return;
            }
            let thread_id = Tickets.threadId(refreshEl);
            Tickets.findAll('.' + Tickets.tpanel.class_new, Tickets.tpanel.root(thread_id)).forEach(function (element) {
                element.classList.remove(Tickets.tpanel.class_new);
            });
            Tickets.comment.getlist(thread_id);
        });

        document.addEventListener('click', function (event) {
            const newEl = event.target.closest ? event.target.closest(Tickets.tpanel.new_comments) : null;
            if (!newEl) {
                return;
            }
            let thread_id = Tickets.threadId(newEl);
            let elem = Tickets.tpanel.root(thread_id).querySelector('.' + Tickets.tpanel.class_new);
            if (!elem) {
                return;
            }
            elem.scrollIntoView({behavior: 'smooth', block: 'start'});
            setTimeout(function () {
                elem.classList.remove(Tickets.tpanel.class_new);
            }, 1000);

            const count = parseInt(newEl.textContent, 10);
            if (count > 1) {
                newEl.textContent = count - 1;
            } else {
                newEl.textContent = '';
                newEl.style.display = 'none';
            }
        });
    },

    /** Marks the refresh control of the thread(s) as loading. */
    start: function (thread_id) {
        thread_id = thread_id || '';
        this._roots(thread_id).forEach(function (root) {
            const refresh = root.querySelector(Tickets.tpanel.refresh);
            if (refresh) {
                refresh.classList.add('tpanel__refresh--loading');
            }
        });
    },

    /** Stops the spinner and syncs the new-comments badge count. */
    stop: function (thread_id) {
        thread_id = thread_id || '';
        const self = this;
        this._roots(thread_id).forEach(function (root) {
            const count = root.querySelectorAll('.' + self.class_new).length;
            const badge = root.querySelector(self.new_comments);
            if (badge) {
                if (count > 0) {
                    badge.textContent = count;
                    badge.style.display = '';
                } else {
                    badge.style.display = 'none';
                }
            }
            const refresh = root.querySelector(self.refresh);
            if (refresh) {
                refresh.classList.remove('tpanel__refresh--loading');
            }
        });
    }

};
if (typeof TicketsConfig != 'undefined') {
    Tickets.initialize();
    Tickets.tpanel.initialize();
}
