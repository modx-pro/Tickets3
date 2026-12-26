<?php

namespace tickets3\Model;

use xPDO\xPDO;

/**
 * Class TicketTotal
 *
 *
 * @package tickets3\Model
 */
class TicketTotal extends \xPDO\Om\xPDOObject
{
    /**
     * Virtual fields stored for each class.
     *
     * @param string $class
     *
     * @return array
     */
    public static function fieldsFor($class)
    {
        switch ($class) {
            case 'tickets3\Model\Tickets3Section':
                return array(
                    'comments',
                    'views',
                    'tickets3',
                    'stars',
                    'rating',
                    'rating_plus',
                    'rating_minus',
                );
            case 'tickets3\Model\TicketComment':
                return array(
                    'stars',
                    'rating',
                );
            case 'tickets3\Model\Ticket':
            default:
                return array(
                    'comments',
                    'views',
                    'stars',
                    'rating',
                    'rating_plus',
                    'rating_minus',
                );
        }
    }


    /**
     * Zero defaults when a totals row cannot be created.
     *
     * @param string $class
     *
     * @return array
     */
    public static function emptyValues($class)
    {
        $values = array();
        foreach (self::fieldsFor($class) as $field) {
            $values[$field] = 0;
        }

        return $values;
    }


    /**
     * Create stub totals row, fill aggregates, persist dirty values.
     * Fail-closed on stub insert; log (but still return in-memory values) if the second save fails.
     *
     * @param xPDO $xpdo
     * @param int $id
     * @param string $class
     *
     * @return array
     */
    public static function createAndFetch(xPDO $xpdo, $id, $class)
    {
        /** @var TicketTotal $total */
        $total = $xpdo->newObject('tickets3\Model\TicketTotal');
        $total->fromArray(array(
            'id' => (int)$id,
            'class' => $class,
        ), '', true, true);

        if (!$total->save()) {
            $xpdo->log(
                \xPDO\xPDO::LOG_LEVEL_ERROR,
                '[Tickets3] Could not create TicketTotal stub for ' . $class . '#' . $id
            );

            return self::emptyValues($class);
        }

        $total->fetchValues();
        if ($total->hasDirtyAggregates() && !$total->save()) {
            $xpdo->log(
                \xPDO\xPDO::LOG_LEVEL_ERROR,
                '[Tickets3] Could not save TicketTotal aggregates for ' . $class . '#' . $id
            );
        }

        return $total->get(self::fieldsFor($class));
    }


    /**
     * Recalculate and persist aggregates for one ticket or section.
     *
     * @param xPDO $xpdo
     * @param int $id
     * @param string $class
     *
     * @return array
     */
    public static function refreshResource(xPDO $xpdo, $id, $class)
    {
        $id = (int)$id;
        if ($id < 1) {
            return self::emptyValues($class);
        }

        /** @var TicketTotal|null $total */
        $total = $xpdo->getObject('tickets3\\Model\\TicketTotal', array(
            'id' => $id,
            'class' => $class,
        ));
        if (!$total) {
            return self::createAndFetch($xpdo, $id, $class);
        }

        $total->fetchValues();
        if ($total->hasDirtyAggregates() && !$total->save()) {
            $xpdo->log(
                \xPDO\xPDO::LOG_LEVEL_ERROR,
                '[Tickets3] Could not save TicketTotal aggregates for ' . $class . '#' . $id
            );
        }

        return $total->get(self::fieldsFor($class));
    }


    /**
     * Recalculate ticket totals and the parent section totals.
     *
     * Guest comments have createdby 0 and never create an author
     * action, so the comment row itself has to refresh the counters.
     *
     * @param xPDO $xpdo
     * @param int $ticketId
     *
     * @return void
     */
    public static function refreshTicketAndSection(xPDO $xpdo, $ticketId)
    {
        $ticketId = (int)$ticketId;
        if ($ticketId < 1) {
            return;
        }

        /** @var Ticket|null $ticket */
        $ticket = $xpdo->getObject('tickets3\\Model\\Ticket', $ticketId);
        if (!$ticket) {
            return;
        }

        self::refreshResource($xpdo, $ticketId, 'tickets3\\Model\\Ticket');
        $sectionId = (int)$ticket->get('parent');
        if ($sectionId > 0) {
            self::refreshResource($xpdo, $sectionId, 'tickets3\\Model\\Tickets3Section');
        }
    }


    /**
     * Get values from database
     */
    public function fetchValues()
    {
        $values = array();

        $id = $this->get('id');
        $class = $this->get('class');
        switch ($class) {
            case 'tickets3\Model\Ticket':
                /** @var Ticket|null $ticket */
                $ticket = $this->xpdo->getObject('tickets3\Model\Ticket', $id);
                if ($ticket) {
                    $rating = $ticket->getRating();
                    $values = array(
                        'comments' => $ticket->getCommentsCount(),
                        'views' => $ticket->getViewsCount(),
                        'stars' => $ticket->getStarsCount(),
                        'rating' => $rating['rating'],
                        'rating_plus' => $rating['rating_plus'],
                        'rating_minus' => $rating['rating_minus'],
                    );
                }
                break;
            case 'tickets3\Model\TicketComment':
                if ($comment = $this->xpdo->getObject('tickets3\Model\TicketComment', $id)) {
                    $values = array(
                        'stars' => $this->xpdo->getCount('tickets3\Model\TicketStar', array('id' => $id,
                            'class' => 'tickets3\Model\TicketComment')),
                        'rating' => $comment->get('rating'),
                    );
                }
                break;
            case 'tickets3\Model\Tickets3Section':
                /** @var Tickets3Section|null $section */
                $section = $this->xpdo->getObject('tickets3\Model\Tickets3Section', $id);
                if ($section) {
                    $rating = $section->getRating();
                    $values = array(
                        'tickets3' => $section->getTickets3Count(),
                        'comments' => $section->getCommentsCount(),
                        'views' => $section->getViewsCount(),
                        'stars' => $section->getStarsCount(),
                        'rating' => $rating['rating'],
                        'rating_plus' => $rating['rating_plus'],
                        'rating_minus' => $rating['rating_minus'],
                    );
                }
                break;
        }
        $this->fromArray($values);

        return $values;
    }


    /**
     * xPDOObject::isDirty() in MODX 2.x requires a field name.
     *
     * @return bool
     */
    public function hasDirtyAggregates()
    {
        foreach (self::fieldsFor($this->get('class')) as $field) {
            if ($this->isDirty($field)) {
                return true;
            }
        }

        return false;
    }
}
