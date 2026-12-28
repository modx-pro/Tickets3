<?php

/**
 * In-process smoke for the MODX 3 mgr increment (#262 Phase A
 * increment 6): runs the ported mgr processors by FQCN as the
 * admin user in the mgr context, asserting DB state transitions.
 * Seeds fixtures through the tickets3\Model classes where a
 * processor test needs a pre-existing object.
 */

use MODX\Revolution\modX;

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
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$failures = array();
$check = function (bool $ok, string $label) use (&$failures) {
    echo ($ok ? 'OK   ' : 'FAIL ') . $label . "\n";
    if (!$ok) {
        $failures[] = $label;
    }
};
$excerpt = function ($label, $out) {
    $text = trim(preg_replace('/\s+/', ' ', strip_tags((string)$out)));
    echo 'DEBUG ' . $label . ' len=' . strlen((string)$out) . ': ' . substr($text, 0, 400) . "\n";
};
$fail = function ($message) {
    $errorLog = MODX_CORE_PATH . 'cache/logs/error.log';
    if (is_file($errorLog)) {
        $tail = substr(preg_replace('/\s+/', ' ', (string)file_get_contents($errorLog)), -3000);
        if ($tail !== '') {
            fwrite(STDERR, "SMOKE3M_ERRORLOG: {$tail}\n");
        }
    }
    fwrite(STDERR, "SMOKE3M_FAIL: {$message}\n");
    exit(1);
};

$admin = $modx->getObject('MODX\Revolution\modUser', 1);
if (!$admin) {
    $fail('admin user #1 not found');
}
require_once __DIR__ . '/includes/ci-bootstrap.php';
ciAuthenticateAdmin($modx, $admin);

$modx->addPackage('tickets3\Model', MODX_CORE_PATH . 'components/tickets3/model/', null);

$run = function ($fqcn, $props = array()) use ($modx) {
    if (!empty($modx->error)) {
        $modx->error->reset();
    }

    return $modx->runProcessor($fqcn, $props, array(
        'processors_path' => MODX_CORE_PATH . 'components/tickets3/processors/',
    ));
};
$runOk = function ($fqcn, $props, $label) use ($run, $check, $excerpt) {
    $response = $run($fqcn, $props);
    $check(!$response->isError(), $label . ' runs: ' . $response->getMessage());
    if ($response->isError()) {
        $excerpt($label, $response->getResponse());
    }

    return $response;
};

$now = date('Y-m-d H:i:s');
$sectionMarker = 'Modx3MgrSection' . bin2hex(random_bytes(3));
$ticketMarker = 'Modx3MgrTicket' . bin2hex(random_bytes(3));
$commentMarker = 'Modx3MgrComment' . bin2hex(random_bytes(3));

// --- Seed section/ticket/thread/comment/author via model ---
$section = $modx->newObject('tickets3\Model\Tickets3Section');
$section->fromArray(array(
    'pagetitle' => $sectionMarker,
    'alias' => 'modx3-mgr-section-' . bin2hex(random_bytes(4)),
    'published' => 1,
    'parent' => 0,
    'context_key' => 'web',
    'content' => $sectionMarker,
    'content_type' => 1,
    'createdby' => 1,
    'createdon' => $now,
    'publishedon' => $now,
    'hidemenu' => 0,
    'deleted' => 0,
    'properties' => array('subscribers' => array(1)),
));
if (!$section->save()) {
    $fail('section fixture save failed');
}
$sectionId = (int)$section->get('id');

$ticket = $modx->newObject('tickets3\Model\Ticket');
$ticket->fromArray(array(
    'pagetitle' => $ticketMarker,
    'alias' => 'modx3-mgr-ticket-' . bin2hex(random_bytes(4)),
    'published' => 1,
    'parent' => $sectionId,
    'context_key' => 'web',
    'content' => $ticketMarker . ' body',
    'content_type' => 1,
    'createdby' => 1,
    'createdon' => $now,
    'publishedon' => $now,
    'hidemenu' => 0,
    'deleted' => 0,
));
if (!$ticket->save()) {
    $fail('ticket fixture save failed');
}
$ticketId = (int)$ticket->get('id');

$thread = $modx->newObject('tickets3\Model\TicketThread');
$thread->fromArray(array(
    'name' => 'resource-' . $ticketId,
    'resource' => $ticketId,
    'createdby' => 1,
    'createdon' => $now,
    'deleted' => 0,
    'closed' => 0,
));
if (!$thread->save()) {
    $fail('thread fixture save failed');
}
$threadId = (int)$thread->get('id');

$comment = $modx->newObject('tickets3\Model\TicketComment');
$comment->fromArray(array(
    'thread' => $threadId,
    'parent' => 0,
    'text' => $commentMarker,
    'raw' => $commentMarker,
    'name' => 'Mgr Admin',
    'email' => 'admin@example.com',
    'ip' => '127.0.0.1',
    'createdby' => 1,
    'createdon' => $now,
    'published' => 1,
    'deleted' => 0,
));
if (!$comment->save()) {
    $fail('comment fixture save failed');
}
$commentId = (int)$comment->get('id');
$thread->updateLastComment();

// #31: a second thread on the same ticket must not duplicate the ticket
// in the mgr grid and must not skew the comments counter.
$threadAlt = $modx->newObject('tickets3\Model\TicketThread');
$threadAlt->fromArray(array(
    'name' => 'custom-' . $ticketId,
    'resource' => $ticketId,
    'createdby' => 1,
    'createdon' => $now,
    'deleted' => 0,
    'closed' => 0,
));
if (!$threadAlt->save()) {
    $fail('alt thread fixture save failed');
}
$commentAlt = $modx->newObject('tickets3\Model\TicketComment');
$commentAlt->fromArray(array(
    'thread' => (int)$threadAlt->get('id'),
    'parent' => 0,
    'text' => $commentMarker . 'Alt',
    'raw' => $commentMarker . 'Alt',
    'name' => 'Mgr Admin',
    'email' => 'admin@example.com',
    'ip' => '127.0.0.1',
    'createdby' => 1,
    'createdon' => $now,
    'published' => 1,
    'deleted' => 0,
));
if (!$commentAlt->save()) {
    $fail('alt comment fixture save failed');
}
// Unpublished comment must not be counted in the mgr grid.
$commentAltHidden = $modx->newObject('tickets3\Model\TicketComment');
$commentAltHidden->fromArray(array(
    'thread' => (int)$threadAlt->get('id'),
    'parent' => 0,
    'text' => $commentMarker . 'Hidden',
    'raw' => $commentMarker . 'Hidden',
    'name' => 'Mgr Admin',
    'email' => 'admin@example.com',
    'ip' => '127.0.0.1',
    'createdby' => 1,
    'createdon' => $now,
    'published' => 0,
    'deleted' => 0,
));
if (!$commentAltHidden->save()) {
    $fail('hidden alt comment fixture save failed');
}
$threadAlt->updateLastComment();

