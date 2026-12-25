<?php

namespace Tickets\Processors\Web\Comment;

class Star extends \MODX\Revolution\Processors\ModelProcessor
{
    public $objectType = 'TicketStar';
    public $classKey = 'tickets\Model\TicketStar';
    public $permission = 'comment_star';


    /**
     * @return bool|null|string
     */
    public function initialize()
    {
        if (!$this->modx->hasPermission($this->permission)) {
            return $this->modx->lexicon('access_denied');
        }

        return true;
    }


    /**
     * @return array|string
     */
    public function process()
    {
        $id = (int)$this->getProperty('id');

        /** @var \tickets\Model\TicketComment|null $object */
        $object = $this->modx->getObject('tickets\Model\TicketComment', $id);
        if (!$object) {
            return $this->failure($this->modx->lexicon('ticket_comment_err_id', compact('id')));
        }

        $data = array(
            'id' => $id,
            'class' => 'tickets\Model\TicketComment',
            'createdby' => $this->modx->user->id,
        );

        /** @var \tickets\Model\TicketStar|null $star */
        $star = $this->modx->getObject($this->classKey, $data);
        if ($star) {
            $event = $this->modx->invokeEvent('OnBeforeCommentUnStar', array(
                $this->objectType => &$star,
                'object' => &$star,
            ));
            if (is_array($event) && !empty($event)) {
                return $this->failure(implode("\n", $event));
            }

            $star->remove();

            $this->modx->invokeEvent('OnCommentUnStar', array(
                $this->objectType => &$star,
                'object' => &$star,
            ));
        } else {
            $star = $this->modx->newObject($this->classKey);
            $data['owner'] = $object->get('createdby');
            $data['createdon'] = date('Y-m-d H:i:s');

            $event = $this->modx->invokeEvent('OnBeforeCommentStar', array(
                $this->objectType => &$star,
                'object' => &$star,
            ));
            if (is_array($event) && !empty($event)) {
                return $this->failure(implode("\n", $event));
            }

            $star->fromArray($data, '', true, true);
            $star->save();

            $this->modx->invokeEvent('OnCommentStar', array(
                $this->objectType => &$star,
                'object' => &$star,
            ));
        }
        $stars = $this->modx->getCount('tickets\Model\TicketStar', array('id' => $id,
            'class' => 'tickets\Model\TicketComment'));

        return $this->success('', array('stars' => $stars));
    }
}
