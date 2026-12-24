<?php

/** @var xPDOTransport $transport */
/** @var array $options */
/** @var modX $modx */
if ($transport->xpdo) {
    $modx =& $transport->xpdo;
    $modelPath = MODX_CORE_PATH . 'components/tickets/model/';

    switch ($options[xPDOTransport::PACKAGE_ACTION]) {
        case xPDOTransport::ACTION_INSTALL:
        case xPDOTransport::ACTION_UPGRADE:
            $modx->addPackage('tickets\\Model', $modelPath, null);

            // Update comments count
            $threads = $modx->getIterator('tickets\Model\TicketThread', array('comments' => 0));
            /** @var TicketThread $thread */
            foreach ($threads as $thread) {
                $thread->updateCommentsCount();
            }

            // Update owners of votes entries
            $classMap = array(
                'Ticket' => 'tickets\Model\Ticket',
                'TicketComment' => 'tickets\Model\TicketComment',
                'tickets\Model\Ticket' => 'tickets\Model\Ticket',
                'tickets\Model\TicketComment' => 'tickets\Model\TicketComment',
            );
            $tmp = array();
            $q = $modx->newQuery('tickets\Model\TicketVote', array('owner' => 0));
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
                $table = $modx->getTableName('tickets\Model\TicketVote');
                $updateSql = "UPDATE {$table} SET `owner` = ? WHERE `id` = ? AND `class` = ? AND `owner` = 0";
                $stmt = $modx->prepare($updateSql);
                foreach ($tmp as $class => $ids) {
                    $ids = array_values(array_unique(array_map('intval', $ids)));
                    if (empty($ids) || !isset($classMap[$class])) {
                        continue;
                    }
                    $resourceClass = $classMap[$class];
                    $q = $modx->newQuery($resourceClass, array('id:IN' => $ids));
                    $q->select('id,createdby');
                    if ($q->prepare() && $q->stmt->execute()) {
                        while ($row = $q->stmt->fetch(PDO::FETCH_ASSOC)) {
                            if ($stmt) {
                                $stmt->execute(array((int)$row['createdby'], (int)$row['id'], $class));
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