$author = $modx->getObject('tickets3\Model\TicketAuthor', 1);
if (!$author) {
    $author = $modx->newObject('tickets3\Model\TicketAuthor');
    $author->fromArray(array('id' => 1), '', true);
}
$author->set('rating', 5);
if (!$author->save()) {
    $fail('author fixture save failed');
}

$modx->cacheManager->refresh();

// --- Section processors ---
$response = $runOk('Tickets3\Processors\Mgr\Section\Create', array(
    'pagetitle' => $sectionMarker . 'Created',
    'parent' => 0,
    'context_key' => 'web',
    'published' => 1,
    'template' => 0,
), 'Section Create');
$createdSection = $modx->getObject('tickets3\Model\Tickets3Section', array('pagetitle' => $sectionMarker . 'Created'));
$check($createdSection !== null, 'Section Create persisted section');
$check($createdSection && $createdSection->get('class_key') === 'tickets3\Model\Tickets3Section', 'Section Create stored '
    . 'FQCN class_key');
$createdSectionId = $createdSection ? (int)$createdSection->get('id') : 0;

if ($createdSectionId) {
    $response = $runOk('Tickets3\Processors\Mgr\Section\Update', array(
        'class_key' => 'tickets3\Model\Tickets3Section',
        'id' => $createdSectionId,
        'pagetitle' => $sectionMarker . 'Updated',
        'parent' => 0,
        'context_key' => 'web',
    ), 'Section Update');
    $reloaded = $modx->getObject('tickets3\Model\Tickets3Section', $createdSectionId);
    $check(
        $reloaded && $reloaded->get('pagetitle') === $sectionMarker . 'Updated',
        'Section Update persisted pagetitle'
    );

    $subscribed = $modx->getObject('tickets3\\Model\\Tickets3Section', $createdSectionId);
    if ($subscribed) {
        $subscribed->setProperties(array(1), 'subscribers', false);
        $subscribed->save();
    }
    $managerSave = $modx->runProcessor('MODX\\Revolution\\Processors\\Resource\\Update', array(
        'class_key' => 'tickets3\\Model\\Tickets3Section',
        'id' => $createdSectionId,
        'pagetitle' => $sectionMarker . 'Updated',
        'parent' => 0,
        'context_key' => 'web',
        'properties' => array(
            'tickets3' => $subscribed ? $subscribed->getProperties('tickets3') : array(),
            'ratings' => $subscribed ? $subscribed->getProperties('ratings') : array(),
        ),
        'syncsite' => 0,
    ));
    $afterManagerSave = $modx->getObject('tickets3\\Model\\Tickets3Section', $createdSectionId);
    $check(
        !$managerSave->isError()
            && $afterManagerSave
            && $afterManagerSave->getProperties('subscribers') === array(1),
        'Manager Resource/Update keeps section subscribers'
    );
}

$response = $runOk('Tickets3\Processors\Mgr\Section\GetList', array(
    'query' => $sectionMarker, 'limit' => 0,
), 'Section GetList');
$check(strpos($response->getResponse(), $sectionMarker) !== false, 'Section GetList returns seeded section');

// --- Ticket processors ---
$response = $runOk('Tickets3\Processors\Mgr\Ticket\Create', array(
    'parent' => $sectionId,
    'pagetitle' => $ticketMarker . 'Created',
    'content' => $ticketMarker . ' created content',
    'context_key' => 'web',
    'published' => 0,
    'template' => 0,
), 'Ticket Create');
$createdTicket = $modx->getObject('tickets3\Model\Ticket', array('pagetitle' => $ticketMarker . 'Created'));
$check($createdTicket !== null, 'Ticket Create persisted ticket');
$check($createdTicket && $createdTicket->get('class_key') === 'tickets3\Model\Ticket', 'Ticket Create stored FQCN '
    . 'class_key');
$createdTicketId = $createdTicket ? (int)$createdTicket->get('id') : 0;

if ($createdTicketId) {
    $response = $runOk('Tickets3\Processors\Mgr\Ticket\Update', array(
        'class_key' => 'tickets3\Model\Ticket',
        'id' => $createdTicketId,
        'parent' => $sectionId,
        'pagetitle' => $ticketMarker . 'Updated',
        'content' => $ticketMarker . ' updated content',
        'context_key' => 'web',
    ), 'Ticket Update');
    $reloaded = $modx->getObject('tickets3\Model\Ticket', $createdTicketId);
    $check($reloaded && $reloaded->get('pagetitle') === $ticketMarker . 'Updated', 'Ticket Update persisted pagetitle');

    $runOk('Tickets3\Processors\Mgr\Ticket\Publish', array('id' => $createdTicketId), 'Ticket Publish');
    $check(
        (int)$modx->getObject('tickets3\Model\Ticket', $createdTicketId)->get('published') === 1,
        'Ticket Publish set published=1'
    );

    $runOk('Tickets3\Processors\Mgr\Ticket\Unpublish', array('id' => $createdTicketId), 'Ticket Unpublish');
    $check((int)$modx->getObject('tickets3\Model\Ticket', $createdTicketId)->get('published') === 0, 'Ticket Unpublish '
        . 'set published=0');

    $runOk('Tickets3\Processors\Mgr\Ticket\Multiple', array(
        'method' => 'publish', 'ids' => json_encode(array($createdTicketId)),
    ), 'Ticket Multiple publish');
    $check((int)$modx->getObject('tickets3\Model\Ticket', $createdTicketId)->get('published') === 1, 'Ticket Multiple '
        . 'published');

    $runOk('Tickets3\Processors\Mgr\Ticket\Delete', array('id' => $createdTicketId), 'Ticket Delete');
    $check(
        (int)$modx->getObject('MODX\Revolution\modResource', $createdTicketId)->get('deleted') === 1,
        'Ticket Delete soft-deleted'
    );

    $runOk('Tickets3\Processors\Mgr\Ticket\Undelete', array('id' => $createdTicketId), 'Ticket Undelete');
    $check(
        (int)$modx->getObject('MODX\Revolution\modResource', $createdTicketId)->get('deleted') === 0,
        'Ticket Undelete restored'
    );
}

