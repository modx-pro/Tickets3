<div class="ticket-item">
    <h3 class="ticket-item__title"><a href="[[~{$id}]]">{$pagetitle}</a></h3>
    <div class="ticket-item__content" data-ticket-content>
        {$introtext}<br/>
        <a href="[[~{$id}]]#cut" class="btn btn-default ticket-item__read-more">[[%ticket_read_more]]</a>
    </div>
    <div class="ticket-meta ticket-item__meta row" data-id="{$id}">
        <span class="col-md-5 ticket-meta__info">
            <svg class="tickets3-icon" viewBox="0 0 16 16" width="1em" height="1em" aria-hidden="true" focusable="false"><path fill="currentColor" d="M3 2h1v1h8V2h1v1h2v11H1V3h2V2zm0 4v7h10V6H3z"/></svg> {$date_ago}
            &nbsp;&nbsp;
            <svg class="tickets3-icon" viewBox="0 0 16 16" width="1em" height="1em" aria-hidden="true" focusable="false"><path fill="currentColor" d="M8 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM2 14c0-2.8 2.7-5 6-5s6 2.2 6 5H2z"/></svg> {$fullname}
        </span>
        <span class="col-md-2 ticket-meta__section"><a href="[[~[[+section.id]]]]"><svg class="tickets3-icon" viewBox="0 0 16 16" width="1em" height="1em" aria-hidden="true" focusable="false"><path fill="currentColor" d="M1 3h5l1.5 2H15v9H1V3zm1 3v7h12V7H2z"/></svg> [[+section.pagetitle]]</a></span>
        <span class="col-md-3 ticket-meta__stats">
            <span class="star ticket-meta__star{$star_class}" data-star-target="ticket">{$star_button} <span
                        class="star__count" data-star-count>{$stars}</span></span>
            &nbsp;&nbsp;
            <span class="ticket-meta__views"><svg class="tickets3-icon" viewBox="0 0 16 16" width="1em" height="1em" aria-hidden="true" focusable="false"><path fill="currentColor" d="M8 3C4.5 3 1.7 5.6 1 8c.7 2.4 3.5 5 7 5s6.3-2.6 7-5c-.7-2.4-3.5-5-7-5zm0 8a3 3 0 1 1 0-6 3 3 0 0 1 0 6z"/></svg> {$views}</span>
            &nbsp;&nbsp;
            <a class="ticket-meta__comments" href="[[~{$id}]][[+comments_anchor:default=`#comments`]]"><svg class="tickets3-icon" viewBox="0 0 16 16" width="1em" height="1em" aria-hidden="true" focusable="false"><path fill="currentColor" d="M2 2h12v8H6.5L3 13.5V10H2V2z"/></svg> {$comments}</a>  {$new_comments_html}
        </span>
        <span class="col-md-2 pull-right vote ticket-meta__vote{$vote_class}" data-vote-target="ticket" data-id="{$id}">
            <button type="button" class="vote__button vote__button--plus{$voted_plus_class}" data-action="vote" data-value="1" data-id="{$id}" title="[[%ticket_like]]" aria-label="[[%ticket_like]]"><svg class="tickets3-icon" viewBox="0 0 16 16" width="1em" height="1em" aria-hidden="true" focusable="false"><path fill="currentColor" d="M8 2l6 7h-4v5H6V9H2l6-7z"/></svg></button>
            {$vote_middle}
            <button type="button" class="vote__button vote__button--minus{$voted_minus_class}" data-action="vote" data-value="-1" data-id="{$id}" title="[[%ticket_dislike]]" aria-label="[[%ticket_dislike]]"><svg class="tickets3-icon" viewBox="0 0 16 16" width="1em" height="1em" aria-hidden="true" focusable="false"><path fill="currentColor" d="M8 14L2 7h4V2h4v5h4l-6 7z"/></svg></button>
        </span>
    </div>
</div>
