<?php

namespace Tickets3\Processors\Web\Ticket;

class GetList extends \MODX\Revolution\Processors\Model\GetListProcessor
{
    public $objectType = 'Ticket';
    public $classKey = 'tickets3\Model\Ticket';
    public $languageTopics = array('tickets3:default');
    public $defaultSortField = 'createdon';
    public $defaultSortDirection = 'DESC';


    /**
     * @param \xPDO\Om\xPDOQuery $c
     *
     * @return \xPDO\Om\xPDOQuery
     */
    public function prepareQueryBeforeCount(\xPDO\Om\xPDOQuery $c)
    {
        if ($parents = $this->getProperty('parents')) {
            if (!is_array($parents)) {
                $parents = explode(',', $parents);
            }
            $c->where(array('parent:IN' => $parents));
        }

        $c->where(array(
            'class_key' => 'tickets3\Model\Ticket',
            'published' => 1,
            'deleted' => 0,
        ));

        return $c;
    }
}