$response = $runOk('Tickets3\Processors\Mgr\Ticket\GetList', array(
    'parent' => $sectionId, 'limit' => 0,
), 'Ticket GetList');
$list = json_decode($response->getResponse(), true);
$rows = is_array($list) && isset($list['results']) ? $list['results'] : array();
$matches = array_values(array_filter($rows, function ($row) use ($ticketId) {
    return (int)($row['id'] ?? 0) === $ticketId;
}));
$check(count($matches) === 1, 'Ticket GetList returns the ticket once (no duplicate rows from extra threads)');
$check((int)($list['total'] ?? -1) === count($rows), 'Ticket GetList total matches row count');
$check(
    !empty($matches) && (int)$matches[0]['comments'] === 2,
    'Ticket GetList comments column counts published comments across threads'
);

$guestComment = $modx->newObject('tickets3\\Model\\TicketComment');
$guestComment->fromArray(array(
    'thread' => $threadId,
    'parent' => 0,
    'text' => $commentMarker . 'Guest',
    'raw' => $commentMarker . 'Guest',
    'name' => 'Guest',
    'email' => 'guest@example.com',
    'ip' => '127.0.0.1',
    'createdby' => 0,
    'createdon' => $now,
    'published' => 1,
    'deleted' => 0,
));
$check((bool)$guestComment->save(), 'guest comment fixture saved');
$guestTotal = $modx->getObject('tickets3\\Model\\TicketTotal', array(
    'id' => $ticketId,
    'class' => 'tickets3\\Model\\Ticket',
));
$ticketForCount = $modx->getObject('tickets3\\Model\\Ticket', $ticketId);
$check(
    $guestTotal && $ticketForCount
        && (int)$guestTotal->get('comments') === (int)$ticketForCount->getCommentsCount()
        && (int)$guestTotal->get('comments') >= 3,
    'guest comment refreshes stored ticket comment count'
);
if ($guestTotal) {
    $guestTotal->set('comments', 0);
    $guestTotal->set('views', 0);
    $guestTotal->set('stars', 0);
    $guestTotal->save();
}
$rebuildAuthor = $modx->getObject('tickets3\\Model\\TicketAuthor', 1);
if ($rebuildAuthor) {
    $rebuildAuthor->refreshActions(false, true);
}
$repairedTotal = $modx->getObject('tickets3\\Model\\TicketTotal', array(
    'id' => $ticketId,
    'class' => 'tickets3\\Model\\Ticket',
));
$check(
    $repairedTotal && $ticketForCount
        && (int)$repairedTotal->get('comments') === (int)$ticketForCount->getCommentsCount(),
    'author refreshActions repairs stored ticket totals'
);

$moveThread = $modx->getObject('tickets3\\Model\\TicketThread', array(
    'name' => 'resource-' . $createdTicketId,
));
if (!$moveThread && $createdTicketId) {
    $moveThread = $modx->newObject('tickets3\\Model\\TicketThread');
    $moveThread->fromArray(array(
        'name' => 'resource-' . $createdTicketId,
        'resource' => $createdTicketId,
        'createdby' => 1,
        'createdon' => $now,
        'deleted' => 0,
        'closed' => 0,
    ));
    $check((bool)$moveThread->save(), 'destination thread for guest comment move saved');
}
$guestCommentId = (int)$guestComment->get('id');
$check(
    $moveThread && $guestComment->changeThread($threadId, (int)$moveThread->get('id')),
    'guest comment moved to another ticket thread'
);
$sourceTicket = $modx->getObject('tickets3\\Model\\Ticket', $ticketId);
$destTicket = $modx->getObject('tickets3\\Model\\Ticket', $createdTicketId);
$sourceTotal = $modx->getObject('tickets3\\Model\\TicketTotal', array(
    'id' => $ticketId,
    'class' => 'tickets3\\Model\\Ticket',
));
$destTotal = $modx->getObject('tickets3\\Model\\TicketTotal', array(
    'id' => $createdTicketId,
    'class' => 'tickets3\\Model\\Ticket',
));
$check(
    $sourceTicket && $destTicket && $sourceTotal && $destTotal
        && (int)$sourceTotal->get('comments') === (int)$sourceTicket->getCommentsCount()
        && (int)$destTotal->get('comments') === (int)$destTicket->getCommentsCount()
        && (int)$destTicket->getCommentsCount() >= 1,
    'moving a guest comment refreshes totals on both tickets3'
);
$guestComment = $modx->getObject('tickets3\\Model\\TicketComment', $guestCommentId);

// --- Comment processors ---
$emptyComment = $run('Tickets3\Processors\Mgr\Comment\Create', array(
    'thread' => $threadId, 'parent' => 0,
));
$check($emptyComment->isError(), 'Comment Create without text is rejected');

$response = $runOk('Tickets3\Processors\Mgr\Comment\Create', array(
    'thread' => $threadId, 'parent' => 0, 'text' => $commentMarker . 'Created',
), 'Comment Create');
$createdComment = $modx->getObject('tickets3\Model\TicketComment', array('raw' => $commentMarker . 'Created'));
$check($createdComment !== null, 'Comment Create persisted comment');
$createdCommentId = $createdComment ? (int)$createdComment->get('id') : 0;

$response = $runOk('Tickets3\Processors\Mgr\Comment\Get', array('id' => $createdCommentId), 'Comment Get');
$check(!empty($response->getObject()['id']), 'Comment Get returned comment');

if ($createdCommentId) {
    $emptyUpdate = $run('Tickets3\Processors\Mgr\Comment\Update', array(
        'id' => $createdCommentId,
        'name' => 'Mgr Admin', 'email' => 'admin@example.com',
    ));
    $check($emptyUpdate->isError(), 'Comment Update without text is rejected');

    $runOk('Tickets3\Processors\Mgr\Comment\Update', array(
        'id' => $createdCommentId, 'text' => $commentMarker . 'Updated',
        'name' => 'Mgr Admin', 'email' => 'admin@example.com',
    ), 'Comment Update');
    $reloaded = $modx->getObject('tickets3\Model\TicketComment', $createdCommentId);
    $check($reloaded && $reloaded->get('raw') === $commentMarker . 'Updated', 'Comment Update persisted raw text');

    $runOk('Tickets3\Processors\Mgr\Comment\Multiple', array(
        'method' => 'unpublish', 'ids' => json_encode(array($createdCommentId)),
    ), 'Comment Multiple unpublish');
    $check((int)$modx->getObject('tickets3\Model\TicketComment', $createdCommentId)->get('published') === 0, 'Comment '
        . 'Multiple unpublished');
}

