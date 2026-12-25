<?php

namespace Tickets\Processors\Web\File;

use tickets\Model\Gallery3xSync;

require_once MODX_CORE_PATH . 'components/tickets/model/tickets/Model/Gallery3xSync.php';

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
        if (!is_array($rank) || $rank === array()) {
            return $this->failure($this->modx->lexicon('ticket_err_file_ns'));
        }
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
            Gallery3xSync::syncFile($this->modx, $file);
        }

        return $this->success();
    }
}
