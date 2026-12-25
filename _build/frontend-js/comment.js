Tickets.comment = {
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
                clearInterval(form._ticketsTimer);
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
                                elem = form.querySelector('#' + field.field + '-error');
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
    };
