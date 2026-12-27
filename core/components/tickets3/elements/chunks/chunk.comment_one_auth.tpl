<li class="comment{$comment_new_class}{$guest}" id="comment-{$id}" data-comment-id="{$id}" data-parent="{$parent}"{$comment_new_attr}
    data-newparent="{$new_parent}" data-id="{$id}">{$first_unread_mark}
    <div class="comment__body{$bad_class}" data-comment-body>
        <div class="comment__header">
            <div class="comment__dot-wrapper">
                <div class="comment__dot"></div>
            </div>
            <img src="{$avatar}" class="comment__avatar" alt=""/>
            <span class="comment__author">{$fullname|escape}</span>
            <span class="comment__date">{$date_ago}</span>{$edited_mark}
            <span class="comment__link"><a href="{$url}#comment-{$id}">#</a></span>
            <span class="star comment__star{$star_class}" data-star-target="comment">{$star_button}</span>
            {$parent_link}
            <span class="comment__down" data-comment-down><button type="button" data-action="goto-child" data-child="" aria-label="&darr;">&darr;</button></span>
            <span class="vote comment__vote{$vote_class}" data-vote-target="comment" data-id="{$id}">
                <span class="vote__value{$vote_value_class}" data-vote-value
                      title="[[%ticket_rating_total]] {$rating_total}: ↑{$rating_plus} [[%ticket_rating_and]] ↓{$rating_minus}">{$rating}</span>
                <button type="button" class="vote__button vote__button--plus{$voted_plus_class}" data-action="vote" data-value="1" data-id="{$id}" title="[[%ticket_like]]" aria-label="[[%ticket_like]]"><svg class="tickets3-icon" viewBox="0 0 16 16" width="1em" height="1em" aria-hidden="true" focusable="false"><path fill="currentColor" d="M8 2l6 7h-4v5H6V9H2l6-7z"/></svg></button>
                <button type="button" class="vote__button vote__button--minus{$voted_minus_class}" data-action="vote" data-value="-1" data-id="{$id}" title="[[%ticket_dislike]]" aria-label="[[%ticket_dislike]]"><svg class="tickets3-icon" viewBox="0 0 16 16" width="1em" height="1em" aria-hidden="true" focusable="false"><path fill="currentColor" d="M8 14L2 7h4V2h4v5h4l-6 7z"/></svg></button>
            </span>
        </div>
        <div class="comment__text">
            {$text}
        </div>
        {if !empty($properties)}
            <div class="comment__properties">
                {if !empty($properties.title)}<div class="comment__property comment__property--title"><strong>{$properties.title|escape}</strong></div>{/if}
                {if !empty($properties.rating)}<div class="comment__property comment__property--rating">Оценка: {$properties.rating}</div>{/if}
                {if !empty($properties.pros)}<div class="comment__property comment__property--pros">Достоинства: {$properties.pros|escape}</div>{/if}
                {if !empty($properties.recommend)}<div class="comment__property comment__property--recommend">Рекомендую</div>{/if}
            </div>
        {/if}
    </div>
    <div class="comment__actions" data-comment-actions>
        <button type="button" class="comment__reply" data-action="reply">[[%ticket_comment_reply]]</button>
        {$edit_button}
    </div>
    <ol class="comment__children" data-comment-children>{$children}</ol>
</li>
