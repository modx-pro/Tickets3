<?php

namespace Tickets\Service;

use Tickets\Tickets;
use tickets\Model\TicketFile;

/**
 * File upload, listing, and ACL helpers for the Tickets facade.
 */
class Files
{
    /** @var Tickets */
    private $tickets;

    public function __construct(Tickets $tickets)
    {
        $this->tickets = $tickets;
    }

    /**
     * Checks whether current user can manage a ticket/file by owner id.
     *
     * @param int $ownerId
     * @return bool
     */
    public function canManageFileByOwner($ownerId)
    {
        $user = $this->tickets->modx->user;
        if (!$user) {
            return false;
        }
        if (
            $user->get('sudo') || $user->isMember('Administrator')
            || $this->tickets->modx->hasPermission('edit_document')
        ) {
            return true;
        }

        return (int)$ownerId === (int)$user->get('id');
    }

    /**
     * Checks whether current user can manage a ticket file.
     *
     * @param \tickets\Model\TicketFile $file
     * @return bool
     */
    public function canManageFile($file)
    {
        return $this->canManageFileByOwner((int)$file->get('createdby'));
    }

    /**
     * Returns TicketFile for TicketComment current author
     *
     * @param int $tid
     *
     * @return string
     */
    public function getFileComment($tid = 0)
    {
        if (empty($this->tickets->config['allowFiles'])) {
            return '';
        }
        $q = $this->tickets->modx->newQuery('tickets\Model\TicketFile');
        $q->where(array('class' => 'tickets\Model\TicketComment'));
        if (!empty($tid)) {
            $q->andCondition(array('parent' => $tid, 'createdby' => $this->tickets->modx->user->id), null, 1);
        } else {
            $q->andCondition(array('parent' => 0, 'createdby' => $this->tickets->modx->user->id), null, 1);
        }
        $q->sortby('TicketFile.rank', 'ASC');
        $q->sortby('createdon', 'ASC');
        $collection = $this->tickets->modx->getIterator('tickets\Model\TicketFile', $q);
        $files = '';
        /** @var TicketFile $item */
        foreach ($collection as $item) {
            if ($item->get('deleted') && !$item->get('parent')) {
                $item->remove();
            } elseif (
                empty($tid)
                && !TicketFile::pendingBelongsToForm(
                    $item->get('properties'),
                    isset($this->tickets->config['pending_form_key'])
                        ? (string)$this->tickets->config['pending_form_key']
                        : ''
                )
            ) {
                continue;
            } else {
                $item = $item->toArray();
                $item['size'] = round($item['size'] / 1024, 2);
                $item['new'] = empty($item['parent']);
                $item = $this->decorateFileItem($item);
                $tpl = $item['type'] == 'image'
                    ? $this->tickets->config['tplImage']
                    : $this->tickets->config['tplFile'];
                $files .= $this->tickets->getChunk($tpl, $item);
            }
        }

        $chunk = $this->tickets->getChunk($this->tickets->config['tplFiles'], array(
            'files' => $files,
            'id_suffix' => isset($this->tickets->config['id_suffix'])
                ? $this->tickets->config['id_suffix']
                : '',
        ));

        return $chunk;
    }

    /**
     * Adds BEM class suffix and preview fragment to a file item
     * row rendered by the form file/image chunks.
     *
     * @param array $item File row (deleted/new/thumb/file/name)
     *
     * @return array
     */
    public function decorateFileItem(array $item)
    {
        // Fenom cannot render {$field|escape} for null values (the
        // whole chunk falls back to raw template text), and file
        // rows carry NULL description/thumb by default.
        foreach ($item as $key => $value) {
            if ($value === null) {
                $item[$key] = '';
            }
        }
        $item['file_class'] = (!empty($item['deleted']) ? ' file--deleted' : '')
            . (!empty($item['new']) ? ' file--new' : '');
        if (!empty($item['thumb'])) {
            $item['file_preview'] = '<img src="' . htmlspecialchars($item['thumb'], ENT_QUOTES, 'UTF-8')
                . '" class="file__image" data-file-image alt="'
                . htmlspecialchars($item['description'] ?? '', ENT_QUOTES, 'UTF-8') . '"/>';
        } else {
            $item['file_preview'] = htmlspecialchars($item['file'] ?? ($item['name'] ?? ''), ENT_QUOTES, 'UTF-8');
        }

        return $item;
    }

