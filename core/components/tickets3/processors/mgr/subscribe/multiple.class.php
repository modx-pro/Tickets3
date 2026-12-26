<?php

namespace Tickets3\Processors\Mgr\Subscribe;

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
            'unsubscribe' => 'Tickets3\\Processors\\Mgr\\Subscribe\\Unsubscribe',
        );
        if (!isset($dispatch[$method]) || !$this->modx->user->hasSessionContext('mgr')) {
            return $this->failure($this->modx->lexicon('access_denied'));
        }
        $ids = json_decode($this->getProperty('ids'), true);
        $parents = intval($this->getProperty('parents'));

        if (empty($ids) || empty($parents)) {
            return $this->success();
        }

        /** @var \Tickets3\Tickets3|null $Tickets3 */
        $Tickets3 = $this->modx->getService('tickets3');
        if (!($Tickets3 instanceof \Tickets3\Tickets3)) {
            return $this->failure($this->modx->lexicon('tickets3_err_unknown'));
        }

        /** @var \MODX\Revolution\Processors\ProcessorResponse $response */
        $response = $Tickets3->runProcessor($dispatch[$method], array('ids' => $ids, 'parents' => $parents));
        if ($response->isError()) {
            return $response->getResponse();
        }

        return $this->success();
    }
}
