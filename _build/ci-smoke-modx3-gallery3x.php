<?php

/**
 * In-process smoke for Tickets3 → Gallery3x file sync (#12).
 * Creates stub Gallery3x tables, enables tickets3.gallery3x_sync,
 * attaches an image and a non-image, then toggles delete/restore.
 */

use MODX\Revolution\modX;
use MODX\Revolution\Sources\modMediaSource;
use tickets3\Model\Gallery3xSync;
use tickets3\Model\TicketFile;

$base = getenv('MODX_TEST_BASE');
if (!is_string($base) || $base === '') {
    fwrite(STDERR, "MODX_TEST_BASE is not set\n");
    exit(2);
}
$base = rtrim($base, '/') . '/';
require $base . 'config.core.php';
require_once MODX_CORE_PATH . 'vendor/autoload.php';

$modx = new modX();
$modx->initialize('mgr');

$failures = array();
$check = function (bool $ok, string $label) use (&$failures) {
    echo ($ok ? 'OK   ' : 'FAIL ') . $label . "\n";
    if (!$ok) {
        $failures[] = $label;
    }
};
$fail = function ($message) {
    fwrite(STDERR, "SMOKE3G_FAIL: {$message}\n");
    exit(1);
};

$admin = $modx->getObject('MODX\Revolution\modUser', 1);
if (!$admin) {
    $fail('admin user #1 not found');
}
require_once __DIR__ . '/includes/ci-bootstrap.php';
ciAuthenticateAdmin($modx, $admin);

$modx->addPackage('tickets3\Model', MODX_CORE_PATH . 'components/tickets3/model/', null);
require_once MODX_CORE_PATH . 'components/tickets3/autoload.php';
tickets3_register_model_autoload(MODX_CORE_PATH . 'components/tickets3/');

$fetchRow = function (string $table, string $marker) use ($modx) {
    $stmt = $modx->query(
        'SELECT * FROM `' . $table . '` WHERE `extra_text2` = ' . $modx->quote($marker)
    );

    return $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
};
$activeByMarker = function (string $table, string $marker) use ($modx) {
    $stmt = $modx->query(
        'SELECT `active` FROM `' . $table . '` WHERE `extra_text2` = ' . $modx->quote($marker)
    );

    return $stmt ? (int)$stmt->fetchColumn() : -1;
};

$prefix = $modx->getOption('table_prefix', null, 'modx_');
$filesTable = $prefix . 'gallery3x_files';
$attachTable = $prefix . 'gallery3x_attachments';

$dropStubTables = function () use ($modx, $filesTable, $attachTable) {
    $modx->query('DROP TABLE IF EXISTS `' . $filesTable . '`');
    $modx->query('DROP TABLE IF EXISTS `' . $attachTable . '`');
};

$created = array(
    'ticket' => null,
    'section' => null,
    'image' => null,
    'doc' => null,
    'missing' => null,
    'trash' => null,
    'quiet' => null,
    'hashFile' => null,
);
$cleanup = function () use ($modx, &$created, $dropStubTables) {
    foreach (array('image', 'doc', 'ticket', 'missing', 'trash', 'quiet', 'section') as $key) {
        if ($created[$key] && $obj = $modx->getObject($created[$key]['class'], $created[$key]['id'])) {
            $obj->remove();
        }
    }
    if (!empty($created['hashFile']) && is_file($created['hashFile'])) {
        @unlink($created['hashFile']);
    }
    $dropStubTables();
    $modx->cacheManager->refresh();
};

$source = $modx->getObject(modMediaSource::class, array('name' => 'Tickets3 Files'));
if (!$source) {
    $fail('Tickets3 Files media source missing');
}
$sourceId = (int)$source->get('id');
$now = date('Y-m-d H:i:s');

$section = $modx->newObject('tickets3\Model\Tickets3Section');
$section->fromArray(array(
    'pagetitle' => 'G3xSyncSection' . bin2hex(random_bytes(3)),
    'alias' => 'g3x-sync-section-' . bin2hex(random_bytes(4)),
    'published' => 1,
    'parent' => 0,
    'context_key' => 'web',
    'content' => 'section',
    'content_type' => 1,
    'createdby' => 1,
    'createdon' => $now,
    'publishedon' => $now,
    'hidemenu' => 0,
    'deleted' => 0,
));
if (!$section->save()) {
    $fail('section fixture save failed');
}
$created['section'] = array('class' => 'tickets3\Model\Tickets3Section', 'id' => (int)$section->get('id'));

