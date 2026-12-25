<?php

namespace Tickets\Processors\Mgr\Ticket;

class EmptyTrash extends \MODX\Revolution\Processors\Processor
{
    public $languageTopics = array('tickets:default');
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

        $tickets = $this->modx->getCollection('tickets\Model\Ticket', array(
            'class_key' => 'tickets\Model\Ticket',
            'deleted' => 1,
        ));
        foreach ($tickets as $ticket) {
            if (!$ticket->remove()) {
                return $this->failure($this->modx->lexicon('ticket_err_ticket'));
            }
        }

        return $this->success();
    }
}
