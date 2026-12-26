Tickets3.comment = {
/**
         * Renders a comment preview via comment/preview.
         * @param {HTMLFormElement} form
         * @param {HTMLElement} [button] - clicked button (may be null)
         * @param {string} [thread_id] - CSS selector of the thread container
         */
        preview: function (form, button, thread_id) {
            thread_id = thread_id || Tickets3.threadId(form) || '';
            Tickets3._trigger('tickets3_before_comment_preview', [form, button]);
            Tickets3.submitForm(form, {action: 'comment/preview'}, function () {
                if (button) button.disabled = true;
                return true;
            }, function (response) {
                Tickets3._trigger('tickets3_comment_preview', [response]);
                if (button) button.disabled = false;
                const placeholder = document.querySelector(thread_id + ' [data-preview-placeholder="comment"]');
                if (response.success) {
                    if (placeholder) {
                        placeholder.innerHTML = response.data.preview;
                        placeholder.style.display = '';
                    }
                    Tickets3._prettyPrint();
                } else {
                    Tickets3.Message.error(response.message);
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
            thread_id = thread_id || Tickets3.threadId(form) || '';
            Tickets3._trigger('tickets3_before_comment_save', [form, button]);
            Tickets3.submitForm(form, {action: 'comment/save'}, function () {
                clearInterval(form._tickets3Timer);
                Tickets3.findAll('[data-error]', form).forEach(function (element) {
                    element.textContent = '';
                });
                if (button) button.disabled = true;
                return true;
            }, function (response) {
                if (button) button.disabled = false;
                Tickets3._trigger('tickets3_comment_save', [response]);
                if (response.success) {
                    Tickets3.forms.comment(thread_id, false);
                    const placeholder = document.querySelector(thread_id + ' [data-preview-placeholder="comment"]');
                    if (placeholder) {
                        placeholder.innerHTML = '';
                        placeholder.style.display = 'none';
                    }
                    const editor = form.querySelector('[data-comment-editor]');
                    if (editor) {
                        editor.value = '';
                        Tickets3._clearExternalEditor(editor);
                    }
                    Tickets3.findAll(thread_id + ' [data-comment-actions] a, ' + thread_id + ' [data-comment-actions] button').forEach(function (link) {
                        link.style.display = '';
                    });

                    // autoPublish = 0
                    if (response.data && !response.data.length && !response.data.comment && response.message) {
                        Tickets3.Message.info(response.message);
                    } else if (response.data && response.data.comment) {
                        Tickets3.comment.insert(thread_id, response.data.comment);
                        const holder = document.createElement('div');
                        holder.innerHTML = response.data.comment;
                        const inserted = holder.querySelector('[id]');
                        Tickets3.utils.goto(inserted ? inserted.id : '');
                    }

                    Tickets3.comment.getlist(thread_id);
                    Tickets3._prettyPrint();
                } else {
                    Tickets3.Message.error(response.message);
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
                                elem = form.querySelector('#' + field.field + '-error');
                            }
                            if (elem) {
                                elem.textContent = field.message;
                            } else if (field.field && field.message) {
                                errors.push(field.field + ': ' + field.message);
                            }
                        }
                        if (errors.length) {
                            Tickets3.Message.error(errors.join('<br/>'));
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
         * @param {{silent?: boolean, done?: Function}} [options]
         * @returns {boolean}
         */
        getlist: function (thread_id, options) {
            thread_id = thread_id || '';
            options = options || {};
            const silent = !!options.silent;
            const done = typeof options.done === 'function' ? options.done : function () {};
            const form = document.querySelector(thread_id + ' [data-comment-form]');
            const thread = form ? form.querySelector('[name="thread"]') : null;
            if (!thread) {
                done();
                return false;
            }
            let anchor = null;
            const isComposing = function () {
                return !!(form && document.activeElement && form.contains(document.activeElement));
            };
            const captureAnchor = function () {
                if (anchor) {
                    return;
                }
                if (form && (isComposing() || form.closest('[data-comment-id]'))) {
                    anchor = {kind: 'form', top: form.getBoundingClientRect().top};
                    return;
                }
                if (!silent) {
                    return;
                }
                const root = Tickets3.tpanel.root(thread_id);
                if (!root) {
                    return;
                }
                const nodes = root.querySelectorAll('[data-comment-id]');
                for (let i = 0; i < nodes.length; i++) {
                    const rect = nodes[i].getBoundingClientRect();
                    if (rect.bottom > 0 && nodes[i].id) {
                        anchor = {kind: 'comment', id: nodes[i].id, top: rect.top};
                        return;
                    }
                }
            };
            const hostWillChange = function (comments) {
                if (!form) {
                    return false;
                }
                let node = form.closest('[data-comment-id]');
                while (node) {
                    const id = node.getAttribute('data-comment-id');
                    if (id && Object.prototype.hasOwnProperty.call(comments, id)) {
                        return true;
                    }
                    node = node.parentElement ? node.parentElement.closest('[data-comment-id]') : null;
                }
                return false;
            };
            const parkForm = function () {
                const placeholder = document.querySelector(thread_id + ' [data-comment-form-placeholder]');
                const text = form.querySelector('textarea[name="text"]');
                const host = form.closest('[data-comment-id]');
                const state = {
                    hostId: host ? host.getAttribute('data-comment-id') : '',
                    text: text ? text.value : '',
                    focused: form.contains(document.activeElement)
                };
                if (placeholder && placeholder.parentNode) {
                    placeholder.parentNode.insertBefore(form, placeholder.nextSibling);
                }
                return state;
            };
            const restoreForm = function (state) {
                if (!state) {
                    return;
                }
                if (state.hostId) {
                    const actions = document.querySelector(
                        thread_id + ' #comment-' + state.hostId + ' [data-comment-actions]'
                    );
                    if (actions && actions.parentNode) {
                        actions.parentNode.insertBefore(form, actions.nextSibling);
                        Tickets3.findAll('a, button', actions).forEach(function (link) {
                            link.style.display = 'none';
                        });
                    }
                }
                const text = form.querySelector('textarea[name="text"]');
                if (text) {
                    text.value = state.text;
                    if (state.focused) {
                        text.focus({preventScroll: true});
                    }
                }
            };
            if (!silent) {
                Tickets3.tpanel.start(thread_id);
            }
            const finish = function () {
                if (anchor && anchor.kind === 'form' && form && document.body.contains(form)) {
                    const delta = form.getBoundingClientRect().top - anchor.top;
                    if (delta) {
                        window.scrollBy(0, delta);
                    }
                } else if (anchor && anchor.kind === 'comment') {
                    const node = document.getElementById(anchor.id);
                    if (node) {
                        const delta = node.getBoundingClientRect().top - anchor.top;
                        if (delta) {
                            window.scrollBy(0, delta);
                        }
                    }
                }
                if (isComposing()) {
                    const active = document.activeElement;
                    if (active && typeof active.focus === 'function') {
                        active.focus({preventScroll: true});
                    }
                }
                Tickets3.tpanel.stop(thread_id);
                done();
            };
            const fetchBatch = function () {
                Tickets3.post({action: 'comment/getlist', thread: thread.value}, function (response) {
                    const comments = (response.data && response.data.comments) || {};
                    if (Object.keys(comments).length > 0) {
                        captureAnchor();
                    }
                    const parked = hostWillChange(comments) ? parkForm() : null;
                    for (let key in comments) {
                        if (!Object.prototype.hasOwnProperty.call(comments, key)) {
                            continue;
                        }
                        Tickets3.comment.insert(thread_id, comments[key], true);
                    }
                    restoreForm(parked);
                    const root = Tickets3.tpanel.root(thread_id);
                    if (root) {
                        const count = root.querySelectorAll('[data-comment-id]').length;
                        Tickets3.findAll('[data-comment-total]', root).forEach(function (element) {
                            element.textContent = count;
                        });
                    }

                    // Server bounds each fetch (has_more): keep polling
                    // until the unseen backlog is drained (#255).
                    if (response.data && response.data.has_more && Object.keys(comments).length > 0) {
                        fetchBatch();
                        return;
                    }
                    finish();
                });
            };
            fetchBatch();
            return true;
        },

        /**
         * Starts optional thread polling from Tickets3Config.commentPoll.
         * Interval is in seconds. Hidden tabs pause the timer.
         */
        poll: function () {
            const map = Tickets3Config.commentPoll || {};
            const selectors = Object.keys(map);
            if (!selectors.length || !Tickets3Config.tpanel) {
                return;
            }
            const busy = {};
            const timers = {};
            const tick = function (selector) {
                if (document.hidden || busy[selector]) {
                    return;
                }
                busy[selector] = true;
                Tickets3.comment.getlist(selector, {
                    silent: true,
                    done: function () {
                        busy[selector] = false;
                    }
                });
            };
            const stopAll = function () {
                selectors.forEach(function (selector) {
                    if (timers[selector]) {
                        clearInterval(timers[selector]);
                        timers[selector] = 0;
                    }
                });
            };
            const startAll = function () {
                selectors.forEach(function (selector) {
                    const seconds = parseInt(map[selector], 10);
                    if (!seconds || seconds < 1 || timers[selector]) {
                        return;
                    }
                    timers[selector] = setInterval(function () {
                        tick(selector);
                    }, seconds * 1000);
                });
            };
            startAll();
            document.addEventListener('visibilitychange', function () {
                if (document.hidden) {
                    stopAll();
                    return;
                }
                selectors.forEach(tick);
                startAll();
            });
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
                    const inserted = document.getElementById(id);
                    if (inserted && window.Tickets3 && Tickets3.mentions) {
                        Tickets3.mentions.linkify(inserted);
                    }
                    return;
                }
            }

            const commentsRoot = scope.querySelector('[data-comments-list]');
            if (!commentsRoot) {
                return;
            }
            if (!Tickets3Config.thread_tree) {
                if (Tickets3Config.formBefore) {
                    commentsRoot.insertBefore(comment, commentsRoot.firstChild);
                } else {
                    commentsRoot.appendChild(comment);
                }
            } else if (parent == 0 && Tickets3Config.formBefore) {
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
                    } else if (Tickets3Config.thread_depth) {
                        let level = 0;
                        let ancestor = pcomm.parentElement;
                        while (ancestor) {
                            if (ancestor.dataset && ancestor.dataset.commentId !== undefined) {
                                level++;
                            }
                            ancestor = ancestor.parentElement;
                        }
                        if (level > 0 && level >= (Tickets3Config.thread_depth - 1)) {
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
            if (window.Tickets3 && Tickets3.mentions && typeof Tickets3.mentions.linkify === 'function') {
                Tickets3.mentions.linkify(comment);
            }
        },

/**
         * Toggles subscription to a comment thread.
         * @param {Element} thread - hidden thread input element
         */
        subscribe: function (thread) {
            if (thread) {
                Tickets3.post({action: 'comment/subscribe', thread: thread.value}, function (response) {
                    if (response.success) {
                        Tickets3.Message.success(response.message);
                    } else {
                        Tickets3.Message.error(response.message);
                    }
                });
            }
        }
    };
