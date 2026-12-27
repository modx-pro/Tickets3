<?php

namespace Tickets3\Processors\Web\Comment;

class Vote extends \MODX\Revolution\Processors\Model\CreateProcessor
{
    /** @var \tickets3\Model\TicketVote $object */
    public $object;
    public $objectType = 'TicketVote';
    public $classKey = 'tickets3\Model\TicketVote';
    public $languageTopics = array('tickets3:default');
    public $beforeSaveEvent = 'OnBeforeCommentVote';
    public $afterSaveEvent = 'OnCommentVote';
    public $permission = 'comment_vote';
    /** @var \tickets3\Model\TicketComment $comment */
    private $comment;


    /**
     * Handle refrain (value = 0) as an unvote.
     *
     * @return array|string
     */
    public function process()
    {
        $value = (int)$this->getProperty('value');

        if (!$this->modx->user->isAuthenticated($this->modx->context->key)) {
            return $this->failure($this->modx->lexicon('permission_denied'));
        }

        $id = (int)$this->getProperty('id');
        if (!$this->comment = $this->modx->getObject('tickets3\\Model\\TicketComment', compact('id'))) {
            return $this->failure($this->modx->lexicon('ticket_comment_err_comment'));
        }
        if ($this->comment->createdby == $this->modx->user->id) {
            return $this->failure($this->modx->lexicon('ticket_comment_err_vote_own'));
        }

        $existing = $this->modx->getObject('tickets3\\Model\\TicketVote', array(
            'id' => $id,
            'createdby' => $this->modx->user->get('id'),
            'class' => 'tickets3\\Model\\TicketComment',
        ));
        if ($existing) {
            $existing->remove();
            if ($value === 0) {
                $rating = $this->comment->updateRating();
                return $this->success('', $rating);
            }
        }

        return parent::process();
    }

    /**
     * @return bool|null|string
     */
    public function beforeSet()
    {
        $id = (int)$this->getProperty('id');

        if (!$this->modx->user->isAuthenticated($this->modx->context->key)) {
            return $this->modx->lexicon('permission_denied');
        } elseif (!$this->comment = $this->modx->getObject('tickets3\Model\TicketComment', compact('id'))) {
            return $this->modx->lexicon('ticket_comment_err_comment');
        } elseif ($this->comment->createdby == $this->modx->user->id) {
            return $this->modx->lexicon('ticket_comment_err_vote_own');
        } elseif (
            $this->modx->getCount(
                $this->classKey,
                array(
                    'id' => $id,
                    'createdby' => $this->modx->user->get('id'),
                    'class' => 'tickets3\Model\TicketComment',
                )
            )
        ) {
            return $this->modx->lexicon('ticket_comment_err_vote_already');
        }

        return true;
    }


    /**
     * @return bool
     */
    public function beforeSave()
    {
        /** @var \tickets3\Model\TicketThread|null $thread */
        $thread = $this->comment->getOne('Thread');
        if ($thread) {
            /** @var \tickets3\Model\Ticket|null $ticket */
            $ticket = $thread->getOne('Ticket');
            if ($ticket) {
                /** @var \tickets3\Model\Tickets3Section|null $section */
                $section = $ticket->getOne('Section');
                if ($section) {
                    $ratings = $section->getProperties('ratings');
                    if (isset($ratings['days_comment_vote']) && $ratings['days_comment_vote'] !== '') {
                        $createdon = strtotime($this->comment->get('createdon'));
                        $max = $createdon + ((float) $ratings['days_comment_vote'] * 86400);
                        if (time() > $max) {
                            return $this->modx->lexicon('ticket_err_vote_comment_days');
                        }
                    }
                }
            }
        }

        $this->modx->getRequest();
        $ip = $this->modx->request->getClientIp();

        $value = $this->getProperty('value');
        if ($value > 0) {
            $value = 1;
        } elseif ($value < 0) {
            $value = -1;
        } else {
            $value = 0;
        }

        $this->object->set('id', $this->comment->get('id'));
        $this->object->set('owner', $this->comment->get('createdby'));
        $this->object->set('class', 'tickets3\Model\TicketComment');
        $this->object->set('value', $value);
        $this->object->set('ip', $ip['ip']);
        $this->object->set('createdon', date('Y-m-d H:i:s'));
        $this->object->set('createdby', $this->modx->user->get('id'));

        return true;
    }


    /**
     * @return array|string
     */
    public function cleanup()
    {
        $rating = $this->comment->updateRating();

        return $this->success('', $rating);
    }
}
