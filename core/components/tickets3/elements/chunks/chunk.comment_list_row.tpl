<div class="comment comment--row{$comment_new_class}{$guest}" id="comment-{$id}" data-comment-id="{$id}" data-id="{$id}"{$comment_new_attr}>
    <div class="comment__body{$bad_class}" data-comment-body>
        <div class="comment__header">
            <img src="{$avatar}" class="comment__avatar" alt=""/>
            <span class="comment__author">{$fullname|escape}</span>
            <span class="comment__date">{$date_ago}</span>{$edited_mark}
            <span class="comment__link"><a href="{$url}#comment-{$id}">#</a></span>
            <span class="star comment__star{$star_class}" data-star-target="comment">{$star_button}</span>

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

    <a href="[[~[[+section.id]]]]" class="comment__section"><svg class="tickets3-icon" viewBox="0 0 16 16" width="1em" height="1em" aria-hidden="true" focusable="false"><path fill="currentColor" d="M1 3h5l1.5 2H15v9H1V3zm1 3v7h12V7H2z"/></svg>
        [[+section.pagetitle]]</a> &rarr;
    <a href="[[~[[+ticket.id]]]]" class="comment__ticket">[[+ticket.pagetitle]]</a> &nbsp;
    <span class="comment__comments-count"><svg class="tickets3-icon" viewBox="0 0 16 16" width="1em" height="1em" aria-hidden="true" focusable="false"><path fill="currentColor" d="M2 2h12v8H6.5L3 13.5V10H2V2z"/></svg> {$comments}</span>
</div>
