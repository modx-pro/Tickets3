/**
 * Ticket/comment file uploads (plupload HTML5 runtime only, no
 * Flash/Silverlight — #258). Vanilla DOM; posts go through
 * Tickets.post() from default.js.
 */
/**
 * (Re)initializes the plupload uploader for the visible form.
 * @param {number} [comment_id] - when editing, files attach to this comment
 */
Tickets.StartPlupload = function (comment_id = 0) {
    if (!TicketsConfig || !TicketsConfig.source) {
        return;
    }
    let form = document.querySelector('[data-comment-form]');
    if (!form) {
        form = document.querySelector('[data-ticket-form]');
    }
    const uploadRoot = form || document;
    const byData = function (name) {
        return uploadRoot.querySelector('[data-' + name + ']') || document.querySelector('[data-' + name + ']');
    };
    const uploadContainer = byData('upload-container');
    Tickets.Uploader = new plupload.Uploader({
        runtimes: 'html5',

        browse_button: byData('upload-select') || 'ticket-files-select',
        container: uploadContainer || 'ticket-files-container',
        filelist: byData('upload-list') || 'ticket-files-list',
        progress: byData('upload-progress') || 'ticket-files-progress',
        progress_bar: byData('upload-progress-bar') || 'ticket-files-progress-bar',
        progress_count: byData('upload-progress-count') || 'ticket-files-progress-count',
        progress_percent: byData('upload-progress-percent') || 'ticket-files-progress-percent',
        form: form,

        multipart_params: {
            action: uploadContainer && uploadContainer.dataset.uploadAction
                ? uploadContainer.dataset.uploadAction
                : 'ticket/file/upload',
            tid: form ? (form.querySelector('[name="tid"]') || {}).value : undefined,
            form_key: form ? (form.querySelector('[name="form_key"]') || {}).value : undefined,
            csrf_token: TicketsConfig.csrfToken || '',
            ctx: TicketsConfig.ctx || 'web'
        },
        drop_element: byData('upload-list') || 'ticket-files-list',

        url: TicketsConfig.actionUrl,

        filters: {
            max_file_size: TicketsConfig.source.size,
            mime_types: [{
                title: 'Files',
                extensions: TicketsConfig.source.extensions
            }]
        },

        resize: {
            width: TicketsConfig.source.width || 1920,
            height: TicketsConfig.source.height || 1080
        },

        init: {
            Init: function () {
                if (this.runtime == 'html5') {
                    const element = document.querySelector('[data-upload-list]')
                        || document.getElementById('ticket-files-list');
                    if (!element) {
                        return;
                    }
                    element.classList.add('upload__list--droppable');
                    if (element._ticketsUploadListeners) {
                        return;
                    }
                    element._ticketsUploadListeners = true;
                    element.addEventListener('dragover', function () {
                        element.classList.add('upload__list--dragover');
                    });
                    element.addEventListener('dragleave', function () {
                        element.classList.remove('upload__list--dragover');
                    });
                    element.addEventListener('drop', function () {
                        element.classList.remove('upload__list--dragover');
                    });
                }
            },

            PostInit: function (uploader) {
                const element = document.querySelector('[data-upload-list]');
                if (!element) {
                    return;
                }
                if (typeof window.Sortable === 'function' && !element._ticketsSortable) {
                    element._ticketsSortable = window.Sortable.create(element, {
                        draggable: '[data-file-id]',
                        ghostClass: 'file--ghost',
                        animation: 150,
                        onUpdate: function () {
                            const rank = {};
                            Array.prototype.forEach.call(element.querySelectorAll('[data-file-id]'), function (item, i) {
                                rank[i] = item.dataset.fileId;
                            });

                            Tickets.post({action: 'ticket/file/sort', rank: rank}, function (response) {
                                if (!response.success) {
                                    Tickets.Message.error(response.message);
                                }
                            });
                        }
                    });
                }
            },

            FilesAdded: function (uploader) {
                const uploadForm = this.settings.form;
                if (uploadForm) {
                    const submit = uploadForm.querySelector('[type="submit"]');
                    if (submit) {
                        submit.disabled = true;
                    }
                }
                uploader.start();
            },

            UploadProgress: function (uploader) {
                const byDataUpload = function (name, legacyId) {
                    return document.querySelector('[data-' + name + ']') || document.getElementById(legacyId);
                };
                const browse = byDataUpload('upload-select', 'ticket-files-select');
                const progress = byDataUpload('upload-progress', 'ticket-files-progress');
                const progressCount = byDataUpload('upload-progress-count', 'ticket-files-progress-count');
                const progressBar = byDataUpload('upload-progress-bar', 'ticket-files-progress-bar');
                if (progress) {
                    progress.style.display = '';
                }
                if (progressCount) {
                    progressCount.textContent = (uploader.total.uploaded + 1) + ' / ' + uploader.files.length;
                }
                const progressPercent = byDataUpload('upload-progress-percent', 'ticket-files-progress-percent');
                if (progressPercent) {
                    progressPercent.textContent = uploader.total.percent + '%';
                }
                if (progressBar) {
                    progressBar.style.width = uploader.total.percent + '%';
                }
            },

            FileUploaded: function (up, file, response) {
                let parsed;
                try {
                    parsed = JSON.parse(response.response);
                } catch (e) {
                    Tickets.Message.error('Invalid server response');
                    return;
                }
                if (parsed.success) {
                    const files = document.querySelector('[data-upload-list]')
                        || document.getElementById('ticket-files-list');
                    const clearfix = files.querySelector('[data-upload-clearfix]');
                    if (clearfix) {
                        clearfix.insertAdjacentHTML('beforebegin', parsed.data);
                    } else {
                        files.insertAdjacentHTML('beforeend', parsed.data);
                    }
                } else {
                    Tickets.Message.error(parsed.message);
                }
            },

            UploadComplete: function (uploader) {
                const browse = document.querySelector('[data-upload-select]')
                    || document.getElementById('ticket-files-select');
                const progress = document.querySelector('[data-upload-progress]')
                    || document.getElementById('ticket-files-progress');
                if (browse) {
                    browse.style.display = '';
                }
                if (progress) {
                    progress.style.display = 'none';
                }
                uploader.total.reset();
                uploader.splice();
                const completeForm = this.settings.form;
                if (completeForm) {
                    const submit = completeForm.querySelector('[type="submit"]');
                    if (submit) {
                        submit.disabled = false;
                    }
                }
            },

            Error: function (up, err) {
                Tickets.Message.error(err.message);
            }
        }
    });
    if (comment_id > 0) {
        Tickets.Uploader.settings.multipart_params.tid = comment_id;
    }
    Tickets.Uploader.init();
};

