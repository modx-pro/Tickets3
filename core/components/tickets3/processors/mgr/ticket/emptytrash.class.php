<?php

namespace Tickets3\Processors\Mgr\Ticket;

class EmptyTrash extends \MODX\Revolution\Processors\Processor
{
    public $languageTopics = array('tickets3:default');
    public $permission = 'ticket_delete';

    /**
     * @return bool
     */
    public function checkPermissions()
    {
        return $this->modx->hasPermission($this->permission);
    }

    /**
     * @return array|string
     */
    public function process()
    {
        if (!$this->modx->user || !$this->modx->user->hasSessionContext('mgr')) {
            return $this->failure($this->modx->lexicon('access_denied'));
        }

        $tickets3 = $this->modx->getCollection('tickets3\Model\Ticket', array(
            'class_key' => 'tickets3\Model\Ticket',
            'deleted' => 1,
        ));
        foreach ($tickets3 as $ticket) {
            if (!$ticket->remove()) {
                return $this->failure($this->modx->lexicon('ticket_err_ticket'));
            }
        }

        return $this->success();
    }
}
