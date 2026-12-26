<?php

namespace Tickets3\Service;

use Tickets3\Tickets3;
use tickets3\Model\TicketFile;

/**
 * File upload, listing, and ACL helpers for the Tickets3 facade.
 */
class Files
{
    /** @var Tickets3 */
    private $tickets3;

    public function __construct(Tickets3 $tickets3)
    {
        $this->tickets3 = $tickets3;
    }

    /**
     * Checks whether current user can manage a ticket/file by owner id.
     *
     * @param int $ownerId
     * @return bool
     */
    public function canManageFileByOwner($ownerId)
    {
        $user = $this->tickets3->modx->user;
        if (!$user) {
            return false;
        }
        if (
            $user->get('sudo') || $user->isMember('Administrator')
            || $this->tickets3->modx->hasPermission('edit_document')
        ) {
            return true;
        }

        return (int)$ownerId === (int)$user->get('id');
    }

    /**
     * Checks whether current user can manage a ticket file.
     *
     * @param \tickets3\Model\TicketFile $file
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
        if (empty($this->tickets3->config['allowFiles'])) {
            return '';
        }
        $q = $this->tickets3->modx->newQuery('tickets3\Model\TicketFile');
        $q->where(array('class' => 'tickets3\Model\TicketComment'));
        if (!empty($tid)) {
            $q->andCondition(array('parent' => $tid, 'createdby' => $this->tickets3->modx->user->id), null, 1);
        } else {
            $q->andCondition(array('parent' => 0, 'createdby' => $this->tickets3->modx->user->id), null, 1);
        }
        $q->sortby('TicketFile.rank', 'ASC');
        $q->sortby('createdon', 'ASC');
        $collection = $this->tickets3->modx->getIterator('tickets3\Model\TicketFile', $q);
        $files = '';
        /** @var TicketFile $item */
        foreach ($collection as $item) {
            if ($item->get('deleted') && !$item->get('parent')) {
                $item->remove();
            } elseif (
                empty($tid)
                && !TicketFile::pendingBelongsToForm(
                    $item->get('properties'),
                    isset($this->tickets3->config['pending_form_key'])
                        ? (string)$this->tickets3->config['pending_form_key']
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
                    ? $this->tickets3->config['tplImage']
                    : $this->tickets3->config['tplFile'];
                $files .= $this->tickets3->getChunk($tpl, $item);
            }
        }

        $chunk = $this->tickets3->getChunk($this->tickets3->config['tplFiles'], array(
            'files' => $files,
            'id_suffix' => isset($this->tickets3->config['id_suffix'])
                ? $this->tickets3->config['id_suffix']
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
    public function fileUpload($data, $class = 'tickets3\Model\Ticket')
    {
        if (!$this->tickets3->authenticated || empty($this->tickets3->config['allowFiles'])) {
            return $this->tickets3->error('ticket_err_access_denied');
        }

        $data['source'] = $this->tickets3->config['source'];
        $data['class'] = $class;

        /** @var modProcessorResponse $response */
        $response = $this->tickets3->runProcessor('Tickets3\\Processors\\Web\\File\\Upload', $data);
        if ($response->isError()) {
            return $this->tickets3->error($response->getMessage());
        }
        $file = $response->getObject();
        $file['size'] = round($file['size'] / 1024, 2);
        $file['new'] = empty($file['new']);
        $file = $this->decorateFileItem($file);

        $tpl = $file['type'] == 'image'
            ? $this->tickets3->config['tplImage']
            : $this->tickets3->config['tplFile'];
        $html = $this->tickets3->getChunk($tpl, $file);

        return $this->tickets3->success('', $html);
    }

    /**
     * Upload file for ticket comment
     *
     * @param $data
     * @param string $class
     *
     * @return array|string
     */
    public function fileUploadComment($data, $class = 'tickets3\Model\TicketComment')
    {
        if (!$this->tickets3->authenticated || empty($this->tickets3->config['allowFiles'])) {
            return $this->tickets3->error('ticket_err_access_denied');
        }

        $data['source'] = $this->tickets3->config['source'];
        $data['class'] = $class;

        /** @var modProcessorResponse $response */
        $response = $this->tickets3->runProcessor('Tickets3\\Processors\\Web\\File\\UploadComment', $data);
        if ($response->isError()) {
            return $this->tickets3->error($response->getMessage());
        }
        $file = $response->getObject();
        $file['size'] = round($file['size'] / 1024, 2);
        $file['new'] = empty($file['new']);
        $file = $this->decorateFileItem($file);

        $tpl = $file['type'] == 'image'
            ? $this->tickets3->config['tplImage']
            : $this->tickets3->config['tplFile'];
        $html = $this->tickets3->getChunk($tpl, $file);

        return $this->tickets3->success('', $html);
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
        if (!$this->tickets3->authenticated || empty($this->tickets3->config['allowFiles'])) {
            return $this->tickets3->error('ticket_err_access_denied');
        }
        /** @var modProcessorResponse $response */
        $response = $this->tickets3->runProcessor('Tickets3\\Processors\\Web\\File\\Delete', array('id' => $id));
        if ($response->isError()) {
            return $this->tickets3->error($response->getMessage());
        }

        return $this->tickets3->success();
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
        if (!$this->tickets3->authenticated || empty($this->tickets3->config['allowFiles'])) {
            return $this->tickets3->error('ticket_err_access_denied');
        }
        /** @var modProcessorResponse $response */
        $response = $this->tickets3->runProcessor('Tickets3\\Processors\\Web\\File\\Desc', array(
            'id' => (int)$id,
            'description' => $description,
        ));
        if ($response->isError()) {
            return $this->tickets3->error($response->getMessage());
        }

        return $this->tickets3->success('', $response->getObject());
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
        if (!$this->tickets3->authenticated) {
            return $this->tickets3->error('ticket_err_access_denied');
        }
        $response = $this->tickets3->runProcessor('Tickets3\\Processors\\Web\\File\\Sort', array('rank' => $rank));
        if ($response->isError()) {
            return $this->tickets3->error($response->getMessage());
        }

        return $this->tickets3->success();
    }
}