$ticket = $modx->newObject('tickets3\Model\Ticket');
$ticket->fromArray(array(
    'pagetitle' => 'G3xSyncTicket' . bin2hex(random_bytes(3)),
    'alias' => 'g3x-sync-ticket-' . bin2hex(random_bytes(4)),
    'published' => 1,
    'parent' => (int)$section->get('id'),
    'context_key' => 'web',
    'content' => 'ticket body',
    'introtext' => 'ticket intro',
    'content_type' => 1,
    'createdby' => 1,
    'createdon' => $now,
    'publishedon' => $now,
    'hidemenu' => 1,
    'deleted' => 0,
));
if (!$ticket->save()) {
    $cleanup();
    $fail('ticket fixture save failed');
}
$ticketId = (int)$ticket->get('id');
$created['ticket'] = array('class' => 'tickets3\Model\Ticket', 'id' => $ticketId);

$makeFile = function (array $fields) use ($modx, $ticketId, $sourceId, $now) {
    $file = $modx->newObject('tickets3\Model\TicketFile');
    $file->fromArray(array_merge(array(
        'class' => 'tickets3\Model\Ticket',
        'parent' => $ticketId,
        'path' => $ticketId . '/',
        'url' => '',
        'source' => $sourceId,
        'thumb' => '',
        'createdon' => $now,
        'createdby' => 1,
        'deleted' => 0,
        'rank' => 0,
        'description' => '',
    ), $fields));
    if (!$file->save()) {
        return null;
    }

    return $file;
};

$image = $makeFile(array(
    'name' => 'g3x-sync.jpg',
    'file' => 'g3x-sync.jpg',
    'type' => 'image',
    'hash' => sha1('g3x-sync-image'),
    'size' => 1200,
    'properties' => array('mime' => 'image/jpeg', 'width' => 320, 'height' => 240),
));
$doc = $makeFile(array(
    'name' => 'g3x-sync.pdf',
    'file' => 'g3x-sync.pdf',
    'type' => 'pdf',
    'hash' => sha1('g3x-sync-doc'),
    'size' => 800,
    'properties' => array('mime' => 'application/pdf'),
));
if (!$image || !$doc) {
    $cleanup();
    $fail('file fixture save failed');
}
$created['image'] = array('class' => 'tickets3\Model\TicketFile', 'id' => (int)$image->get('id'));
$created['doc'] = array('class' => 'tickets3\Model\TicketFile', 'id' => (int)$doc->get('id'));

$errorLog = MODX_CORE_PATH . 'cache/logs/error.log';
$errorBefore = is_file($errorLog) ? (string)file_get_contents($errorLog) : '';

$modx->config['tickets3.gallery3x_sync'] = true;
Gallery3xSync::syncFile($modx, $image);
$errorAfterMissing = is_file($errorLog) ? (string)file_get_contents($errorLog) : '';
$check($errorAfterMissing === $errorBefore, 'sync without Gallery3x tables writes no error.log');
$check(!Gallery3xSync::isReady($modx), 'sync stays idle when Gallery3x tables are absent');

$missingTicket = $modx->newObject('tickets3\Model\Ticket');
$missingTicket->fromArray(array(
    'pagetitle' => 'G3xMissingTicket' . bin2hex(random_bytes(3)),
    'alias' => 'g3x-missing-ticket-' . bin2hex(random_bytes(4)),
    'published' => 1,
    'parent' => (int)$section->get('id'),
    'context_key' => 'web',
    'content' => 'missing tables',
    'content_type' => 1,
    'createdby' => 1,
    'createdon' => $now,
    'publishedon' => $now,
    'hidemenu' => 1,
    'deleted' => 0,
));
if (!$missingTicket->save()) {
    $cleanup();
    $fail('missing-tables ticket fixture save failed');
}
$created['missing'] = array('class' => 'tickets3\Model\Ticket', 'id' => (int)$missingTicket->get('id'));
$missingFile = $makeFile(array(
    'parent' => (int)$missingTicket->get('id'),
    'path' => (int)$missingTicket->get('id') . '/',
    'name' => 'g3x-missing.txt',
    'file' => 'g3x-missing.txt',
    'type' => 'file',
    'hash' => sha1('g3x-missing-file'),
    'size' => 12,
));
if (!$missingFile) {
    $cleanup();
    $fail('missing-tables file fixture save failed');
}
$errorBeforeMissingRemove = is_file($errorLog) ? (string)file_get_contents($errorLog) : '';
$check((bool)$missingTicket->remove(), 'Ticket::remove() succeeds without Gallery3x tables');
$created['missing'] = null;
$errorAfterMissingRemove = is_file($errorLog) ? (string)file_get_contents($errorLog) : '';
$missingRemoveErrors = substr($errorAfterMissingRemove, strlen($errorBeforeMissingRemove));
$check($missingRemoveErrors === '' || stripos($missingRemoveErrors, 'Gallery3x') === false, 'missing Gallery3x tables '
    . 'write no errors on ticket remove');

