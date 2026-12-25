<?php

namespace Tickets\Processors\Mgr\Comment;

class Unpublish extends \MODX\Revolution\Processors\Model\UpdateProcessor
{
    /** @var \tickets\Model\TicketComment $object */
    public $object;
    public $objectType = 'TicketComment';
    public $classKey = 'tickets\Model\TicketComment';
    public $languageTopics = array('tickets:default');
    public $beforeSaveEvent = 'OnBeforeCommentUnpublish';
    public $afterSaveEvent = 'OnCommentUnpublish';
    public $permission = 'comment_publish';
    protected $sendEmails = false;


    /**
     *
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
        $this->object->set('published', 0);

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

        $this->modx->cacheManager->delete('tickets/latest.comments');
        $this->modx->cacheManager->delete('tickets/latest.tickets');

        if ($this->sendEmails) {
            $this->sendCommentMails();
        }

        return parent::afterSave();
    }


    /**
     *
     */
    protected function sendCommentMails()
    {
        /** @var TicketThread|null $thread */
        $thread = $this->object->getOne('Thread');
        if ($thread) {
            /** @var Tickets|null $Tickets */
            $Tickets = $this->modx->getService('tickets');
            if ($Tickets) {
                $Tickets->config = $thread->get('properties');
                $Tickets->sendCommentMails($this->object->toArray());
            }
        }
    }


    /**
     * @param string $action
     */
    public function logManagerAction($action = '')
    {
        $this->modx->logManagerAction(
            $this->objectType . '_unpublish',
            $this->classKey,
            $this->object->get($this->primaryKeyField)
        );
    }
}
