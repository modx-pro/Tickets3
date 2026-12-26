<div class="file{$file_class}" data-file-id="{$id}" data-id="{$id}">
    <a href="{$url|escape}" class="file__link" title="{$file|escape}" target="_blank">
        <div class="file__image-wrapper">
            <img src="{$thumb|escape}" class="file__image" data-file-image alt="{$description|escape}"/>
        </div>
    </a>
    <div class="file__meta">
        <button type="button" class="file__delete" data-action="file-delete">[[%ticket_file_delete]]</button>
        <button type="button" class="file__restore" data-action="file-restore">[[%ticket_file_restore]]</button>
        <br/>
        <button type="button" class="file__insert" data-action="file-insert">[[%ticket_file_insert]]</button>
        <br/>
        <input type="text" class="file__description" data-file-description value="{$description|escape}" placeholder="[[%ticket_file_description]]" maxlength="500" />
        <br/>
        <span class="file__size">{$size} Kb</span>
    </div>
    <div class="file__template" data-file-template>
        <a href="{$url|escape}" title="{$name|escape}">
            <img src="{$thumb|escape}" data-file-image alt="{$description|escape}"/>
        </a>
    </div>
</div>