$runOk('Tickets3\Processors\Mgr\Comment\Unpublish', array('id' => $commentId), 'Comment Unpublish');
$check(
    (int)$modx->getObject('tickets3\Model\TicketComment', $commentId)->get('published') === 0,
    'Comment Unpublish set published=0'
);

$response = $runOk(
    'Tickets3\Processors\Mgr\Comment\GetUnpublishedCount',
    array('parents' => $ticketId),
    'Comment GetUnpublishedCount'
);
$check(!empty($response->getObject()['count']), 'Comment GetUnpublishedCount counted unpublished');

$runOk('Tickets3\Processors\Mgr\Comment\Publish', array('id' => $commentId), 'Comment Publish');
$check((int)$modx->getObject('tickets3\Model\TicketComment', $commentId)->get('published') === 1, 'Comment Publish set '
    . 'published=1');

$response = $runOk('Tickets3\Processors\Mgr\Comment\GetList', array(
    'threads' => $threadId, 'limit' => 0,
), 'Comment GetList');
$check(strpos($response->getResponse(), $commentMarker) !== false, 'Comment GetList returns seeded comment');

$runOk('Tickets3\Processors\Mgr\Comment\Delete', array('id' => $commentId), 'Comment Delete');
$check((int)$modx->getObject('tickets3\Model\TicketComment', $commentId)->get('deleted') === 1, 'Comment Delete set '
    . 'deleted=1');

$runOk('Tickets3\Processors\Mgr\Comment\Undelete', array('id' => $commentId), 'Comment Undelete');
$check((int)$modx->getObject('tickets3\Model\TicketComment', $commentId)->get('deleted') === 0, 'Comment Undelete '
    . 'restored comment');

if ($createdCommentId) {
    $runOk('Tickets3\Processors\Mgr\Comment\Remove', array('id' => $createdCommentId), 'Comment Remove');
    $check(!$modx->getObject('tickets3\Model\TicketComment', $createdCommentId), 'Comment Remove deleted the row');
}

// --- Thread processors ---
$response = $runOk('Tickets3\Processors\Mgr\Thread\Get', array('id' => $threadId), 'Thread Get');
$check(!empty($response->getObject()['id']), 'Thread Get returned thread');

$response = $runOk('Tickets3\Processors\Mgr\Thread\GetList', array(
    'query' => $ticketMarker, 'limit' => 0,
), 'Thread GetList');
$check(strpos($response->getResponse(), 'resource-' . $ticketId) !== false, 'Thread GetList returns seeded thread');

$runOk('Tickets3\Processors\Mgr\Thread\Close', array('id' => $threadId), 'Thread Close');
$check(
    (int)$modx->getObject('tickets3\Model\TicketThread', $threadId)->get('closed') === 1,
    'Thread Close set closed=1'
);

$runOk('Tickets3\Processors\Mgr\Thread\Open', array('id' => $threadId), 'Thread Open');
$check((int)$modx->getObject('tickets3\Model\TicketThread', $threadId)->get('closed') === 0, 'Thread Open set closed=0');

$runOk('Tickets3\Processors\Mgr\Thread\Multiple', array(
    'method' => 'close', 'ids' => json_encode(array($threadId)),
), 'Thread Multiple close');
$check((int)$modx->getObject('tickets3\Model\TicketThread', $threadId)->get('closed') === 1, 'Thread Multiple closed');

$runOk('Tickets3\Processors\Mgr\Thread\Delete', array('id' => $threadId), 'Thread Delete');
$check((int)$modx->getObject('tickets3\Model\TicketThread', $threadId)->get('deleted') === 1, 'Thread Delete set '
    . 'deleted=1');

$runOk('Tickets3\Processors\Mgr\Thread\Undelete', array('id' => $threadId), 'Thread Undelete');
$check((int)$modx->getObject('tickets3\Model\TicketThread', $threadId)->get('deleted') === 0, 'Thread Undelete restored '
    . 'thread');

// Thread remove cascades comments: separate fixture thread.
$thread2 = $modx->newObject('tickets3\Model\TicketThread');
$thread2->fromArray(array(
    'name' => 'resource-' . $ticketId . '-remove', 'resource' => $ticketId,
    'createdby' => 1, 'createdon' => $now, 'deleted' => 0, 'closed' => 0,
));
$thread2->save();
$comment2 = $modx->newObject('tickets3\Model\TicketComment');
$comment2->fromArray(array(
    'thread' => (int)$thread2->get('id'), 'parent' => 0,
    'text' => $commentMarker . 'Cascade', 'raw' => $commentMarker . 'Cascade',
    'name' => 'Mgr Admin', 'email' => 'admin@example.com', 'ip' => '127.0.0.1',
    'createdby' => 1, 'createdon' => $now, 'published' => 1, 'deleted' => 0,
));
$comment2->save();
$runOk('Tickets3\Processors\Mgr\Thread\Remove', array('id' => (int)$thread2->get('id')), 'Thread Remove');
$check(!$modx->getObject('tickets3\Model\TicketThread', (int)$thread2->get('id')), 'Thread Remove deleted the thread');
$check(
    !$modx->getObject('tickets3\Model\TicketComment', (int)$comment2->get('id')),
    'Thread Remove cascaded to comments'
);

// --- Author processors ---
$response = $runOk('Tickets3\Processors\Mgr\Author\GetList', array(
    'query' => 'admin', 'limit' => 0,
), 'Author GetList');
$check(strpos($response->getResponse(), 'admin') !== false, 'Author GetList returns seeded author');

$response = $runOk('Tickets3\Processors\Mgr\Author\Rebuild', array('start' => 0), 'Author Rebuild');
$check(!empty($response->getObject()['processed']), 'Author Rebuild processed users');

// --- Subscribe processors ---
$response = $runOk('Tickets3\Processors\Mgr\Subscribe\GetList', array(
    'parents' => $sectionId, 'limit' => 0,
), 'Subscribe GetList');
$check(strpos($response->getResponse(), 'admin') !== false, 'Subscribe GetList returns subscriber');

$runOk('Tickets3\Processors\Mgr\Subscribe\Unsubscribe', array(
    'ids' => array(1), 'parents' => $sectionId,
), 'Subscribe Unsubscribe');
$props = $modx->getObject('tickets3\Model\Tickets3Section', $sectionId)->get('properties');
$check(empty($props['subscribers']), 'Subscribe Unsubscribe removed subscriber');

