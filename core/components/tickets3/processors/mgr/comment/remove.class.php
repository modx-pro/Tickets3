<?php

namespace Tickets3\Processors\Mgr\Comment;

class Remove extends \MODX\Revolution\Processors\Model\RemoveProcessor
{
    /** @var \tickets3\Model\TicketComment $object */
    public $object;
    public $checkRemovePermission = true;
    public $objectType = 'TicketComment';
    public $classKey = 'tickets3\Model\TicketComment';
    public $languageTopics = array('tickets3');
    public $beforeRemoveEvent = 'OnBeforeCommentRemove';
    public $afterRemoveEvent = 'OnCommentRemove';
    public $permission = 'comment_remove';
    private $children = array();


    /**
     * @return bool|null|string
     */
    public function initialize()
    {
        $parent = parent::initialize();
        if ($this->checkRemovePermission && !$this->modx->hasPermission($this->permission)) {
            return $this->modx->lexicon('access_denied');
        }

        return $parent;
    }


    /**
     * @return bool
     */
    public function beforeRemove()
    {
        $this->getChildren($this->object);
        $children = $this->modx->getIterator('tickets3\Model\TicketComment', array('id:IN' => $this->children));
        /** @var TicketComment $child */
        foreach ($children as $child) {
            $child->remove();
        }

        return true;
    }


    /**
     * @param \tickets3\Model\TicketComment $parent
     */
    protected function getChildren(\tickets3\Model\TicketComment $parent)
    {
        $children = $parent->getMany('Children');
        if (count($children) > 0) {
            /** @var \tickets3\Model\TicketComment $child */
            foreach ($children as $child) {
                $this->children[] = $child->get('id');
                $this->getChildren($child);
            }
        }
    }


    /**
     * @return bool
     */
    public function afterRemove()
    {
        $this->object->clearTicketCache();
        /** @var TicketThread|null $thread */
        $thread = $this->object->getOne('Thread');
        if ($thread) {
            $thread->updateLastComment();
        }

        $this->modx->cacheManager->delete('tickets3/latest.comments');
        $this->modx->cacheManager->delete('tickets3/latest.tickets3');

        return parent::afterRemove();
    }


    /**
     *
     */
    public function logManagerAction()
    {
        $this->modx->logManagerAction(
            $this->objectType . '_remove',
            $this->classKey,
            $this->object->get($this->primaryKeyField)
        );
    }
}
