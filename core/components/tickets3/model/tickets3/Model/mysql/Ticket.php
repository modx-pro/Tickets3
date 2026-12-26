<?php

namespace tickets3\Model\mysql;

use xPDO\xPDO;

class Ticket extends \tickets3\Model\Ticket
{
    public static $metaMap = array (
        'package' => 'tickets3\\Model',
        'version' => '3.0',
        'extends' => 'MODX\\Revolution\\modResource',
        'tableMeta' =>
        array (
            'engine' => 'InnoDB',
        ),
        'fields' =>
        array (
            'class_key' => 'tickets3\\Model\\Ticket',
        ),
        'fieldMeta' =>
        array (
            'class_key' =>
            array (
                'dbtype' => 'varchar',
                'precision' => '100',
                'phptype' => 'string',
                'null' => false,
                'default' => 'tickets3\\Model\\Ticket',
            ),
        ),
        'composites' =>
        array (
            'Views' =>
            array (
                'class' => 'tickets3\\Model\\TicketView',
                'local' => 'id',
                'foreign' => 'parent',
                'cardinality' => 'many',
                'owner' => 'local',
            ),
            'Votes' =>
            array (
                'class' => 'tickets3\\Model\\TicketVote',
                'local' => 'id',
                'foreign' => 'id',
                'cardinality' => 'many',
                'owner' => 'local',
            ),
            'Stars' =>
            array (
                'class' => 'tickets3\\Model\\TicketStar',
                'local' => 'id',
                'foreign' => 'id',
                'cardinality' => 'many',
                'owner' => 'local',
            ),
            'Files' =>
            array (
                'class' => 'tickets3\\Model\\TicketFile',
                'local' => 'id',
                'foreign' => 'parent',
                'cardinality' => 'many',
                'owner' => 'local',
            ),
            'Total' =>
            array (
                'class' => 'tickets3\\Model\\TicketTotal',
                'local' => 'id',
                'foreign' => 'id',
                'cardinality' => 'one',
                'owner' => 'local',
            ),
        ),
        'aggregates' =>
        array (
            'Section' =>
            array (
                'class' => 'tickets3\\Model\\Tickets3Section',
                'local' => 'parent',
                'foreign' => 'id',
                'cardinality' => 'one',
                'owner' => 'foreign',
            ),
            'Threads' =>
            array (
                'class' => 'tickets3\\Model\\TicketThread',
                'local' => 'id',
                'foreign' => 'resource',
                'cardinality' => 'many',
                'owner' => 'local',
            ),
        ),
    );
}
