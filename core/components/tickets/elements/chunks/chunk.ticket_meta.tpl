<div class="ticket-meta row" data-id="{$id}">
    <span class="col-md-5 ticket-meta__info">
        <i class="glyphicon glyphicon-calendar"></i> {$date_ago}
        &nbsp;&nbsp;
        <i class="glyphicon glyphicon-user"></i> {$fullname}
    </span>
    <span class="col-md-2 ticket-meta__section"><a href="[[~[[+section.id]]]]">
            <i class="glyphicon glyphicon-folder-open"></i> [[+section.pagetitle]]</a>
    </span>
    <span class="col-md-2 ticket-meta__stats">
        <span class="star ticket-meta__star{$star_class}" data-star-target="ticket">{$star_button} <span
                    class="star__count" data-star-count>{$stars}</span></span>
        &nbsp;&nbsp;
        <span class="ticket-meta__views"><i class="glyphicon glyphicon-eye-open"></i> {$views}</span>
    </span>
    <span class="pull-right vote ticket-meta__vote{$vote_class}" data-vote-target="ticket" data-id="{$id}">
        <button type="button" class="vote__button vote__button--plus{$voted_plus_class}" data-action="vote" data-value="1" data-id="{$id}" title="[[%ticket_like]]" aria-label="[[%ticket_like]]">
            <i class="glyphicon glyphicon-arrow-up"></i>
        </button>
        {$vote_middle}
        <button type="button" class="vote__button vote__button--minus{$voted_minus_class}" data-action="vote" data-value="-1" data-id="{$id}" title="[[%ticket_dislike]]" aria-label="[[%ticket_dislike]]">
            <i class="glyphicon glyphicon-arrow-down"></i>
        </button>
    </span>
</div>
{$files_list}
