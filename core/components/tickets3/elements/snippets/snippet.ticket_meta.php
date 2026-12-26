<?php

/** @var \MODX\Revolution\modX $modx */

/** @var array $scriptProperties */
/** @var \Tickets3\Tickets3 $Tickets3 */
$Tickets3 = new \Tickets3\Tickets3($modx, $scriptProperties);
$Tickets3->initialize($modx->context->key, $scriptProperties);

$scriptProperties['nestedChunkPrefix'] = 'tickets3_';
/** @var \ModxPro\PdoTools\Fetch|null $pdoFetch */
$pdoFetch = $modx->getService('pdoFetch');
$pdoFetch->setConfig($scriptProperties);
$pdoFetch->addTime('pdoTools loaded');

if (empty($id)) {
    $id = $modx->resource->id;
}
/** @var \tickets3\Model\Ticket|\MODX\Revolution\modResource|null $ticket */
$ticket = $modx->getObject('MODX\Revolution\modResource', array('id' => $id));
if (!$ticket) {
    return 'Could not load resource with id = ' . $id;
}

// Short $class stays the legacy discriminator for the branches
// below; DB criteria use the FQCN class names.
$class = $ticket instanceof \tickets3\Model\Ticket
    ? 'tickets3\Model\Ticket'
    : 'MODX\Revolution\modResource';

$data = $ticket->toArray();
$data['date_ago'] = $Tickets3->dateFormat($data['createdon']);

$vote = $pdoFetch->getObject(
    'tickets3\Model\TicketVote',
    array(
        'id' => $ticket->id,
        'class' => 'tickets3\Model\Ticket',
        'createdby' => $modx->user->id,
    ),
    array(
        // Qualified field: pdoTools3 resolves a bare 'value' to the
        // short class name "TicketVote" and fails on namespaced classes.
        'select' => 'TicketVote.value',
        'sortby' => 'id',
    )
);
if (!empty($vote)) {
    $data['vote'] = $vote['value'];
}

$star = $modx->getCount('tickets3\Model\TicketStar', array('id' => $ticket->id, 'class' => 'tickets3\Model\Ticket',
    'createdby' => $modx->user->id));
$data['stared'] = !empty($star);
$data['unstared'] = empty($star);

if ($class != 'tickets3\Model\Ticket') {
    // Rating
    if (!$modx->user->id || $modx->user->id == $ticket->createdby) {
        $data['voted'] = 0;
    } else {
        $q = $modx->newQuery('tickets3\Model\TicketVote');
        $q->where(array('id' => $ticket->id, 'createdby' => $modx->user->id, 'class' => 'tickets3\Model\Ticket'));
        $q->select('`value`');
        $tstart = microtime(true);
        if ($q->prepare() && $q->stmt->execute()) {
            $modx->startTime += microtime(true) - $tstart;
            $modx->executedQueries++;
            $voted = $q->stmt->fetchColumn();
            if ($voted > 0) {
                $voted = 1;
            } elseif ($voted < 0) {
                $voted = -1;
            }
            $data['voted'] = $voted;
        }
    }
    $data['can_vote'] = $data['voted'] === false && $Tickets3->authenticated && $modx->user->id != $ticket->createdby;
    $data = array_merge($ticket->getProperties('tickets3'), $data);
    if (!isset($data['rating'])) {
        $data['rating'] = $data['rating_total'] = $data['rating_plus'] = $data['rating_minus'] = 0;
    }

    // Views
    $data['views'] = $modx->getCount('tickets3\Model\TicketView', array('parent' => $ticket->id));

    // Comments
    $data['comments'] = 0;
    $thread = empty($thread)
        ? 'resource-' . $ticket->id
        : $thread;
    $q = $modx->newQuery('tickets3\Model\TicketThread', array('name' => $thread));
    $q->leftJoin(
        'tickets3\Model\TicketComment',
        'TicketComment',
        "TicketThread.id = TicketComment.thread AND TicketComment.published = 1"
    );
    $q->select('COUNT(`TicketComment`.`id`) as `comments`');
    $tstart = microtime(true);
    if ($q->prepare() && $q->stmt->execute()) {
        $modx->startTime += microtime(true) - $tstart;
        $modx->executedQueries++;
        $data['comments'] = (int)$q->stmt->fetchColumn();
    }

    // Stars
    $data['stars'] = $modx->getCount('tickets3\Model\TicketStar', array('id' => $ticket->id,
        'class' => 'tickets3\Model\Ticket'));
}

