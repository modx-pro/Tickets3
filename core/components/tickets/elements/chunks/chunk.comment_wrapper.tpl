<div class="comments">
    [[+modx.user.id:isloggedin:is=`1`:then=`
    <span class="subscribe subscribe--thread comments__subscribe pull-right">
        <label for="comments-subscribe" class="subscribe__label checkbox">
            <input type="checkbox" name="" id="comments-subscribe" data-action="subscribe-thread" value="1" {$subscribed}/> [[%ticket_comment_notify]]
        </label>
    </span>
    `:else=``]]

    <h3 class="comments__title">[[%comments]] (<span id="comment-total" data-comment-total>{$total}</span>)</h3>

    <div class="comments__wrapper">
        <ol class="comments__list" id="comments" data-comments-list>{$comments}</ol>
    </div>

    <div class="tpanel comments__tpanel" data-tpanel>
        <div class="tpanel__refresh" data-action="tpanel-refresh"></div>
        <div class="tpanel__new" data-action="tpanel-new"></div>
    </div>
</div>
