<?php

namespace Tickets3\Processors\Web\File;

class UploadComment extends Upload
{
    public $permission = 'comment_file_upload';
    protected $class = 'tickets3\Model\TicketComment';


    public function initialize()
    {
        if (!$this->modx->hasPermission($this->permission)) {
            return $this->modx->lexicon('access_denied');
        }

        $tid = (int)$this->getProperty('tid');
        if (!$this->ticket = $this->modx->getObject('tickets3\Model\TicketComment', $tid)) {
            $this->ticket = $this->modx->newObject('tickets3\Model\TicketComment');
            $this->ticket->set('id', 0);
        } elseif (!$this->isAllowedOwner($this->ticket)) {
            return $this->modx->lexicon('access_denied');
        }

        // Server-configured source only (see Upload).
        $sourceId = $this->resolveSourceId();
        if ($sourceId) {
            /** @var \MODX\Revolution\Sources\modMediaSource|null $mediaSource */
            $mediaSource = $this->modx->getObject('MODX\Revolution\Sources\modMediaSource', $sourceId);
            if ($mediaSource) {
                $mediaSource->set('ctx', $this->modx->context->key);
                if ($mediaSource->initialize()) {
                    $this->mediaSource = $mediaSource;
                }
            }
        }

        if (!$this->mediaSource) {
            return $this->modx->lexicon('ticket_err_source_initialize');
        }

        $this->class = 'tickets3\Model\TicketComment';

        return true;
    }


    /**
     * Guest comments have createdby=0: their owner is proven by the
     * session record created when the comment was posted.
     *
     * @param \tickets3\Model\Ticket|\tickets3\Model\TicketComment $object
     *
     * @return bool
     */
    protected function isAllowedOwner($object)
    {
        if (parent::isAllowedOwner($object)) {
            return true;
        }

        return (int)$object->get('createdby') === 0
            && isset($_SESSION['TicketComments']['ids'][$object->get('id')]);
    }
}
