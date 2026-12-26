<form class="ticket-form ticket-form--create well" data-ticket-form data-mode="create" method="post" action="" id="ticketForm{$id_suffix}">
    <div class="ticket-form__preview" data-preview-placeholder="ticket" id="ticket-preview-placeholder{$id_suffix}" style="display:none;"></div>

    <input type="hidden" name="tid" value="0"/>

    <div class="ticket-form__field form-group">
        <label class="ticket-form__label" for="ticket-sections{$id_suffix}">[[%tickets3_section]]</label>
        <select name="parent" class="form-control ticket-form__input" data-ticket-sections id="ticket-sections{$id_suffix}">{$sections}</select>
        <span class="ticket-form__error error" data-error></span>
    </div>

    <div class="ticket-form__field form-group">
        <label class="ticket-form__label" for="ticket-pagetitle{$id_suffix}">[[%ticket_pagetitle]]</label>
        <input type="text" class="form-control ticket-form__input" placeholder="[[%ticket_pagetitle]]" name="pagetitle" value=""
               maxlength="50" id="ticket-pagetitle{$id_suffix}"/>
        <span class="ticket-form__error error" data-error></span>
    </div>

    <div class="ticket-form__field form-group">
        <textarea class="form-control ticket-form__input ticket-form__editor" data-ticket-editor placeholder="[[%ticket_content]]" name="content" id="ticket-editor{$id_suffix}"
                  rows="10"></textarea>
        <span class="ticket-form__error error" data-error id="content-error{$id_suffix}"></span>
    </div>

    <div class="ticket-form__files">
        {$files}
    </div>

    <div class="ticket-form__actions form-actions row">
        <div class="col-md-6">
            <input type="button" class="btn btn-default ticket-form__preview-btn" data-action="ticket-preview" value="[[%ticket_preview]]" title="Ctrl + Enter"/>
        </div>
        <div class="col-md-6 ticket-form__actions-cell ticket-form__actions-cell--right">
            <input type="button" class="btn btn-primary ticket-form__publish" data-action="ticket-save" name="publish" value="[[%ticket_publish]]" title=""/>
            <input type="submit" class="btn btn-danger ticket-form__draft" data-action="ticket-save" name="draft" value="[[%ticket_draft]]"
                   title="Ctrl + Shift + Enter"/>
        </div>
    </div>
</form>
