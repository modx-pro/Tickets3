Tickets3.Message = {
    _container: null,
    /**
     * Lazily creates the aria-live toast container.
     * @returns {HTMLElement}
     */
    _ensure: function () {
        if (!this._container) {
            const container = document.createElement('div');
            container.id = 'tickets3-messages';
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
        close.setAttribute('aria-label', Tickets3Config.close_all_message || 'Close');
        close.addEventListener('click', function () {
            element.remove();
            Tickets3.Message._syncCloser();
        });
        element.appendChild(close);
        box.appendChild(element);
        setTimeout(function () {
            if (element.parentNode) {
                element.remove();
            }
            Tickets3.Message._syncCloser();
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
            closer.textContent = Tickets3Config.close_all_message || 'Close all';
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
