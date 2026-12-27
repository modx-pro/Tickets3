<?php

/** @var \MODX\Revolution\modX $modx */

/** @var array $scriptProperties */
if (empty($thread)) {
    $scriptProperties['thread'] = $modx->getOption(
        'thread',
        $scriptProperties,
        'resource-' . $modx->resource->id,
        true
    );
}
$scriptProperties['resource'] = $modx->resource->get('id');
// Fenom-first pipeline (pdoTools3): converted {$field} tags render
// via Fenom; remaining MODX tags (dotted placeholders, lexicon,
// output filters) resolve via fastProcess. See SPIKE increment 13.
$scriptProperties['fastMode'] = true;
$scriptProperties['snippetPrepareComment'] = $modx->getOption('tickets3.snippet_prepare_comment');
$scriptProperties['commentEditTime'] = $modx->getOption('tickets3.comment_edit_time', null, 180);
$scriptProperties['fields'] = array_key_exists('fields', $scriptProperties)
    ? $scriptProperties['fields']
    : $modx->getOption('tickets3.fields', null, '');

$depth = $modx->getOption('depth', $scriptProperties, 0);
$threadTree = filter_var($modx->getOption('tree', $scriptProperties, true), FILTER_VALIDATE_BOOLEAN);
$tplComments = $modx->getOption('tplComments', $scriptProperties, 'tpl.Tickets3.comment.wrapper');
$tplCommentForm = $modx->getOption('tplCommentForm', $scriptProperties, 'tpl.Tickets3.comment.form');
$tplCommentFormGuest = $modx->getOption('tplCommentFormGuest', $scriptProperties, 'tpl.Tickets3.comment.form.guest');
$tplCommentAuth = $modx->getOption('tplCommentAuth', $scriptProperties, 'tpl.Tickets3.comment.one.auth');
$tplCommentGuest = $modx->getOption('tplCommentGuest', $scriptProperties, 'tpl.Tickets3.comment.one.guest');
$tplLoginToComment = $modx->getOption('tplLoginToComment', $scriptProperties, 'tpl.Tickets3.comment.login');
$outputSeparator = $modx->getOption('outputSeparator', $scriptProperties, "\n");

/** @var \Tickets3\Tickets3 $Tickets3 */
$Tickets3 = new \Tickets3\Tickets3($modx, $scriptProperties);
$Tickets3->initialize($modx->context->key, $scriptProperties);

$tplFiles = $Tickets3->config['tplFiles'] = $modx->getOption(
    'tplFiles',
    $scriptProperties,
    'tpl.Tickets3.comment.form.files'
);
$tplFile = $Tickets3->config['tplFile'] = $modx->getOption('tplFile', $scriptProperties, 'tpl.Tickets3.form.file', true);
$tplImage = $Tickets3->config['tplImage'] = $modx->getOption(
    'tplImage',
    $scriptProperties,
    'tpl.Tickets3.form.image',
    true
);

/** @var \ModxPro\PdoTools\Fetch|null $pdoFetch */
$pdoFetch = $modx->getService('pdoFetch');
$pdoFetch->setConfig($scriptProperties);
$pdoFetch->addTime('pdoTools loaded');

// Prepare Ticket Thread
/** @var TicketThread|null $thread */
$thread = $modx->getObject('tickets3\Model\TicketThread', array('name' => $scriptProperties['thread']));
if (!$thread) {
    $thread = $modx->newObject('tickets3\Model\TicketThread');
    $thread->fromArray(array(
        'name' => $scriptProperties['thread'],
        'resource' => $modx->resource->get('id'),
        'createdby' => $modx->user->id,
        'createdon' => date('Y-m-d H:i:s'),
        'subscribers' => array($modx->resource->get('createdby')),
    ));
} elseif ($thread->get('deleted')) {
    return $modx->lexicon('ticket_thread_err_deleted');
}
// Prepare session for guests
if (!empty($allowGuest) && !isset($_SESSION['TicketComments'])) {
    $_SESSION['TicketComments'] = array('name' => '', 'email' => '', 'ids' => array());
}

