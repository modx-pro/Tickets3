<?php

namespace Tickets3\Processors\Web\Ticket;

use PDO;

class Vote extends \MODX\Revolution\Processors\Model\CreateProcessor
{
    /** @var \tickets3\Model\TicketVote $object */
    public $object;
    public $objectType = 'TicketVote';
    public $classKey = 'tickets3\Model\TicketVote';
    public $languageTopics = array('tickets3:default');
    public $beforeSaveEvent = 'OnBeforeTicketVote';
    public $afterSaveEvent = 'OnTicketVote';
    public $permission = 'ticket_vote';
    /** @var \tickets3\Model\Ticket|\MODX\Revolution\modResource $ticket */
    private $ticket;


    /**
     * Handle refrain (value = 0) as an unvote: remove the user's
     * existing vote and recompute the rating. Otherwise fall through
     * to the normal create flow.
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
        if (!$this->ticket = $this->modx->getObject('MODX\\Revolution\\modResource', $id)) {
            return $this->failure($this->modx->lexicon('ticket_err_ticket'));
        }
        if ($this->ticket->createdby == $this->modx->user->id) {
            return $this->failure($this->modx->lexicon('ticket_err_vote_own'));
        }

        $existing = $this->modx->getObject('tickets3\\Model\\TicketVote', array(
            'id' => $id,
            'createdby' => $this->modx->user->id,
            'class' => 'tickets3\\Model\\Ticket',
        ));
        if ($existing) {
            $existing->remove();
            if ($value === 0) {
                $rating = $this->ticket->getRating();
                $this->ticket->setProperties($rating, 'tickets3', true);
                $this->ticket->save();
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
        } elseif (!$this->ticket = $this->modx->getObject('MODX\Revolution\modResource', $id)) {
            return $this->modx->lexicon('ticket_err_ticket');
        } elseif ($this->ticket->createdby == $this->modx->user->id) {
            return $this->modx->lexicon('ticket_err_vote_own');
        } elseif (
            $this->modx->getCount(
                $this->classKey,
                array('id' => $id, 'createdby' => $this->modx->user->id, 'class' => 'tickets3\Model\Ticket')
            )
        ) {
            return $this->modx->lexicon('ticket_err_vote_already');
        }

        return true;
    }


    /**
     * @return bool
     */
    public function beforeSave()
    {
        /** @var \tickets3\Model\Tickets3Section|null $section */
        $section = $this->ticket->getOne('Section');
        if ($section) {
            $ratings = $section->getProperties('ratings');
            if (isset($ratings['days_ticket_vote']) && $ratings['days_ticket_vote'] !== '') {
                $max = strtotime($this->ticket->get('createdon')) + ((float)$ratings['days_ticket_vote'] * 86400);
                if (time() > $max) {
                    return $this->modx->lexicon('ticket_err_vote_ticket_days');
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

        $this->object->set('id', $this->ticket->id);
        $this->object->set('owner', $this->ticket->createdby);
        $this->object->set('class', 'tickets3\Model\Ticket');
        $this->object->set('value', $value);
        $this->object->set('ip', $ip['ip']);
        $this->object->set('createdon', date('Y-m-d H:i:s'));
        $this->object->set('createdby', $this->modx->user->id);

        return true;
    }


    /**
     * @return array|string
     */
    public function cleanup()
    {
        if ($this->ticket instanceof \tickets3\Model\Ticket) {
            $rating = $this->ticket->getRating();
        } else {
            $rating = array('rating' => 0, 'rating_plus' => 0, 'rating_minus' => 0);

            $q = $this->modx->newQuery('tickets3\Model\TicketVote', array('id' => $this->ticket->id,
                'class' => 'tickets3\Model\Ticket'));
            $q->innerJoin('MODX\Revolution\modUser', 'User', '`User`.`id` = `TicketVote`.`createdby`');
            $q->select('value');
            $tstart = microtime(true);
            if ($q->prepare() && $q->stmt->execute()) {
                $this->modx->startTime += microtime(true) - $tstart;
                $this->modx->executedQueries++;
                $rows = $q->stmt->fetchAll(PDO::FETCH_COLUMN);
                foreach ($rows as $value) {
                    $rating['rating'] += $value;
                    if ($value > 0) {
                        $rating['rating_plus'] += $value;
                    } elseif ($value < 0) {
                        $rating['rating_minus'] += abs($value);
                    }
                }
                $this->ticket->setProperties($rating, 'tickets3', true);
                $this->ticket->save();
            }
        }

        return $this->success('', $rating);
    }
}
