<?php

namespace tickets3\Model;

use PDO;
use xPDO\xPDO;

/**
 * Class TicketVote
 *
 *
 * @package tickets3\Model
 */
class TicketVote extends \xPDO\Om\xPDOObject
{
    /**
     * Removes votes cast outside the voting window of their section and
     * repairs the aggregates they contributed to (ticket/section totals,
     * author ratings and comment ratings).
     *
     * @param xPDO $xpdo
     *
     * @return int Number of removed votes
     */
    public static function removeExpired(xPDO $xpdo)
    {
        $removed = 0;
        $affectedComments = array();
        $affectedTickets3 = array();

        $sections = $xpdo->getIterator(
            'tickets3\\Model\\Tickets3Section',
            array('class_key' => 'tickets3\\Model\\Tickets3Section')
        );
        /** @var Tickets3Section $section */
        foreach ($sections as $section) {
            $ratings = $section->getProperties('ratings');
            $sectionId = (int)$section->get('id');
            if (isset($ratings['days_ticket_vote']) && $ratings['days_ticket_vote'] !== '') {
                $removed += self::removeExpiredVotes(
                    $xpdo,
                    'tickets3\\Model\\Ticket',
                    'Ticket',
                    'Ticket.createdon',
                    $sectionId,
                    (float)$ratings['days_ticket_vote'] * 86400,
                    $affectedComments,
                    $affectedTickets3
                );
            }
            if (isset($ratings['days_comment_vote']) && $ratings['days_comment_vote'] !== '') {
                $removed += self::removeExpiredVotes(
                    $xpdo,
                    'tickets3\\Model\\TicketComment',
                    'Comment',
                    'UNIX_TIMESTAMP(Comment.createdon)',
                    $sectionId,
                    (float)$ratings['days_comment_vote'] * 86400,
                    $affectedComments
                );
            }
        }

        foreach (array_unique($affectedComments) as $commentId) {
            if ($comment = $xpdo->getObject('tickets3\\Model\\TicketComment', $commentId)) {
                $comment->updateRating();
            }
        }
        // Recompute from the source data: repairs totals of legacy
        // votes that have no author action left to remove.
        foreach (array_unique($affectedTickets3) as $ticketId) {
            if (
                $total = $xpdo->getObject(
                    'tickets3\\Model\\TicketTotal',
                    array('id' => $ticketId, 'class' => 'tickets3\\Model\\Ticket')
                )
            ) {
                $total->fetchValues();
                $total->save();
            }
        }

        return $removed;
    }


    /**
     * @param xPDO $xpdo
     * @param string $class Class of the voted object
     * @param string $alias Join alias of the voted object
     * @param string $createdonSql SQL expression of its creation date
     * @param int $sectionId
     * @param float $max Voting window in seconds
     * @param array $affectedComments Comment ids whose rating needs a recount
     * @param array $affectedTickets3 Ticket ids whose totals need a recount
     *
     * @return int
     */
    protected static function removeExpiredVotes(
        xPDO $xpdo,
        $class,
        $alias,
        $createdonSql,
        $sectionId,
        $max,
        array &$affectedComments = array(),
        array &$affectedTickets3 = array()
    ) {
        $removed = 0;
        $q = $xpdo->newQuery('tickets3\\Model\\TicketVote');
        $q->innerJoin($class, $alias, $alias . '.id = TicketVote.id');
        if ($class === 'tickets3\\Model\\TicketComment') {
            $q->innerJoin('tickets3\\Model\\TicketThread', 'Thread', 'Thread.id = ' . $alias . '.thread');
            $q->innerJoin(
                'tickets3\\Model\\Ticket',
                'Ticket',
                'Ticket.id = Thread.resource AND Ticket.class_key = "tickets3\\\\Model\\\\Ticket"'
            );
        }
        $q->where(array(
            'TicketVote.class' => $class,
            'Ticket.parent' => $sectionId,
        ));
        // Same window rule as the vote processors: a vote cast after
        // the window closed is invalid. $createdonSql is a fixed
        // column expression chosen by the caller, never request data;
        // only the window is interpolated, as an integer.
        $q->where('UNIX_TIMESTAMP(TicketVote.createdon) > (' . $createdonSql . ' + ' . (int)$max . ')');
        $q->select('TicketVote.id, TicketVote.class, TicketVote.createdby');

        if ($q->prepare() && $q->stmt->execute()) {
            // Fetch first: remove() runs further queries, so do not
            // keep the cursor open while deleting.
            $rows = $q->stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $row) {
                /** @var TicketVote|null $vote */
                $vote = $xpdo->getObject('tickets3\\Model\\TicketVote', $row);
                if ($vote) {
                    if ($class === 'tickets3\\Model\\TicketComment') {
                        $affectedComments[] = (int)$row['id'];
                    } else {
                        $affectedTickets3[] = (int)$row['id'];
                    }
                    if ($vote->remove()) {
                        $removed++;
                    }
                }
            }
        }

        return $removed;
    }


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
                $type = 'vote_comment';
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
                $type = 'vote_ticket';
                $ticket_id = $this->id;
            }
            if (!empty($type) && !empty($ticket_id)) {
                $multiplier = $this->get('value');
                /** @var TicketAuthor|null $profile */
                $profile = $this->xpdo->getObject('tickets3\Model\TicketAuthor', $this->get('owner'));
                if ($profile) {
                    $profile->addAction($type, $this->id, $ticket_id, $this->get('createdby'), $multiplier);
                }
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
            $type = 'vote_comment';
        } elseif ($class == 'tickets3\Model\Ticket') {
            $type = 'vote_ticket';
        }
        if (!empty($type)) {
            /** @var TicketAuthor|null $profile */
            $profile = $this->xpdo->getObject('tickets3\Model\TicketAuthor', $this->get('owner'));
            if ($profile) {
                $profile->removeAction($type, $this->id, $this->get('createdby'));
            }
        }

        return parent::remove($ancestors);
    }
}
