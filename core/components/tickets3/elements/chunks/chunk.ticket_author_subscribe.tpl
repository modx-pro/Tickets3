[[+modx.user.id:isloggedin:is=`1`:then=`
<span class="subscribe subscribe--author pull-right">
    <label class="subscribe__label checkbox">
        <input type="checkbox" name="" id="tickets3-author-subscribe" data-action="subscribe-author" value="1" data-id="{$author_id}"
               [[+subscribed:notempty=`checked`]]/> [[%tickets3_author_notify]]
    </label>
</span>
`:else=``]]
