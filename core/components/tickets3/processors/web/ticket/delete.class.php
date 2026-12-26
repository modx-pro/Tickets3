<?php

namespace Tickets3\Processors\Web\Ticket;

class Delete extends \MODX\Revolution\Processors\Resource\Delete
{
    use TicketGate;

    public $classKey = 'tickets3\Model\Ticket';
    /**
     * Informational only: ticket_delete is a regular member
     * permission ("delete own tickets3"), not a moderator gate.
     * The legacy owner rule is enforced by TicketGate.
     */
    public $permission = 'ticket_delete';

    /**
     * Only Tickets3 may pass. Without the class check an author could
     * delete any resource they own (article, page, section) through
     * this action, bypassing the core ACL.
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
        if (!$this->isOwnerOrManager('createdby')) {
            return $this->modx->lexicon('permission_denied');
        }
        $this->deletedTime = time();

        return true;
    }
}
