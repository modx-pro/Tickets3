<?php

namespace tickets3\Model;

use PDO;
use xPDO\xPDO;

/**
 * Class TicketComment
 *
 *
 * @package tickets3\Model
 */
class TicketComment extends \xPDO\Om\xPDOSimpleObject
{
    public $class_key = 'tickets3\Model\TicketComment';


    /**
     * @param string $alias
     * @param mixed $criteria
     * @param bool $cacheFlag
     *
     * @return array
     */
    public function & getMany($alias, $criteria = null, $cacheFlag = true)
    {
        if ($alias == 'Attachments' || $alias == 'Votes') {
            $criteria = array('class' => $this->class_key);
        }

        return parent::getMany($alias, $criteria, $cacheFlag);
    }


    /**
     * @param mixed $obj
     * @param string $alias
     *
     * @return bool
     */
    public function addMany(&$obj, $alias = '')
    {
        $added = false;
        if (is_array($obj)) {
            foreach ($obj as $o) {
                if (is_object($o)) {
                    $o->set('class', $this->class_key);
                    $added = parent::addMany($obj, $alias);
                }
            }

            return $added;
        } else {
            return parent::addMany($obj, $alias);
        }
    }


    /**
     * Try to clear cache of ticket
     *
     * @return bool
     */
    public function clearTicketCache()
    {
        // TicketLatest feeds go stale on comment changes regardless
        // of the resource-cache setting below (#254). Inline version
        // bump: avoids a second Tickets3 service construction; this is
        // the single bump point for comment saves (saveComment relies
        // on the processor afterSave -> clearTicketCache path).
        $latestVersion = (int)$this->xpdo->cacheManager->get('tickets3/latest.version');
        $latestVersion++;
        $this->xpdo->cacheManager->set('tickets3/latest.version', $latestVersion);
        $this->xpdo->cacheManager->delete('tickets3/latest.comments');
        $this->xpdo->cacheManager->delete('tickets3/latest.tickets3');
        $clear = $this->xpdo->getOption('tickets3.clear_cache_on_comment_save');
        if (!empty($clear) && $clear != 'false') {
            /** @var TicketThread $thread */
            $thread = $this->getOne('Thread');
            /** @var modResource|Ticket|null $ticket */
            $ticket = $this->xpdo->getObject('MODX\Revolution\modResource', $thread->get('resource'));
            if ($ticket) {
                if (method_exists($ticket, 'clearCache')) {
                    $ticket->clearCache();

                    return true;
                }
            }
        }

        return false;
    }


    /**
     * Move comment from one thread to another and clear cache of its tickets3
     *
     * @param int $from
     * @param int $to
     *
     * @return bool
     */
    public function changeThread($from, $to)
    {
        /** @var TicketThread|null $old_thread */
        $old_thread = $this->xpdo->getObject('tickets3\Model\TicketThread', $from);
        /** @var TicketThread|null $new_thread */
        $new_thread = $this->xpdo->getObject('tickets3\Model\TicketThread', $to);

        if ($new_thread && $old_thread) {
            $this->set('thread', $to);
            $this->save();

            $children = $this->getMany('Children');
            /** @var TicketComment $child */
            foreach ($children as $child) {
                // Move the whole subtree: thread changes, parent stays.
                $child->changeThread($from, $to);
            }

            $old_thread->updateLastComment();
            /** @var modResource|Ticket|null $ticket */
            $ticket = $this->xpdo->getObject('MODX\Revolution\modResource', $old_thread->get('resource'));
            if ($ticket) {
                if (method_exists($ticket, 'clearCache')) {
                    $ticket->clearCache();
                }
            }

            $new_thread->updateLastComment();
            /** @var modResource|Ticket|null $ticket */
            $ticket = $this->xpdo->getObject('MODX\Revolution\modResource', $new_thread->get('resource'));
            if ($ticket) {
                if (method_exists($ticket, 'clearCache')) {
                    $ticket->clearCache();
                }
            }

            // Manager update saves the new thread before changeThread(),
            // so the old ticket is refreshed here after the subtree moved.
            TicketTotal::refreshTicketAndSection($this->xpdo, (int)$old_thread->get('resource'));
            TicketTotal::refreshTicketAndSection($this->xpdo, (int)$new_thread->get('resource'));

            // Feeds listing comments of the old/new thread go stale (#254).
            $latestVersion = (int)$this->xpdo->cacheManager->get('tickets3/latest.version');
            $latestVersion++;
            $this->xpdo->cacheManager->set('tickets3/latest.version', $latestVersion);

            return true;
        }

        return false;
    }


