<div class="latest-item{$guest}">
    <span class="latest-item__user"><i class="glyphicon glyphicon-user"></i> {$fullname}</span> <span
            class="latest-item__date">{$date_ago}</span>
    <br/>
    <span class="latest-item__ticket">
        <a href="[[~[[+ticket.id]]]]#comment-{$id}">[[+ticket.pagetitle]]</a>
    </span>
    <nobr><i class="glyphicon glyphicon-comment"></i> <span class="latest-item__comments">{$comments}</span></nobr>
</div>
