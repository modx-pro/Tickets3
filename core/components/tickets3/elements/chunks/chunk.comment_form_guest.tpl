<h4 class="comment-form__create-link" data-comment-create-link>
    <button type="button" class="btn btn-default" data-action="comment-create">[[%ticket_comment_create]]</button>
</h4>

<div class="comment-form__placeholder" data-comment-form-placeholder>
    <form id="comment-form{$id_suffix}" class="comment-form well" data-comment-form action="" method="post">
        <div class="comment-form__preview" data-preview-placeholder="comment" style="display:none;"></div>
        <input type="hidden" name="thread" value="{$thread}"/>
        <input type="hidden" name="parent" value="0"/>
        <input type="hidden" name="id" value="0"/>
        <input type="hidden" name="form_key" value="{$formkey}">

        <div class="comment-form__field form-group">
            <label class="comment-form__label" for="comment-name{$id_suffix}">[[%ticket_comment_name]]</label>
            <input type="text" name="name" value="{$name|escape}" id="comment-name{$id_suffix}" class="form-control comment-form__input"/>
            <span class="comment-form__error error" data-error></span>
        </div>

        <div class="comment-form__field form-group">
            <label class="comment-form__label" for="comment-email{$id_suffix}">[[%ticket_comment_email]]</label>
            <input type="text" name="email" value="{$email}" id="comment-email{$id_suffix}" class="form-control comment-form__input"/>
            <span class="comment-form__error error" data-error></span>
        </div>

        <div class="comment-form__field form-group">
            <label class="comment-form__label" for="comment-editor{$id_suffix}">[[%ticket_comment_text]]</label>
            <textarea name="text" id="comment-editor{$id_suffix}" data-comment-editor cols="30" rows="10" class="form-control comment-form__input comment-form__editor"></textarea>
            <span class="comment-form__error error" data-error id="text-error{$id_suffix}"></span>
        </div>

        [[+allowFiles:is=`1`:then=`
            [[%ticket_comment_upload_auth]]
        `]]

        {$captcha_field}

        {$fields}

        <div class="comment-form__actions form-actions">
            <input type="button" class="btn btn-default comment-form__preview-btn" data-action="comment-preview" value="[[%ticket_comment_preview]]"
                   title="Ctrl + Enter"/>
            <input type="submit" class="btn btn-primary comment-form__submit" data-action="comment-save" value="[[%ticket_comment_save]]"
                   title="Ctrl + Shift + Enter"/>
            <span class="comment-form__time" data-comment-time></span>
        </div>
    </form>
</div>
