<?php

$properties = array();

$tmp = array(
    'tpl' => array(
        'type' => 'textfield',
        'value' => 'tpl.Tickets3.author.subscribe',
    ),
    'Tickets3Init' => array(
        'type' => 'textfield',
        'value' => '0',
    ),
    'createdby' => array(
        'type' => 'textfield',
        'value' => '0',
    ),
);

foreach ($tmp as $k => $v) {
    $properties[$k] = array_merge(array(
        'name' => $k,
        'desc' => 'tickets3_prop_' . $k,
        'lexicon' => 'tickets3:properties',
    ), $v);
}

return $properties;