$sectionRow = $modx->getObject('tickets3\Model\Tickets3Section', $sectionId);
$sectionRow->set('properties', array('subscribers' => array(1)));
$sectionRow->save();
$runOk('Tickets3\Processors\Mgr\Subscribe\Multiple', array(
    'method' => 'unsubscribe', 'ids' => json_encode(array(1)), 'parents' => $sectionId,
), 'Subscribe Multiple unsubscribe');
$props = $modx->getObject('tickets3\Model\Tickets3Section', $sectionId)->get('properties');
$check(empty($props['subscribers']), 'Subscribe Multiple removed subscriber');

// #33: quoted values must not break SQL in URI/actions updates.
$uriSection = $modx->newObject('tickets3\Model\Tickets3Section');
$uriSection->fromArray(array(
    'pagetitle' => 'UriSection' . bin2hex(random_bytes(3)),
    'alias' => 'sec-quote',
    'uri' => "sec'quote/",
    'published' => 1,
    'parent' => 0,
    'context_key' => 'web',
    'content' => '',
    'content_type' => 1,
    'createdby' => 1,
    'createdon' => $now,
    'publishedon' => $now,
    'hidemenu' => 0,
    'deleted' => 0,
));
if (!$uriSection->save()) {
    $fail('uri section fixture save failed');
}
$uriTicket = $modx->newObject('tickets3\Model\Ticket');
$uriTicket->fromArray(array(
    'pagetitle' => 'UriTicket' . bin2hex(random_bytes(3)),
    'alias' => 'child',
    'uri' => "sec'quote/child.html",
    'published' => 1,
    'parent' => (int)$uriSection->get('id'),
    'context_key' => 'web',
    'content' => '',
    'content_type' => 1,
    'createdby' => 1,
    'createdon' => $now,
    'publishedon' => $now,
    'hidemenu' => 0,
    'deleted' => 0,
));
if (!$uriTicket->save()) {
    $fail('uri ticket fixture save failed');
}
// Force quoted URIs in DB to make the smoke independent of MODX uri normalization.
$modx->exec("UPDATE " . $modx->getTableName('tickets3\Model\Tickets3Section')
    . " SET uri = " . $modx->quote("sec'quote/") . " WHERE id = " . (int)$uriSection->get('id'));
$modx->exec("UPDATE " . $modx->getTableName('tickets3\Model\Ticket')
    . " SET uri = " . $modx->quote("sec'quote/child.html") . " WHERE id = " . (int)$uriTicket->get('id'));
$uriSection = $modx->getObject('tickets3\Model\Tickets3Section', (int)$uriSection->get('id'), false);
$uriTicket = $modx->getObject('tickets3\Model\Ticket', (int)$uriTicket->get('id'), false);
$uriSection->set('uri', "sec\"mix'quote/");
$count = $uriSection->updateChildrenURIs();
$check((int)$count >= 1, 'updateChildrenURIs updates child with quoted uri (count=' . (int)$count . ')');
$uriTicketReloaded = $modx->getObject('tickets3\Model\Ticket', (int)$uriTicket->get('id'), false);
$check(
    $uriTicketReloaded && $uriTicketReloaded->get('uri') === "sec\"mix'quote/child.html",
    'updateChildrenURIs rewrites quoted uri safely (got='
        . ($uriTicketReloaded ? $uriTicketReloaded->get('uri') : 'null') . ')'
);

$qaSection = $modx->newObject('tickets3\Model\Tickets3Section');
$qaSection->fromArray(array(
    'pagetitle' => 'QaSection' . bin2hex(random_bytes(3)),
    'alias' => 'qa-section-' . bin2hex(random_bytes(3)),
    'published' => 1,
    'parent' => 0,
    'context_key' => 'web',
    'content' => '',
    'content_type' => 1,
    'createdby' => 1,
    'createdon' => $now,
    'publishedon' => $now,
    'hidemenu' => 0,
    'deleted' => 0,
    'properties' => array('ratings' => array("vote'quote" => 2)),
));
if (!$qaSection->save()) {
    $fail('quoted action section fixture save failed');
}
$qaTicket = $modx->newObject('tickets3\Model\Ticket');
$qaTicket->fromArray(array(
    'pagetitle' => 'QaTicket' . bin2hex(random_bytes(3)),
    'alias' => 'qa-ticket-' . bin2hex(random_bytes(3)),
    'published' => 1,
    'parent' => (int)$qaSection->get('id'),
    'context_key' => 'web',
    'content' => '',
    'content_type' => 1,
    'createdby' => 1,
    'createdon' => $now,
    'publishedon' => $now,
    'hidemenu' => 0,
    'deleted' => 0,
));
if (!$qaTicket->save()) {
    $fail('quoted action ticket fixture save failed');
}
$qaAction = $modx->newObject('tickets3\Model\TicketAuthorAction');
$qaAction->fromArray(array(
    'id' => (int)$qaTicket->get('id'),
    'action' => "vote'quote",
    'owner' => 1,
    'rating' => 0,
    'multiplier' => 1,
    'ticket' => (int)$qaTicket->get('id'),
    'section' => (int)$qaSection->get('id'),
    'createdby' => 1,
    'createdon' => $now,
    'year' => (int)date('Y'),
    'month' => (int)date('n'),
    'day' => (int)date('j'),
), '', true);
if (!$qaAction->save()) {
    $fail('quoted action fixture save failed');
}
$qaSection->updateAuthorsActions();
$qaActionReloaded = $modx->getObject('tickets3\Model\TicketAuthorAction', array(
    'id' => (int)$qaTicket->get('id'),
    'action' => "vote'quote",
    'owner' => 1,
    'createdby' => 1,
));
$check($qaActionReloaded && (float)$qaActionReloaded->get('rating') === 2.0, 'updateAuthorsActions handles quoted '
    . 'action name');
$qaTicketObj = $modx->getObject('tickets3\Model\Ticket', (int)$qaTicket->get('id'));
if ($qaTicketObj) {
    $qaTicketObj->updateAuthorsActions();
    $qaActionReloaded2 = $modx->getObject('tickets3\Model\TicketAuthorAction', array(
        'id' => (int)$qaTicket->get('id'),
        'action' => "vote'quote",
        'owner' => 1,
        'createdby' => 1,
    ));
    $check($qaActionReloaded2 && (float)$qaActionReloaded2->get('rating') === 2.0, 'Ticket::updateAuthorsActions '
        . 'handles quoted action name');
}

// #35: Ticket::remove() must clean threads/files/votes/stars/views/actions/totals.
$sectionTotalBefore = $modx->getObject('tickets3\Model\TicketTotal', array('id' => $sectionId, 'class' => 'tickets3\Model'
    . '\Tickets3Section'));
