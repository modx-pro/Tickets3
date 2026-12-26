<?php

namespace Tickets3\Processors\Mgr\Thread;

class Open extends \MODX\Revolution\Processors\Model\UpdateProcessor
{
    /** @var \tickets3\Model\TicketThread $object */
    public $object;
    public $classKey = 'tickets3\Model\TicketThread';
    public $objectType = 'TicketThread';
    public $languageTopics = array('tickets3:default');
    public $beforeSaveEvent = 'OnBeforeTicketThreadOpen';
    public $afterSaveEvent = 'OnTicketThreadOpen';
    public $permission = 'thread_close';


    /**
     * @return bool
     */
    public function beforeSet()
    {
        $this->properties = array();

        return true;
    }


    /**
     * @return bool
     */
    public function beforeSave()
    {
        $this->object->fromArray(array(
            'closed' => 0,
        ));

        return parent::beforeSave();
    }


    /**
     *
     */
    public function afterSave()
    {
        if ($Tickets3 = $this->modx->getService('tickets3')) {
            $Tickets3->bumpLatestCacheVersion();
        }

        return true;
    }


    /**
     * @param string $action
     */
    public function logManagerAction($action = '')
    {
        $this->modx->logManagerAction(
            $this->objectType . '_open',
            $this->classKey,
            $this->object->get($this->primaryKeyField)
        );
    }
}
