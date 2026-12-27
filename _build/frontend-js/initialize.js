/**
 * Registers all delegated listeners and first-load DOM setup
 * (editor toolbars, timers, autosave, comment counts).
 */
Tickets3.initialize = function () {
        // Optional syntax highlighting, loaded lazily (was $.getScript).
        if (typeof window['prettyPrint'] != 'function') {
            const script = document.createElement('script');
            script.src = Tickets3Config.jsUrl + 'lib/prettify/prettify.js';
            script.onload = function () {
                Tickets3._prettyPrint();
            };
            document.head.appendChild(script);
            const link = document.createElement('link');
            link.rel = 'stylesheet';
            link.type = 'text/css';
            link.href = Tickets3Config.jsUrl + 'lib/prettify/prettify.css';
            document.head.appendChild(link);
        }

        const delegate = function (types, selector, handler) {
            Tickets3._on(types, selector, handler);
        };

        // Forms listeners
        delegate('click', '[data-preview-placeholder] a', function (e) {
            e.preventDefault();
            e.stopPropagation();
        });
        delegate('change', '[data-action="subscribe-thread"]', function () {
            let thread_id = Tickets3.threadId(this);
            const threadInput = Tickets3.findOne(thread_id + ' [name="thread"]');
            Tickets3.comment.subscribe(threadInput);
        });
        delegate('change', '[data-action="subscribe-section"]', function () {
            Tickets3.ticket.subscribe(this.dataset.id);
        });
        delegate('change', '[data-action="subscribe-author"]', function () {
            Tickets3.author.subscribe(this.dataset.id);
        });
        delegate('submit', '[data-ticket-form]', function (e) {
            e.preventDefault();
            e.stopPropagation();
            Tickets3.ticket.save(this, this.querySelector('[type="submit"]'));
        });
        delegate('submit', '[data-comment-form]', function (e) {
            e.preventDefault();
            e.stopPropagation();
            Tickets3.comment.save(this, this.querySelector('[type="submit"]'), Tickets3.threadId(this));
        });
        // Preview and submit
        delegate('click', '[data-ticket-form] [data-action="ticket-preview"]', function (e) {
            Tickets3.ticket.preview(this.form, this);
            e.preventDefault();
            e.stopPropagation();
        });
        delegate('click', '[data-ticket-form] [data-action="ticket-save"]', function (e) {
            Tickets3.ticket.save(this.form, this);
            e.preventDefault();
            e.stopPropagation();
        });
        // Delete
        delegate('click', '[data-ticket-form] [data-action="ticket-delete"]', function (e) {
            const confirm_text = this.getAttribute('data-confirm');
            const param = this.dataset.value;
            if (confirm(confirm_text)) {
                Tickets3.ticket.delete(this.form, this, param);
            }
            e.preventDefault();
            e.stopPropagation();
        });
        delegate('click', '[data-comment-form] [data-action="comment-preview"], [data-comment-form] [data-action="comment-save"]', function (e) {
            let thread_id = Tickets3.threadId(this);
            if (this.dataset.action === 'comment-preview') {
                Tickets3.comment.preview(this.form, this, thread_id);
            } else {
                Tickets3.comment.save(this.form, this, thread_id);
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
            Tickets3.forms.comment(Tickets3.threadId(this));
            e.preventDefault();
            e.stopPropagation();
        });
        delegate('click', '[data-action="reply"], [data-action="edit"]', function (e) {
            const commentEl = this.closest('[data-comment-id]');
            const id = commentEl ? commentEl.dataset.commentId : null;
            if (this.dataset.action === 'reply') {
                Tickets3.forms.reply(id);
            } else if (this.dataset.action === 'edit') {
                Tickets3.forms.edit(id);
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
            if (target && Tickets3.Vote[target]) {
                Tickets3.Vote[target].vote(this, holder, id, value);
            }
            e.preventDefault();
            e.stopPropagation();
        });
        // Stars
        delegate('click', '[data-action="star"]', function (e) {
            const holder = this.closest('[data-star-target]');
            const target = holder ? holder.dataset.starTarget : '';
            const id = this.dataset.id;
            if (target && Tickets3.Star[target]) {
                Tickets3.Star[target].star(this, holder, id);
            }
            e.preventDefault();
            e.stopPropagation();
        });

        const initEditor = function (textarea, settings) {
            if (textarea && window.Tickets3Editor) {
                Tickets3Editor.init(textarea, settings || {});
            }
        };

        const initDomReady = function () {
            if (Tickets3Config.enable_editor == true) {
                Tickets3.findAll('[data-ticket-editor]').forEach(function (textarea) {
                    initEditor(textarea, Tickets3Config.editor && Tickets3Config.editor.ticket);
                });
                Tickets3.findAll('[data-thread]').forEach(function (thread) {
                    const textarea = thread.querySelector('[data-comment-form] textarea');
                    if (textarea) {
                        initEditor(textarea, Tickets3Config.editor && Tickets3Config.editor.comment);
                    }
                });
            }

            if (Tickets3Config.mentions && window.Tickets3 && Tickets3.mentions) {
                Tickets3.findAll('[data-ticket-editor]').forEach(function (textarea) {
                    Tickets3.mentions.initAutocomplete(textarea);
                });
                Tickets3.findAll('[data-thread]').forEach(function (thread) {
                    const textarea = thread.querySelector('[data-comment-form] textarea');
                    if (textarea) {
                        Tickets3.mentions.initAutocomplete(textarea);
                    }
                });
            }

            Tickets3.findAll('[data-thread]').forEach(function (thread) {
                const count = thread.querySelectorAll('[data-comment-id]').length;
                Tickets3.findAll('[data-comment-total]', thread).forEach(function (element) {
                    element.textContent = count;
                });
            });

            if (window.location.hash === '#comments' || window.location.hash === '#first_unread') {
                let target = document.querySelector('[data-first-unread]');
                if (!target) {
                    target = document.querySelector('[data-comment-new]') || document.querySelector('.comment--new');
                }
                if (!target) {
                    target = document.querySelector('[data-comments-list]');
                }
                if (target) {
                    Tickets3.utils.goto(target.id || 'comments');
                }
            }

            Tickets3.findAll('[data-ticket-form]').forEach(function (ticketForm) {
                if (ticketForm.dataset.mode === 'create') {
                    Tickets3.autosave.init(ticketForm);
                }
            });

            // Auto hide new comment button
            Tickets3.findAll('[data-thread]').forEach(function (thread) {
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
            let thread_id = Tickets3.threadId(this);
            const id = this.dataset.id;
            let parent = this.dataset.parent;
            if (parent && id) {
                Tickets3.utils.goto('comment-' + parent);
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
                Tickets3.utils.goto('comment-' + child);
            }
            this.dataset.child = '';
            if (this.parentElement) {
                this.parentElement.style.display = 'none';
            }
            e.preventDefault();
            e.stopPropagation();
        });
    };
