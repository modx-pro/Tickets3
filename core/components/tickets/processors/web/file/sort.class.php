<?php

namespace Tickets\Processors\Web\File;

class Sort extends \MODX\Revolution\Processors\ModelProcessor
{
    public $objectType = 'TicketFile';
    public $classKey = 'tickets\Model\TicketFile';
    public $permission = 'ticket_file_sort';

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

    public function process()
    {
        $rank = $this->getProperty('rank');
        $Tickets = $this->modx->getService('tickets');
        foreach ($rank as $idx => $id) {
            if (!$file = $this->modx->getObject($this->classKey, (int)$id)) {
                return $this->failure($this->modx->lexicon('ticket_err_file_ns'));
            }
            if (!($Tickets instanceof \Tickets\Tickets) || !$Tickets->canManageFile($file)) {
                return $this->failure($this->modx->lexicon('ticket_err_file_owner'));
            }
            $file->set('rank', (int)$idx);
            $file->save();
        }

        return $this->success();
    }
}