$childrenBefore = $sectionTotalBefore ? (int)$sectionTotalBefore->get('children') : 0;
$cleanupTicket = $modx->newObject('tickets3\Model\Ticket');
$cleanupTicket->fromArray(array(
    'pagetitle' => 'CleanupTicket' . bin2hex(random_bytes(3)),
    'alias' => 'cleanup-ticket-' . bin2hex(random_bytes(3)),
    'published' => 1,
    'parent' => $sectionId,
    'context_key' => 'web',
    'content' => '',
    'content_type' => 1,
    'createdby' => 1,
    'createdon' => $now,
    'publishedon' => $now,
    'hidemenu' => 0,
    'deleted' => 0,
));
if (!$cleanupTicket->save()) {
    $fail('cleanup ticket fixture save failed');
}
$cleanupTicketId = (int)$cleanupTicket->get('id');
$customThread = $modx->newObject('tickets3\Model\TicketThread');
$customThread->fromArray(array('name' => 'my-custom-thread-' . $cleanupTicketId, 'resource' => $cleanupTicketId,
    'createdby' => 1, 'createdon' => $now, 'deleted' => 0, 'closed' => 0));
if (!$customThread->save()) {
    $fail('custom thread fixture save failed');
}
$vote = $modx->newObject('tickets3\Model\TicketVote');
$vote->fromArray(array('id' => $cleanupTicketId, 'class' => 'tickets3\Model\Ticket', 'owner' => 1, 'value' => 1,
    'createdon' => $now, 'createdby' => 2, 'ip' => '127.0.0.1'), '', true);
$check((bool)$vote->save(), 'cleanup vote fixture saved');
$star = $modx->newObject('tickets3\Model\TicketStar');
$star->fromArray(array('id' => $cleanupTicketId, 'class' => 'tickets3\Model\Ticket', 'owner' => 1, 'createdon' => $now,
    'createdby' => 2), '', true);
$check((bool)$star->save(), 'cleanup star fixture saved');
$view = $modx->newObject('tickets3\Model\TicketView');
$view->fromArray(
    array('parent' => $cleanupTicketId, 'uid' => 2, 'guest_key' => '', 'timestamp' => date('Y-m-d H:i:s')),
    '',
    true
);
$check((bool)$view->save(), 'cleanup view fixture saved');
$cleanupFile = $modx->newObject('tickets3\Model\TicketFile');
$cleanupFile->fromArray(array('class' => 'tickets3\Model\Ticket', 'parent' => $cleanupTicketId, 'source' => 0,
    'path' => '', 'file' => 'orphan.txt', 'name' => 'orphan.txt', 'createdon' => $now, 'createdby' => 1, 'deleted' => 0,
        'rank' => 0, 'size' => 0, 'thumb' => '', 'type' => 'file', 'hash' => '', 'properties' => array(), 'url' => ''));
$check((bool)$cleanupFile->save(), 'cleanup file fixture saved');
$cleanupComment = $modx->newObject('tickets3\Model\TicketComment');
$cleanupComment->fromArray(array(
    'thread' => (int)$customThread->get('id'),
    'parent' => 0,
    'text' => 'CleanupComment' . $cleanupTicketId,
    'raw' => 'CleanupComment' . $cleanupTicketId,
    'name' => 'Mgr Admin',
    'email' => 'admin@example.com',
    'ip' => '127.0.0.1',
    'createdby' => 1,
    'createdon' => $now,
    'published' => 1,
    'deleted' => 0,
));
if (!$cleanupComment->save()) {
    $fail('cleanup comment fixture save failed');
}
$cleanupCommentId = (int)$cleanupComment->get('id');
$tickets3Source = $modx->getObject('MODX\Revolution\Sources\modMediaSource', array('name' => 'Tickets3 Files'));
if (!$tickets3Source) {
    $fail('Tickets3 Files media source missing');
}
$tickets3SourceId = (int)$tickets3Source->get('id');
$tickets3Source->set('ctx', 'web');
if (!$tickets3Source->initialize()) {
    $fail('Tickets3 Files media source initialize failed');
}
$commentFileName = 'comment-orphan.txt';
$commentFilePath = $cleanupCommentId . '/';
$tickets3Source->createContainer($commentFilePath, '/');
$check((bool)$tickets3Source->createObject($commentFilePath, $commentFileName, 'comment-file'), 'cleanup comment file '
    . 'written to media source');
$commentDiskPath = rtrim($modx->getOption('assets_path'), '/') . '/images/tickets3/' . $commentFilePath
    . $commentFileName;
$check(is_file($commentDiskPath), 'cleanup comment file exists on disk before remove');
$cleanupCommentFile = $modx->newObject('tickets3\Model\TicketFile');
$cleanupCommentFile->fromArray(array(
    'class' => 'tickets3\Model\TicketComment',
    'parent' => $cleanupCommentId,
    'source' => $tickets3SourceId,
    'path' => $commentFilePath,
    'file' => $commentFileName,
    'name' => $commentFileName,
    'createdon' => $now,
    'createdby' => 1,
    'deleted' => 0,
    'rank' => 0,
    'size' => 12,
    'thumb' => '',
    'type' => 'file',
    'hash' => '',
    'properties' => array(),
    'url' => '',
));
$check((bool)$cleanupCommentFile->save(), 'cleanup comment file fixture saved');
$cleanupCommentFileId = (int)$cleanupCommentFile->get('id');
$cleanupReply = $modx->newObject('tickets3\Model\TicketComment');
$cleanupReply->fromArray(array(
    'thread' => (int)$customThread->get('id'),
    'parent' => $cleanupCommentId,
    'text' => 'CleanupReply' . $cleanupTicketId,
    'raw' => 'CleanupReply' . $cleanupTicketId,
    'name' => 'Mgr Admin',
    'email' => 'admin@example.com',
    'ip' => '127.0.0.1',
    'createdby' => 1,
    'createdon' => $now,
    'published' => 1,
    'deleted' => 0,
));
if (!$cleanupReply->save()) {
    $fail('cleanup reply fixture save failed');
}
$cleanupReplyId = (int)$cleanupReply->get('id');
$replyFileName = 'comment-reply-orphan.txt';
$replyFilePath = $cleanupReplyId . '/';
$tickets3Source->createContainer($replyFilePath, '/');
$check((bool)$tickets3Source->createObject($replyFilePath, $replyFileName, 'comment-reply-file'), 'cleanup reply file '
    . 'written to media source');
