<?php

namespace tickets3\Model;

use xPDO\xPDO;

/**
 * Class TicketStar
 *
 *
 * @package tickets3\Model
 */
class TicketStar extends \xPDO\Om\xPDOObject
{
    /**
     * @param null $cacheFlag
     *
     * @return bool
     */
    public function save($cacheFlag = null)
    {
        $new = $this->isNew();
        $class = $this->get('class');
        $save = parent::save($cacheFlag);
        if ($new) {
            $type = '';
            $ticket_id = 0;
            if ($class == 'tickets3\Model\TicketComment') {
                $type = 'star_comment';
                /** @var TicketComment|null $comment */
                $comment = $this->xpdo->getObject('tickets3\Model\TicketComment', $this->id);
                if ($comment) {
                    /** @var TicketThread|null $thread */
                    $thread = $comment->getOne('Thread');
                    if ($thread) {
                        $ticket_id = $thread->get('resource');
                    }
                }
            } elseif ($class == 'tickets3\Model\Ticket') {
                $type = 'star_ticket';
                $ticket_id = $this->id;
            }
            if (!empty($type) && !empty($ticket_id)) {
                /** @var TicketAuthor|null $profile */
                $profile = $this->xpdo->getObject('tickets3\Model\TicketAuthor', $this->get('owner'));
                if ($profile) {
                    $profile->addAction($type, $this->id, $ticket_id, $this->get('createdby'));
                }
                TicketTotal::refreshTicketAndSection($this->xpdo, (int)$ticket_id);
            }
        }

        return $save;
    }


    /**
     * @param array $ancestors
     *
     * @return bool
     */
    public function remove(array $ancestors = array())
    {
        $type = '';
        $class = $this->get('class');
        if ($class == 'tickets3\Model\TicketComment') {
            $type = 'star_comment';
        } elseif ($class == 'tickets3\Model\Ticket') {
            $type = 'star_ticket';
        }
        if (!empty($type)) {
            /** @var TicketAuthor|null $profile */
            $profile = $this->xpdo->getObject('tickets3\Model\TicketAuthor', $this->get('owner'));
            if ($profile) {
                $profile->removeAction($type, $this->id, $this->get('createdby'));
            }
        }

        $ticketId = 0;
        if ($class == 'tickets3\Model\Ticket') {
            $ticketId = (int)$this->id;
        } elseif ($class == 'tickets3\Model\TicketComment') {
            $comment = $this->xpdo->getObject('tickets3\Model\TicketComment', $this->id);
            if ($comment && $thread = $comment->getOne('Thread')) {
                $ticketId = (int)$thread->get('resource');
            }
        }
        $removed = parent::remove($ancestors);
        if ($removed && $ticketId) {
            TicketTotal::refreshTicketAndSection($this->xpdo, $ticketId);
        }

        return $removed;
    }
}
