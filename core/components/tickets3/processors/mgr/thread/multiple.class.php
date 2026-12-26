<?php

namespace Tickets3\Processors\Mgr\Thread;

class Multiple extends \MODX\Revolution\Processors\Processor
{
    /**
     * @return array|string
     */
    public function process()
    {
        if (!$method = $this->getProperty('method', false)) {
            return $this->failure();
        }
        // Never dispatch arbitrary processor names from request input.
        $dispatch = array(
            'close' => 'Tickets3\\Processors\\Mgr\\Thread\\Close',
            'open' => 'Tickets3\\Processors\\Mgr\\Thread\\Open',
            'delete' => 'Tickets3\\Processors\\Mgr\\Thread\\Delete',
            'undelete' => 'Tickets3\\Processors\\Mgr\\Thread\\Undelete',
            'remove' => 'Tickets3\\Processors\\Mgr\\Thread\\Remove',
        );
        if (!isset($dispatch[$method]) || !$this->modx->user->hasSessionContext('mgr')) {
            return $this->failure($this->modx->lexicon('access_denied'));
        }
        $ids = json_decode($this->getProperty('ids'), true);
        if (empty($ids)) {
            return $this->success();
        }

        /** @var \Tickets3\Tickets3|null $Tickets3 */
        $Tickets3 = $this->modx->getService('tickets3');
        if (!($Tickets3 instanceof \Tickets3\Tickets3)) {
            return $this->failure($this->modx->lexicon('tickets3_err_unknown'));
        }

        foreach ($ids as $id) {
            /** @var \MODX\Revolution\Processors\ProcessorResponse $response */
            $response = $Tickets3->runProcessor($dispatch[$method], array('id' => $id));
            if ($response->isError()) {
                return $response->getResponse();
            }
        }

        return $this->success();
    }
}
