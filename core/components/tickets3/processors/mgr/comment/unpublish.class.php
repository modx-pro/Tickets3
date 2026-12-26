<?php

namespace Tickets3\Processors\Mgr\Comment;

class Unpublish extends \MODX\Revolution\Processors\Model\UpdateProcessor
{
    /** @var \tickets3\Model\TicketComment $object */
    public $object;
    public $objectType = 'TicketComment';
    public $classKey = 'tickets3\Model\TicketComment';
    public $languageTopics = array('tickets3:default');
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

        $this->modx->cacheManager->delete('tickets3/latest.comments');
        $this->modx->cacheManager->delete('tickets3/latest.tickets3');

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
            /** @var Tickets3|null $Tickets3 */
            $Tickets3 = $this->modx->getService('tickets3');
            if ($Tickets3) {
                $Tickets3->config = $thread->get('properties');
                $Tickets3->sendCommentMails($this->object->toArray());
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
