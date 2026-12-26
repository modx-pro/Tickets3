<?php

/** @var \MODX\Revolution\modX $modx */
switch ($modx->event->name) {
    case 'OnBeforeDocFormSave':
        // JevixFilter runs on the same event and encodes [ and ] in text.
        // Section content usually stores a getTickets3 call, so hide those
        // brackets until OnDocFormSave puts them back. This plugin event
        // must run before JevixFilter.
        /** @var \MODX\Revolution\modResource|null $resource */
        if (
            isset($resource)
            && $resource->get('class_key') === 'tickets3\Model\Tickets3Section'
        ) {
            $content = (string)$resource->get('content');
            if ($content !== '') {
                $resource->set('content', str_replace(
                    array('[', ']', '{', '}'),
                    array('*(*(*(*(*(*', '*)*)*)*)*)*', '~(~(~(~(~(~', '~)~)~)~)~)~'),
                    $content
                ));
            }
        }
        break;

    case 'OnSiteRefresh':
        if ($modx->cacheManager->refresh(array('default/tickets3' => array()))) {
            $modx->log(\MODX\Revolution\modX::LOG_LEVEL_INFO, $modx->lexicon('refresh_default') . ': Tickets3');
        }
        break;

    case 'OnDocFormSave':
        /** @var \tickets3\Model\Ticket $resource */
        if ($resource->class_key == "tickets3\Model\Ticket") {
            if ($Tickets3 = $modx->getService('tickets3')) {
                $Tickets3->bumpLatestCacheVersion();
            } else {
                $modx->cacheManager->delete('tickets3/latest.tickets3');
            }
        } elseif ($resource->class_key === 'tickets3\Model\Tickets3Section') {
            $content = (string)$resource->get('content');
            $restored = str_replace(
                array('*(*(*(*(*(*', '*)*)*)*)*)*', '~(~(~(~(~(~', '~)~)~)~)~)~'),
                array('[', ']', '{', '}'),
                $content
            );
            if ($restored !== $content) {
                $resource->set('content', $restored);
                // modResource::save() does not fire OnDocFormSave, so this
                // write does not start another filter pass.
                $resource->save();
                $modx->cacheManager->refresh(array(
                    'resource' => array('contexts' => array($resource->get('context_key'))),
                ));
            }
        }
        break;

    case 'OnWebPagePrerender':
        $output = &$modx->resource->_output;
        $output = str_replace(
            array('*(*(*(*(*(*', '*)*)*)*)*)*', '~(~(~(~(~(~', '~)~)~)~)~)~'),
            array('[', ']', '{', '}'),
            $output
        );
        break;

    case 'OnPageNotFound':
        // It is working only with friendly urls enabled
        $q = trim(@$_REQUEST[$modx->context->getOption('request_param_alias', 'q')]);
        $matches = explode('/', rtrim($q, '/'));
        if (count($matches) < 2) {
            return;
        }

        $ticket_uri = array_pop($matches);
        $section_uri = implode('/', $matches) . '/';

        if ($section_id = $modx->findResource($section_uri)) {
            /** @var \tickets3\Model\Tickets3Section|null $section */
            $section = $modx->getObject('tickets3\Model\Tickets3Section', array('id' => $section_id));
            if ($section) {
                if (is_numeric($ticket_uri)) {
                    $ticket_id = $ticket_uri;
                } elseif (preg_match('#^\d+#', $ticket_uri, $tmp)) {
                    $ticket_id = $tmp[0];
                } else {
                    $properties = $section->getProperties('tickets3');
                    if (!empty($properties['uri']) && strpos($properties['uri'], '%id') !== false) {
                        $pcre = str_replace('%id', '([0-9]+)', $properties['uri']);
                        $pcre = preg_replace('#(\%[a-z]+)#', '(?:.*?)', $pcre);
                        if (@preg_match('#' . trim($pcre, '/') . '#', $ticket_uri, $matches)) {
                            $ticket_id = $matches[1];
                        }
                    }
                }
                if (!empty($ticket_id)) {
                    if ($ticket = $modx->getObject('tickets3\Model\Ticket', array('id' => $ticket_id, 'deleted' => 0))) {
                        if ($ticket->published) {
                            $modx->sendRedirect(
                                $modx->makeUrl($ticket_id),
                                array('responseCode' => 'HTTP/1.1 301 Moved Permanently')
                            );
                        } elseif ($unp_id = $modx->getOption('tickets3.unpublished_ticket_page')) {
                            $modx->sendForward($unp_id, 'HTTP/1.1 403 Forbidden');
                        }
                    }
                }
            }
        }
        break;

    case 'OnLoadWebDocument':
        $authenticated = $modx->user->isAuthenticated($modx->context->get('key'));
        $key = 'Tickets3_User';

        if (!$authenticated && !$modx->getOption('tickets3.count_guests')) {
            return;
        }

        $guest_key = null;
        if (!empty($_COOKIE[$key]) && preg_match('/^[a-f0-9]{32}$/', $_COOKIE[$key])) {
            $guest_key = $_COOKIE[$key];
        } elseif (!empty($_SESSION[$key]) && preg_match('/^[a-f0-9]{32}$/', $_SESSION[$key])) {
            $guest_key = $_SESSION[$key];
        }
        if ($guest_key === null) {
            // Cryptographically random guest key; a tampered cookie
            // or session value is regenerated instead of trusted.
            $guest_key = bin2hex(random_bytes(16));
        }
        $_SESSION[$key] = $guest_key;
        if (empty($_COOKIE[$key]) || $_COOKIE[$key] !== $guest_key) {
            setcookie($key, $guest_key, time() + (86400 * 365), '/');
        }

        if ($authenticated) {
            /** @var \tickets3\Model\TicketAuthor $profile */
            // No AuthorProfile relation on modUser in the MODX 3
            // metadata; TicketAuthor.id is the user id by design.
            if (!$profile = $modx->getObject('tickets3\Model\TicketAuthor', $modx->user->get('id'))) {
                $profile = $modx->newObject('tickets3\Model\TicketAuthor');
                $profile->set('id', $modx->user->get('id'));
            }
            $profile->set('visitedon', time());
            $profile->save();
        }
        break;

    case 'OnWebPageComplete':
        /** @var Tickets3 $Tickets3 */
        $Tickets3 = $modx->getService('tickets3');
        $Tickets3->logView($modx->resource->get('id'));
        break;

    case 'OnUserSave':
        $params = is_array($modx->event->params) ? $modx->event->params : array();
        $mode = isset($params['mode']) ? (string)$params['mode'] : '';
        $user = isset($params['user']) ? $params['user'] : null;
        if (
            $mode === 'new' && $user instanceof \MODX\Revolution\modUser
            && !$modx->getObject('tickets3\Model\TicketAuthor', $user->get('id'))
        ) {
            $profile = $modx->newObject('tickets3\Model\TicketAuthor');
            $profile->set('id', $user->get('id'));
            $profile->save();
        }
        break;

    case 'OnEmptyTrash':
        // Threads on plain resources are not removed with the resource. Ticket::remove()
        // already deletes resource-{id} threads; this catches every thread on the ids.
        if (empty($ids)) {
            break;
        }
        if (!is_array($ids)) {
            $ids = explode(',', $ids);
        }
        $ids = array_filter(array_map('intval', $ids));
        if (empty($ids)) {
            break;
        }
        foreach ($modx->getIterator('tickets3\Model\TicketThread', array('resource:IN' => $ids)) as $thread) {
            $thread->remove();
        }
        $ticketClass = 'tickets3\Model\Ticket';
        foreach ($ids as $id) {
            foreach (
                $modx->getIterator('tickets3\Model\TicketFile', array('class' => $ticketClass,
                'parent' => $id)) as $file
            ) {
                $file->remove();
            }
            $modx->removeCollection('tickets3\Model\TicketVote', array('id' => $id, 'class' => $ticketClass));
            $modx->removeCollection('tickets3\Model\TicketStar', array('id' => $id, 'class' => $ticketClass));
            $modx->removeCollection('tickets3\Model\TicketView', array('parent' => $id));

            $q = $modx->newQuery('tickets3\Model\TicketAuthorAction', array('ticket' => $id));
            $q->select($modx->getSelectColumns('tickets3\Model\TicketAuthorAction', 'TicketAuthorAction', '', array('id',
                'action', 'owner', 'createdby')));
            $actions = array();
            if ($q->prepare() && $q->stmt->execute()) {
                $actions = $q->stmt->fetchAll(PDO::FETCH_ASSOC) ?: array();
            }
            foreach ($actions as $row) {
                $profile = $modx->getObject('tickets3\Model\TicketAuthor', (int)$row['owner']);
                if ($profile) {
                    $profile->removeAction($row['action'], (int)$row['id'], (int)$row['createdby']);
                }
            }
            $modx->removeCollection('tickets3\Model\TicketAuthorAction', array('ticket' => $id));
            $modx->removeCollection('tickets3\Model\TicketTotal', array('id' => $id, 'class' => $ticketClass));
        }
        break;

    case 'OnResourceDuplicate':
        /** @var \MODX\Revolution\modResource|null $newResource */
        if (!$newResource instanceof \MODX\Revolution\modResource) {
            break;
        }
        if ($newResource->get('class_key') !== 'tickets3\Model\Ticket') {
            break;
        }
        /** @var \tickets3\Model\Ticket|null $ticket */
        $ticket = ($newResource instanceof \tickets3\Model\Ticket)
            ? $newResource
            : $modx->getObject('tickets3\Model\Ticket', $newResource->get('id'));
        if ($ticket instanceof \tickets3\Model\Ticket) {
            $ticket->regenerateAliasUri();
        }
        break;
}
