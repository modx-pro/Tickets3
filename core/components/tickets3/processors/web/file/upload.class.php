<?php

namespace Tickets3\Processors\Web\File;

use tickets3\Model\Gallery3xSync;

class Upload extends \MODX\Revolution\Processors\ModelProcessor
{
    public $objectType = 'TicketFile';
    public $classKey = 'tickets3\Model\TicketFile';
    public $languageTopics = array('tickets3:default');
    public $permission = 'ticket_file_upload';
    /** @var \MODX\Revolution\Sources\modMediaSource|null $mediaSource */
    public $mediaSource = null;
    /** @var \tickets3\Model\Ticket|\tickets3\Model\TicketComment|null $ticket */
    protected $ticket = null;
    protected $class = 'tickets3\Model\Ticket';


    public function initialize()
    {
        if (!$this->modx->hasPermission($this->permission)) {
            return $this->modx->lexicon('access_denied');
        }

        $tid = (int)$this->getProperty('tid');
        if (!$this->ticket = $this->modx->getObject('tickets3\\Model\\Ticket', $tid)) {
            $this->ticket = $this->modx->newObject('tickets3\\Model\\Ticket');
            $this->ticket->set('id', 0);
        } elseif (!$this->isAllowedOwner($this->ticket)) {
            return $this->modx->lexicon('access_denied');
        }

        // The media source is server-configured only (initialized
        // Tickets3 service config, then system settings); a
        // request-supplied `source` must never select an arbitrary
        // (e.g. web-accessible) source.
        $sourceId = $this->resolveSourceId();
        if ($sourceId) {
            /** @var \MODX\Revolution\Sources\modMediaSource|null $mediaSource */
            $mediaSource = $this->modx->getObject('MODX\\Revolution\\Sources\\modMediaSource', $sourceId);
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

        // The service passes FQCN class names; the legacy short
        // names are still accepted and normalized.
        $class = $this->getProperty('class', 'tickets3\\Model\\Ticket');
        $classMap = array(
            'Ticket' => 'tickets3\\Model\\Ticket',
            'tickets3\\Model\\Ticket' => 'tickets3\\Model\\Ticket',
            'TicketComment' => 'tickets3\\Model\\TicketComment',
            'tickets3\\Model\\TicketComment' => 'tickets3\\Model\\TicketComment',
        );
        if (!isset($classMap[$class])) {
            return $this->modx->lexicon('access_denied');
        }
        $this->class = $classMap[$class];

        return true;
    }


    /**
     * @param \tickets3\Model\Ticket $object
     *
     * @return bool
     */
    /**
     * @param \tickets3\Model\Ticket|\tickets3\Model\TicketComment $object
     *
     * @return bool
     */
    protected function isAllowedOwner($object)
    {
        if (
            $this->modx->user->get('sudo') || $this->modx->user->isMember('Administrator')
            || $this->modx->hasPermission('edit_document')
        ) {
            return true;
        }
        $createdBy = (int)$object->get('createdby');

        return $createdBy > 0 && $createdBy === (int)$this->modx->user->id;
    }


    /**
     * Pending uploads on another form stay out of this form's duplicate and limit checks.
     *
     * @param \xPDO\Om\xPDOQuery $where
     *
     * @return int
     */
    protected function countVisibleFiles($where)
    {
        if (!empty($this->ticket->id) || !method_exists($this->modx, 'getIterator')) {
            return $this->modx->getCount($this->classKey, $where);
        }
        $formKey = (string)$this->getProperty('form_key');
        $count = 0;
        foreach ($this->modx->getIterator($this->classKey, $where) as $file) {
            if (\tickets3\Model\TicketFile::pendingBelongsToForm($file->get('properties'), $formKey)) {
                $count++;
            }
        }

        return $count;
    }

    protected function resolveSourceId()
    {
        $Tickets3 = $this->modx->getService('tickets3');
        if ($Tickets3 instanceof \Tickets3\Tickets3 && !empty($Tickets3->config['source'])) {
            return (int)$Tickets3->config['source'];
        }

        return (int)$this->modx->getOption(
            'tickets3.source_default',
            null,
            $this->modx->getOption('default_media_source')
        );
    }


    public function process()
    {
        if (!$data = $this->handleFile()) {
            return $this->failure($this->modx->lexicon('ticket_err_file_ns'));
        }

        $properties = $this->mediaSource->getPropertyList();
        if (!empty($properties['maxUploadSize']) && $data['size'] > $properties['maxUploadSize']) {
            @unlink($data['tmp_name']);
            return $this->failure($this->modx->lexicon('ticket_err_file_size'));
        }
        $tmp = explode('.', $data['name']);
        $extension = strtolower(end($tmp));

        $image_extensions = $allowed_extensions = array();
        if (!empty($properties['imageExtensions'])) {
            $image_extensions = array_map('trim', explode(',', strtolower($properties['imageExtensions'])));
        }
        if (!empty($properties['allowedFileTypes'])) {
            $allowed_extensions = array_map('trim', explode(',', strtolower($properties['allowedFileTypes'])));
        }
        // Fail closed: without an allowlist on the configured source
        // only (safe) image extensions are accepted; with neither
        // list configured, fall back to the same hardcoded image
        // list the snippets use.
        $effective_extensions = !empty($allowed_extensions)
            ? $allowed_extensions
            : (!empty($image_extensions) ? $image_extensions : array('jpg', 'jpeg', 'png', 'gif'));
        if (!in_array($extension, $effective_extensions)) {
            @unlink($data['tmp_name']);
            return $this->failure($this->modx->lexicon('ticket_err_file_ext'));
        } elseif (in_array($extension, $image_extensions)) {
            $type = 'image';
        } else {
            $type = $extension;
        }

        $path = '0/';
        $filename = !empty($properties['imageNameType']) && $properties['imageNameType'] == 'friendly'
            && $this->class == 'tickets3\\Model\\Ticket'
            ? $this->ticket->cleanAlias($data['name'])
            : $data['hash'] . '.' . $extension;
        if (strpos($filename, '.' . $extension) === false) {
            $filename .= '.' . $extension;
        }
        // Check for existing file
        $where = $this->modx->newQuery($this->classKey, array('class' => $this->class));
        if (!empty($this->ticket->id)) {
            $where->andCondition(array('parent:IN' => array(0, $this->ticket->id)));
        } else {
            $where->andCondition(array('parent' => 0));
        }
        $where->andCondition(array('file' => $filename, 'OR:hash:=' => $data['hash']), null, 1);
        if ($this->countVisibleFiles($where)) {
            @unlink($data['tmp_name']);

            return $this->failure($this->modx->lexicon('ticket_err_file_exists', array('file' => $data['name'])));
        }

        // Check for files limit
        if ($filesLimit = $this->modx->getOption('tickets3.max_files_upload')) {
            $where = $this->modx->newQuery($this->classKey, array('class' => $this->class));
            if (!empty($this->ticket->id)) {
                $where->andCondition(array('parent:IN' => array(0, $this->ticket->id)));
            } else {
                $where->andCondition(array('parent' => 0));
            }
            $where->andCondition(array('createdby' => $this->modx->user->id));
            if ($this->countVisibleFiles($where) >= $filesLimit) {
                @unlink($data['tmp_name']);

                return $this->failure($this->modx->lexicon('ticket_err_files_limit', array('limit' => $filesLimit)));
            }
        }

        /** @var \tickets3\Model\TicketFile $uploaded_file */
        $uploaded_file = $this->modx->newObject('tickets3\\Model\\TicketFile', array(
            'parent' => empty($this->ticket->id) ? 0 : $this->ticket->id,
            'name' => $data['name'],
            'file' => $filename,
            'path' => $path,
            'source' => $this->mediaSource->get('id'),
            'type' => $type,
            'createdon' => date('Y-m-d H:i:s'),
            'createdby' => $this->modx->user->id,
            // thumb is NOT NULL without a default: leaving it unset
            // makes the insert fail outright on strict-mode MySQL.
            'thumb' => '',
            'deleted' => 0,
            'hash' => $data['hash'],
            'size' => $data['size'],
            'class' => $this->class,
            'properties' => $data['properties'],
        ));

        $this->mediaSource->createContainer($uploaded_file->get('path'), '/');
        $this->mediaSource->errors = array();
        $upload = false;
        try {
            if ($this->mediaSource instanceof \MODX\Revolution\Sources\modFileMediaSource) {
                $upload = $this->mediaSource->createObject(
                    $uploaded_file->get('path'),
                    $uploaded_file->get('file'),
                    file_get_contents($data['tmp_name'])
                );
            } else {
                $data['name'] = $filename;
                $upload = $this->mediaSource->uploadObjectsToContainer($uploaded_file->get('path'), array($data));
            }
        } finally {
            @unlink($data['tmp_name']);
        }

        if (!$upload) {
            $this->modx->log(
                \MODX\Revolution\modX::LOG_LEVEL_ERROR,
                '[Tickets3] Could not save file: ' . print_r($this->mediaSource->getErrors(), true)
            );

            return $this->failure($this->modx->lexicon('ticket_err_file_save'));
        }

        $objectPath = $uploaded_file->get('path') . $uploaded_file->get('file');
        $uploaded_file->set('url', $this->mediaSource->getObjectUrl($objectPath));
        if (!$uploaded_file->save()) {
            // TicketFile::save() moves 0/{file} into {parent}/ before INSERT.
            $currentPath = $uploaded_file->get('path') . $uploaded_file->get('file');
            $paths = array($currentPath);
            if ($currentPath !== $objectPath) {
                $paths[] = $objectPath;
            }
            $removed = false;
            foreach ($paths as $path) {
                if ($this->mediaSource->removeObject($path)) {
                    $removed = true;
                }
            }
            if (!$removed) {
                $this->modx->log(
                    \MODX\Revolution\modX::LOG_LEVEL_ERROR,
                    '[Tickets3] Could not remove unsaved upload at "' . $currentPath . '"'
                );
            }
            $this->modx->log(
                \MODX\Revolution\modX::LOG_LEVEL_ERROR,
                '[Tickets3] Could not save uploaded file row'
            );

            return $this->failure($this->modx->lexicon('ticket_err_file_save'));
        }
        $uploaded_file->generateThumbnails($this->mediaSource);
        Gallery3xSync::syncFile($this->modx, $uploaded_file);

        return $this->success('', $uploaded_file);
    }


    /**
     * @return array|bool
     */
    public function handleFile()
    {
        $name = '';
        $tf = '';
        // Only real HTTP uploads are accepted here. Fetching local
        // files or URLs based on a request property would allow
        // reading arbitrary files (config, /etc/passwd) and SSRF.
        if (!empty($_FILES['file']) && is_uploaded_file($_FILES['file']['tmp_name'])) {
            $name = preg_replace('/[\x00-\x1F\x7F"\'<>`]/', '_', basename($_FILES['file']['name']));
            $tf = $_FILES['file']['tmp_name'];
        }

        clearstatcache(true, $tf);
        if ($name !== '' && $tf !== '' && is_file($tf) && ($size = filesize($tf))) {
            $res = fopen($tf, 'r');
            $hash = sha1(fread($res, 8192));
            fclose($res);
            $data = array(
                'name' => $name,
                'tmp_name' => $tf,
                'hash' => $hash,
                'size' => $size,
                'properties' => array(
                    'size' => $size,
                ),
            );
            $info = @getimagesize($tf);
            if (is_array($info)) {
                $data['properties'] = array_merge(
                    $data['properties'],
                    array(
                        'width' => $info[0],
                        'height' => $info[1],
                        'bits' => $info['bits'],
                        'mime' => $info['mime'],
                    )
                );
            }
            $formKey = (string)$this->getProperty('form_key');
            if (preg_match('/^[a-f0-9]{32}$/', $formKey)) {
                $data['properties']['form_key'] = $formKey;
            }

            return $data;
        }

        if ($tf !== '' && is_file($tf)) {
            @unlink($tf);
        }

        return false;
    }
}