$modx->query(
    'CREATE TABLE `' . $filesTable . '` (
        `id` int unsigned NOT NULL AUTO_INCREMENT,
        `resource_id` int unsigned NOT NULL DEFAULT 0,
        `source_id` int unsigned NOT NULL DEFAULT 0,
        `parent_id` int unsigned NOT NULL DEFAULT 0,
        `name` varchar(255) NOT NULL DEFAULT \'\',
        `alt` text,
        `description` text,
        `path` varchar(255) NOT NULL DEFAULT \'\',
        `file` varchar(255) NOT NULL DEFAULT \'\',
        `type` varchar(100) NOT NULL DEFAULT \'\',
        `size` int unsigned NOT NULL DEFAULT 0,
        `hash` varchar(32) NOT NULL DEFAULT \'\',
        `properties` text,
        `position` int NOT NULL DEFAULT 0,
        `group` varchar(255) NOT NULL DEFAULT \'\',
        `extra_text` varchar(255) NOT NULL DEFAULT \'\',
        `extra_text2` varchar(255) NOT NULL DEFAULT \'\',
        `extra_num` int NOT NULL DEFAULT 0,
        `extra_date` datetime DEFAULT NULL,
        `active` tinyint unsigned NOT NULL DEFAULT 1,
        `special` tinyint unsigned NOT NULL DEFAULT 0,
        `createdon` datetime DEFAULT NULL,
        `updatedon` datetime DEFAULT NULL,
        `createdby` int unsigned NOT NULL DEFAULT 0,
        `updatedby` int unsigned NOT NULL DEFAULT 0,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
);
$modx->query(
    'CREATE TABLE `' . $attachTable . '` (
        `id` int unsigned NOT NULL AUTO_INCREMENT,
        `resource_id` int unsigned NOT NULL DEFAULT 0,
        `source_id` int unsigned NOT NULL DEFAULT 0,
        `name` varchar(255) NOT NULL DEFAULT \'\',
        `description` text,
        `path` varchar(255) NOT NULL DEFAULT \'\',
        `file` varchar(255) NOT NULL DEFAULT \'\',
        `type` varchar(100) NOT NULL DEFAULT \'\',
        `size` int unsigned NOT NULL DEFAULT 0,
        `hash` varchar(32) NOT NULL DEFAULT \'\',
        `position` int NOT NULL DEFAULT 0,
        `group` varchar(255) NOT NULL DEFAULT \'\',
        `extra_text` varchar(255) NOT NULL DEFAULT \'\',
        `extra_text2` varchar(255) NOT NULL DEFAULT \'\',
        `extra_num` int NOT NULL DEFAULT 0,
        `extra_date` datetime DEFAULT NULL,
        `active` tinyint unsigned NOT NULL DEFAULT 1,
        `createdon` datetime DEFAULT NULL,
        `updatedon` datetime DEFAULT NULL,
        `createdby` int unsigned NOT NULL DEFAULT 0,
        `updatedby` int unsigned NOT NULL DEFAULT 0,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
);

$modx->config['tickets3.gallery3x_sync'] = false;
TicketFile::attachFilesToObject(
    $modx,
    'tickets3\Model\Ticket',
    array('parent' => $ticketId, 'createdby' => 1),
    $ticketId,
    $ticket,
    array('introtext', 'content')
);
$countStmt = $modx->query('SELECT COUNT(*) FROM `' . $filesTable . '`');
$countOff = $countStmt ? (int)$countStmt->fetchColumn() : -1;
$check($countOff === 0, 'disabled setting writes no Gallery3x rows');

