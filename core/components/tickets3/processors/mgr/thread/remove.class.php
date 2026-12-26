<?php

namespace Tickets3\Processors\Mgr\Thread;

class Remove extends \MODX\Revolution\Processors\Model\RemoveProcessor
{
    /** @var \tickets3\Model\TicketThread $object */
    public $object;
    public $checkRemovePermission = true;
    public $classKey = 'tickets3\Model\TicketThread';
    public $objectType = 'TicketThread';
    public $languageTopics = array('tickets3');
    public $beforeRemoveEvent = 'OnBeforeTicketThreadRemove';
    public $afterRemoveEvent = 'OnTicketThreadRemove';
    public $permission = 'thread_remove';


    /**
     * @return bool
     */
    public function beforeRemove()
    {
        $comments = $this->modx->getIterator(
            'tickets3\Model\TicketComment',
            array('thread' => $this->object->get('id'))
        );
        /** @var TicketComment $comment */
        foreach ($comments as $comment) {
            $comment->remove();
        }

        return true;
    }


    /**
     * @param string $action
     */
    public function logManagerAction($action = '')
    {
        $this->modx->logManagerAction(
            $this->objectType . '_remove',
            $this->classKey,
            $this->object->get($this->primaryKeyField)
        );
    }


    /**
     *
     */
    public function afterRemove()
    {
        if ($Tickets3 = $this->modx->getService('tickets3')) {
            $Tickets3->bumpLatestCacheVersion();
        }

        return true;
    }
}
