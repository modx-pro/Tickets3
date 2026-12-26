<?php

namespace tickets3\Model\mysql;

use xPDO\xPDO;

class Tickets3Section extends \tickets3\Model\Tickets3Section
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
            'class_key' => 'tickets3\\Model\\Tickets3Section',
        ),
        'fieldMeta' =>
        array (
            'class_key' =>
            array (
                'dbtype' => 'varchar',
                'precision' => '100',
                'phptype' => 'string',
                'null' => false,
                'default' => 'tickets3\\Model\\Tickets3Section',
            ),
        ),
        'composites' =>
        array (
            'Tickets3' =>
            array (
                'class' => 'tickets3\\Model\\Ticket',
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
    );
}
