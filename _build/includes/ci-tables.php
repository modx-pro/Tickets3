<?php

/**
 * Single source of truth for Tickets package table names.
 */
function ciTicketsTables()
{
    return array(
        'tickets_votes', 'tickets_stars', 'tickets_files', 'tickets_comments',
        'tickets_threads', 'tickets_views', 'tickets_totals', 'tickets_authors',
        'tickets_author_actions', 'tickets_mail_queues',
    );
}
