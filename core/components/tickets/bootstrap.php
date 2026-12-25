<?php

/** @var \MODX\Revolution\modX $modx */
/** @var array $namespace */

require_once $namespace['path'] . 'autoload.php';
tickets_register_model_autoload($namespace['path']);

require_once $namespace['path'] . 'model/tickets/tickets.class.php';

// Register the model package on every request: processor-only
// requests (e.g. mgr connector calls) may run before the Tickets
// service is ever constructed, and xPDO cannot load
// tickets\Model\* classes (path casing) without the package.
// Helper classes such as Gallery3xSync are not on the xPDO map;
// tickets_register_model_autoload() loads them from Model/*.php.
$modx->addPackage('tickets\\Model', $namespace['path'] . 'model/', null);

$modx->services->add('tickets', function ($c) use ($modx) {
    $config = $c['tickets_config'] ?? array();
    $c['tickets_config'] = array();

    return new \Tickets\Tickets($modx, $config);
});

// Processors live in processors/<context>/<group>/<action>.class.php
// under Tickets\Processors\<Context>\<Group>\<Action> names.
spl_autoload_register(function ($class) use ($namespace) {
    $prefix = 'Tickets\\Processors\\';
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
$ticketsProcessorAliases = array(
    'tickets\\Model\\TicketsSectionCreateProcessor' => 'Tickets\\Processors\\Mgr\\Section\\Create',
    'tickets\\Model\\TicketsSectionUpdateProcessor' => 'Tickets\\Processors\\Mgr\\Section\\Update',
    'tickets\\Model\\TicketCreateProcessor' => 'Tickets\\Processors\\Mgr\\Ticket\\Create',
    'tickets\\Model\\TicketUpdateProcessor' => 'Tickets\\Processors\\Mgr\\Ticket\\Update',
);
foreach ($ticketsProcessorAliases as $alias => $target) {
    if (!class_exists($alias, false) && class_exists($target)) {
        class_alias($target, $alias);
    }
}