$modx->config['tickets3.gallery3x_sync'] = true;
TicketFile::attachFilesToObject(
    $modx,
    'tickets3\Model\Ticket',
    array('parent' => $ticketId, 'createdby' => 1),
    $ticketId,
    $ticket,
    array('introtext', 'content')
);

$imageMarker = Gallery3xSync::markerForFile((int)$image->get('id'));
$docMarker = Gallery3xSync::markerForFile((int)$doc->get('id'));
$imageRow = $fetchRow($filesTable, $imageMarker);
$check(is_array($imageRow), 'ticket image synced into gallery3x_files');
$check(is_array($imageRow) && (int)$imageRow['resource_id'] === $ticketId, 'image resource_id is the ticket id');
$check(is_array($imageRow) && (int)$imageRow['source_id'] === $sourceId, 'image keeps the Tickets3 media source');
$check(is_array($imageRow) && (int)$imageRow['active'] === 1, 'synced image is active');
$check(is_array($imageRow) && $imageRow['file'] === 'g3x-sync.jpg', 'synced image keeps the Tickets3 filename');
$check(
    is_array($imageRow) && $imageRow['hash'] === md5(sha1('g3x-sync-image')),
    'missing local file falls back to md5 of stored hash'
);

$source->initialize();
$base = rtrim((string)$source->getBasePath(), '/\\');
$dir = $base . '/' . $ticketId;
if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
    $cleanup();
    $fail('could not create ticket files dir for hash smoke');
}
$payload = 'g3x-local-full-bytes';
$created['hashFile'] = $dir . '/g3x-sync.jpg';
if (file_put_contents($created['hashFile'], $payload) === false) {
    $cleanup();
    $fail('could not write local file for hash smoke');
}
Gallery3xSync::syncFile($modx, $image);
$imageRow = $fetchRow($filesTable, $imageMarker);
$check(
    is_array($imageRow) && $imageRow['hash'] === md5($payload),
    'local file sync hashes full contents with md5'
);

$docRow = $fetchRow($attachTable, $docMarker);
$check(is_array($docRow), 'non-image synced into gallery3x_attachments');
$check(is_array($docRow) && (int)$docRow['resource_id'] === $ticketId, 'attachment resource_id is the ticket id');
$check(is_array($docRow) && (int)$docRow['active'] === 1, 'synced attachment is active');

$image->set('deleted', 1);
$image->save();
Gallery3xSync::syncFile($modx, $image);
$check($activeByMarker($filesTable, $imageMarker) === 0, 'deleted ticket file deactivates Gallery3x image');

$image->set('deleted', 0);
$image->save();
Gallery3xSync::syncFile($modx, $image);
$check($activeByMarker($filesTable, $imageMarker) === 1, 'restored ticket file reactivates Gallery3x image');

$imageRemoved = (bool)$image->remove();
$check($imageRemoved, 'hard remove of ticket image succeeds');
if ($imageRemoved) {
    $created['image'] = null;
}
$check($activeByMarker($filesTable, $imageMarker) === 0, 'hard remove deactivates Gallery3x image');

