Tickets3.tpanel = {
    wrapper: '[data-tpanel]',
    refresh: '[data-action="tpanel-refresh"]',
    new_comments: '[data-action="tpanel-new"]',
    class_new: 'comment--new',
    selector_new: '[data-comment-new], .comment--new',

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
        return Tickets3.findAll('[data-thread]');
    },

/**
     * Binds the tpanel refresh/new-comments controls once.
     */
    initialize: function () {
        if (Tickets3Config.tpanel) {
            Tickets3.findAll(this.wrapper).forEach(function (element) {
                element.style.display = 'block';
            });
            this.stop('');
        }

        document.addEventListener('click', function (event) {
            const refreshEl = event.target.closest ? event.target.closest(Tickets3.tpanel.refresh) : null;
            if (!refreshEl) {
                return;
            }
            let thread_id = Tickets3.threadId(refreshEl);
            Tickets3.findAll(Tickets3.tpanel.selector_new, Tickets3.tpanel.root(thread_id)).forEach(function (element) {
                element.classList.remove(Tickets3.tpanel.class_new);
                element.removeAttribute('data-comment-new');
            });
            Tickets3.comment.getlist(thread_id);
        });

        document.addEventListener('click', function (event) {
            const newEl = event.target.closest ? event.target.closest(Tickets3.tpanel.new_comments) : null;
            if (!newEl) {
                return;
            }
            let thread_id = Tickets3.threadId(newEl);
            let elem = Tickets3.tpanel.root(thread_id).querySelector(Tickets3.tpanel.selector_new);
            if (!elem) {
                return;
            }
            elem.scrollIntoView({behavior: 'smooth', block: 'start'});
            setTimeout(function () {
                elem.classList.remove(Tickets3.tpanel.class_new);
                elem.removeAttribute('data-comment-new');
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
            const refresh = root.querySelector(Tickets3.tpanel.refresh);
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
            const count = root.querySelectorAll(self.selector_new).length;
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
