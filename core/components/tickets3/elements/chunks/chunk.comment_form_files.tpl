<div class="upload__list" data-upload-list>
    {$files}
    <div class="upload__clearfix clearfix" data-upload-clearfix></div>
</div>

<div class="upload__container" data-upload-container data-upload-action="comment/file/upload">
    <label class="upload__label">
        <a class="upload__select btn btn-default" data-upload-select href="javascript:;">
            <svg class="tickets3-icon" viewBox="0 0 16 16" width="1em" height="1em" aria-hidden="true" focusable="false"><path fill="currentColor" d="M8 1v10M4 7l4 4 4-4M2 14h12"/></svg>
            [[%ticket_file_select]]
        </a>
        <span class="upload__hint">Перетащите файлы сюда или выберите на диске</span>
    </label>
    <div class="upload__progress" data-upload-progress>
        <span class="upload__progress-count" data-upload-progress-count>0/0</span>
        <span class="upload__progress-percent" data-upload-progress-percent>0%</span>
        <div class="upload__progress-bar" data-upload-progress-bar></div>
    </div>
</div>