$activeTickets3Rows = function (int $resourceId) use ($modx, $filesTable, $attachTable) {
    $count = 0;
    foreach (array($filesTable, $attachTable) as $table) {
        $stmt = $modx->query(
            'SELECT COUNT(*) FROM `' . $table . '` WHERE `resource_id` = ' . (int)$resourceId
            . ' AND `extra_text2` LIKE ' . $modx->quote('tickets3-file:%')
            . ' AND `active` = 1'
        );
        $count += $stmt ? (int)$stmt->fetchColumn() : 0;
    }

    return $count;
};
$trashTicket = $modx->newObject('tickets3\Model\Ticket');
$trashTicket->fromArray(array(
    'pagetitle' => 'G3xTrashTicket' . bin2hex(random_bytes(3)),
    'alias' => 'g3x-trash-ticket-' . bin2hex(random_bytes(4)),
    'published' => 1,
    'parent' => (int)$section->get('id'),
    'context_key' => 'web',
    'content' => 'trash',
    'content_type' => 1,
    'createdby' => 1,
    'createdon' => $now,
    'publishedon' => $now,
    'hidemenu' => 1,
    'deleted' => 0,
));
if (!$trashTicket->save()) {
    $cleanup();
    $fail('trash ticket fixture save failed');
}
$trashTicketId = (int)$trashTicket->get('id');
$created['trash'] = array('class' => 'tickets3\Model\Ticket', 'id' => $trashTicketId);
$trashFile = $makeFile(array(
    'parent' => $trashTicketId,
    'path' => $trashTicketId . '/',
    'name' => 'g3x-trash.jpg',
    'file' => 'g3x-trash.jpg',
    'type' => 'image',
    'hash' => sha1('g3x-trash-image'),
    'size' => 400,
    'properties' => array('mime' => 'image/jpeg', 'width' => 80, 'height' => 80),
));
if (!$trashFile) {
    $cleanup();
    $fail('trash file fixture save failed');
}
Gallery3xSync::syncFile($modx, $trashFile);
$trashMarker = Gallery3xSync::markerForFile((int)$trashFile->get('id'));
$check($activeByMarker($filesTable, $trashMarker) === 1, 'trash fixture image synced into Gallery3x');
$modx->invokeEvent('OnEmptyTrash', array('ids' => array($trashTicketId)));
$check($activeByMarker($filesTable, $trashMarker) === 0, 'OnEmptyTrash deactivates Gallery3x image');
$check($activeTickets3Rows($trashTicketId) === 0, 'OnEmptyTrash leaves no active Gallery3x rows for the ticket');
$trashTicket->remove();
$created['trash'] = null;

$check((bool)$ticket->remove(), 'Ticket::remove() succeeds after Gallery3x sync');
$created['ticket'] = null;
$created['doc'] = null;
$check($activeTickets3Rows($ticketId) === 0, 'Ticket::remove() leaves no active Gallery3x rows for the ticket');

$modx->config['tickets3.gallery3x_sync'] = false;
$quietTicket = $modx->newObject('tickets3\Model\Ticket');
$quietTicket->fromArray(array(
    'pagetitle' => 'G3xQuietTicket' . bin2hex(random_bytes(3)),
    'alias' => 'g3x-quiet-ticket-' . bin2hex(random_bytes(4)),
    'published' => 1,
    'parent' => (int)$section->get('id'),
    'context_key' => 'web',
    'content' => 'quiet',
    'content_type' => 1,
    'createdby' => 1,
    'createdon' => $now,
    'publishedon' => $now,
    'hidemenu' => 1,
    'deleted' => 0,
));
if (!$quietTicket->save()) {
    $cleanup();
    $fail('quiet ticket fixture save failed');
}
$created['quiet'] = array('class' => 'tickets3\Model\Ticket', 'id' => (int)$quietTicket->get('id'));
$quietFile = $makeFile(array(
    'parent' => (int)$quietTicket->get('id'),
    'path' => (int)$quietTicket->get('id') . '/',
    'name' => 'g3x-quiet.txt',
    'file' => 'g3x-quiet.txt',
    'type' => 'file',
    'hash' => sha1('g3x-quiet-file'),
    'size' => 10,
));
if (!$quietFile) {
    $cleanup();
    $fail('quiet file fixture save failed');
}
$errorBeforeQuiet = is_file($errorLog) ? (string)file_get_contents($errorLog) : '';
$check((bool)$quietTicket->remove(), 'Ticket::remove() succeeds with Gallery3x sync disabled');
$created['quiet'] = null;
$errorAfterQuiet = is_file($errorLog) ? (string)file_get_contents($errorLog) : '';
$quietErrors = substr($errorAfterQuiet, strlen($errorBeforeQuiet));
$check($quietErrors === '' || stripos($quietErrors, 'Gallery3x') === false, 'disabled sync writes no Gallery3x errors '
    . 'on ticket remove');

$errorAfter = is_file($errorLog) ? (string)file_get_contents($errorLog) : '';
$newErrors = substr($errorAfter, strlen($errorBefore));
$check($newErrors === '' || stripos($newErrors, 'Gallery3x') === false, 'enabled sync writes no Gallery3x errors');

$cleanup();

if (!empty($failures)) {
    fwrite(STDERR, 'SMOKE3G_FAIL: ' . implode('; ', $failures) . "\n");
    exit(1);
}
echo "SMOKE3_GALLERY3X_OK\n";
exit(0);
