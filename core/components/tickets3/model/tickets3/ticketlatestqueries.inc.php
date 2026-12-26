<?php

/**
 * Query configs for TicketLatest comments modes.
 *
 * @package tickets3
 */

if (!function_exists('tickets3_ticket_latest_thread_first')) {
    /**
     * Latest comments: lead with TicketThread ordered by denormalized comment_time.
     *
     * pdoFetch primary alias equals the class name (TicketThread). Join alias Thread is used
     * when TicketComment is primary (&user path and tickets3 action).
     *
     * @param string $ticketSelect
     * @param string $commentSelect
     * @return array{class:string,where:array,innerJoin:array,select:array,groupby:string}
     */
    function tickets3_ticket_latest_thread_first($ticketSelect, $commentSelect)
    {
        return array(
            'class' => 'tickets3\Model\TicketThread',
            'where' => array(
                'TicketThread.deleted' => 0,
                'TicketThread.comment_last:>' => 0,
            ),
            'innerJoin' => array(
                'Ticket' => array(
                    'class' => 'tickets3\Model\Ticket',
                    'on' => '`Ticket`.`id` = `TicketThread`.`resource`',
                ),
                'TicketComment' => array(
                    'class' => 'tickets3\Model\TicketComment',
                    'on' => '`TicketComment`.`id` = `TicketThread`.`comment_last` AND `TicketComment`.`deleted` = 0',
                ),
            ),
            'select' => array(
                'TicketThread' => '`TicketThread`.`comments`',
                'TicketComment' => $commentSelect,
                'Ticket' => $ticketSelect,
            ),
            'groupby' => '',
        );
    }
}

if (!function_exists('tickets3_ticket_latest_user_comments')) {
    /**
     * Comments filtered by &user=: TicketComment primary, Thread join alias.
     *
     * @param string $ticketSelect
     * @param string $commentSelect
     * @return array{class:string,where:array,innerJoin:array,select:array,groupby:string}
     */
    function tickets3_ticket_latest_user_comments($ticketSelect, $commentSelect)
    {
        return array(
            'class' => 'tickets3\Model\TicketComment',
            'where' => array(
                'TicketComment.deleted' => 0,
            ),
            'innerJoin' => array(
                'Thread' => array(
                    'class' => 'tickets3\Model\TicketThread',
                    'on' => '`TicketComment`.`thread` = `Thread`.`id` AND `Thread`.`deleted` = 0',
                ),
                'Ticket' => array(
                    'class' => 'tickets3\Model\Ticket',
                    'on' => '`Ticket`.`id` = `Thread`.`resource`',
                ),
            ),
            'select' => array(
                'TicketComment' => $commentSelect,
                'Ticket' => $ticketSelect,
                'Thread' => '`Thread`.`comments`',
            ),
            // No GROUP BY: joins are many-to-one (MySQL 8
            // ONLY_FULL_GROUP_BY, #263).
            'groupby' => '',
        );
    }
}