$replyDiskPath = rtrim($modx->getOption('assets_path'), '/') . '/images/tickets3/' . $replyFilePath . $replyFileName;
$cleanupReplyFile = $modx->newObject('tickets3\Model\TicketFile');
$cleanupReplyFile->fromArray(array(
    'class' => 'tickets3\Model\TicketComment',
    'parent' => $cleanupReplyId,
    'source' => $tickets3SourceId,
    'path' => $replyFilePath,
    'file' => $replyFileName,
    'name' => $replyFileName,
    'createdon' => $now,
    'createdby' => 1,
    'deleted' => 0,
    'rank' => 0,
    'size' => 18,
    'thumb' => '',
    'type' => 'file',
    'hash' => '',
    'properties' => array(),
    'url' => '',
));
$check((bool)$cleanupReplyFile->save(), 'cleanup reply file fixture saved');
$cleanupReplyFileId = (int)$cleanupReplyFile->get('id');
$cleanupTotal = $modx->getObject('tickets3\Model\TicketTotal', array('id' => $cleanupTicketId,
    'class' => 'tickets3\Model\Ticket'));
if (!$cleanupTotal) {
    $cleanupTotal = $modx->newObject('tickets3\Model\TicketTotal');
    $cleanupTotal->fromArray(array('id' => $cleanupTicketId, 'class' => 'tickets3\Model\Ticket', 'tickets3' => 0,
        'comments' => 0, 'views' => 0, 'stars' => 0, 'rating' => 0, 'rating_plus' => 0, 'rating_minus' => 0), '', true);
    $check((bool)$cleanupTotal->save(), 'cleanup total fixture saved');
} else {
    $check(true, 'cleanup total fixture exists');
}
$voteAction = $modx->getObject('tickets3\Model\TicketAuthorAction', array(
    'id' => $cleanupTicketId,
    'action' => 'vote_ticket',
    'owner' => 1,
    'createdby' => 2,
));
if (!$voteAction) {
    $voteAction = $modx->newObject('tickets3\Model\TicketAuthorAction');
    $voteAction->fromArray(array(
        'id' => $cleanupTicketId,
        'action' => 'vote_ticket',
        'owner' => 1,
        'rating' => 1,
        'multiplier' => 1,
        'ticket' => $cleanupTicketId,
        'section' => $sectionId,
        'createdby' => 2,
        'createdon' => $now,
        'year' => (int)date('Y'),
        'month' => (int)date('n'),
        'day' => (int)date('j'),
    ), '', true);
    $check((bool)$voteAction->save(), 'cleanup vote action fixture saved');
} else {
    $check(true, 'cleanup vote action fixture exists');
}

$cleanupTicket = $modx->getObject('tickets3\Model\Ticket', $cleanupTicketId);
$sectionTotalBeforeRemove = $modx->getObject('tickets3\Model\TicketTotal', array('id' => $sectionId, 'class' => 'tickets3'
    . '\Model\Tickets3Section'));
$childrenBeforeRemove = $sectionTotalBeforeRemove ? (int)$sectionTotalBeforeRemove->get('children') : 0;
$check((bool)$cleanupTicket->remove(), 'Ticket::remove() succeeds for cleanup fixture');
$check(!$modx->getCount('tickets3\Model\TicketThread', array('resource' => $cleanupTicketId)), 'Ticket remove deletes '
    . 'custom thread');
$check(
    !$modx->getCount('tickets3\Model\TicketVote', array('id' => $cleanupTicketId, 'class' => 'tickets3\Model\Ticket')),
    'Ticket remove deletes votes'
);
$check(
    !$modx->getCount('tickets3\Model\TicketStar', array('id' => $cleanupTicketId, 'class' => 'tickets3\Model\Ticket')),
    'Ticket remove deletes stars'
);
$check(
    !$modx->getCount('tickets3\Model\TicketView', array('parent' => $cleanupTicketId)),
    'Ticket remove deletes views'
);
$check(!$modx->getCount('tickets3\Model\TicketFile', array('class' => 'tickets3\Model\Ticket',
    'parent' => $cleanupTicketId)), 'Ticket remove deletes file rows');
$check(!$modx->getObject('tickets3\Model\TicketComment', $cleanupCommentId), 'Ticket remove deletes cleanup comment');
$check(!$modx->getObject('tickets3\Model\TicketFile', $cleanupCommentFileId), 'Ticket remove deletes comment file rows');
$check(!is_file($commentDiskPath), 'Ticket remove deletes comment file from media source');
$check(!$modx->getObject('tickets3\Model\TicketComment', $cleanupReplyId), 'Ticket remove deletes nested reply');
$check(
    !$modx->getObject('tickets3\Model\TicketFile', $cleanupReplyFileId),
    'Ticket remove deletes nested reply file rows'
);
$check(!is_file($replyDiskPath), 'Ticket remove deletes nested reply file from media source');
$check(!$modx->getCount('tickets3\Model\TicketAuthorAction', array('ticket' => $cleanupTicketId)), 'Ticket remove '
    . 'deletes author actions');
$check(!$modx->getObject('tickets3\Model\TicketTotal', array('id' => $cleanupTicketId,
    'class' => 'tickets3\Model\Ticket')), 'Ticket remove deletes ticket total');
$sectionTotalAfter = $modx->getObject('tickets3\Model\TicketTotal', array('id' => $sectionId,
    'class' => 'tickets3\Model\Tickets3Section'));
$childrenAfter = $sectionTotalAfter ? (int)$sectionTotalAfter->get('children') : 0;
$check($childrenAfter === max(0, $childrenBeforeRemove - 1), 'Ticket remove decrements section children without going '
    . 'below zero');

