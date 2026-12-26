<?php

namespace Tickets3\Processors\Web\File;

use tickets3\Model\Gallery3xSync;

class Delete extends \MODX\Revolution\Processors\ModelProcessor
{
    public $objectType = 'TicketFile';
    public $classKey = 'tickets3\Model\TicketFile';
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
        /** @var \tickets3\Model\TicketFile|null $file */
        $file = $this->modx->getObject($this->classKey, $id);
        if (!$file) {
            return $this->failure($this->modx->lexicon('ticket_err_file_ns'));
        }
        $Tickets3 = $this->modx->getService('tickets3');
        if (!($Tickets3 instanceof \Tickets3\Tickets3) || !$Tickets3->canManageFile($file)) {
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
