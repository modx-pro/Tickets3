<?php

/**
 * Verifies the MODX 3 spike install gate (#262 Phase A increment 1):
 * namespace registered, snippets/settings/media source installed,
 * and tickets3 tables created by the tables resolver. Runtime
 * features are ported in later increments; this script only proves
 * the package built and installed.
 */

use MODX\Revolution\modMenu;
use MODX\Revolution\modNamespace;
use MODX\Revolution\modSnippet;
use MODX\Revolution\modSystemSetting;
use MODX\Revolution\Sources\modMediaSource;

$base = getenv('MODX_TEST_BASE');
if (!is_string($base) || $base === '') {
    fwrite(STDERR, "MODX_TEST_BASE is not set\n");
    exit(2);
}
$base = rtrim($base, '/') . '/';
require $base . 'config.core.php';
require_once MODX_CORE_PATH . 'vendor/autoload.php';

/** @var \MODX\Revolution\modX $modx */
$modx = new \MODX\Revolution\modX();
$modx->initialize('mgr');
$modx->getService('error', 'error.modError');

$failures = array();
$check = function (bool $ok, string $label) use (&$failures) {
    echo ($ok ? 'OK   ' : 'FAIL ') . $label . "\n";
    if (!$ok) {
        $failures[] = $label;
    }
};

$pdoVendor = MODX_CORE_PATH . 'components/pdotools/vendor/';
$pdoAutoload = $pdoVendor . 'composer/autoload_psr4.php';
$pdoAutoloadSrc = is_file($pdoAutoload) ? (string)file_get_contents($pdoAutoload) : '';
$check(is_file($pdoVendor . 'fenom/fenom/src/Fenom.php'), 'pdoTools Fenom stays installed');
$check(!is_dir($pdoVendor . 'modx/revolution'), 'pdoTools vendor has no modx/revolution');
$check(
    $pdoAutoloadSrc !== '' && strpos($pdoAutoloadSrc, "'MODX\\\\'") === false,
    'pdoTools autoload does not register MODX classes'
);

$check((bool)$modx->getObject(modNamespace::class, array('name' => 'tickets3')), 'namespace "tickets3" registered');
$menu = $modx->getObject(modMenu::class, array('text' => 'tickets3', 'namespace' => 'tickets3'));
$check(
    $menu && $menu->get('parent') === 'components' && $menu->get('action') === 'home',
    'manager menu tickets3 installed under components'
);
$check(
    (bool)$modx->getObject(modSnippet::class, array('name' => 'TicketComments')),
    'snippet TicketComments installed'
);
$check(
    $modx->getCount(modSnippet::class, array('name:IN' => array(
        'TicketComments', 'TicketForm', 'TicketMeta', 'getTickets3', 'TicketLatest',
    ))) >= 5,
    'core Tickets3 snippets installed'
);
$check(
    (bool)$modx->getObject(modSystemSetting::class, array('key' => 'tickets3.frontend_js')),
    'system setting tickets3.frontend_js installed'
);
$gallery3xSync = $modx->getObject(modSystemSetting::class, array('key' => 'tickets3.gallery3x_sync'));
$check(
    $gallery3xSync && empty($gallery3xSync->get('value')),
    'system setting tickets3.gallery3x_sync installed and off'
);
$check(
    (bool)$modx->getObject(modMediaSource::class, array('name' => 'Tickets3 Files')),
    'media source "Tickets3 Files" installed'
);

$prefix = $modx->getOption('table_prefix', null, 'modx_');
$stmt = $modx->query("SHOW TABLES LIKE '" . $prefix . "tickets3_%'");
$tables = $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : array();
sort($tables);
echo 'Tables: ' . implode(', ', $tables) . "\n";
$check(count($tables) >= 10, 'tickets3 tables created (' . count($tables) . ')');

// CRUD smoke on the merged tickets3\\Model classes (increment 2):
// create + reload + remove a thread and a queue letter.
$modx->addPackage('tickets3\\Model', MODX_CORE_PATH . 'components/tickets3/model/', null);

$thread = $modx->newObject('tickets3\\Model\\TicketThread');
$thread->fromArray(array(
    'name' => 'spike-verify-thread',
    'resource' => 0,
    'createdon' => date('Y-m-d H:i:s'),
));
$threadSaved = $thread->save();
$loadedThread = $threadSaved
    ? $modx->getObject('tickets3\\Model\\TicketThread', array('name' => 'spike-verify-thread'))
    : null;
$check(
    $loadedThread !== null && (int)$loadedThread->get('id') === (int)$thread->get('id'),
    'TicketThread CRUD roundtrip'
);
if ($loadedThread) {
    $loadedThread->remove();
}

$letter = $modx->newObject('tickets3\\Model\\TicketQueue');
$letter->fromArray(array(
    'uid' => 0,
    'subject' => 'spike-verify-letter',
    'body' => 'probe',
    'email' => 'probe@example.com',
));
$letterSaved = $letter->save();
$loadedLetter = $letterSaved
    ? $modx->getObject('tickets3\\Model\\TicketQueue', array('subject' => 'spike-verify-letter'))
    : null;
$check(
    $loadedLetter !== null && (int)$loadedLetter->get('id') === (int)$letter->get('id'),
    'TicketQueue CRUD roundtrip'
);
if ($loadedLetter) {
    $loadedLetter->remove();
}

// Service smoke (increment 3): instantiate the ported Tickets3
// service, initialize the web context and render a comment node
// through templateNode + pdoTools3 getChunk.
try {
    $tickets3 = new \Tickets3\Tickets3($modx, array('allowGuest' => true, 'json_response' => false));
    $tickets3->initialize('web');
    $row = array(
        'id' => 999001,
        'thread' => 0,
        'parent' => 0,
        'text' => 'SpikeTemplateNodeMarker',
        'name' => 'Spike Tester',
        'email' => 'spike@example.com',
        'ip' => '127.0.0.1',
        'rating' => 0,
        'rating_plus' => 0,
        'rating_minus' => 0,
        'createdon' => date('Y-m-d H:i:s'),
        'createdby' => 0,
        'editedon' => null,
        'editedby' => 0,
        'published' => 1,
        'deleted' => 0,
        'resource' => 0,
        'user_email' => '',
        'fullname' => 'Spike Tester',
        'username' => '',
        'ratings' => array(),
    );
    $html = $tickets3->templateNode($row, 'tpl.Tickets3.comment.one.guest');
    $check(strpos($html, 'SpikeTemplateNodeMarker') !== false, 'Tickets3::templateNode renders marker text');
    if (strpos($html, 'SpikeTemplateNodeMarker') === false) {
        echo 'templateNode output: ' . substr(preg_replace('/\s+/', ' ', strip_tags($html)), 0, 300) . "\n";
    }
} catch (Throwable $throwable) {
    $check(false, 'Tickets3 service smoke threw ' . get_class($throwable) . ': ' . $throwable->getMessage());
}

if (!empty($failures)) {
    fwrite(STDERR, 'MODX3_VERIFY_FAIL: ' . implode('; ', $failures) . "\n");
    exit(1);
}
echo "MODX3_VERIFY_OK\n";