// #80: OnEmptyTrash must drop comment files on non-Ticket resources too.
$plainResource = $modx->newObject('MODX\Revolution\modDocument');
$plainResource->fromArray(array(
    'pagetitle' => 'CleanupPlain' . bin2hex(random_bytes(3)),
    'alias' => 'cleanup-plain-' . bin2hex(random_bytes(3)),
    'published' => 1,
    'parent' => 0,
    'context_key' => 'web',
    'content' => '',
    'content_type' => 1,
    'createdby' => 1,
    'createdon' => $now,
    'publishedon' => $now,
    'hidemenu' => 1,
    'deleted' => 0,
));
if (!$plainResource->save()) {
    $fail('plain resource fixture save failed');
}
$plainResourceId = (int)$plainResource->get('id');
$plainThread = $modx->newObject('tickets3\Model\TicketThread');
$plainThread->fromArray(array(
    'name' => 'resource-' . $plainResourceId,
    'resource' => $plainResourceId,
    'createdby' => 1,
    'createdon' => $now,
    'deleted' => 0,
    'closed' => 0,
));
if (!$plainThread->save()) {
    $fail('plain thread fixture save failed');
}
$plainComment = $modx->newObject('tickets3\Model\TicketComment');
$plainComment->fromArray(array(
    'thread' => (int)$plainThread->get('id'),
    'parent' => 0,
    'text' => 'CleanupPlainComment' . $plainResourceId,
    'raw' => 'CleanupPlainComment' . $plainResourceId,
    'name' => 'Mgr Admin',
    'email' => 'admin@example.com',
    'ip' => '127.0.0.1',
    'createdby' => 1,
    'createdon' => $now,
    'published' => 1,
    'deleted' => 0,
));
if (!$plainComment->save()) {
    $fail('plain comment fixture save failed');
}
$plainCommentId = (int)$plainComment->get('id');
$plainFileName = 'plain-comment-orphan.txt';
$plainFilePath = $plainCommentId . '/';
$tickets3Source->createContainer($plainFilePath, '/');
$check((bool)$tickets3Source->createObject($plainFilePath, $plainFileName, 'plain-comment-file'), 'plain comment file '
    . 'written to media source');
$plainDiskPath = rtrim($modx->getOption('assets_path'), '/') . '/images/tickets3/' . $plainFilePath . $plainFileName;
$plainCommentFile = $modx->newObject('tickets3\Model\TicketFile');
$plainCommentFile->fromArray(array(
    'class' => 'tickets3\Model\TicketComment',
    'parent' => $plainCommentId,
    'source' => $tickets3SourceId,
    'path' => $plainFilePath,
    'file' => $plainFileName,
    'name' => $plainFileName,
    'createdon' => $now,
    'createdby' => 1,
    'deleted' => 0,
    'rank' => 0,
    'size' => 18,
    'thumb' => '',
    'type' => 'file',
    'hash' => '',
    'properties' => array(),
    'url' => '',
));
$check((bool)$plainCommentFile->save(), 'plain comment file fixture saved');
$plainCommentFileId = (int)$plainCommentFile->get('id');
$modx->invokeEvent('OnEmptyTrash', array('ids' => array($plainResourceId)));
$check(!$modx->getObject('tickets3\Model\TicketThread', (int)$plainThread->get('id')), 'OnEmptyTrash deletes thread on '
    . 'plain resource');
$check(!$modx->getObject('tickets3\Model\TicketComment', $plainCommentId), 'OnEmptyTrash deletes comment on plain '
    . 'resource');
$check(!$modx->getObject('tickets3\Model\TicketFile', $plainCommentFileId), 'OnEmptyTrash deletes comment file rows');
$check(!is_file($plainDiskPath), 'OnEmptyTrash deletes comment file from media source');
$plainResource->remove();

$smokeUserName = 'smoke83_' . str_replace('.', '', uniqid('', true));
$smokeUser = $modx->newObject('MODX\Revolution\modUser');
$smokeUser->set('username', $smokeUserName);
$smokeUser->set('password', 'Smoke83-pass!');
$smokeUserProfile = $modx->newObject('MODX\Revolution\modUserProfile');
$smokeUserProfile->set('email', $smokeUserName . '@example.test');
$smokeUser->addOne($smokeUserProfile);
$check((bool)$smokeUser->save(), 'OnUserSave smoke user created');
$smokeUserId = (int)$smokeUser->get('id');
$check($smokeUserId > 0, 'OnUserSave smoke user has id');
$check((bool)$modx->getObject('tickets3\Model\TicketAuthor', $smokeUserId), 'OnUserSave creates TicketAuthor for a new '
    . 'user');
$smokeUser->set('username', $smokeUserName . 'u');
$check((bool)$smokeUser->save(), 'OnUserSave smoke user updated');
$check((int)$modx->getCount('tickets3\Model\TicketAuthor', array('id' => $smokeUserId)) === 1, 'OnUserSave update does '
    . 'not duplicate TicketAuthor');
if ($smokeAuthor = $modx->getObject('tickets3\Model\TicketAuthor', $smokeUserId)) {
    $smokeAuthor->remove();
}
$smokeUser->remove();
$check(!$modx->getObject('MODX\Revolution\modUser', $smokeUserId), 'OnUserSave smoke user removed');

$seedTrash = function ($class, $suffix, $parent, $deleted) use ($modx, $check, $now, $ticketMarker) {
    $row = $modx->newObject($class);
    $row->fromArray(array(
        'pagetitle' => $ticketMarker . $suffix,
        'alias' => 't116-' . strtolower($suffix) . '-' . bin2hex(random_bytes(3)),
        'published' => 1, 'parent' => $parent, 'context_key' => 'web', 'deleted' => $deleted,
        'content' => $suffix, 'content_type' => 1, 'createdby' => 1,
        'createdon' => $now, 'publishedon' => $now,
    ));
    $check((bool)$row->save(), 'EmptyTrash ' . $suffix . ' fixture saved');
    return (int)$row->get('id');
};
$liveId = $seedTrash('tickets3\Model\Ticket', 'Live', $sectionId, 0);
$trashId = $seedTrash('tickets3\Model\Ticket', 'Trash', $sectionId, 1);
$resId = $seedTrash('MODX\Revolution\modDocument', 'Resource', 0, 1);
$runOk('Tickets3\Processors\Mgr\Ticket\EmptyTrash', array(), 'Ticket EmptyTrash');
$check(!$modx->getObject('MODX\Revolution\modResource', $trashId), 'EmptyTrash removed deleted ticket');
$liveAfter = $modx->getObject('tickets3\Model\Ticket', $liveId);
$check($liveAfter && !(int)$liveAfter->get('deleted'), 'EmptyTrash left the live ticket');
$resAfter = $modx->getObject('MODX\Revolution\modResource', $resId);
$check($resAfter && (int)$resAfter->get('deleted') === 1, 'EmptyTrash left the deleted site resource');
if ($liveAfter) {
    $liveAfter->remove();
}
if ($resAfter) {
    $resAfter->remove();
}

if (!empty($failures)) {
    $errorLog = MODX_CORE_PATH . 'cache/logs/error.log';
    if (is_file($errorLog)) {
        echo 'DEBUG MODX errorlog tail: ' . substr(
            preg_replace('/\s+/', ' ', (string)file_get_contents($errorLog)),
            -4000
        ) . "\n";
    }
    fwrite(STDERR, 'SMOKE3M_FAIL: ' . implode('; ', $failures) . "\n");
    exit(1);
}
echo "SMOKE3_MGR_OK\n";
exit(0);
