<?php

$actionFields = array(
    array(
        'name' => 'tickets3-box-publishing-information',
        'tab' => 'modx-resource-main-right',
        'fields' => array(
            'publishedon',
            'pub_date',
            'unpub_date',
            'template',
            'modx-resource-createdby',
            'tickets3-combo-section',
            'alias',
        ),
    ),
    array(
        'name' => 'tickets3-box-options',
        'tab' => 'modx-resource-main-right',
        'fields' => array(
            'searchable',
            'properties[disable_jevix]',
            'cacheable',
            'properties[process_tags]',
            'published',
            'private',
            'privateweb',
            'richtext',
            'hidemenu',
            'isfolder',
            'show_in_tree',
        ),
    ),
    array(
        'name' => 'modx-tickets3-comments',
        'tab' => '',
        'fields' => array(),
    ),
    array(
        'name' => 'modx-tickets3-subscribes',
        'tab' => '',
        'fields' => array(),
    ),
);

$resourceActions = array('resource/create', 'resource/update');

/** @var xPDOTransport $transport */
/** @var array $options */
/** @var modX $modx */
if ($transport->xpdo) {
    $modx =& $transport->xpdo;
    switch ($options[xPDOTransport::PACKAGE_ACTION]) {
        case xPDOTransport::ACTION_INSTALL:
        case xPDOTransport::ACTION_UPGRADE:
            /** @var modActionField $action */
            if (
                $modx->getCount('MODX\Revolution\modActionField', array('name' => 'publishedon',
                'other' => 'tickets3')) > 1
            ) {
                $modx->removeCollection('MODX\Revolution\modActionField', array('other' => 'tickets3'));
            }

            foreach ($resourceActions as $actionId) {
                $c = $modx->newQuery('MODX\Revolution\modActionField', array('type' => 'tab', 'action' => $actionId));
                $c->select('max(`rank`)');
                $tabIdx = 0;
                if ($c->prepare() && $c->stmt->execute()) {
                    $tabIdx = $c->stmt->fetchColumn();
                    $tabIdx += 1;
                }

                foreach ($actionFields as $tab) {
                    /** @var modActionField $tabObj */
                    if (
                        !$tabObj = $modx->getObject(
                            'MODX\Revolution\modActionField',
                            array('action' => $actionId, 'name' => $tab['name'], 'other' => 'tickets3')
                        )
                    ) {
                        $tabObj = $modx->newObject('MODX\Revolution\modActionField');
                    }
                    $tabObj->fromArray(array_merge($tab, array(
                        'action' => $actionId,
                        'form' => 'modx-panel-resource',
                        'type' => 'tab',
                        'other' => 'tickets3',
                        'rank' => $tabIdx,
                    )), '', true, true);
                    $success = $tabObj->save();
                    /*if ($success) {
                        $modx->log(\MODX\Revolution\modX::LOG_LEVEL_INFO,'[Tickets3] Tab ' . $tab['name'] . ' added!');
                    } else {
                        $modx->log(
                            \MODX\Revolution\modX::LOG_LEVEL_ERROR,
                            '[Tickets3] Could not add Tab ' . $tab['name'] . '!'
                        );
                    }*/

                    $tabIdx++;
                    $idx = 0;
                    foreach ($tab['fields'] as $field) {
                        if (
                            !$fieldObj = $modx->getObject(
                                'MODX\Revolution\modActionField',
                                array('action' => $actionId, 'name' => $field, 'tab' => $tab['name'],
                                    'other' => 'tickets3')
                            )
                        ) {
                            $fieldObj = $modx->newObject('MODX\Revolution\modActionField');
                        }
                        $fieldObj->fromArray(array(
                            'action' => $actionId,
                            'name' => $field,
                            'tab' => $tab['name'],
                            'form' => 'modx-panel-resource',
                            'type' => 'field',
                            'other' => 'tickets3',
                            'rank' => $idx,
                        ), '', true, true);
                        $success = $fieldObj->save();
                        /*if ($success) {
                            $modx->log(
                                \MODX\Revolution\modX::LOG_LEVEL_INFO,
                                '[Tickets3] Action field ' . $field . ' added!'
                            );
                        } else {
                            $modx->log(
                                \MODX\Revolution\modX::LOG_LEVEL_ERROR,
                                '[Tickets3] Could not add Action Field ' . $field . '!'
                            );
                        }*/
                        $idx++;
                    }
                }
            }
            break;
        case xPDOTransport::ACTION_UNINSTALL:
            $modx->removeCollection('MODX\Revolution\modActionField', array('other' => 'tickets3'));
            break;
    }
}

return true;
