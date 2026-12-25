Tickets.forms = {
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

            clearInterval(form._ticketsTimer);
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
            clearInterval(form._ticketsTimer);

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
                    clearInterval(form._ticketsTimer);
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
                    form._ticketsTimer = setInterval(function () {
                        if (time > 0) {
                            time -= 1;
                            if (timeLeft) {
                                timeLeft.textContent = Tickets.utils.timer(time);
                            }
                        } else {
                            clearInterval(form._ticketsTimer);
                            if (timeLeft) {
                                timeLeft.textContent = '';
                            }
                        }
                    }, 1000);
                }
            });

            return false;
        }
    };
