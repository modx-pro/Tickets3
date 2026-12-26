<?php

define('MODX_API_MODE', true);

/** @noinspection PhpIncludeInspection */
require_once dirname(dirname(dirname(dirname(dirname(__FILE__))))) . '/index.php';
/** @var \MODX\Revolution\modX $modx */
$modx->services->add('error', new \MODX\Revolution\Error\modError($modx));
$modx->error = $modx->services->get('error');
$modx->getRequest();
$modx->setLogLevel(\MODX\Revolution\modX::LOG_LEVEL_ERROR);
$modx->setLogTarget('FILE');
$modx->error->message = null;

$time = time();

// Removes votes cast outside the section voting window through the
// model, so tickets3_author_actions, tickets3_totals and author ratings
// stay in sync (a raw DELETE used to leave them stale), and recounts
// the rating of the affected comments only.
try {
    $removed = \tickets3\Model\TicketVote::removeExpired($modx);
    echo 'Removed ' . $removed . " expired votes.\n";
} catch (\Throwable $throwable) {
    $modx->log(
        \MODX\Revolution\modX::LOG_LEVEL_ERROR,
        '[Tickets3] remove_votes failed with ' . get_class($throwable) . ': ' . $throwable->getMessage()
    );
    echo "remove_votes failed: " . $throwable->getMessage() . "\n";
}
echo "Done in " . (time() - $time) . " sec.\n\n";
