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

// The generated model is committed (tickets3\Model\* under
// model/tickets3/Model/, hand-merged with the custom entity classes).
// Regeneration is explicit: a stale schema stamp fails the build instead
// of silently packaging old model code.
$metadataPath = $sources['model'] . 'tickets3/Model/metadata.mysql.php';
$schemaStampPath = $sources['model'] . 'tickets3/Model/.schema.sha256';
$schemaHash = is_file($sources['xml']) ? hash_file('sha256', $sources['xml']) : '';
if (file_exists($metadataPath)) {
    $stamp = is_file($schemaStampPath) ? trim((string)file_get_contents($schemaStampPath)) : '';
    if ($schemaHash !== '' && $stamp !== $schemaHash) {
        $modx->log(
            modX::LOG_LEVEL_ERROR,
            'Schema changed but model was not regenerated. Regenerate model from ' . $sources['xml']
            . ' and update ' . $schemaStampPath . ' (expected ' . $schemaHash . ', got '
                . ($stamp !== '' ? $stamp : 'missing') . ').'
        );
        exit(1);
    }
    $modx->log(modX::LOG_LEVEL_ERROR, 'Model already generated at ' . $metadataPath . ', skipping regeneration.');
    return;
}

// Remove legacy generated model artifacts (pre-MODX 3 mysql/ stubs).
rrmdir($sources['model'] . PKG_NAME_LOWER . '/mysql');
rrmdir($sources['model'] . 'Tickets3');

// Generate a new one. No modUser composite append: the MODX 3
// metadata format differs and TicketAuthor is looked up by its id
// (which is the user id by design) instead of a modUser relation.
$generator->parseSchema($sources['xml'], $sources['model']);
if ($schemaHash !== '') {
    file_put_contents($schemaStampPath, $schemaHash . "\n");
}
