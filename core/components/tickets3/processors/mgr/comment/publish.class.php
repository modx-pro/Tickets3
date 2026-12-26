<?php

namespace Tickets3\Processors\Mgr\Comment;

class Publish extends \MODX\Revolution\Processors\Model\UpdateProcessor
{
    /** @var \tickets3\Model\TicketComment $object */
    public $object;
    public $objectType = 'TicketComment';
    public $classKey = 'tickets3\Model\TicketComment';
    public $languageTopics = array('tickets3:default');
    public $beforeSaveEvent = 'OnBeforeCommentPublish';
    public $afterSaveEvent = 'OnCommentPublish';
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
        $this->object->set('published', 1);
        $properties = $this->object->get('properties');
        if (!is_array($properties)) {
            $properties = array();
        }
        if (array_key_exists('was_published', $properties)) {
            unset($properties['was_published']);
            $this->object->set('properties', $properties);
            $this->sendEmails = true;
        }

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
            $this->objectType . '_publish',
            $this->classKey,
            $this->object->get($this->primaryKeyField)
        );
    }
}
