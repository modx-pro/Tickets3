<?php

namespace Tickets3\Processors\Mgr\Comment;

class GetUnpublishedCount extends \MODX\Revolution\Processors\Processor
{
    public $permission = 'comment_save';
    public $languageTopics = array('tickets3:default');

    public function process()
    {
        $c = $this->modx->newQuery('tickets3\Model\TicketComment');
        $c->where(array(
            'published' => 0,
            'deleted' => 0,
        ));
        if ($parents = $this->getProperty('parents')) {
            if (!is_array($parents)) {
                $parents = explode(',', $parents);
            }
            $parents = array_filter(array_map('intval', $parents));
            if (!empty($parents)) {
                $c->leftJoin('tickets3\Model\TicketThread', 'Thread');
                $c->where(array('Thread.resource:IN' => $parents));
            }
        }
        $count = $this->modx->getCount('tickets3\Model\TicketComment', $c);

        return $this->success('', array('count' => (int)$count));
    }
}
