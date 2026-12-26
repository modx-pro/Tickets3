<div class="latest-item">
    <span class="latest-item__user"><svg class="tickets3-icon" viewBox="0 0 16 16" width="1em" height="1em" aria-hidden="true" focusable="false"><path fill="currentColor" d="M8 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM2 14c0-2.8 2.7-5 6-5s6 2.2 6 5H2z"/></svg> {$fullname}</span> <span
            class="latest-item__date">{$date_ago}</span>
    <br/>
    <span class="latest-item__section">
        <svg class="tickets3-icon" viewBox="0 0 16 16" width="1em" height="1em" aria-hidden="true" focusable="false"><path fill="currentColor" d="M1 3h5l1.5 2H15v9H1V3zm1 3v7h12V7H2z"/></svg> <a href="[[~[[+section.id]]]]">[[+section.pagetitle]]</a> <span
                class="latest-item__arrow">&rarr;</span>
    </span>
    <span class="latest-item__ticket">
        <a href="[[~{$id}]]">{$pagetitle}</a>
    </span>
    <nobr><a href="[[~{$id}]][[+comments_anchor:default=`#comments`]]"><svg class="tickets3-icon" viewBox="0 0 16 16" width="1em" height="1em" aria-hidden="true" focusable="false"><path fill="currentColor" d="M2 2h12v8H6.5L3 13.5V10H2V2z"/></svg> <span class="latest-item__comments">{$comments}</span></a></nobr>
</div>