// Migrate authors to subscription system
$threadSnapshot = array($thread->get('resource'), $thread->get('properties'), $thread->get('subscribers'));
if (!is_array($thread->get('subscribers'))) {
    $thread->set('subscribers', array($modx->resource->get('createdby')));
}
// A named thread can be rendered on a page other than its owner.
// Keep the stored resource so manager grids and mail links stay
// attached to the original ticket. New threads still bind here.
if ($thread->isNew() || (int)$thread->get('resource') < 1) {
    $thread->set('resource', $modx->resource->get('id'));
}
$thread->set('properties', $scriptProperties);
// Persist only on change: this snippet runs on every ticket page
// view and used to UPDATE the thread row each time (#256).
if (
    $thread->isNew()
    || $thread->get('resource') != $threadSnapshot[0]
    || json_encode($thread->get('properties')) !== json_encode($threadSnapshot[1])
    || $thread->get('subscribers') != $threadSnapshot[2]
) {
    $thread->save();
}

$ratings = array();
/** @var Ticket|null $ticket */
$ticket = $thread->getOne('Ticket');
if ($ticket) {
    /** @var Tickets3Section|null $section */
    $section = $ticket->getOne('Section');
    if ($section) {
        $sectionProperties = $section->get('properties');
        $ratings = is_array($sectionProperties) ? ($sectionProperties['ratings'] ?? null) : null;
    }
}

// Prepare query to db
$class = 'tickets3\Model\TicketComment';
$where = array();
if (empty($showUnpublished)) {
    $where['published'] = 1;
}

// Joining tables
$innerJoin = array(
    'Thread' => array(
        'class' => 'tickets3\Model\TicketThread',
        'on' => '`Thread`.`id` = `TicketComment`.`thread` AND `Thread`.`name` = '
            . $modx->quote((string)$thread->get('name')),
    ),
);
$leftJoin = array(
    'User' => array('class' => 'MODX\Revolution\modUser', 'on' => '`User`.`id` = `TicketComment`.`createdby`'),
    'Profile' => array('class' => 'MODX\Revolution\modUserProfile', 'on' => '`Profile`.`internalKey` = '
        . '`TicketComment`.`createdby`'),
);
if ($Tickets3->authenticated) {
    $leftJoin['Vote'] = array(
        'class' => 'tickets3\Model\TicketVote',
        // Stored class values are FQCNs (vote/star processors); the
        // escaped backslashes keep MySQL from eating them.
        'on' => '`Vote`.`id` = `TicketComment`.`id` AND `Vote`.`class` = "tickets3\\\\Model\\\\TicketComment" AND '
            . '`Vote`.`createdby` = ' . (int)$modx->user->id,
    );
    $leftJoin['Star'] = array(
        'class' => 'tickets3\Model\TicketStar',
        'on' => '`Star`.`id` = `TicketComment`.`id` AND `Star`.`class` = "tickets3\\\\Model\\\\TicketComment" AND '
            . '`Star`.`createdby` = ' . (int)$modx->user->id,
    );
}
// Fields to select
$select = array(
    'TicketComment' => $modx->getSelectColumns('tickets3\Model\TicketComment', 'TicketComment', '', array('raw'), true) .
        ', `parent` as `new_parent`',
    'Thread' => '`Thread`.`resource`',
    'User' => '`User`.`username`',
    // sessionid excluded: pdoTools3's security check rejects any
    // query touching user tables that mentions sensitive columns.
    'Profile' => $modx->getSelectColumns(
        'MODX\Revolution\modUserProfile',
        'Profile',
        '',
        array('id', 'email', 'sessionid'),
        true
    ) . ',`Profile`.`email` as `user_email`',
);
if ($Tickets3->authenticated) {
    $select['Vote'] = '`Vote`.`value` as `vote`';
    // Star join is unique per (comment, user): MAX replaces COUNT
    // so no GROUP BY is needed (#263).
    $select['Star'] = 'MAX(`Star`.`id`) as `star`';
}

