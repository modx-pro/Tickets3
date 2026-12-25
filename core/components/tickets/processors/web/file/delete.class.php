<?php

namespace Tickets\Processors\Web\File;

use tickets\Model\Gallery3xSync;

require_once MODX_CORE_PATH . 'components/tickets/model/tickets/Model/Gallery3xSync.php';

class Delete extends \MODX\Revolution\Processors\ModelProcessor
{
    public $objectType = 'TicketFile';
    public $classKey = 'tickets\Model\TicketFile';
    public $permission = 'ticket_file_delete';


    /**
     * @return bool|null|string
     */
    public function initialize()
    {
        if (!$this->modx->hasPermission($this->permission)) {
            return $this->modx->lexicon('access_denied');
        }

        return true;
    }


    /**
     * @return array|string
     */
    public function process()
    {
        $id = (int)$this->getProperty('id');
        /** @var \tickets\Model\TicketFile $file */
        if (!$file = $this->modx->getObject($this->classKey, $id)) {
            return $this->failure($this->modx->lexicon('ticket_err_file_ns'));
        }
        $Tickets = $this->modx->getService('tickets');
        if (!($Tickets instanceof \Tickets\Tickets) || !$Tickets->canManageFile($file)) {
            return $this->failure($this->modx->lexicon('ticket_err_file_owner'));
        }

        if ($file->get('deleted')) {
            $file->set('deleted', 0);
        } else {
            $file->set('deleted', 1);
        }
        $file->save();
        Gallery3xSync::syncFile($this->modx, $file);

        return $this->success();
    }

}