Tickets.StartPlupload();

/* Persists an edited file description (ticket/file/desc). */
document.addEventListener('change', function (event) {
    const input = event.target.closest ? event.target.closest('[data-file-description]') : null;
    if (!input) {
        return;
    }
    let form = input.closest('form');
    const parent = input.closest('[data-file-id]');
    const id = parent ? parent.dataset.id : null;
    const formKeyInput = form ? form.querySelector('[name="form_key"]') : null;
    const form_key = formKeyInput ? formKeyInput.value : '';
    const desc = input.value.trim();

    Tickets.post({
        action: 'ticket/file/desc',
        id: id,
        desc: desc,
        form_key: form_key
    }, function (response) {
        if (response.success) {
            if (response.data && response.data.description !== undefined) {
                input.value = response.data.description;
            }
            const title = input.value || (parent.querySelector('.file__link') || {}).title || '';
            const templateLink = parent.querySelector('[data-file-template] a');
            if (templateLink) {
                templateLink.title = title;
            }
            parent.querySelectorAll('[data-file-template] img, [data-file-image]').forEach(function (img) {
                img.alt = title;
            });
        } else {
            Tickets.Message.error(response.message);
        }
    });
    event.preventDefault();
});

document.addEventListener('click', function (event) {
    /* Toggles the deleted flag of an uploaded file (ticket/file/delete). */
    const toggle = event.target.closest ? event.target.closest('[data-action="file-delete"], [data-action="file-restore"]') : null;
    if (!toggle) {
        return;
    }
    const deletedClass = 'file--deleted';
    let form = toggle.closest('form');
    const parent = toggle.closest('[data-file-id]');
    const id = parent ? parent.dataset.fileId : null;
    const formKeyInput = form ? form.querySelector('[name="form_key"]') : null;
    const form_key = formKeyInput ? formKeyInput.value : '';

    Tickets.post({action: 'ticket/file/delete', id: id, form_key: form_key}, function (response) {
        if (response.success) {
            parent.classList.toggle(deletedClass);
        } else {
            Tickets.Message.error(response.message);
        }
    });
    event.preventDefault();
});

document.addEventListener('click', function (event) {
    /* Inserts the file template at the caret of the active editor. */
    const toggle = event.target.closest ? event.target.closest('[data-action="file-insert"]') : null;
    if (!toggle) {
        return;
    }
    const parent = toggle.closest('[data-file-id]');
    let text = parent ? parent.querySelector('[name="content"]') : null;
    if (!text) {
        text = document.querySelector('[name="content"]');
    }
    const templateEl = parent ? parent.querySelector('[data-file-template]') : null;
    const template = templateEl ? templateEl.innerHTML.trim().replace(/^\n/, '').replace(/\t{2}/g, '').replace(/\t$/, '') : '';

    const commentForm = document.querySelector('[data-comment-form]');
    if (commentForm) {
        text = commentForm.querySelector('[name="text"]');
    }
    if (!text) {
        return;
    }
    text.focus();
    // External rich editors attached by the site (CKEditor /
    // TinyMCE on the same textarea, built-in editor disabled):
    // insert into the editor instance instead of the textarea.
    let insertedExternal = false;
    try {
        if (!text._ticketsEditor && window.CKEDITOR && CKEDITOR.instances && CKEDITOR.instances[text.id]) {
            CKEDITOR.instances[text.id].insertHtml(template);
            insertedExternal = true;
        } else if (!text._ticketsEditor && window.tinymce && typeof window.tinymce.get === 'function' && window.tinymce.get(text.id)) {
            const tiny = window.tinymce.get(text.id);
            if (typeof tiny.execCommand === 'function') {
                tiny.execCommand('mceInsertContent', false, template);
            } else if (typeof tiny.insertContent === 'function') {
                tiny.insertContent(template);
            }
            insertedExternal = true;
        }
    } catch (e) {}
    if (!insertedExternal) {
        if (TicketsConfig.enable_editor > 0 && window.TicketsEditor) {
            TicketsEditor.insert(text, template);
        } else if (window.TicketsEditor) {
            TicketsEditor.insertAtCaret(text, template);
        }
    }
    event.preventDefault();
});