// Add custom parameters
foreach (array('where', 'select', 'leftJoin', 'innerJoin') as $v) {
    if (!empty($scriptProperties[$v])) {
        $tmp = $scriptProperties[$v];
        if (!is_array($tmp)) {
            $tmp = json_decode($tmp, true);
        }
        if (is_array($tmp)) {
            $$v = array_merge($$v, $tmp);
        }
    }
    unset($scriptProperties[$v]);
}
$pdoFetch->addTime('Conditions prepared');

$default = array(
    'class' => $class,
    'where' => json_encode($where),
    'innerJoin' => json_encode($innerJoin),
    'leftJoin' => json_encode($leftJoin),
    'select' => json_encode($select),
    'sortby' => $class . '.id',
    'sortdir' => 'ASC',
    // No GROUP BY: all joins are many-to-one and the only aggregate
    // became MAX() above (MySQL 8 ONLY_FULL_GROUP_BY, #263).
    'groupby' => '',
    'limit' => 0,
    'fastMode' => true,
    'return' => 'data',
    'nestedChunkPrefix' => 'tickets3_',
);

// Optional bound for tree mode (#277): fetch only the newest
// N comments (id DESC + limit), then restore ASC order so parents
// still precede children during tree building. Flat-mode
// limit/offset pagination is unaffected.
$maxComments = isset($scriptProperties['maxComments']) ? (int)$scriptProperties['maxComments'] : 0;
if ($maxComments > 0 && $threadTree) {
    $scriptProperties['sortdir'] = 'DESC';
    $scriptProperties['limit'] = $maxComments;
    // The window only makes sense ordered by id, from the newest
    // comment: user sortby/offset would break the parent-before-child
    // invariant of the ASC restore below (#277 review).
    $scriptProperties['sortby'] = $class . '.id';
    $scriptProperties['offset'] = 0;
}

// The authenticated Star select uses MAX(): on strict MySQL
// (ONLY_FULL_GROUP_BY) an aggregate without GROUP BY rejects the
// bare columns. Grouping by the comment PK satisfies the mode
// (all joins are many-to-one), for both pdoTools 2 and 3.
if (!empty($Tickets3->authenticated)) {
    $scriptProperties['groupby'] = 'TicketComment.id';
}

// Merge all properties and run!
$pdoFetch->setConfig(array_merge($default, $scriptProperties), false);
$pdoFetch->addTime('Query parameters prepared.');
$rows = $pdoFetch->run();
if ($maxComments > 0 && $threadTree && is_array($rows)) {
    $rows = array_reverse($rows);
    // Replies inside the window may have parents outside it. Fetch
    // the missing ancestors (same joins/filters as the main query)
    // so the tree keeps its nesting instead of promoting boundary
    // replies to roots with a dangling parent link (#277 review).
    $knownIds = array();
    $missingParents = array();
    foreach ($rows as $row) {
        $knownIds[(int)$row['id']] = true;
        if (!empty($row['parent'])) {
            $missingParents[(int)$row['parent']] = true;
        }
    }
    foreach (array_keys($knownIds) as $knownId) {
        unset($missingParents[$knownId]);
    }
    $guard = 0;
    while (!empty($missingParents) && $guard++ < 100) {
        $ancestorWhere = $where;
        $ancestorWhere['id:IN'] = array_keys($missingParents);
        $ancestorConfig = array_merge($default, $scriptProperties, array(
            'where' => json_encode($ancestorWhere),
            'sortby' => $class . '.id',
            'sortdir' => 'ASC',
            'limit' => 0,
            'offset' => 0,
        ));
        $pdoFetch->setConfig($ancestorConfig, false);
        $ancestorRows = $pdoFetch->run();
        if (!is_array($ancestorRows) || empty($ancestorRows)) {
            break;
        }
        $nextMissing = array();
        foreach ($ancestorRows as $ancestorRow) {
            $ancestorId = (int)$ancestorRow['id'];
            if (isset($knownIds[$ancestorId])) {
                continue;
            }
            $knownIds[$ancestorId] = true;
            $rows[] = $ancestorRow;
            if (!empty($ancestorRow['parent']) && !isset($knownIds[(int)$ancestorRow['parent']])) {
                $nextMissing[(int)$ancestorRow['parent']] = true;
            }
        }
        $missingParents = $nextMissing;
    }
    usort($rows, function ($a, $b) {
        return (int)$a['id'] - (int)$b['id'];
    });
    // Restore the main query config: the ancestor runs above replaced
    // it on the shared pdoFetch singleton, and other snippets on the
    // same page/request reuse that instance.
    $pdoFetch->setConfig(array_merge($default, $scriptProperties), false);
}