if ($data['rating'] > 0) {
    $data['rating'] = '+' . $data['rating'];
    $data['rating_positive'] = 1;
} elseif ($data['rating'] < 0) {
    $data['rating_negative'] = 1;
}
$data['rating_minus'] = abs((int)$data['rating_minus']);
$data['rating_total'] = abs((int)$data['rating_plus']) + $data['rating_minus'];

/** @var \tickets3\Model\Tickets3Section|null $section */
$section = $modx->getObject('tickets3\Model\Tickets3Section', array('id' => $ticket->parent));
if ($section) {
    $data = array_merge($data, $section->toArray('section.'));
}
if (isset($data['section.properties']['ratings']['days_ticket_vote'])) {
    if ($data['section.properties']['ratings']['days_ticket_vote'] !== '') {
        $max = strtotime($data['createdon']) + ((float)$data['section.properties']['ratings']['days_ticket_vote']
            * 86400);
        if (time() > $max) {
            $data['cant_vote'] = 1;
        }
    }
}
if (!isset($data['cant_vote'])) {
    if (!$Tickets3->authenticated || $modx->user->id == $ticket->createdby) {
        $data['cant_vote'] = 1;
    } elseif (array_key_exists('vote', $data)) {
        if ($data['vote'] == '') {
            $data['can_vote'] = 1;
        } elseif ($data['vote'] > 0) {
            $data['voted_plus'] = 1;
            $data['cant_vote'] = 1;
        } elseif ($data['vote'] < 0) {
            $data['voted_minus'] = 1;
            $data['cant_vote'] = 1;
        } else {
            $data['voted_none'] = 1;
            $data['cant_vote'] = 1;
        }
    } else {
        $data['can_vote'] = 1;
    }
}

$data['active'] = (int)!empty($data['can_vote']);
$data['inactive'] = (int)!empty($data['cant_vote']);
$data['can_star'] = $Tickets3->authenticated;
// BEM suffixes/fragments for the default chunks (vote/star);
// needs the final id, so it runs after $data['id'] is set below
// via the placeholder copy at return time.

if (!empty($getUser)) {
    $fields = $modx->getFieldMeta('MODX\Revolution\modUserProfile');
    // sessionid excluded: pdoTools3 rejects sensitive user columns.
    unset($fields['sessionid']);
    $user = $pdoFetch->getObject('MODX\Revolution\modUserProfile', array('internalKey' => $ticket->createdby), array(
        'innerJoin' => array(
            'modUser' => array('class' => 'MODX\Revolution\modUser', 'on' => 'modUserProfile.internalKey = modUser.id'),
        ),
        'select' => array(
            'modUserProfile' => implode(',', array_keys($fields)),
            'modUser' => 'username',
        ),
    ));
    if ($user) {
        $data = array_merge($data, $user);
    }
}

if (!empty($getFiles)) {
    $where = array('deleted' => 0, 'class' => 'tickets3\Model\Ticket', 'parent' => $ticket->id);
    $collection = $pdoFetch->getCollection('tickets3\Model\TicketFile', $where, array('sortby' => 'createdon',
        'sortdir' => 'ASC'));
    $data['files'] = $content = '';
    if (!empty($unusedFiles)) {
        $content = $ticket->getContent();
    }
    foreach ($collection as $item) {
        if ($content && strpos($content, $item['url']) !== false) {
            continue;
        }
        $item['size'] = round($item['size'] / 1024, 2);
        $item = $Tickets3->decorateFileItem($item);
        $data['files'] .= !empty($tplFile)
            ? $Tickets3->getChunk($tplFile, $item)
            : $Tickets3->getChunk('', $item);
    }
    $data['has_files'] = !empty($data['files']);
}
$data['id'] = $ticket->get('id');
$data = $Tickets3->decorateVoteStar($data, 'ticket');
$data['files_list'] = !empty($data['files'])
    ? '<ul class="ticket-meta__files"><strong>' . $modx->lexicon('ticket_uploaded_files') . ':</strong>'
        . $data['files'] . '</ul>'
    : '';

return !empty($tpl)
    ? $Tickets3->getChunk($tpl, $data)
    : $Tickets3->getChunk('', $data);
