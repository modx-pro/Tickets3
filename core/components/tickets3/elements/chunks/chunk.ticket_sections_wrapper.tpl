[[+modx.user.id:isloggedin:is=`1`:then=`
<span class="subscribe subscribe--section pull-right">
    <label for="tickets3-subscribe" class="subscribe__label checkbox">
        <input type="checkbox" name="" id="tickets3-subscribe" data-action="subscribe-section" value="1" data-id="[[*id]]"
               [[+subscribed:notempty=`checked`]]/> [[%tickets3_section_notify]]
    </label>
</span>
`:else=``]]

<div class="ticket-list">
    {$output}
</div>