// Processing rows
$output = $commentsThread = null;
// pdoFetch totalVar breaks with GROUP BY + Vote/Star joins
$commentTotal = (int)$thread->get('comments');
if ($commentTotal <= 0) {
    $countWhere = array('thread' => $thread->get('id'), 'deleted' => 0);
    if (empty($showUnpublished)) {
        $countWhere['published'] = 1;
    }
    $commentTotal = $modx->getCount('tickets3\Model\TicketComment', $countWhere);
}
if (!empty($rows) && is_array($rows)) {
    $tmp = array();
    $i = 1;
    foreach ($rows as $row) {
        $row['ratings'] = $ratings;
        $row['idx'] = $i++;
        $tmp[$row['id']] = $row;
    }
    if ($threadTree) {
        $rows = $thread->buildTree($tmp, $depth);
    } else {
        $rows = array_values($tmp);
    }
    unset($tmp, $i);

    if (!empty($formBefore)) {
        $rows = array_reverse($rows);
    }

    $tpl = !$thread->get('closed') && ($Tickets3->authenticated || !empty($allowGuest))
        ? $tplCommentAuth
        : $tplCommentGuest;
    foreach ($rows as $row) {
        $output[] = $Tickets3->templateNode($row, $tpl);
    }

    $pdoFetch->addTime('Returning processed chunks');
    $output = implode($outputSeparator, $output);
}

$idSuffix = $Tickets3->formInstanceSuffix('comment', $modx->getOption('instance', $scriptProperties, ''));
$Tickets3->config['id_suffix'] = $idSuffix;
$commentsThread = $pdoFetch->getChunk($tplComments, array(
    'total' => $commentTotal,
    'comments' => $output,
    'subscribed' => $thread->isSubscribed() ? 'checked' : '',
    'id_suffix' => $idSuffix,
));

$pls = array(
    'thread' => $scriptProperties['thread'],
    'files' => '',
    'captcha' => '',
    'captcha_field' => '',
    'id_suffix' => $idSuffix,
);

if (!empty($allowFiles)) {
    if ($Tickets3->authenticated) {
        if (empty($source)) {
            $source = $Tickets3->config['source'] = $modx->getOption(
                'tickets3.source_default',
                null,
                $modx->getOption('default_media_source')
            );
        }

        /** @var modMediaSource|null $source */
        $source = $modx->getObject('MODX\Revolution\Sources\modMediaSource', array('id' => $source));
        if ($source) {
            $properties = $source->getPropertyList();
            $config = array(
                'size' => !empty($properties['maxUploadSize'])
                    ? $properties['maxUploadSize']
                    : 3145728,
                'height' => !empty($properties['maxUploadHeight'])
                    ? $properties['maxUploadHeight']
                    : 1080,
                'width' => !empty($properties['maxUploadWidth'])
                    ? $properties['maxUploadWidth']
                    : 1920,
                'extensions' => !empty($properties['allowedFileTypes'])
                    ? $properties['allowedFileTypes']
                    : 'jpg,jpeg,png,gif',
            );
            $modx->regClientStartupScript(
                '<script type="text/javascript">Tickets3Config.source=' . json_encode($config) . ';</script>',
                true
            );
        }
        $modx->regClientScript($Tickets3->config['jsUrl'] . 'web/lib/plupload/plupload.full.min.js');
        $modx->regClientScript($Tickets3->config['jsUrl'] . 'web/files.js');

        $lang = $modx->getOption('cultureKey');
        if ($lang != 'en' && file_exists($Tickets3->config['jsPath'] . 'web/lib/plupload/i18n/' . $lang . '.js')) {
            $modx->regClientScript($Tickets3->config['jsUrl'] . 'web/lib/plupload/i18n/' . $lang . '.js');
        }
    } else {
        $pls['allowFiles'] = 1;
    }
}

