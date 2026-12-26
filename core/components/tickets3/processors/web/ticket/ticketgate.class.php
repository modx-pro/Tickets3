<?php

namespace Tickets3\Processors\Web\Ticket;

/**
 * Shared gate for the front-end Ticket Delete/Undelete processors.
 *
 * The MODX 3 core processors require the generic
 * delete_document/undelete_document permissions plus a resource ACL
 * policy, which regular ticket authors do not hold
 * (SPIKE-MODX3.md, increment 5). The legacy front-end rule is kept
 * instead: only Tickets3 are accepted, the author deletes and the user
 * who deleted restores. A manager session (or sudo) may moderate any
 * ticket.
 *
 * `ticket_delete` is a regular member permission ("delete own
 * tickets3", see lexicon/permissions.inc.php), so it is NOT used as a
 * moderator gate here.
 */
trait TicketGate
{
    /**
     * Resolves the request resource and requires it to be a Ticket.
     *
     * @return bool|string true, or a lexicon message
     */
    protected function resolveTicketResource()
    {
        $id = $this->getProperty('id', false);
        if (empty($id)) {
            return $this->modx->lexicon('resource_err_ns');
        }
        if (empty($this->resource)) {
            $this->resource = $this->modx->getObject('MODX\Revolution\modResource', $id);
        }
        if (empty($this->resource)) {
            return $this->modx->lexicon('resource_err_nfs', array('id' => $id));
        }
        if ($this->resource->get('class_key') !== $this->classKey) {
            return $this->modx->lexicon('permission_denied');
        }

        return true;
    }

    /**
     * Legacy owner rule with a manager-session moderation escape.
     *
     * @param string $ownerField createdby (delete) or deletedby (undelete)
     *
     * @return bool
     */
    protected function isOwnerOrManager($ownerField)
    {
        if (!$this->modx->user->isAuthenticated($this->modx->context->get('key'))) {
            return false;
        }
        if ($this->modx->user->get('sudo') || $this->modx->user->hasSessionContext('mgr')) {
            return true;
        }

        return $this->resource->get($ownerField) == $this->modx->user->get('id');
    }
}