    /**
     * Upload file for ticket
     *
     * @param $data
     * @param string $class
     *
     * @return array|string
     */
    public function fileUpload($data, $class = 'tickets\Model\Ticket')
    {
        if (!$this->tickets->authenticated || empty($this->tickets->config['allowFiles'])) {
            return $this->tickets->error('ticket_err_access_denied');
        }

        $data['source'] = $this->tickets->config['source'];
        $data['class'] = $class;

        /** @var modProcessorResponse $response */
        $response = $this->tickets->runProcessor('Tickets\\Processors\\Web\\File\\Upload', $data);
        if ($response->isError()) {
            return $this->tickets->error($response->getMessage());
        }
        $file = $response->getObject();
        $file['size'] = round($file['size'] / 1024, 2);
        $file['new'] = empty($file['new']);
        $file = $this->decorateFileItem($file);

        $tpl = $file['type'] == 'image'
            ? $this->tickets->config['tplImage']
            : $this->tickets->config['tplFile'];
        $html = $this->tickets->getChunk($tpl, $file);

        return $this->tickets->success('', $html);
    }

    /**
     * Upload file for ticket comment
     *
     * @param $data
     * @param string $class
     *
     * @return array|string
     */
    public function fileUploadComment($data, $class = 'tickets\Model\TicketComment')
    {
        if (!$this->tickets->authenticated || empty($this->tickets->config['allowFiles'])) {
            return $this->tickets->error('ticket_err_access_denied');
        }

        $data['source'] = $this->tickets->config['source'];
        $data['class'] = $class;

        /** @var modProcessorResponse $response */
        $response = $this->tickets->runProcessor('Tickets\\Processors\\Web\\File\\UploadComment', $data);
        if ($response->isError()) {
            return $this->tickets->error($response->getMessage());
        }
        $file = $response->getObject();
        $file['size'] = round($file['size'] / 1024, 2);
        $file['new'] = empty($file['new']);
        $file = $this->decorateFileItem($file);

        $tpl = $file['type'] == 'image'
            ? $this->tickets->config['tplImage']
            : $this->tickets->config['tplFile'];
        $html = $this->tickets->getChunk($tpl, $file);

        return $this->tickets->success('', $html);
    }

    /**
     * Delete or restore uploaded file
     *
     * @param $id
     *
     * @return array|string
     */
    public function fileDelete($id)
    {
        if (!$this->tickets->authenticated || empty($this->tickets->config['allowFiles'])) {
            return $this->tickets->error('ticket_err_access_denied');
        }
        /** @var modProcessorResponse $response */
        $response = $this->tickets->runProcessor('Tickets\\Processors\\Web\\File\\Delete', array('id' => $id));
        if ($response->isError()) {
            return $this->tickets->error($response->getMessage());
        }

        return $this->tickets->success();
    }

    /**
     * Edit description of uploaded file
     *
     * @param int $id
     * @param string $description
     *
     * @return array|string
     */
    public function fileDesc($id, $description)
    {
        if (!$this->tickets->authenticated || empty($this->tickets->config['allowFiles'])) {
            return $this->tickets->error('ticket_err_access_denied');
        }
        /** @var modProcessorResponse $response */
        $response = $this->tickets->runProcessor('Tickets\\Processors\\Web\\File\\Desc', array(
            'id' => (int)$id,
            'description' => $description,
        ));
        if ($response->isError()) {
            return $this->tickets->error($response->getMessage());
        }

        return $this->tickets->success('', $response->getObject());
    }

    /**
     * Sort uploaded files
     *
     * @param $rank
     *
     * @return array|string
     */
    public function fileSort($rank)
    {
        if (!$this->tickets->authenticated) {
            return $this->tickets->error('ticket_err_access_denied');
        }
        $response = $this->tickets->runProcessor('Tickets\\Processors\\Web\\File\\Sort', array('rank' => $rank));
        if ($response->isError()) {
            return $this->tickets->error($response->getMessage());
        }

        return $this->tickets->success();
    }
}
