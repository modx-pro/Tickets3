<div class="latest-item">
    <span class="latest-item__user"><i class="glyphicon glyphicon-user"></i> {$fullname}</span> <span
            class="latest-item__date">{$date_ago}</span>
    <br/>
    <span class="latest-item__section">
        <i class="glyphicon glyphicon-folder-open"></i> <a href="[[~[[+section.id]]]]">[[+section.pagetitle]]</a> <span
                class="latest-item__arrow">&rarr;</span>
    </span>
    <span class="latest-item__ticket">
        <a href="[[~{$id}]]">{$pagetitle}</a>
    </span>
    <nobr><a href="[[~{$id}]][[+comments_anchor:default=`#comments`]]"><i class="glyphicon glyphicon-comment"></i> <span class="latest-item__comments">{$comments}</span></a></nobr>
</div>
