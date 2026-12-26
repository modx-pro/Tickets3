<?php

/** @var \MODX\Revolution\modX $modx */
/** @var array $namespace */

require_once $namespace['path'] . 'autoload.php';
tickets3_register_model_autoload($namespace['path']);

require_once $namespace['path'] . 'model/tickets3/tickets3.class.php';

// Register the model package on every request: processor-only
// requests (e.g. mgr connector calls) may run before the Tickets3
// service is ever constructed, and xPDO cannot load
// tickets3\Model\* classes (path casing) without the package.
// Helper classes such as Gallery3xSync are not on the xPDO map;
// tickets3_register_model_autoload() loads them from Model/*.php.
$modx->addPackage('tickets3\\Model', $namespace['path'] . 'model/', null);

$modx->services->add('tickets3', function ($c) use ($modx) {
    $config = $c['tickets3_config'] ?? array();
    $c['tickets3_config'] = array();

    return new \Tickets3\Tickets3($modx, $config);
});

// Processors live in processors/<context>/<group>/<action>.class.php
// under Tickets3\Processors\<Context>\<Group>\<Action> names.
spl_autoload_register(function ($class) use ($namespace) {
    $prefix = 'Tickets3\\Processors\\';
    if (strpos($class, $prefix) === 0) {
        $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
        $file = $namespace['path'] . 'processors/' . strtolower($relative) . '.class.php';
        if (is_file($file)) {
            require_once $file;
        }
    }
});

// MODX 3 Resource Create/Update looks up {class_key}CreateProcessor
// and {class_key}UpdateProcessor. The manager form posts
// Resource/Update, so these aliases keep section subscribers and
// the ticket save rules on that path (#129).
$tickets3ProcessorAliases = array(
    'tickets3\\Model\\Tickets3SectionCreateProcessor' => 'Tickets3\\Processors\\Mgr\\Section\\Create',
    'tickets3\\Model\\Tickets3SectionUpdateProcessor' => 'Tickets3\\Processors\\Mgr\\Section\\Update',
    'tickets3\\Model\\TicketCreateProcessor' => 'Tickets3\\Processors\\Mgr\\Ticket\\Create',
    'tickets3\\Model\\TicketUpdateProcessor' => 'Tickets3\\Processors\\Mgr\\Ticket\\Update',
);
foreach ($tickets3ProcessorAliases as $alias => $target) {
    if (!class_exists($alias, false) && class_exists($target)) {
        class_alias($target, $alias);
    }
}
