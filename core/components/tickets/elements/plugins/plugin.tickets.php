<?php

/** @var \MODX\Revolution\modX $modx */
switch ($modx->event->name) {
    case 'OnBeforeDocFormSave':
        // JevixFilter runs on the same event and encodes [ and ] in text.
        // Section content usually stores a getTickets call, so hide those
        // brackets until OnDocFormSave puts them back. This plugin event
        // must run before JevixFilter.
        /** @var \MODX\Revolution\modResource|null $resource */
        if (
            isset($resource)
            && $resource->get('class_key') === 'tickets\Model\TicketsSection'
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
        if ($modx->cacheManager->refresh(array('default/tickets' => array()))) {
            $modx->log(\MODX\Revolution\modX::LOG_LEVEL_INFO, $modx->lexicon('refresh_default') . ': Tickets');
        }
        break;

    case 'OnDocFormSave':
        /** @var \tickets\Model\Ticket $resource */
        if ($resource->class_key == "tickets\Model\Ticket") {
            if ($Tickets = $modx->getService('tickets')) {
                $Tickets->bumpLatestCacheVersion();
            } else {
                $modx->cacheManager->delete('tickets/latest.tickets');
            }
        } elseif ($resource->class_key === 'tickets\Model\TicketsSection') {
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
            /** @var \tickets\Model\TicketsSection|null $section */
            $section = $modx->getObject('tickets\Model\TicketsSection', array('id' => $section_id));
            if ($section) {
                if (is_numeric($ticket_uri)) {
                    $ticket_id = $ticket_uri;
                } elseif (preg_match('#^\d+#', $ticket_uri, $tmp)) {
                    $ticket_id = $tmp[0];
                } else {
                    $properties = $section->getProperties('tickets');
                    if (!empty($properties['uri']) && strpos($properties['uri'], '%id') !== false) {
                        $pcre = str_replace('%id', '([0-9]+)', $properties['uri']);
                        $pcre = preg_replace('#(\%[a-z]+)#', '(?:.*?)', $pcre);
                        if (@preg_match('#' . trim($pcre, '/') . '#', $ticket_uri, $matches)) {
                            $ticket_id = $matches[1];
                        }
                    }
                }
                if (!empty($ticket_id)) {
                    if ($ticket = $modx->getObject('tickets\Model\Ticket', array('id' => $ticket_id, 'deleted' => 0))) {
                        if ($ticket->published) {
                            $modx->sendRedirect(
                                $modx->makeUrl($ticket_id),
                                array('responseCode' => 'HTTP/1.1 301 Moved Permanently')
                            );
                        } elseif ($unp_id = $modx->getOption('tickets.unpublished_ticket_page')) {
                            $modx->sendForward($unp_id, 'HTTP/1.1 403 Forbidden');
                        }
                    }
                }
            }
        }
        break;

    case 'OnLoadWebDocument':
        $authenticated = $modx->user->isAuthenticated($modx->context->get('key'));
        $key = 'Tickets_User';

        if (!$authenticated && !$modx->getOption('tickets.count_guests')) {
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
            /** @var \tickets\Model\TicketAuthor $profile */
            // No AuthorProfile relation on modUser in the MODX 3
            // metadata; TicketAuthor.id is the user id by design.
            if (!$profile = $modx->getObject('tickets\Model\TicketAuthor', $modx->user->get('id'))) {
                $profile = $modx->newObject('tickets\Model\TicketAuthor');
                $profile->set('id', $modx->user->get('id'));
            }
            $profile->set('visitedon', time());
            $profile->save();
        }
        break;

    case 'OnWebPageComplete':
        /** @var Tickets $Tickets */
        $Tickets = $modx->getService('tickets');
        $Tickets->logView($modx->resource->get('id'));
        break;

    case 'OnUserSave':
        $params = is_array($modx->event->params) ? $modx->event->params : array();
        $mode = isset($params['mode']) ? (string)$params['mode'] : '';
        $user = isset($params['user']) ? $params['user'] : null;
        if (
            $mode === 'new' && $user instanceof \MODX\Revolution\modUser
            && !$modx->getObject('tickets\Model\TicketAuthor', $user->get('id'))
        ) {
            $profile = $modx->newObject('tickets\Model\TicketAuthor');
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
        foreach ($modx->getIterator('tickets\Model\TicketThread', array('resource:IN' => $ids)) as $thread) {
            $thread->remove();
        }
        $ticketClass = 'tickets\Model\Ticket';
        foreach ($ids as $id) {
            foreach (
                $modx->getIterator('tickets\Model\TicketFile', array('class' => $ticketClass,
                'parent' => $id)) as $file
            ) {
                $file->remove();
            }
            $modx->removeCollection('tickets\Model\TicketVote', array('id' => $id, 'class' => $ticketClass));
            $modx->removeCollection('tickets\Model\TicketStar', array('id' => $id, 'class' => $ticketClass));
            $modx->removeCollection('tickets\Model\TicketView', array('parent' => $id));

            $q = $modx->newQuery('tickets\Model\TicketAuthorAction', array('ticket' => $id));
            $q->select($modx->getSelectColumns('tickets\Model\TicketAuthorAction', 'TicketAuthorAction', '', array('id',
                'action', 'owner', 'createdby')));
            $actions = array();
            if ($q->prepare() && $q->stmt->execute()) {
                $actions = $q->stmt->fetchAll(PDO::FETCH_ASSOC) ?: array();
            }
            foreach ($actions as $row) {
                $profile = $modx->getObject('tickets\Model\TicketAuthor', (int)$row['owner']);
                if ($profile) {
                    $profile->removeAction($row['action'], (int)$row['id'], (int)$row['createdby']);
                }
            }
            $modx->removeCollection('tickets\Model\TicketAuthorAction', array('ticket' => $id));
            $modx->removeCollection('tickets\Model\TicketTotal', array('id' => $id, 'class' => $ticketClass));
        }
        break;

    case 'OnResourceDuplicate':
        /** @var \MODX\Revolution\modResource|null $newResource */
        if (!$newResource instanceof \MODX\Revolution\modResource) {
            break;
        }
        if ($newResource->get('class_key') !== 'tickets\Model\Ticket') {
            break;
        }
        /** @var \tickets\Model\Ticket|null $ticket */
        $ticket = ($newResource instanceof \tickets\Model\Ticket)
            ? $newResource
            : $modx->getObject('tickets\Model\Ticket', $newResource->get('id'));
        if ($ticket instanceof \tickets\Model\Ticket) {
            $ticket->regenerateAliasUri();
        }
        break;
}
