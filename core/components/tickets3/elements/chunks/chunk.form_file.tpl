<div class="file{$file_class}" data-file-id="{$id}" data-id="{$id}">
    <a href="{$url|escape}" class="file__link" title="{$file|escape}" target="_blank">
        <div class="file__image-wrapper">
            {$file_preview}
        </div>
    </a>
    <div class="file__meta">
        <button type="button" class="file__delete" data-action="file-delete">[[%ticket_file_delete]]</button>
        <button type="button" class="file__restore" data-action="file-restore">[[%ticket_file_restore]]</button>
        <br/>
        <button type="button" class="file__insert" data-action="file-insert">[[%ticket_file_insert]]</button>
        <br/>
        <span class="file__size">{$size} Kb</span>
    </div>
    <div class="file__template" data-file-template>
        <a href="{$url|escape}">
            {$name|escape}
        </a>
    </div>
</div>
