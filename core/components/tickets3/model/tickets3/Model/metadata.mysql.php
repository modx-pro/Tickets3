<?php

$xpdo_meta_map = array (
    'version' => '3.0',
    'namespace' => 'tickets3\\Model',
    'namespacePrefix' => '',
    'class_map' =>
    array (
        'MODX\\Revolution\\modResource' =>
        array (
            0 => 'tickets3\\Model\\Tickets3Section',
            1 => 'tickets3\\Model\\Ticket',
        ),
        'xPDO\\Om\\xPDOSimpleObject' =>
        array (
            0 => 'tickets3\\Model\\TicketComment',
            1 => 'tickets3\\Model\\TicketThread',
            2 => 'tickets3\\Model\\TicketQueue',
            3 => 'tickets3\\Model\\TicketFile',
        ),
        'xPDO\\Om\\xPDOObject' =>
        array (
            0 => 'tickets3\\Model\\TicketVote',
            1 => 'tickets3\\Model\\TicketStar',
            2 => 'tickets3\\Model\\TicketView',
            3 => 'tickets3\\Model\\TicketAuthor',
            4 => 'tickets3\\Model\\TicketAuthorAction',
            5 => 'tickets3\\Model\\TicketTotal',
        ),
    ),
);
