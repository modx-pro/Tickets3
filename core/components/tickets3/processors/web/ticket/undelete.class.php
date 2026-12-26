<?php

namespace Tickets3\Processors\Web\Ticket;

class Undelete extends \MODX\Revolution\Processors\Resource\Undelete
{
    use TicketGate;

    public $classKey = 'tickets3\Model\Ticket';
    /**
     * Informational only: ticket_delete is a regular member
     * permission ("delete own tickets3"), not a moderator gate.
     * The legacy deleter rule is enforced by TicketGate.
     */
    public $permission = 'ticket_delete';

    /**
     * Only Tickets3 may pass (see Delete).
     *
     * @return bool
     */
    public function checkPermissions()
    {
        return $this->resolveTicketResource() === true;
    }

    /**
     * @return bool|string
     */
    public function initialize()
    {
        $resource = $this->resolveTicketResource();
        if ($resource !== true) {
            return $resource;
        }
        if (!$this->isOwnerOrManager('deletedby')) {
            return $this->modx->lexicon('permission_denied');
        }

        return true;
    }
}
