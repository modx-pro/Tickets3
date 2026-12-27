/**
 * Vanilla textarea toolbar editor replacing jquery.markitup.js (#259).
 *
 * Interprets the existing `tickets3.editor_config.ticket` /
 * `tickets3.editor_config.comment` settings format unchanged:
 * markupSet entries with openWith/closeWith, multiline lists,
 * openBlockWith/closeBlockWith, replaceWith, placeHolder, keyboard
 * shortcuts (`key`) and prompt tokens `[![label:!:default]!]`
 * (shown as an inline popover instead of window.prompt()).
 * Alt-key variants `((a|!|b))` resolve to the first branch.
 * `dropMenu` submenus are supported (click opens a list of items that
 * apply the same openWith/closeWith/replaceWith rules). Function values
 * for any markup part (openWith: function(markItUp) {...}) are executed
 * in the browser and their string result is used. Both features are
 * available only in this built-in editor.
 */
(function (window, document) {
    'use strict';

    const PROMPT_RE = /\[!\[([\s\S]*?)\]!\]/g;

    /**
     * Collects unique [![label:!:default]!] prompt tokens from
     * markup parts, in order of first appearance.
     * @param {Array} parts - raw markup part values
     * @returns {Array<{token: string, label: string, value: string}>}
     */
    function collectPrompts(parts) {
        const prompts = [];
        const seen = {};
        parts.forEach(function (part) {
            if (!part) {
                return;
            }
            let match;
            PROMPT_RE.lastIndex = 0;
            while ((match = PROMPT_RE.exec(part)) !== null) {
                if (!seen[match[0]]) {
                    seen[match[0]] = true;
                    const split = match[1].split(':!:');
                    prompts.push({
                        token: match[0],
                        label: split[0],
                        value: split.length > 1 ? split[1] : ''
                    });
                }
            }
        });
        return prompts;
    }

    /**
     * Resolves a markup part: function values are invoked with a
     * {textarea} hash, everything else is stringified.
     * @param {*} value - raw part (string|Function|null)
     * @param {Object} editor - editor instance
     * @returns {string}
     */
    function resolvePart(value, editor) {
        if (typeof value === 'function') {
            try {
                value = value({textarea: editor.textarea});
            } catch (error) {
                if (window.console && console.warn) {
                    console.warn('[Tickets3Editor] markup callback failed, using empty string.', error);
                }
                return '';
            }
        }
        return value == null ? '' : String(value);
    }

    /**
     * Substitutes prompt answers and ((a|!|b)) Alt variants
     * (markItUp magic markups) in a markup part.
     * @param {*} value
     * @param {Object} answers - token -> entered value map
     * @param {boolean} altKey - whether Alt was held for this action
     * @returns {string}
     */
    function substitutePrompts(value, answers, altKey) {
        if (!value) {
            return '';
        }
        return String(value)
            .replace(/\(\!\(([\s\S]*?)\)\!\)/g, function (x, a) {
                const branches = a.split('|!|');
                if (altKey) {
                    return branches.length > 1 ? branches[1] : branches[0];
                }
                return branches.length > 1 ? branches[0] : '';
            })
            .replace(PROMPT_RE, function (token) {
                return Object.prototype.hasOwnProperty.call(answers, token) ? answers[token] : '';
            });
    }

    /**
     * Inserts text at the textarea caret, replacing the selection.
     * @param {HTMLTextAreaElement} textarea
     * @param {string} text
     */
    function insertAtCaret(textarea, text) {
        const start = textarea.selectionStart || 0;
        const end = textarea.selectionEnd || 0;
        textarea.value = textarea.value.substring(0, start) + text + textarea.value.substring(end);
        textarea.dispatchEvent(new Event('input', { bubbles: true }));
        textarea.focus();
        const caret = start + text.length;
        textarea.selectionStart = caret;
        textarea.selectionEnd = caret;
    }

    /**
     * Shows the inline prompt popover for one token, then chains
     * to the next; Cancel aborts the whole markup action.
     * @param {Object} editor
     * @param {Array} prompts
     * @param {number} index
     * @param {Object} answers - collected token answers (mutated)
     * @param {Function} onDone - called with the completed answers map
     */
    /**
     * Uploads a picked file through the surrounding ticket/comment
     * form file endpoint and resolves the public URL from the
     * returned file template HTML (img src preferred, else the
     * file link href).
     * @param {Object} editor
     * @param {File} file
     * @returns {Promise<string|null>}
     */
    function uploadPromptFile(editor, file) {
        const form = editor.textarea.closest ? editor.textarea.closest('form') : null;
        const config = window.Tickets3Config || {};
        if (!form || !config.actionUrl) {
            return Promise.resolve(null);
        }
        const container = form.querySelector('[data-upload-container]');
        let action = container && container.dataset.uploadAction ? container.dataset.uploadAction : '';
        const tidInput = form.querySelector('[name="tid"]') || form.querySelector('[name="id"]');
        if (!action) {
            action = form.querySelector('[name="thread"]') ? 'comment/file/upload' : 'ticket/file/upload';
        }
        const body = new FormData();
        body.append('file', file);
        body.append('action', action);
        if (tidInput) {
            body.append('tid', tidInput.value || 0);
        }
        const formKeyInput = form.querySelector('[name="form_key"]');
        if (formKeyInput) {
            body.append('form_key', formKeyInput.value);
        }
        if (config.csrfToken) {
            body.append('csrf_token', config.csrfToken);
        }
        if (config.ctx) {
            body.append('ctx', config.ctx);
        }
        return fetch(config.actionUrl, {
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
                return null;
            }
            if (!parsed || !parsed.success) {
                if (window.Tickets3 && Tickets3.Message) {
                    Tickets3.Message.error((parsed && parsed.message) || '');
                }
                return null;
            }
            const holder = document.createElement('div');
            holder.innerHTML = String(parsed.data || '');
            const img = holder.querySelector('img');
            let url = img && img.getAttribute('src') ? img.getAttribute('src') : null;
            if (!url) {
                const link = holder.querySelector('a[href]');
                url = link ? link.getAttribute('href') : null;
            }
            return url ? new URL(url, window.location.href).href : null;
        }).catch(function () {
            return null;
        });
    }

    function showPrompt(editor, prompts, index, answers, onDone, button) {
        const current = prompts[index];
        const popover = editor.popover;
        popover.querySelector('[data-prompt-label]').textContent = current.label;
        const input = popover.querySelector('[data-prompt-input]');
        input.value = current.value;
        popover.hidden = false;
        // Image prompts (Picture button / Source label) also get
        // a file picker uploading through the form file endpoint,
        // so an image does not have to be hosted elsewhere first.
        const isImagePrompt = !!button && ((button.className || '').indexOf('btn-picture') >= 0
            || /source|image|picture/i.test(current.label || ''));
        const browseButton = popover.querySelector('[data-prompt-browse]');
        const fileInput = popover.querySelector('[data-prompt-file]');
        if (browseButton && fileInput) {
            const display = isImagePrompt ? '' : 'none';
            browseButton.style.display = display;
            fileInput.style.display = 'none';
        }
        const okButton = popover.querySelector('[data-action="prompt-ok"]');
        input.focus();
        input.select();

        const finish = function (confirmed) {
            popover.hidden = true;
            okButton.removeEventListener('click', onOk);
            cancelButton.removeEventListener('click', onCancel);
            input.removeEventListener('keydown', onKeydown);
            if (browseButton) {
                browseButton.removeEventListener('click', onBrowse);
            }
            if (fileInput) {
                fileInput.removeEventListener('change', onFileChange);
            }
            if (!confirmed) {
                editor.textarea.focus();
                return;
            }
            answers[current.token] = input.value;
            if (index + 1 < prompts.length) {
                showPrompt(editor, prompts, index + 1, answers, onDone, button);
            } else {
                onDone(answers);
            }
        };
        const onOk = function () {
            finish(true);
        };
        const onCancel = function () {
            finish(false);
        };
        const cancelButton = popover.querySelector('[data-action="prompt-cancel"]');
        const onKeydown = function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                finish(true);
            } else if (event.key === 'Escape') {
                event.preventDefault();
                finish(false);
            }
        };
        const onBrowse = function () {
            if (fileInput) {
                fileInput.click();
            }
        };
        const onFileChange = function () {
            const file = fileInput.files && fileInput.files[0];
            if (!file) {
                return;
            }
            uploadPromptFile(editor, file).then(function (url) {
                if (url) {
                    input.value = url;
                    input.focus();
                }
                fileInput.value = '';
            });
        };
        if (browseButton) {
            browseButton.addEventListener('click', onBrowse);
        }
        if (fileInput) {
            fileInput.addEventListener('change', onFileChange);
        }
        okButton.addEventListener('click', onOk);
        cancelButton.addEventListener('click', onCancel);
        input.addEventListener('keydown', onKeydown);
    }

    /**
     * Applies one markupSet button to the textarea selection:
     * prompt resolution first, then the markItUp build rules
     * (replaceWith, placeHolder, multiline wrap, block wrappers).
     * @param {Object} editor
     * @param {Object} button - markupSet entry
     */
    function applyButton(editor, button) {
        const textarea = editor.textarea;
        const rawParts = [button.openWith, button.closeWith, button.replaceWith, button.placeHolder,
            button.openBlockWith, button.closeBlockWith];
        const prompts = collectPrompts(rawParts);

        const altKey = !!editor.altKey;
        const run = function (answers) {
            const openWith = substitutePrompts(resolvePart(button.openWith, editor), answers, altKey);
            const closeWith = substitutePrompts(resolvePart(button.closeWith, editor), answers, altKey);
            const replaceWith = substitutePrompts(resolvePart(button.replaceWith, editor), answers, altKey);
            const placeHolder = substitutePrompts(resolvePart(button.placeHolder, editor), answers, altKey);
            const openBlockWith = substitutePrompts(resolvePart(button.openBlockWith, editor), answers, altKey);
            const closeBlockWith = substitutePrompts(resolvePart(button.closeBlockWith, editor), answers, altKey);

            const start = textarea.selectionStart || 0;
            const end = textarea.selectionEnd || 0;
            const selection = textarea.value.substring(start, end);

            let block;
            let innerStart = 0;
            let innerLength = 0;
            if (replaceWith !== '') {
                block = openWith + replaceWith + closeWith;
                innerStart = openWith.length;
                innerLength = replaceWith.length;
            } else if (selection === '' && placeHolder !== '') {
                block = openWith + placeHolder + closeWith;
                innerStart = openWith.length;
                innerLength = placeHolder.length;
            } else {
                const lines = button.multiline === true ? selection.split(/\r?\n/) : [selection];
                const blocks = lines.map(function (line) {
                    const trailing = line.match(/ *$/);
                    if (trailing) {
                        return openWith + line.replace(/ *$/g, '') + closeWith + trailing[0];
                    }
                    return openWith + line + closeWith;
                });
                block = blocks.join('\n');
                innerStart = openWith.length;
                innerLength = block.length - openWith.length - closeWith.length;
            }
            block = openBlockWith + block + closeBlockWith;

            textarea.value = textarea.value.substring(0, start) + block + textarea.value.substring(end);
            textarea.focus();
            if (selection === '' && replaceWith === '') {
                const selectionStart = start + openBlockWith.length + innerStart;
                textarea.selectionStart = selectionStart;
                textarea.selectionEnd = selectionStart + Math.max(innerLength, 0);
            } else {
                const caret = start + block.length;
                textarea.selectionStart = caret;
                textarea.selectionEnd = caret;
            }
        };

        if (prompts.length) {
            showPrompt(editor, prompts, 0, {}, run, button);
        } else {
            run({});
        }
    }

    /**
     * Wraps a textarea with a toolbar built from markupSet settings
     * and binds shortcuts/Tab handling. Idempotent per textarea.
     * @param {HTMLTextAreaElement} textarea
     * @param {Object} [settings] - markItUp-compatible settings object
     * @returns {Object|null} editor instance, or null when already initialized
     */
    function closeAllDropdowns() {
        document.querySelectorAll('.editor__dropdown--open').forEach(function (item) {
            item.classList.remove('editor__dropdown--open');
        });
        document.querySelectorAll('.editor__dropdown-menu').forEach(function (menu) {
            menu.hidden = true;
        });
        document.querySelectorAll('.editor__dropdown-trigger').forEach(function (trigger) {
            trigger.setAttribute('aria-expanded', 'false');
        });
    }

    if (!window.__tickets3DropdownListeners) {
        window.__tickets3DropdownListeners = true;
        document.addEventListener('click', function () {
            closeAllDropdowns();
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeAllDropdowns();
            }
        });
    }

    const EDITOR_ICONS = {
        'btn-bold': '<path d="M4 3h5a3 3 0 0 1 0 6H4V3zm0 6h5.5a3.5 3.5 0 0 1 0 7H4V9z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>',
        'btn-italic': '<line x1="6" y1="3" x2="10" y2="3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><line x1="8" y1="3" x2="6" y2="13" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><line x1="4" y1="13" x2="8" y2="13" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>',
        'btn-underline': '<line x1="4" y1="3" x2="4" y2="9" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><line x1="12" y1="3" x2="12" y2="9" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><path d="M4 9a4 4 0 0 0 8 0" fill="none" stroke="currentColor" stroke-width="1.6"/><line x1="3" y1="14" x2="13" y2="14" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>',
        'btn-stroke': '<line x1="3" y1="5" x2="13" y2="5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><line x1="3" y1="8" x2="13" y2="8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><line x1="3" y1="11" x2="13" y2="11" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>',
        'btn-bulleted': '<circle cx="3.5" cy="5" r="1.3" fill="currentColor"/><circle cx="3.5" cy="8" r="1.3" fill="currentColor"/><circle cx="3.5" cy="11" r="1.3" fill="currentColor"/><line x1="6.5" y1="5" x2="13" y2="5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><line x1="6.5" y1="8" x2="13" y2="8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><line x1="6.5" y1="11" x2="13" y2="11" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>',
        'btn-numeric': '<text x="2" y="7" font-size="6" font-weight="700" fill="currentColor">1.</text><text x="2" y="11" font-size="6" font-weight="700" fill="currentColor">2.</text><line x1="6.5" y1="5" x2="13" y2="5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><line x1="6.5" y1="8" x2="13" y2="8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><line x1="6.5" y1="11" x2="13" y2="11" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>',
        'btn-quote': '<path d="M4 4h3v3H5.5L4 9V4zm5 0h3v3h-1.5L9 9V4z" fill="currentColor"/>',
        'btn-code': '<polyline points="5,4 2,8 5,12" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><polyline points="11,4 14,8 11,12" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><line x1="9" y1="3" x2="7" y2="13" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>',
        'btn-link': '<path d="M6.5 9.5l-1.5 1.5a2.5 2.5 0 0 1-3.5-3.5l1.5-1.5M9.5 6.5l1.5-1.5a2.5 2.5 0 0 1 3.5 3.5l-1.5 1.5M5.5 10.5l5-5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>',
        'btn-picture': '<rect x="2" y="3" width="12" height="10" rx="1.5" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="5.5" cy="6.5" r="1.2" fill="currentColor"/><path d="M3 11l3-3 2 2 2.5-2.5L13 11" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>',
        'btn-cut': '<circle cx="4" cy="12" r="1.6" fill="none" stroke="currentColor" stroke-width="1.4"/><circle cx="4" cy="4" r="1.6" fill="none" stroke="currentColor" stroke-width="1.4"/><line x1="5.3" y1="5.3" x2="13" y2="12" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/><line x1="5.3" y1="10.7" x2="13" y2="4" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>'
    };

    function init(textarea, settings) {
        if (!textarea || textarea._tickets3Editor) {
            return null;
        }
        settings = settings || {};

        const wrapper = document.createElement('div');
        wrapper.className = 'editor';
        const header = document.createElement('div');
        header.className = 'editor__toolbar';
        header.setAttribute('role', 'toolbar');
        header.setAttribute('aria-label', (window.Tickets3Config && Tickets3Config.editorLabels && Tickets3Config.editorLabels.toolbar) || 'Formatting');
        const list = document.createElement('ul');
        header.appendChild(list);
        wrapper.appendChild(header);

        const footer = document.createElement('div');
        footer.className = 'editor__footer';

        const parent = textarea.parentNode;
        parent.insertBefore(wrapper, textarea);
        wrapper.appendChild(textarea);
        wrapper.appendChild(footer);

        const labels = (window.Tickets3Config && Tickets3Config.editorLabels) || {};
        const popover = document.createElement('div');
        popover.className = 'editor__prompt';
        popover.hidden = true;
        const promptInputId = 'tickets3-editor-prompt-input-' + Math.floor(Math.random() * 1e9);
        popover.innerHTML = '<label class="editor__prompt-label" data-prompt-label for="' + promptInputId + '"></label> ' +
            '<input type="text" id="' + promptInputId + '" class="editor__prompt-input" data-prompt-input> ' +
            '<button type="button" class="editor__prompt-browse" data-prompt-browse style="display:none">' + (labels.file_select || 'Upload file') + '</button> ' +
            '<input type="file" data-prompt-file accept="image/*" style="display:none"> ' +
            '<button type="button" class="editor__prompt-ok" data-action="prompt-ok">' + (labels.ok || 'OK') + '</button> ' +
            '<button type="button" class="editor__prompt-cancel" data-action="prompt-cancel">' + (labels.cancel || 'Cancel') + '</button>';
        wrapper.appendChild(popover);

        const editor = {
            textarea: textarea,
            settings: settings,
            popover: popover
        };

        const buttons = settings.markupSet || [];
        const shortcutButtons = [];
        buttons.forEach(function (button) {
            const item = document.createElement('li');
            if (button.separator) {
                item.className = 'editor__separator';
                const separator = document.createElement('span');
                separator.innerHTML = '<em>|</em>';
                item.appendChild(separator);
                list.appendChild(item);
                return;
            }
            const label = button.name || '';

            if (button.dropMenu && Array.isArray(button.dropMenu)) {
                item.className = 'editor__button-item editor__dropdown' + (button.className ? ' ' + button.className : '');
                const trigger = document.createElement('button');
                trigger.type = 'button';
                trigger.className = 'editor__dropdown-trigger';
                trigger.title = label;
                trigger.setAttribute('aria-label', label);
                trigger.setAttribute('aria-haspopup', 'true');
                trigger.setAttribute('aria-expanded', 'false');
                const iconClass = (button.className || '').split(' ').find(function (c) { return EDITOR_ICONS[c]; });
                if (iconClass) {
                    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                    svg.setAttribute('class', 'editor__icon');
                    svg.setAttribute('viewBox', '0 0 16 16');
                    svg.setAttribute('width', '18');
                    svg.setAttribute('height', '18');
                    svg.setAttribute('aria-hidden', 'true');
                    svg.setAttribute('focusable', 'false');
                    svg.innerHTML = EDITOR_ICONS[iconClass];
                    trigger.appendChild(svg);
                } else {
                    trigger.textContent = label;
                }
                const caret = document.createElement('span');
                caret.className = 'editor__dropdown-caret';
                caret.setAttribute('aria-hidden', 'true');
                caret.textContent = '▾';
                trigger.appendChild(caret);

                const submenu = document.createElement('ul');
                submenu.className = 'editor__dropdown-menu';
                submenu.hidden = true;

                button.dropMenu.forEach(function (sub) {
                    if (sub.separator) {
                        const sep = document.createElement('li');
                        sep.className = 'editor__dropdown-separator';
                        submenu.appendChild(sep);
                        return;
                    }
                    const subItem = document.createElement('li');
                    subItem.className = 'editor__dropdown-item' + (sub.className ? ' ' + sub.className : '');
                    const subBtn = document.createElement('button');
                    subBtn.type = 'button';
                    subBtn.className = 'editor__dropdown-action';
                    const subLabel = sub.name || '';
                    subBtn.title = subLabel;
                    subBtn.setAttribute('aria-label', subLabel);
                    const subIconClass = (sub.className || '').split(' ').find(function (c) { return EDITOR_ICONS[c]; });
                    if (subIconClass) {
                        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                        svg.setAttribute('class', 'editor__icon');
                        svg.setAttribute('viewBox', '0 0 16 16');
                        svg.setAttribute('width', '18');
                        svg.setAttribute('height', '18');
                        svg.setAttribute('aria-hidden', 'true');
                        svg.setAttribute('focusable', 'false');
                        svg.innerHTML = EDITOR_ICONS[subIconClass];
                        subBtn.appendChild(svg);
                    } else {
                        subBtn.textContent = subLabel;
                    }
                    if (sub.key) {
                        subBtn.setAttribute('aria-keyshortcuts', 'Control+' + sub.key);
                    }
                    subBtn.addEventListener('click', function (event) {
                        event.preventDefault();
                        event.stopPropagation();
                        closeAllDropdowns();
                        editor.altKey = !!event.altKey;
                        applyButton(editor, sub);
                    });
                    subItem.appendChild(subBtn);
                    submenu.appendChild(subItem);
                });

                trigger.addEventListener('click', function (event) {
                    event.preventDefault();
                    event.stopPropagation();
                    const isOpen = !submenu.hidden;
                    closeAllDropdowns();
                    if (!isOpen) {
                        submenu.hidden = false;
                        trigger.setAttribute('aria-expanded', 'true');
                        item.classList.add('editor__dropdown--open');
                    }
                });

                item.appendChild(trigger);
                item.appendChild(submenu);
                list.appendChild(item);
                return;
            }

            item.className = 'editor__button-item' + (button.className ? ' ' + button.className : '');
            const toolbarButton = document.createElement('button');
            toolbarButton.type = 'button';
            const lbl = button.name || '';
            toolbarButton.title = lbl;
            toolbarButton.setAttribute('aria-label', lbl);
            const iconClass2 = (button.className || '').split(' ').find(function (c) { return EDITOR_ICONS[c]; });
            if (iconClass2) {
                const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                svg.setAttribute('class', 'editor__icon');
                svg.setAttribute('viewBox', '0 0 16 16');
                svg.setAttribute('width', '18');
                svg.setAttribute('height', '18');
                svg.setAttribute('aria-hidden', 'true');
                svg.setAttribute('focusable', 'false');
                svg.innerHTML = EDITOR_ICONS[iconClass2];
                toolbarButton.appendChild(svg);
            } else {
                toolbarButton.textContent = lbl;
            }
            if (button.key) {
                toolbarButton.setAttribute('aria-keyshortcuts', 'Control+' + button.key);
                shortcutButtons.push(button);
                toolbarButton.dataset.shortcut = button.key;
                toolbarButton.dataset.buttonIndex = String(shortcutButtons.length - 1);
            }
            toolbarButton.addEventListener('click', function (event) {
                event.preventDefault();
                editor.altKey = !!event.altKey;
                applyButton(editor, button);
            });
            item.appendChild(toolbarButton);
            list.appendChild(item);
        });

        textarea.addEventListener('keydown', function (event) {
            editor.altKey = !!event.altKey;
            if (event.key === 'Tab' && settings.onTab && settings.onTab.keepDefault === false) {
                event.preventDefault();
                insertAtCaret(textarea, settings.onTab.replaceWith || '\t');
                return;
            }
            if ((event.ctrlKey || event.metaKey) && !event.altKey && event.key && event.key.length === 1) {
                for (let index = 0; index < shortcutButtons.length; index++) {
                    if (String(shortcutButtons[index].key).toLowerCase() === event.key.toLowerCase()) {
                        event.preventDefault();
                        applyButton(editor, shortcutButtons[index]);
                        return;
                    }
                }
            }
        });

        textarea.addEventListener('keyup', function (event) {
            editor.altKey = !!event.altKey;
        });
        textarea.addEventListener('blur', function () {
            editor.altKey = false;
        });

        textarea._tickets3Editor = editor;
        return editor;
    }

    /**
     * Inserts text at the caret (public API for file-insert flows).
     * @param {HTMLTextAreaElement} textarea
     * @param {string} text
     * @returns {boolean} false when no textarea was given
     */
    function insert(textarea, text) {
        if (!textarea) {
            return false;
        }
        insertAtCaret(textarea, text);
        return true;
    }

    window.Tickets3Editor = {
        init: init,
        insert: insert,
        insertAtCaret: insertAtCaret
    };
})(window, document);
