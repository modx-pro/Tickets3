<?php

namespace Tickets\Processors\Web\Comment;

class Vote extends \MODX\Revolution\Processors\Model\CreateProcessor
{
    /** @var \tickets\Model\TicketVote $object */
    public $object;
    public $objectType = 'TicketVote';
    public $classKey = 'tickets\Model\TicketVote';
    public $languageTopics = array('tickets:default');
    public $beforeSaveEvent = 'OnBeforeCommentVote';
    public $afterSaveEvent = 'OnCommentVote';
    public $permission = 'comment_vote';
    /** @var \tickets\Model\TicketComment $comment */
    private $comment;


    /**
     * @return bool|null|string
     */
    public function beforeSet()
    {
        $id = (int)$this->getProperty('id');

        if (!$this->modx->user->isAuthenticated($this->modx->context->key)) {
            return $this->modx->lexicon('permission_denied');
        } elseif (!$this->comment = $this->modx->getObject('tickets\Model\TicketComment', compact('id'))) {
            return $this->modx->lexicon('ticket_comment_err_comment');
        } elseif ($this->comment->createdby == $this->modx->user->id) {
            return $this->modx->lexicon('ticket_comment_err_vote_own');
        } elseif (
            $this->modx->getCount(
                $this->classKey,
                array(
                    'id' => $id,
                    'createdby' => $this->modx->user->get('id'),
                    'class' => 'tickets\Model\TicketComment',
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
        /** @var \tickets\Model\TicketThread|null $thread */
        $thread = $this->comment->getOne('Thread');
        if ($thread) {
            /** @var \tickets\Model\Ticket|null $ticket */
            $ticket = $thread->getOne('Ticket');
            if ($ticket) {
                /** @var \tickets\Model\TicketsSection|null $section */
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
        $this->object->set('class', 'tickets\Model\TicketComment');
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
