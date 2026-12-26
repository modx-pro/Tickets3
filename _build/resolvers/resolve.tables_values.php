<?php

/** @var xPDOTransport $transport */
/** @var array $options */
/** @var modX $modx */
if ($transport->xpdo) {
    $modx =& $transport->xpdo;
    $modelPath = MODX_CORE_PATH . 'components/tickets3/model/';

    switch ($options[xPDOTransport::PACKAGE_ACTION]) {
        case xPDOTransport::ACTION_INSTALL:
        case xPDOTransport::ACTION_UPGRADE:
            $modx->addPackage('tickets3\\Model', $modelPath, null);

            // Update comments count
            $threads = $modx->getIterator('tickets3\Model\TicketThread', array('comments' => 0));
            /** @var TicketThread $thread */
            foreach ($threads as $thread) {
                $thread->updateCommentsCount();
            }

            // Update owners of votes entries. The upgrade resolver runs
            // after this one, so legacy short class names must be resolved
            // here (Ticket->tickets3\Model\Ticket) to find source rows on 1.x.
            $classMap = array(
                'Ticket' => 'tickets3\Model\Ticket',
                'TicketComment' => 'tickets3\Model\TicketComment',
                'tickets3\Model\Ticket' => 'tickets3\Model\Ticket',
                'tickets3\Model\TicketComment' => 'tickets3\Model\TicketComment',
            );
            $tmp = array();
            $q = $modx->newQuery('tickets3\Model\TicketVote', array('owner' => 0));
            $q->select('class,id');
            if ($q->prepare() && $q->stmt->execute()) {
                while ($row = $q->stmt->fetch(PDO::FETCH_ASSOC)) {
                    $class = (string)$row['class'];
                    $id = (int)$row['id'];
                    if (!isset($tmp[$class])) {
                        $tmp[$class] = array();
                    }
                    $tmp[$class][] = $id;
                }
            }

            if (!empty($tmp)) {
                $table = $modx->getTableName('tickets3\Model\TicketVote');
                $updateSql = "UPDATE {$table} SET `owner` = ? WHERE `id` = ? AND `class` = ? AND `owner` = 0";
                $stmt = $modx->prepare($updateSql);
                if (!$stmt) {
                    $modx->log(modX::LOG_LEVEL_ERROR, '[Tickets3] Could not prepare vote-owner backfill statement.');
                } else {
                    foreach ($tmp as $class => $ids) {
                        $ids = array_values(array_unique(array_map('intval', $ids)));
                        if (empty($ids) || !isset($classMap[$class])) {
                            continue;
                        }
                        $resourceClass = $classMap[$class];
                        // Legacy rows may have class_key='Ticket' in modResource,
                        // so look them up without the class_key filter (Ticket
                        // model's default class_key is the FQCN).
                        $q = $modx->newQuery($resourceClass, array('id:IN' => $ids));
                        $q->select('id,createdby');
                        if (!($q->prepare() && $q->stmt->execute())) {
                            $modx->log(modX::LOG_LEVEL_ERROR, '[Tickets3] Could not load source owners for class '
                                . $class);
                            continue;
                        }
                        while ($row = $q->stmt->fetch(PDO::FETCH_ASSOC)) {
                            $createdBy = (int)$row['createdby'];
                            if ($createdBy === 0) {
                                continue;
                            }
                            if (!$stmt->execute(array($createdBy, (int)$row['id'], $class))) {
                                $modx->log(modX::LOG_LEVEL_ERROR, '[Tickets3] Could not update vote owner for id '
                                    . (int)$row['id']);
                            }
                        }
                    }
                }
            }
            break;

        case xPDOTransport::ACTION_UNINSTALL:
            break;
    }
}
return true;
