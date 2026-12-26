<?php

/** @var xPDOTransport $transport */
/** @var array $options */
/** @var modX $modx */
if ($transport->xpdo) {
    $modx =& $transport->xpdo;
    switch ($options[xPDOTransport::PACKAGE_ACTION]) {
        case xPDOTransport::ACTION_INSTALL:
            break;

        case xPDOTransport::ACTION_UPGRADE:
            if (!empty($options['chunks']) && !empty($options['update_chunks'])) {
                foreach ($options['update_chunks'] as $v) {
                    if (
                        !empty($options['chunks'][$v]) && $chunk = $modx->getObject(
                            'MODX\Revolution\modChunk',
                            array('name' => $v)
                        )
                    ) {
                        $chunk->set('snippet', $options['chunks'][$v]);
                        $chunk->save();
                        $modx->log(modX::LOG_LEVEL_INFO, 'Updated chunk "<b>' . $v . '</b>"');
                    }
                }
            }

            // Data upgrade from 1.x (MODX 2 class names) to 2.0
            // (MODX 3 FQCNs): migrate stored class_key/class values
            // so legacy tickets3/sections and vote/star/file rows
            // stay visible to tickets3\\Model\\* queries. Table
            // names are unchanged between the lines.
            $prefix = $modx->getOption('table_prefix', null, 'modx_');
            $contentTable = $modx->getTableName('MODX\\Revolution\\modResource');
            $classKeyMap = array(
                'Ticket' => 'tickets3\\Model\\Ticket',
                'Tickets3Section' => 'tickets3\\Model\\Tickets3Section',
            );
            foreach ($classKeyMap as $legacy => $fqcn) {
                $modx->query(
                    "UPDATE {$contentTable} SET class_key = " . $modx->quote($fqcn)
                    . " WHERE class_key = " . $modx->quote($legacy)
                );
                $modx->log(modX::LOG_LEVEL_INFO, 'Migrated class_key ' . $legacy . ' to ' . $fqcn);
            }
            $classMap = array(
                'Ticket' => 'tickets3\\Model\\Ticket',
                'TicketComment' => 'tickets3\\Model\\TicketComment',
            );
            foreach (array('tickets3_votes', 'tickets3_stars', 'tickets3_files') as $tableSuffix) {
                foreach ($classMap as $legacy => $fqcn) {
                    $modx->query(
                        "UPDATE {$prefix}{$tableSuffix} SET class = " . $modx->quote($fqcn)
                        . " WHERE class = " . $modx->quote($legacy)
                    );
                }
                $modx->log(modX::LOG_LEVEL_INFO, 'Migrated class values in ' . $tableSuffix);
            }

            // Legacy Tickets3 1.x stored the section URI template
            // with a literal %id. New tickets3 replace it in
            // Ticket::save() after insert. Existing rows keep the
            // stored URI, so substitute the resource id here.
            // Do not call setUri(): that rebuilds date tokens and
            // the section path from the current template.
            $ticketClasses = array(
                $modx->quote('Ticket'),
                $modx->quote('tickets3\\Model\\Ticket'),
            );
            $uriStmt = $modx->query(
                "SELECT id, uri FROM {$contentTable}"
                . ' WHERE class_key IN (' . implode(', ', $ticketClasses) . ')'
                . ' AND LOCATE(' . $modx->quote('%id') . ', uri) > 0'
            );
            if ($uriStmt === false) {
                $modx->log(modX::LOG_LEVEL_ERROR, 'Could not read ticket URIs for %id replacement');
                return false;
            }
            $rewritten = 0;
            while ($row = $uriStmt->fetch(\PDO::FETCH_ASSOC)) {
                $ticketId = (int)$row['id'];
                $uri = str_replace('%id', (string)$ticketId, (string)$row['uri']);
                $updated = $modx->query(
                    "UPDATE {$contentTable} SET uri = " . $modx->quote($uri)
                    . " WHERE id = {$ticketId}"
                );
                if ($updated === false) {
                    $modx->log(
                        modX::LOG_LEVEL_ERROR,
                        'Could not replace %id in URI of ticket ' . $ticketId
                    );
                    return false;
                }
                $rewritten++;
            }
            $modx->log(modX::LOG_LEVEL_INFO, 'Replaced %id in ' . $rewritten . ' ticket URIs');
            break;

        case xPDOTransport::ACTION_UNINSTALL:
            break;
    }
}
return true;