$key = \Tickets3\Tickets3::storeFormConfig($Tickets3->config);
$pls['formkey'] = $key;
if (!empty($allowFiles) && $Tickets3->authenticated) {
    $Tickets3->config['pending_form_key'] = $key;
    $pls['files'] = $Tickets3->getFileComment();
}

// Additional comment fields (reviews etc.): declarative JSON list.
$fieldsHtml = '';
$fieldsRaw = isset($scriptProperties['fields']) ? $scriptProperties['fields'] : '';
if (is_string($fieldsRaw) && $fieldsRaw !== '') {
    $fields = json_decode($fieldsRaw, true);
    if (is_array($fields)) {
        foreach ($fields as $field) {
            if (empty($field['name'])) {
                continue;
            }
            $rawName = (string)$field['name'];
            // Normalize field names to a safe identifier so they can be
            // used as array keys, HTML ids and JS selectors without
            // surprises (spaces, brackets, quotes are stripped).
            $rawName = preg_replace('/[^A-Za-z0-9_-]/', '', $rawName);
            if ($rawName === '') {
                continue;
            }
            $name = htmlspecialchars($rawName, ENT_QUOTES, 'UTF-8');
            $label = htmlspecialchars((string)($field['label'] ?? $rawName), ENT_QUOTES, 'UTF-8');
            $type = $field['type'] ?? 'text';
            $required = !empty($field['required']) ? ' required' : '';
            $fieldsHtml .= '<div class="comment-form__field form-group">'
                . '<label class="comment-form__label" for="comment-field-' . $name . $idSuffix . '">' . $label . '</label>';
            if ($type === 'textarea') {
                $fieldsHtml .= '<textarea name="properties[' . $name . ']" id="comment-field-' . $name . $idSuffix . '" class="form-control comment-form__input"' . $required . '></textarea>';
            } elseif ($type === 'number' || $type === 'rating') {
                $min = isset($field['min']) ? ' min="' . htmlspecialchars((string)$field['min'], ENT_QUOTES, 'UTF-8') . '"' : '';
                $max = isset($field['max']) ? ' max="' . htmlspecialchars((string)$field['max'], ENT_QUOTES, 'UTF-8') . '"' : '';
                $fieldsHtml .= '<input type="number" name="properties[' . $name . ']" id="comment-field-' . $name . $idSuffix . '" class="form-control comment-form__input"' . $min . $max . $required . '/>';
            } elseif ($type === 'checkbox') {
                $fieldsHtml .= '<input type="checkbox" name="properties[' . $name . ']" value="1" id="comment-field-' . $name . $idSuffix . '"' . $required . '/>';
            } else {
                $fieldsHtml .= '<input type="text" name="properties[' . $name . ']" id="comment-field-' . $name . $idSuffix . '" class="form-control comment-form__input"' . $required . '/>';
            }
            $fieldsHtml .= '<span class="comment-form__error error" data-error></span></div>';
        }
    }
}
$pls['fields'] = $fieldsHtml;

