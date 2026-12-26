<?php

namespace Tickets3\Processors\Mgr\Comment;

class Undelete extends \MODX\Revolution\Processors\Model\UpdateProcessor
{
    /** @var \tickets3\Model\TicketComment $object */
    public $object;
    public $objectType = 'TicketComment';
    public $classKey = 'tickets3\Model\TicketComment';
    public $languageTopics = array('tickets3:default');
    public $beforeSaveEvent = 'OnBeforeCommentUndelete';
    public $afterSaveEvent = 'OnCommentUndelete';
    public $permission = 'comment_delete';


    /**
     *
     */
    public function beforeSet()
    {
        $this->properties = array();

        return true;
    }


    /**
     * @return bool|null|string
     */
    public function beforeSave()
    {
        $this->object->fromArray(array(
            'deleted' => 0,
            'deletedon' => null,
            'deletedby' => 0,
        ));

        return parent::beforeSave();
    }


    /**
     * @return bool
     */
    public function afterSave()
    {
        $this->object->clearTicketCache();
        /** @var TicketThread|null $thread */
        $thread = $this->object->getOne('Thread');
        if ($thread) {
            $thread->updateLastComment();
        }
        $this->modx->cacheManager->delete('tickets3/latest.comments');
        $this->modx->cacheManager->delete('tickets3/latest.tickets3');

        return parent::afterSave();
    }


    /**
     *
     */
    public function logManagerAction()
    {
        $this->modx->logManagerAction(
            $this->objectType . '_undelete',
            $this->classKey,
            $this->object->get($this->primaryKeyField)
        );
    }
}