    /**
     * Update comment rating
     *
     * @return array
     */
    public function updateRating()
    {
        $rating = array('rating' => 0, 'rating_plus' => 0, 'rating_minus' => 0);

        $q = $this->xpdo->newQuery('tickets3\Model\TicketVote', array('id' => $this->id,
            'class' => 'tickets3\Model\TicketComment'));
        $q->select('value');
        if ($q->prepare() && $q->stmt->execute()) {
            // A zero vote is a value, not the end of the result set.
            $rows = $q->stmt->fetchAll(PDO::FETCH_COLUMN);
            foreach ($rows as $value) {
                $rating['rating'] += $value;
                if ($value > 0) {
                    $rating['rating_plus'] += $value;
                } elseif ($value < 0) {
                    // Positive counter, like Ticket::getRating().
                    $rating['rating_minus'] += abs($value);
                }
            }
            $this->fromArray($rating);
            $this->save();
        }

        return $rating;
    }


    /**
     * @param null $cacheFlag
     *
     * @return bool
     */
    public function save($cacheFlag = null)
    {
        $action = $this->isNew() || $this->isDirty('deleted') || $this->isDirty('published');
        $enabled = $this->get('published') && !$this->get('deleted');
        $new_parent = $this->isDirty('thread');
        $previousResource = 0;
        if ($new_parent && !$this->isNew() && $this->id) {
            // Identity map already holds the new thread. Read the stored one.
            $stored = $this->xpdo->newQuery('tickets3\\Model\\TicketComment', array('id' => $this->id));
            $stored->select($this->xpdo->escape('thread'));
            if ($stored->prepare() && $stored->stmt->execute()) {
                $previousThread = $this->xpdo->getObject(
                    'tickets3\\Model\\TicketThread',
                    (int)$stored->stmt->fetchColumn()
                );
                if ($previousThread) {
                    $previousResource = (int)$previousThread->get('resource');
                }
            }
        }
        if ($new_parent) {
            // Thread is an aggregate owned by the foreign row. A cached
            // Thread writes its id back during parent::save(), which undoes
            // a thread change made after getOne('Thread').
            $currentThread = $this->xpdo->getObject(
                'tickets3\\Model\\TicketThread',
                (int)$this->get('thread')
            );
            if ($currentThread) {
                $this->addOne($currentThread, 'Thread');
            }
        }
        $save = parent::save($cacheFlag);

        /** @var TicketThread|null $thread */
        $thread = $this->getOne('Thread');

        /** @var TicketAuthor|null $profile */
        $profile = $this->xpdo->getObject('tickets3\Model\TicketAuthor', $this->get('createdby'));
        if ($profile && $thread) {
            if ($action && $enabled) {
                $profile->addAction('comment', $this->id, $thread->get('resource'), $this->get('createdby'));
            } elseif (!$enabled) {
                $profile->removeAction('comment', $this->id, $this->get('createdby'));
            } elseif ($new_parent) {
                $profile->removeAction('comment', $this->id, $this->get('createdby'));
                $profile->addAction('comment', $this->id, $thread->get('resource'), $this->get('createdby'));
            }
        }
        if ($save && $thread && ($action || $new_parent)) {
            TicketTotal::refreshTicketAndSection($this->xpdo, (int)$thread->get('resource'));
            if ($previousResource && $previousResource !== (int)$thread->get('resource')) {
                TicketTotal::refreshTicketAndSection($this->xpdo, $previousResource);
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
        $collection = $this->xpdo->getIterator('tickets3\Model\TicketComment', array('parent' => $this->id));
        /** @var TicketComment $item */
        foreach ($collection as $item) {
            $item->remove();
        }

        // Permanent delete must drop comment files and their media.
        // Soft-delete (deleted=1) does not call remove().
        $commentClass = 'tickets3\Model\TicketComment';
        $files = $this->xpdo->getIterator('tickets3\Model\TicketFile', array(
            'class' => $commentClass,
            'parent' => $this->get('id'),
        ));
        /** @var TicketFile $file */
        foreach ($files as $file) {
            $file->remove();
        }

        /** @var TicketAuthor|null $profile */
        $profile = $this->xpdo->getObject('tickets3\Model\TicketAuthor', $this->get('createdby'));
        if ($profile) {
            $profile->removeAction('comment', $this->id, $this->get('createdby'));
        }

        $thread = $this->getOne('Thread');
        $removed = parent::remove($ancestors);
        if ($removed && $thread) {
            TicketTotal::refreshTicketAndSection($this->xpdo, (int)$thread->get('resource'));
        }

        return $removed;
    }
}