if (!$Tickets3->authenticated && empty($allowGuest)) {
    $form = $pdoFetch->getChunk($tplLoginToComment);
} elseif (!$Tickets3->authenticated) {
    $pls['name'] = $_SESSION['TicketComments']['name'];
    $pls['email'] = $_SESSION['TicketComments']['email'];
    if (!empty($enableCaptcha)) {
        $tmp = $Tickets3->getCaptcha();
        $pls['captcha'] = $modx->lexicon('ticket_comment_captcha', $tmp);
        // Ready BEM fragment for the guest form chunk (the legacy
        // <!--tickets3_captcha--> nested chunk is not expanded by
        // the Fenom pipeline).
        $pls['captcha_field'] = '<div class="comment-form__field form-group">'
            . '<label class="comment-form__label" for="comment-captcha' . $idSuffix . '" data-captcha-label>'
            . htmlspecialchars($pls['captcha'], ENT_QUOTES, 'UTF-8') . '</label>'
            . '<input type="text" name="captcha" value="" id="comment-captcha' . $idSuffix . '" class="form-control '
                . 'comment-form__input"/>'
            . '<span class="comment-form__error error" data-error></span></div>';
    }
    $form = $pdoFetch->getChunk($tplCommentFormGuest, $pls);
    $honeypot = (new \Tickets3\Service\Comments($Tickets3))->guestHoneypotHtml($key);
    if ($honeypot !== '' && strpos($form, '</form>') !== false) {
        $form = preg_replace('/<\/form>/', $honeypot . '</form>', $form, 1);
    }
} else {
    $form = $pdoFetch->getChunk($tplCommentForm, $pls);
}

$commentForm = $thread->get('closed')
    ? $modx->lexicon('ticket_thread_err_closed')
    : $form;
$threadAttr = htmlspecialchars($pls['thread'] . $idSuffix, ENT_QUOTES, 'UTF-8');
$output = !empty($formBefore)
    ? '<div class="thread" data-thread id="' . $threadAttr . '">' . $commentForm . $commentsThread . '</div>'
    : '<div class="thread" data-thread id="' . $threadAttr . '">' . $commentsThread . $commentForm . '</div>';

if ($modx->user->hasSessionContext('mgr') && !empty($showLog)) {
    $output .= '<pre class="CommentsLog">' . print_r($pdoFetch->getTime(), true) . '</pre>';
}

$modx->regClientStartupScript(
    '<script type="text/javascript">if (typeof Tickets3Config == "undefined") { Tickets3Config = {}; } '
        . 'Tickets3Config.formBefore = ' . (int)!empty($formBefore)
        . ';Tickets3Config.thread_depth = ' . (int)$depth . ';Tickets3Config.thread_tree = ' . (int)$threadTree
        . ';Tickets3Config.mentions = ' . (int)$modx->getOption('tickets3.mentions', null, false)
            . ';</script>',
    true
);

// Empty snippet value falls through to the system setting. An explicit 0
// turns polling off for this call even when the setting is positive.
$pollRaw = '';
if (array_key_exists('pollInterval', $scriptProperties)) {
    $pollRaw = $scriptProperties['pollInterval'];
}
$pollInterval = ($pollRaw === '' || $pollRaw === null)
    ? (int)$modx->getOption('tickets3.comment_poll_interval', null, 0)
    : (int)$pollRaw;
if ($pollInterval < 0) {
    $pollInterval = 0;
}
if ($Tickets3->authenticated && $pollInterval > 0) {
    $pollSelector = json_encode(
        '#' . $pls['thread'] . $idSuffix,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
    $modx->regClientStartupScript(
        '<script type="text/javascript">Tickets3Config.commentPoll = Tickets3Config.commentPoll || {};'
            . 'Tickets3Config.commentPoll[' . $pollSelector . '] = ' . $pollInterval . ';</script>',
        true
    );
}

// Return output
if (!empty($toPlaceholder)) {
    $modx->setPlaceholder($toPlaceholder, $output);
    if (!empty($separatePlaceholder)) {
        $modx->setPlaceholder($toPlaceholder . '_form', $commentForm);
        $modx->setPlaceholder($toPlaceholder . '_thread', $commentsThread);
    }
} else {
    return $output;
}
