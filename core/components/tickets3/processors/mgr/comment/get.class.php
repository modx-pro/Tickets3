<?php

namespace Tickets3\Processors\Mgr\Comment;

class Get extends \MODX\Revolution\Processors\Model\GetProcessor
{
    public $objectType = 'TicketComment';
    public $classKey = 'tickets3\Model\TicketComment';
    public $languageTopics = array('tickets3:default');
    public $permission = 'comment_save';


    /**
     * @return array|string
     */
    public function cleanup()
    {
        $comment = $this->object->toArray();
        $comment['createdon'] = $this->formatDate($comment['createdon']);
        $comment['editedon'] = $this->formatDate($comment['editedon']);
        $comment['deletedon'] = $this->formatDate($comment['deletedon']);
        $comment['text'] = !empty($comment['raw'])
            ? html_entity_decode($comment['raw'])
            : html_entity_decode($comment['text']);

        // Expose declared additional fields (from the thread's snippet
        // config or the site setting) and the comment's stored values so
        // the manager edit window can display and edit them.
        $fieldsRaw = (string)$this->modx->getOption('tickets3.fields', null, '');
        $thread = $this->modx->getObject(
            'tickets3\\Model\\TicketThread',
            array('name' => $comment['thread'])
        );
        if ($thread) {
            $threadProps = $thread->get('properties');
            if (is_array($threadProps) && isset($threadProps['fields'])) {
                $fieldsRaw = (string)$threadProps['fields'];
            }
        }
        $comment['fields'] = $fieldsRaw;
        $props = $comment['properties'] ?? array();
        if (is_string($props)) {
            $decoded = json_decode($props, true);
            $props = is_array($decoded) ? $decoded : array();
        }
        $comment['properties'] = is_array($props) ? $props : array();

        return $this->success('', $comment);
    }


    /**
     * Format a datetime for the manager UI.
     * tickets3.date_format uses strftime tokens (e.g. %d.%m.%y <small>%H:%M</small>).
     *
     * @param string $date
     *
     * @return string
     */
    public function formatDate($date = '')
    {
        if (empty($date) || $date == '0000-00-00 00:00:00') {
            return $this->modx->lexicon('no');
        }

        $ts = strtotime($date);
        if ($ts === false) {
            return $this->modx->lexicon('no');
        }

        $format = (string)$this->modx->getOption('tickets3.date_format');

        return strtr($format, array(
            '%d' => date('d', $ts),
            '%e' => date('j', $ts),
            '%m' => date('m', $ts),
            '%Y' => date('Y', $ts),
            '%y' => date('y', $ts),
            '%H' => date('H', $ts),
            '%I' => date('h', $ts),
            '%M' => date('i', $ts),
            '%S' => date('s', $ts),
            '%p' => date('A', $ts),
            '%P' => date('a', $ts),
            '%B' => date('F', $ts),
            '%b' => date('M', $ts),
            '%A' => date('l', $ts),
            '%a' => date('D', $ts),
        ));
    }
}
