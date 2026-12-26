<?php

namespace Tickets3\Processors\Web\File;

use tickets3\Model\Gallery3xSync;

class Sort extends \MODX\Revolution\Processors\ModelProcessor
{
    public $objectType = 'TicketFile';
    public $classKey = 'tickets3\Model\TicketFile';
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
        if (!is_array($rank) || $rank === array()) {
            return $this->failure($this->modx->lexicon('ticket_err_file_ns'));
        }
        $Tickets3 = $this->modx->getService('tickets3');
        foreach ($rank as $idx => $id) {
            if (!$file = $this->modx->getObject($this->classKey, (int)$id)) {
                return $this->failure($this->modx->lexicon('ticket_err_file_ns'));
            }
            if (!($Tickets3 instanceof \Tickets3\Tickets3) || !$Tickets3->canManageFile($file)) {
                return $this->failure($this->modx->lexicon('ticket_err_file_owner'));
            }
            $file->set('rank', (int)$idx);
            $file->save();
            Gallery3xSync::syncFile($this->modx, $file);
        }

        return $this->success();
    }
}
