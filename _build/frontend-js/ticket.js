Tickets3.ticket = {
/**
         * Renders a ticket preview via ticket/preview.
         * @param {HTMLFormElement} form
         * @param {HTMLElement} [button] - clicked button (may be null)
         */
        preview: function (form, button) {
            Tickets3._trigger('tickets3_before_ticket_preview', [form, button]);
            Tickets3.submitForm(form, {action: 'ticket/preview'}, function () {
                if (button) button.disabled = true;
                return true;
            }, function (response) {
                Tickets3._trigger('tickets3_ticket_preview', [response]);
                const element = form.querySelector('[data-preview-placeholder="ticket"]');
                if (element) {
                    if (response.success) {
                        element.innerHTML = response.data.preview;
                        element.style.display = '';
                        Tickets3._prettyPrint();
                    } else {
                        element.innerHTML = '';
                        element.style.display = 'none';
                        Tickets3.Message.error(response.message);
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
            Tickets3.submitForm(form, {action: 'ticket/' + action}, function () {
                if (button) button.disabled = true;
                return true;
            }, function (response) {
                Tickets3._trigger('tickets3_ticket_' + action, [response]);
                if (response.success) {
                    if (response.message) {
                        Tickets3.Message.success(response.message);
                    }
                    if (response.data.redirect) {
                        document.location.href = response.data.redirect;
                    }
                } else {
                    Tickets3.Message.error(response.message);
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
            Tickets3._trigger('tickets3_before_ticket_save', [form, button]);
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
                Tickets3.findAll('input[type="submit"], input[type="button"]', form).forEach(function (input) {
                    input.disabled = disabled;
                });
            };

            Tickets3.submitForm(form, {action: action}, function () {
                setButtonsDisabled(true);
                Tickets3.findAll('[data-error]', form).forEach(function (element) {
                    element.textContent = '';
                });
                return true;
            }, function (response) {
                Tickets3._trigger('tickets3_ticket_save', [response]);
                if (response.success) {
                    if (form.dataset.mode === 'create') {
                        Tickets3.autosave.release(form);
                    }
                    if (response.message) {
                        Tickets3.Message.success(response.message);
                    }
                    if (action == 'ticket/save') {
                        setButtonsDisabled(false);
                        if (response.data && response.data['content']) {
                            const editor = form.querySelector('[data-ticket-editor]');
                            if (editor) {
                                editor.value = response.data['content'];
                            }
                        }
                        Tickets3.findAll('[data-upload-list] .file--deleted', form).forEach(function (element) {
                            element.remove();
                        });
                    } else if (response.data && response.data.redirect) {
                        document.location.href = response.data.redirect;
                    }
                } else {
                    setButtonsDisabled(false);
                    Tickets3.Message.error(response.message);
                    if (response.data) {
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
                Tickets3.post({action: 'section/subscribe', section: section}, function (response) {
                    if (response.success) {
                        Tickets3.Message.success(response.message);
                    } else {
                        Tickets3.Message.error(response.message);
                    }
                });
            }
        }
    };
