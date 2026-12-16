<div class="comment comment--row{$comment_new_class}{$guest}" id="comment-{$id}" data-comment-id="{$id}" data-id="{$id}">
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
                <button type="button" class="vote__button vote__button--plus{$voted_plus_class}" data-action="vote" data-value="1" data-id="{$id}" title="[[%ticket_like]]" aria-label="[[%ticket_like]]"><i
                            class="glyphicon glyphicon-arrow-up"></i></button>
                <button type="button" class="vote__button vote__button--minus{$voted_minus_class}" data-action="vote" data-value="-1" data-id="{$id}" title="[[%ticket_dislike]]" aria-label="[[%ticket_dislike]]"><i
                            class="glyphicon glyphicon-arrow-down"></i></button>
            </span>
        </div>
        <div class="comment__text">
            {$text}
        </div>
    </div>

    <a href="[[~[[+section.id]]]]" class="comment__section"><i class="glyphicon glyphicon-folder-open"></i>
        [[+section.pagetitle]]</a> &rarr;
    <a href="[[~[[+ticket.id]]]]" class="comment__ticket">[[+ticket.pagetitle]]</a> &nbsp;
    <span class="comment__comments-count"><i class="glyphicon glyphicon-comment"></i> {$comments}</span>
</div>
