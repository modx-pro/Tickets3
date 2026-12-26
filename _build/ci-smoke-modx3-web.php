<?php

/**
 * In-process smoke for the MODX 3 web increment (#262 Phase A
 * increment 5): seeds section/ticket/thread/comment/file through
 * the tickets3\Model classes, renders the remaining snippets and
 * runs the ported web processors by FQCN as the admin user.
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
            fwrite(STDERR, "SMOKE3W_ERRORLOG: {$tail}\n");
        }
    }
    fwrite(STDERR, "SMOKE3W_FAIL: {$message}\n");
    exit(1);
};

// Act as the installer admin (same pattern as the comments smoke).
$admin = $modx->getObject('MODX\Revolution\modUser', 1);
if (!$admin) {
    $fail('admin user #1 not found');
}
require_once __DIR__ . '/includes/ci-bootstrap.php';
ciAuthenticateAdmin($modx, $admin);

$modx->addPackage('tickets3\Model', MODX_CORE_PATH . 'components/tickets3/model/', null);

$created = array('file' => null, 'comment' => null, 'thread' => null, 'ticket' => null, 'section' => null,
    'author' => null);
$cleanup = function () use ($modx, &$created) {
    foreach (array('file', 'comment', 'thread', 'ticket', 'section', 'author') as $key) {
        if ($created[$key] && $obj = $modx->getObject($created[$key]['class'], $created[$key]['id'])) {
            $obj->remove();
        }
    }
    if ($created['author']) {
        $modx->removeCollection('tickets3\Model\TicketAuthorAction', array('owner' => (int)$created['author']['id']));
        $created['author'] = null;
    }
    $modx->cacheManager->refresh();
};

// --- Seed section + ticket + thread + comment + file ---
$sectionMarker = 'Modx3WebSection' . bin2hex(random_bytes(3));
$ticketMarker = 'Modx3WebTicket' . bin2hex(random_bytes(3));
$commentMarker = 'Modx3WebComment' . bin2hex(random_bytes(3));
$now = date('Y-m-d H:i:s');

$section = $modx->newObject('tickets3\Model\Tickets3Section');
$section->fromArray(array(
    'pagetitle' => $sectionMarker,
    'alias' => 'modx3-web-section-' . bin2hex(random_bytes(4)),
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
));
if (!$section->save()) {
    $fail('section fixture save failed');
}
$created['section'] = array('class' => 'tickets3\Model\Tickets3Section', 'id' => (int)$section->get('id'));

$ticket = $modx->newObject('tickets3\Model\Ticket');
$ticket->fromArray(array(
    'pagetitle' => $ticketMarker,
    'alias' => 'modx3-web-ticket-' . bin2hex(random_bytes(4)),
    'published' => 1,
    'parent' => (int)$section->get('id'),
    'context_key' => 'web',
    'content' => $ticketMarker . ' body',
    'introtext' => $ticketMarker . ' intro',
    'content_type' => 1,
    // createdby=0 (guest-authored fixture) so the admin can vote
    // and star it without hitting the own-content checks.
    'createdby' => 0,
    'createdon' => $now,
    'publishedon' => $now,
    'hidemenu' => 0,
    'deleted' => 0,
));
if (!$ticket->save()) {
    $cleanup();
    $fail('ticket fixture save failed');
}
$created['ticket'] = array('class' => 'tickets3\Model\Ticket', 'id' => (int)$ticket->get('id'));

$threadName = 'resource-' . (int)$ticket->get('id');
$thread = $modx->newObject('tickets3\Model\TicketThread');
$thread->fromArray(array(
    'name' => $threadName,
    'resource' => (int)$ticket->get('id'),
    'createdby' => 1,
    'createdon' => $now,
    'deleted' => 0,
    'closed' => 0,
    'properties' => array('allowGuest' => 1),
));
if (!$thread->save()) {
    $cleanup();
    $fail('thread fixture save failed');
}
$created['thread'] = array('class' => 'tickets3\Model\TicketThread', 'id' => (int)$thread->get('id'));

$comment = $modx->newObject('tickets3\Model\TicketComment');
$comment->fromArray(array(
    'thread' => (int)$thread->get('id'),
    'parent' => 0,
    'text' => $commentMarker,
    'raw' => $commentMarker,
    'name' => 'Smoke Guest',
    'email' => 'smoke@example.com',
    'ip' => '127.0.0.1',
    'createdby' => 0,
    'createdon' => $now,
    'published' => 1,
    'deleted' => 0,
));
if (!$comment->save()) {
    $cleanup();
    $fail('comment fixture save failed');
}
$created['comment'] = array('class' => 'tickets3\Model\TicketComment', 'id' => (int)$comment->get('id'));
$thread->updateLastComment();

$file = $modx->newObject('tickets3\Model\TicketFile');
$file->fromArray(array(
    'class' => 'tickets3\Model\Ticket',
    'parent' => (int)$ticket->get('id'),
    'name' => 'modx3-web-file.txt',
    'file' => 'modx3-web-file.txt',
    'path' => '0/',
    'url' => '',
    'source' => 1,
    'type' => 'txt',
    'thumb' => '',
    'hash' => sha1($commentMarker),
    'size' => 10,
    'createdon' => $now,
    'createdby' => 1,
    'deleted' => 0,
    'rank' => 0,
));
if (!$file->save()) {
    $cleanup();
    $fail('file fixture save failed');
}
$created['file'] = array('class' => 'tickets3\Model\TicketFile', 'id' => (int)$file->get('id'));

$modx->cacheManager->refresh();
$dbTicket = $modx->getObject('tickets3\Model\Ticket', (int)$ticket->get('id'));
echo 'DEBUG ticket db: ' . json_encode($dbTicket ? array(
    'pagetitle' => $dbTicket->get('pagetitle'),
    'parent' => $dbTicket->get('parent'),
    'published' => $dbTicket->get('published'),
    'deleted' => $dbTicket->get('deleted'),
    'class_key' => $dbTicket->get('class_key'),
    'createdby' => $dbTicket->get('createdby'),
) : null) . "\n";
$dbSection = $modx->getObject('tickets3\Model\Tickets3Section', (int)$section->get('id'));
echo 'DEBUG section db: ' . json_encode($dbSection ? array(
    'pagetitle' => $dbSection->get('pagetitle'),
    'parent' => $dbSection->get('parent'),
    'published' => $dbSection->get('published'),
    'class_key' => $dbSection->get('class_key'),
) : null) . "\n";
$modx->switchContext('web');
$modx->resource = $modx->getObject('tickets3\Model\Ticket', (int)$ticket->get('id'));

// --- Snippet renders ---
$out = (string)$modx->runSnippet('getTickets3Sections', array('parents' => 0));
$excerpt('getTickets3Sections', $out);
$check(strpos($out, $sectionMarker) !== false, 'getTickets3Sections renders seeded section');

$out = (string)$modx->runSnippet('getTickets3', array('parents' => (int)$section->get('id')));
$excerpt('getTickets3', $out);
$check(strpos($out, $ticketMarker) !== false, 'getTickets3 renders seeded ticket');

$section->setProperties(array(1), 'subscribers', false);
$check((bool)$section->save(), 'section subscribers saved');
$modx->resource = $modx->getObject('tickets3\\Model\\Tickets3Section', (int)$section->get('id'));
$wrapped = (string)$modx->runSnippet('getTickets3', array(
    'parents' => (int)$section->get('id'),
    'tplWrapper' => 'tpl.Tickets3.sections.wrapper',
));
$check(
    (bool)preg_match('/data-action="subscribe-section"[^>]*\bchecked\b/', $wrapped),
    'getTickets3 wrapper marks the section subscribe checkbox checked'
);
$modx->resource = $modx->getObject('tickets3\\Model\\Ticket', (int)$ticket->get('id'));

$out = (string)$modx->runSnippet('getComments', array('threads' => (int)$thread->get('id')));
$excerpt('getComments', $out);
$check(strpos($out, $commentMarker) !== false, 'getComments renders seeded comment');


$out = (string)$modx->runSnippet('TicketMeta', array('id' => (int)$ticket->get('id')));
$excerpt('TicketMeta', $out);
$check(strpos($out, $sectionMarker) !== false, 'TicketMeta renders seeded ticket meta');

$out = (string)$modx->runSnippet('TicketLatest', array('action' => 'tickets3'));
$check(strpos($out, $ticketMarker) !== false, 'TicketLatest(tickets3) renders seeded ticket');

$out = (string)$modx->runSnippet('TicketLatest', array('action' => 'comments'));
$excerpt('TicketLatestComments', $out);
$check(strpos($out, $ticketMarker) !== false && strpos($out, 'Smoke Guest') !== false, 'TicketLatest(comments) renders '
    . 'seeded comment');

// #32: TicketForm session must stay bounded and never leak the whole map.
require_once MODX_CORE_PATH . 'components/tickets3/model/tickets3/tickets3.class.php';
$_SESSION['TicketForm'] = array();
for ($i = 0; $i < 30; $i++) {
    \Tickets3\Tickets3::storeFormConfig(array('tid' => $i, 'ctx' => 'web'));
}
$check(count($_SESSION['TicketForm']) <= 20, 'TicketForm session is bounded (count=' . count($_SESSION['TicketForm'])
    . ')');
$missing = \Tickets3\Tickets3::getFormConfig('no-such-key');
$check($missing === null, 'Unknown form_key returns null (no session map leak)');
$knownKey = \Tickets3\Tickets3::storeFormConfig(array('tid' => 99, 'ctx' => 'web'));
$knownCfg = \Tickets3\Tickets3::getFormConfig($knownKey);
$check(is_array($knownCfg) && ($knownCfg['tid'] ?? null) === 99, 'Stored form config is readable by key');
$_SESSION['TicketForm']['legacy'] = array('old' => 1);
$legacy = \Tickets3\Tickets3::getFormConfig('legacy');
$check(is_array($legacy) && ($legacy['old'] ?? null) === 1, 'Legacy form config format is still readable');
$_SESSION['TicketForm']['expired'] = array('config' => array('old' => 1), 'ts' => time() - 90000, 'v' => 2);
$expired = \Tickets3\Tickets3::getFormConfig('expired');
$check($expired === null, 'Expired form config is rejected');
$_SESSION['TicketForm'] = array();

$out = (string)$modx->runSnippet('TicketForm', array(
    'parents' => 0,
    'resources' => '',
    'allowedFields' => 'pagetitle,content',
));
$excerpt('TicketForm', $out);
$check(strpos($out, $sectionMarker) !== false, 'TicketForm renders section options');

$out = (string)$modx->runSnippet('TicketForm', array(
    'parents' => 0,
    'resources' => '',
    'allowedFields' => 'pagetitle,content',
    'allowFiles' => 1,
    'tid' => (int)$ticket->get('id'),
));
$excerpt('TicketFormFiles', $out);
$check(
    strpos($out, 'modx3-web-file.txt') !== false,
    'TicketForm lists the uploaded ticket file on MySQL 8'
);

$out = (string)$modx->runSnippet('subscribeAuthor', array('createdby' => 1));
$check($out !== '' && strpos($out, '1') !== false, 'subscribeAuthor renders for admin');

$out = (string)$modx->runSnippet('getStars', array('class' => 'Ticket', 'user' => 1));
$check($out === false || $out === '', 'getStars empty before starring');

// --- Processors by FQCN ---
$run = function ($fqcn, $props) use ($modx) {
    return $modx->runProcessor($fqcn, $props, array(
        'processors_path' => MODX_CORE_PATH . 'components/tickets3/processors/',
    ));
};

$response = $run('Tickets3\Processors\Web\Section\GetList', array(
    'context' => 'web', 'limit' => 0, 'parents' => 0,
));
$check(!$response->isError(), 'Section GetList processor runs: ' . $response->getMessage());
$excerpt('SectionGetList', $response->getResponse());
$check(strpos($response->getResponse(), $sectionMarker) !== false, 'Section GetList returns seeded section');

$response = $run('Tickets3\Processors\Web\Ticket\GetList', array(
    'parents' => (int)$section->get('id'), 'limit' => 0,
));
$check(!$response->isError(), 'Ticket GetList processor runs: ' . $response->getMessage());
$excerpt('TicketGetList', $response->getResponse());
$check(strpos($response->getResponse(), $ticketMarker) !== false, 'Ticket GetList returns seeded ticket');

$response = $run('Tickets3\Processors\Web\Thread\Get', array('thread' => $threadName));
$check(!$response->isError(), 'Thread Get processor runs: ' . $response->getMessage());
$excerpt('ThreadGet', $response->getResponse());
$check(strpos($response->getResponse(), $commentMarker) !== false, 'Thread Get returns seeded comment');

$response = $run('Tickets3\Processors\Web\Comment\Vote', array('id' => (int)$comment->get('id'), 'value' => 0));
$check(!$response->isError(), 'Comment Vote accepts value 0 as abstain: ' . $response->getMessage());
$abstainRow = $modx->getObject('tickets3\Model\TicketVote', array('id' => (int)$comment->get('id'),
    'class' => 'tickets3\Model\TicketComment', 'createdby' => 1));
$check($abstainRow && (int)$abstainRow->get('value') === 0, 'abstain comment vote row stores value 0');

// #30: rating_minus is a positive counter, like Ticket::getRating().
$negativeVote = $modx->newObject('tickets3\Model\TicketVote');
$negativeVote->fromArray(array(
    'id' => (int)$comment->get('id'),
    'class' => 'tickets3\Model\TicketComment',
    'owner' => 0,
    'value' => -1,
    'createdon' => date('Y-m-d H:i:s'),
    'createdby' => 2,
    'ip' => '127.0.0.1',
), '', true);
$check((bool)$negativeVote->save(), 'negative comment vote fixture saved');
$comment->updateRating();
$commentReloaded = $modx->getObject('tickets3\Model\TicketComment', (int)$comment->get('id'), false);
$check(
    $commentReloaded && (int)$commentReloaded->get('rating_minus') === 1,
    'comment rating_minus is stored as a positive count'
);
// #30: the rendered comment must not print a negative rating_minus.
$response = $run('Tickets3\Processors\Web\Thread\Get', array('thread' => $threadName));
$check(!$response->isError(), 'Thread Get runs with comment votes: ' . $response->getMessage());
$out = (string)$response->getResponse();
$check(
    strpos($out, '↓-1') === false,
    'thread HTML does not render ↓-1 for the comment rating'
);
$negativeVote->remove();
$comment->updateRating();
$commentReloaded = $modx->getObject('tickets3\Model\TicketComment', (int)$comment->get('id'), false);
$check(
    $commentReloaded && (int)$commentReloaded->get('rating_minus') === 0,
    'comment rating_minus drops back after vote removal'
);

// modResource::beforeSave forces createdby to the current user
// on insert; flip the fixture to another author so the admin's
// vote is not rejected as voting for one's own ticket.
$ticketRow = $modx->getObject('tickets3\Model\Ticket', (int)$ticket->get('id'));
$ticketRow->set('createdby', 2);
$ticketRow->save();
$authorExisted = (bool)$modx->getObject('tickets3\Model\TicketAuthor', 2);
if (!$authorExisted) {
    $author = $modx->newObject('tickets3\Model\TicketAuthor');
    $author->fromArray(array('id' => 2), '', true);
    $author->save();
    $created['author'] = array('class' => 'tickets3\Model\TicketAuthor', 'id' => 2);
}

$authorRow = $modx->getObject('tickets3\Model\TicketAuthor', 2);
$authorRatingBefore = $authorRow ? (int)$authorRow->get('rating') : 0;

$response = $run('Tickets3\Processors\Web\Ticket\Vote', array('id' => (int)$ticket->get('id'), 'value' => 1));
$check(!$response->isError(), 'Ticket Vote processor runs: ' . $response->getMessage());

// #29: removing a vote must repair TicketTotal and the author rating.
$ticketId = (int)$ticket->get('id');
$total = $modx->getObject('tickets3\Model\TicketTotal', array('id' => $ticketId, 'class' => 'tickets3\Model\Ticket'));
$ratingBefore = $total ? (int)$total->get('rating') : 0;
$actionRow = $modx->getObject(
    'tickets3\Model\TicketAuthorAction',
    array('id' => $ticketId, 'action' => 'vote_ticket', 'owner' => 2, 'createdby' => 1)
);
$check($actionRow !== null && (int)$actionRow->get('rating') > 0, 'ticket vote created an author action');
$voteRow = $modx->getObject(
    'tickets3\Model\TicketVote',
    array('id' => $ticketId, 'class' => 'tickets3\Model\Ticket', 'createdby' => 1)
);
$check($voteRow !== null, 'ticket vote row exists');
if ($voteRow && $actionRow) {
    $actionRating = (int)$actionRow->get('rating');
    $voteRow->remove();
    $total = $modx->getObject('tickets3\Model\TicketTotal', array('id' => $ticketId, 'class' => 'tickets3\Model\Ticket'));
    $ratingAfter = $total ? (int)$total->get('rating') : 0;
    $check(
        $ratingAfter === $ratingBefore - $actionRating,
        'removing a vote repairs TicketTotal rating (' . $ratingBefore . ' -> ' . $ratingAfter . ')'
    );
    $authorRow = $modx->getObject('tickets3\Model\TicketAuthor', 2);
    $check(
        $authorRow && (int)$authorRow->get('rating') === $authorRatingBefore,
        'removing a vote repairs the author rating'
    );
}

// #29: removeExpired() deletes out-of-window votes through the model.
$sectionProperties = $section->get('properties') ?: array();
$section->set('properties', array_merge($sectionProperties, array('ratings' => array('days_ticket_vote' => 1))));
$section->save();
$ticketRow = $modx->getObject('tickets3\Model\Ticket', $ticketId);
$originalCreatedon = $ticketRow->get('createdon');
$ticketRow->set('createdon', time() - 10 * 86400);
$ticketRow->save();

$expiredVote = $modx->newObject('tickets3\Model\TicketVote');
$expiredVote->fromArray(array(
    'id' => $ticketId,
    'class' => 'tickets3\Model\Ticket',
    'owner' => 2,
    'value' => 1,
    'createdon' => date('Y-m-d H:i:s'),
    'createdby' => 3,
    'ip' => '127.0.0.1',
), '', true);
$check((bool)$expiredVote->save(), 'expired vote fixture saved');
$removed = \tickets3\Model\TicketVote::removeExpired($modx);
$check($removed >= 1, 'removeExpired() removed the out-of-window vote (removed=' . $removed . ')');
$check(
    $modx->getObject(
        'tickets3\Model\TicketVote',
        array('id' => $ticketId, 'class' => 'tickets3\Model\Ticket', 'createdby' => 3)
    ) === null,
    'expired vote row is gone'
);
$check(
    $modx->getObject(
        'tickets3\Model\TicketAuthorAction',
        array('id' => $ticketId, 'action' => 'vote_ticket', 'owner' => 2, 'createdby' => 3)
    ) === null,
    'expired vote action is gone'
);

$ticketRow->set('createdon', $originalCreatedon);
$ticketRow->save();
$section->set('properties', $sectionProperties);
$section->save();

$response = $run('Tickets3\Processors\Web\Comment\Star', array('id' => (int)$comment->get('id')));
$check(!$response->isError(), 'Comment Star processor runs: ' . $response->getMessage());

$response = $run('Tickets3\Processors\Web\Ticket\Star', array('id' => (int)$ticket->get('id')));
$check(!$response->isError(), 'Ticket Star processor runs: ' . $response->getMessage());


$out = (string)$modx->runSnippet('getStars', array('class' => 'Ticket', 'user' => 1));
$check(strpos($out, $ticketMarker) !== false, 'getStars renders starred ticket after Ticket Star');

$response = $run('Tickets3\Processors\Web\File\Desc', array('id' => (int)$file->get('id'),
    'description' => 'Smoke desc'));
$check(!$response->isError(), 'File Desc processor runs: ' . $response->getMessage());
$check(
    $modx->getObject('tickets3\Model\TicketFile', (int)$file->get('id'))->get('description') === 'Smoke desc',
    'File Desc persisted'
);

$response = $run('Tickets3\Processors\Web\File\Sort', array());
$check($response->isError(), 'File Sort without rank is rejected');

$response = $run('Tickets3\Processors\Web\File\Sort', array('rank' => 'broken'));
$check($response->isError(), 'File Sort with non-array rank is rejected');

$response = $run('Tickets3\Processors\Web\File\Sort', array('rank' => array(5 => (int)$file->get('id'))));
$check(!$response->isError(), 'File Sort processor runs: ' . $response->getMessage());
$check(
    (int)$modx->getObject('tickets3\Model\TicketFile', (int)$file->get('id'))->get('rank') === 5,
    'File Sort persisted'
);

$response = $run('Tickets3\Processors\Web\File\Delete', array('id' => (int)$file->get('id')));
$check(!$response->isError(), 'File Delete processor runs: ' . $response->getMessage());
$check((int)$modx->getObject('tickets3\Model\TicketFile', (int)$file->get('id'))->get('deleted') === 1, 'File Delete '
    . 'toggled deleted');

// Delete/Undelete are owner-only: reassign authorship to the
// admin after the vote/star checks above used createdby=0.
$ticketRow = $modx->getObject('tickets3\Model\Ticket', (int)$ticket->get('id'));
$ticketRow->set('createdby', 1);
$ticketRow->save();

$response = $run('Tickets3\Processors\Web\Ticket\Delete', array('id' => (int)$ticket->get('id')));
$check(!$response->isError(), 'Ticket Delete processor runs: ' . $response->getMessage());
$check((int)$modx->getObject('MODX\Revolution\modResource', (int)$ticket->get('id'))->get('deleted') === 1, 'Ticket '
    . 'Delete soft-deleted the ticket');

$response = $run('Tickets3\Processors\Web\Ticket\Undelete', array('id' => (int)$ticket->get('id')));
$check(!$response->isError(), 'Ticket Undelete processor runs: ' . $response->getMessage());
$check((int)$modx->getObject('MODX\Revolution\modResource', (int)$ticket->get('id'))->get('deleted') === 0, 'Ticket '
    . 'Undelete restored the ticket');

$cleanup();

if (!empty($failures)) {
    $errorLog = MODX_CORE_PATH . 'cache/logs/error.log';
    if (is_file($errorLog)) {
        echo 'DEBUG MODX errorlog tail: ' . substr(
            preg_replace('/\s+/', ' ', (string)file_get_contents($errorLog)),
            -4000
        ) . "\n";
    }
    fwrite(STDERR, 'SMOKE3W_FAIL: ' . implode('; ', $failures) . "\n");
    exit(1);
}
echo "SMOKE3_WEB_OK\n";
exit(0);
