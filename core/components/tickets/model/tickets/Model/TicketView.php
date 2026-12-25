<?php

namespace tickets\Model;

use xPDO\xPDO;

/**
 * Class TicketView
 *
 *
 * @package tickets\Model
 */
class TicketView extends \xPDO\Om\xPDOObject
{
    /**
     * @param null $cacheFlag
     *
     * @return bool
     */
    public function save($cacheFlag = null)
    {
        $new = $this->isNew();
        $parent = parent::save($cacheFlag);

        if ($new) {
            if ($uid = $this->get('uid')) {
                /** @var TicketAuthor|null $profile */
                $profile = $this->xpdo->getObject('tickets\Model\TicketAuthor', $uid);
                if ($profile) {
                    $profile->addAction('view', $this->get('parent'), $this->get('parent'), $this->get('uid'));
                }
            } else {
                /** @var Ticket|null $ticket */
                $ticket = $this->xpdo->getObject('tickets\Model\Ticket', $this->get('parent'));
                if ($ticket) {
                    /** @var TicketTotal|null $total */
                    $total = $ticket->getOne('Total');
                    if ($total) {
                        $total->set('views', $total->get('views') + 1);
                        $total->save();
                    }
                    /** @var TicketsSection|null $section */
                    $section = $ticket->getOne('Parent');
                    if ($section) {
                        if ($total = $section->getOne('Total')) {
                            $total->set('views', $total->get('views') + 1);
                            $total->save();
                        }
                    }
                }
            }
        }

        if ($new && $parent) {
            TicketTotal::refreshTicketAndSection($this->xpdo, (int)$this->get('parent'));
        }

        return $parent;
    }


    /**
     * @param array $ancestors
     *
     * @return bool
     */
    public function remove(array $ancestors = array())
    {
        /** @var TicketAuthor|null $profile */
        $profile = $this->xpdo->getObject('tickets\Model\TicketAuthor', $this->get('uid'));
        if ($profile) {
            $profile->removeAction('view', $this->get('parent'), $this->get('uid'));
        }

        return parent::remove($ancestors);
    }
}
