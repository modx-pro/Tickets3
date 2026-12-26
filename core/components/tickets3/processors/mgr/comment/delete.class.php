<?php

namespace Tickets3\Processors\Mgr\Comment;

class Delete extends \MODX\Revolution\Processors\Model\UpdateProcessor
{
    /** @var \tickets3\Model\TicketComment $object */
    public $object;
    public $objectType = 'TicketComment';
    public $classKey = 'tickets3\Model\TicketComment';
    public $languageTopics = array('tickets3:default');
    public $beforeSaveEvent = 'OnBeforeCommentDelete';
    public $afterSaveEvent = 'OnCommentDelete';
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
            'deleted' => 1,
            'deletedon' => time(),
            'deletedby' => $this->modx->user->get('id'),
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
            $this->objectType . '_delete',
            $this->classKey,
            $this->object->get($this->primaryKeyField)
        );
    }
}
