<?php

use MODX\Revolution\Error\modError;
use MODX\Revolution\modX;

if (!defined('MODX_BASE_PATH')) {
    require 'build.config.php';
}

// Define sources
$root = dirname(dirname(__FILE__)) . '/';
$sources = array(
    'root' => $root,
    'build' => $root . '_build/',
    'source_core' => $root . 'core/components/' . PKG_NAME_LOWER,
    'model' => $root . 'core/components/' . PKG_NAME_LOWER . '/model/',
    'schema' => $root . 'core/components/' . PKG_NAME_LOWER . '/model/schema/',
    'xml' => $root . 'core/components/' . PKG_NAME_LOWER . '/model/schema/' . PKG_NAME_LOWER . '.mysql.schema.xml',
);
unset($root);

/** @noinspection PhpIncludeInspection */
require_once MODX_CORE_PATH . 'vendor/autoload.php';
/** @noinspection PhpIncludeInspection */
require $sources['build'] . '/includes/functions.php';

$modx = new modX();
$modx->initialize('mgr');
$modx->services->add('error', new modError($modx));
$modx->error = $modx->services->get('error');
$modx->setLogLevel(modX::LOG_LEVEL_ERROR);
$modx->setLogTarget(PHP_SAPI === 'cli' ? 'ECHO' : 'HTML');

/** @var \xPDO\Om\xPDOManager $manager */
$manager = $modx->getManager();
/** @var \xPDO\Om\xPDOGenerator $generator */
$generator = $manager->getGenerator();

// The generated model is committed (tickets\Model\* under
// model/tickets/Model/, hand-merged with the custom entity classes).
// Regenerate only when it is absent (fresh schema iteration);
// blind regeneration would overwrite the merged custom methods.
$metadataPath = $sources['model'] . 'tickets/Model/metadata.mysql.php';
if (file_exists($metadataPath)) {
    $modx->log(modX::LOG_LEVEL_ERROR, 'Model already generated at ' . $metadataPath . ', skipping regeneration.');
    return;
}

// Remove legacy generated model artifacts (pre-MODX 3 mysql/ stubs).
rrmdir($sources['model'] . PKG_NAME_LOWER . '/mysql');
rrmdir($sources['model'] . 'Tickets');

// Generate a new one. No modUser composite append: the MODX 3
// metadata format differs and TicketAuthor is looked up by its id
// (which is the user id by design) instead of a modUser relation.
$generator->parseSchema($sources['xml'], $sources['model']);
