<li class="comment{$guest}" id="comment-{$id}" data-comment-id="{$id}" data-id="{$id}">
    <div class="comment__body{$bad_class}" data-comment-body>
        <div class="comment__header">
            <div class="comment__dot-wrapper">
                <div class="comment__dot"></div>
            </div>
            <img src="{$avatar}" class="comment__avatar" alt=""/>
            <span class="comment__author">{$fullname|escape}</span>
            <span class="comment__date">{$date_ago}</span>{$edited_mark}
            <span class="comment__link"><a href="{$url}#comment-{$id}">#</a></span>

            {$parent_link}
            <span class="comment__down" data-comment-down><button type="button" data-action="goto-child" data-child="" aria-label="&darr;">&darr;</button></span>

            <span class="vote comment__vote vote--inactive" data-vote-target="comment">
                <span class="vote__value{$vote_value_class}" data-vote-value>
                    {$rating}
                </span>
                <span class="vote__button vote__button--plus" title="[[%ticket_like]]">
                    <svg class="tickets3-icon" viewBox="0 0 16 16" width="1em" height="1em" aria-hidden="true" focusable="false"><path fill="currentColor" d="M8 2l6 7h-4v5H6V9H2l6-7z"/></svg>
                </span>
                <span class="vote__button vote__button--minus" title="[[%ticket_dislike]]">
                    <svg class="tickets3-icon" viewBox="0 0 16 16" width="1em" height="1em" aria-hidden="true" focusable="false"><path fill="currentColor" d="M8 14L2 7h4V2h4v5h4l-6 7z"/></svg>
                </span>
            </span>
        </div>
        <div class="comment__text">
            {$text}
        </div>
    </div>
    <ol class="comment__children" data-comment-children>{$children}</ol>
</li>
