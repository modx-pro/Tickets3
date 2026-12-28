<?php

namespace Tickets3\Processors\Web\Comment;

class Update extends \MODX\Revolution\Processors\Model\UpdateProcessor
{
    /** @var \tickets3\Model\TicketComment $object */
    public $object;
    public $objectType = 'TicketComment';
    public $classKey = 'tickets3\Model\TicketComment';
    public $languageTopics = array('tickets3:default');
    public $permission = 'comment_save';
    public $beforeSaveEvent = 'OnBeforeCommentSave';
    public $afterSaveEvent = 'OnCommentSave';
    private $guest = false;
    /** @var \tickets3\Model\TicketThread|null */
    private $thread = null;


    /**
     * @return bool
     */
    public function checkPermissions()
    {
        // Guest mode from server-side Tickets3 config only (see the
        // create processor): authenticated users always need the
        // comment_save permission.
        $isGuestRequest = !$this->modx->user->isAuthenticated($this->modx->context->key);
        $this->guest = $isGuestRequest && $this->configAllowsGuest();

        return !empty($this->permission) && !$this->guest
            ? $this->modx->hasPermission($this->permission)
            : true;
    }


    /**
     * Server-side Tickets3 configuration value (see the create
     * processor): initialized service config first, then the thread
     * properties persisted by the snippet. Never request properties.
     *
     * @param string $key
     * @param mixed $default
     *
     * @return mixed
     */
    private function tickets3ConfigValue($key, $default = null)
    {
        // Thread properties first (persisted by the snippet at render
        // time from server-side config): the container-provided
        // Tickets3 instance carries constructor defaults only, so its
        // allowGuest=false would shadow the snippet configuration.
        $thread = $this->thread;
        if (!$thread) {
            $threadName = $this->getProperty('thread');
            if ($threadName) {
                $thread = $this->modx->getObject('tickets3\Model\TicketThread', array('name' => $threadName));
            }
        }
        if ($thread) {
            $properties = $thread->get('properties');
            if (is_array($properties) && array_key_exists($key, $properties)) {
                return $properties[$key];
            }
        }

        $Tickets3 = $this->modx->getService('tickets3');
        if ($Tickets3 instanceof \Tickets3\Tickets3 && array_key_exists($key, $Tickets3->config)) {
            return $Tickets3->config[$key];
        }

        return $default;
    }


    /**
     * @return bool
     */
    private function configAllowsGuest()
    {
        return !empty($this->tickets3ConfigValue('allowGuest'));
    }


    /**
     * @return bool|null|string
     */
    public function beforeSet()
    {
        $time = time() - strtotime($this->object->get('createdon'));
        $ip = $this->modx->request->getClientIp();

        $this->thread = $this->modx->getObject('tickets3\Model\TicketThread', (int)$this->object->get('thread'));
        $threadName = $this->getProperty('thread');
        $hasThreadName = is_scalar($threadName) && (string)$threadName !== '';
        if (
            !$this->thread
            || $this->thread->get('deleted')
            || $this->thread->get('closed')
            || ($hasThreadName && (string)$threadName !== (string)$this->thread->get('name'))
        ) {
            return $this->modx->lexicon('ticket_err_wrong_thread');
        }

        // Ownership checks are independent of the reply/time/state
        // checks below: the previous elseif chain let the guest
        // branch skip all of them.
        $authenticated = $this->modx->user->isAuthenticated($this->modx->context->key);
        if ($authenticated) {
            if ($this->object->get('createdby') != $this->modx->user->id) {
                return $this->modx->lexicon('ticket_comment_err_wrong_user');
            }
        } else {
            $configAllowsGuestEdit = !empty($this->tickets3ConfigValue('allowGuest'))
                && !empty($this->tickets3ConfigValue('allowGuestEdit'));
            if (!$configAllowsGuestEdit) {
                return $this->modx->lexicon('ticket_comment_err_guest_edit');
            } elseif (!isset($_SESSION['TicketComments']['ids'][$this->object->get('id')])) {
                // Same ownership proof Tickets3::getComment() requires:
                // this session created the comment (IP alone is shared).
                return $this->modx->lexicon('ticket_comment_err_wrong_user');
            } elseif ($this->object->get('ip') != $ip['ip']) {
                return $this->modx->lexicon('ticket_comment_err_wrong_guest_ip');
            }
        }
        if ($this->modx->getCount('tickets3\Model\TicketComment', array('parent' => $this->object->get('id')))) {
            return $this->modx->lexicon('ticket_comment_err_has_replies');
        } elseif ($time >= $this->modx->getOption('tickets3.comment_edit_time', null, 600)) {
            return $this->modx->lexicon('ticket_comment_err_no_time');
        } elseif ($this->object->get('deleted')) {
            return $this->modx->lexicon('ticket_err_deleted_comment');
        } elseif (!$this->object->get('published')) {
            return $this->modx->lexicon('ticket_err_unpublished_comment');
        }

        // Required fields from server-side config, never from the request
        $requiredFields = array_map('trim', explode(',', (string)$this->tickets3ConfigValue(
            'requiredFields',
            'name,email'
        )));
        foreach ($requiredFields as $field) {
            $value = $this->modx->stripTags(\Tickets3\Tickets3::trimScalar($this->getProperty($field)));
            if (empty($value)) {
                $value = $this->object->get($field);
            }
            if ($field == 'email' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                $this->setProperty('email', '');
                $this->addFieldError($field, $this->modx->lexicon('ticket_comment_err_email'));
            } else {
                if ($field == 'email') {
                    $value = strtolower($value);
                }
                $this->setProperty($field, $value);
            }
        }

        // Email is validated unconditionally when present (see create).
        $email = \Tickets3\Tickets3::trimScalar($this->getProperty('email'));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->setProperty('email', '');
            $this->addFieldError('email', $this->modx->lexicon('ticket_comment_err_email'));
        }
        if (!$text = \Tickets3\Tickets3::trimScalar($this->getProperty('text'))) {
            return $this->modx->lexicon('ticket_comment_err_empty');
        }
        if (!$this->getProperty('email') && $this->modx->user->isAuthenticated($this->modx->context->key)) {
            return $this->modx->lexicon('ticket_comment_err_no_email');
        }

        // Additional properties: service request fields must never be
        // persisted in the comment properties JSON (they are not part
        // of the schema, so the generic loop below would keep them).
        $this->properties = \Tickets3\Tickets3::filterCommentServiceKeys($this->properties);
        $properties = $this->getProperties();
        $add = array();
        $meta = $this->modx->getFieldMeta('tickets3\Model\TicketComment');
        if (isset($properties['properties']) && is_array($properties['properties'])) {
            foreach ($properties['properties'] as $pk => $pv) {
                if (!is_scalar($pv)) {
                    continue;
                }
                $add[(string)$pk] = $this->modx->stripTags($pv);
            }
            unset($properties['properties']);
        }
        foreach ($properties as $k => $v) {
            if (!isset($meta[$k]) && is_scalar($v)) {
                $add[$k] = $this->modx->stripTags($v);
            }
        }

        // Restrict to declared additional fields when configured. The
        // fields config lives on the thread (persisted by the snippet),
        // not on the comment row.
        $fieldsRaw = $this->tickets3ConfigValue('fields', '');
        if (is_string($fieldsRaw) && $fieldsRaw !== '') {
            $decoded = json_decode($fieldsRaw, true);
            if (is_array($decoded)) {
                $declared = array();
                foreach ($decoded as $f) {
                    if (!empty($f['name'])) {
                        $declared[(string)$f['name']] = $f;
                    }
                }
                if ($declared) {
                    foreach (array_keys($add) as $k) {
                        if (!isset($declared[$k])) {
                            unset($add[$k]);
                        }
                    }
                    // Type validation for number/rating fields.
                    foreach ($declared as $name => $f) {
                        $type = $f['type'] ?? 'text';
                        if (($type === 'number' || $type === 'rating') && isset($add[$name]) && $add[$name] !== '' && !is_numeric($add[$name])) {
                            $this->addFieldError('properties[' . $name . ']', $this->modx->lexicon('field_invalid'));
                            unset($add[$name]);
                        } elseif (($type === 'number' || $type === 'rating') && isset($add[$name]) && $add[$name] !== '') {
                            $value = floatval($add[$name]);
                            if (isset($f['min']) && $value < floatval($f['min'])) {
                                $this->addFieldError('properties[' . $name . ']', $this->modx->lexicon('field_invalid'));
                                unset($add[$name]);
                            } elseif (isset($f['max']) && $value > floatval($f['max'])) {
                                $this->addFieldError('properties[' . $name . ']', $this->modx->lexicon('field_invalid'));
                                unset($add[$name]);
                            }
                        }
                    }
                    // Unchecked checkboxes are not submitted by the browser;
                    // record an explicit 0 so the edit clears a previous value.
                    foreach ($declared as $name => $f) {
                        $type = $f['type'] ?? 'text';
                        if ($type === 'checkbox' && !array_key_exists($name, $add)) {
                            $add[$name] = 0;
                        }
                    }
                }
            }
        }

        // Merge with what the comment already carries: a plain text
        // edit must not drop earlier custom fields (or was_published).
        // Legacy rows may already contain service keys - drop them
        // here so an edit cleans them instead of keeping them forever.
        $oldProperties = $this->object->get('properties');
        if (!is_array($oldProperties)) {
            $decoded = is_string($oldProperties) ? json_decode($oldProperties, true) : null;
            $oldProperties = is_array($decoded) ? $decoded : array();
        }
        $oldProperties = \Tickets3\Tickets3::filterCommentServiceKeys($oldProperties);

        // Required additional fields on edit. The fields config lives on
        // the thread (persisted by the snippet), not on the comment row.
        $fieldsRaw = $this->tickets3ConfigValue('fields', '');
        if (is_string($fieldsRaw) && $fieldsRaw !== '') {
            $decoded = json_decode($fieldsRaw, true);
            if (is_array($decoded)) {
                foreach ($decoded as $f) {
                    if (empty($f['name']) || empty($f['required'])) {
                        continue;
                    }
                    $name = (string)$f['name'];
                    $value = $add[$name] ?? ($oldProperties[$name] ?? '');
                    if (\Tickets3\Tickets3::trimScalar($value) === '') {
                        $this->addFieldError('properties[' . $name . ']', $this->modx->lexicon('field_required'));
                    }
                }
            }
        }

        $this->properties = array(
            'text' => $text,
            'name' => $this->getProperty('name'),
            'email' => $this->getProperty('email'),
            'properties' => array_replace($oldProperties, $add),
        );
        $this->unsetProperty('raw');

        return parent::beforeSet();
    }


    /**
     * @return bool|string
     */
    public function beforeSave()
    {
        /** @var Tickets3 $Tickets3 */
        $Tickets3 = $this->modx->getService('tickets3', 'Tickets3', $this->modx->getOption(
            'tickets3.core_path',
            null,
            $this->modx->getOption('core_path') . 'components/tickets3/'
        ) . 'model/tickets3/');
        if (!($Tickets3 instanceof \Tickets3\Tickets3)) {
            $this->modx->log(\MODX\Revolution\modX::LOG_LEVEL_ERROR, '[Tickets3] Could not load Tickets3 service in '
                . 'TicketCommentUpdateProcessor.');
            return $this->modx->lexicon('tickets3_err_unknown');
        }
        if (!$this->modx->getObject('MODX\Revolution\modSnippet', array('name' => 'Jevix'))) {
            $this->modx->log(\MODX\Revolution\modX::LOG_LEVEL_ERROR, '[Tickets3] Could not load Jevix snippet in '
                . 'TicketCommentUpdateProcessor.');
            return $this->modx->lexicon('err_no_jevix');
        }

        $text = (string)$this->getProperty('text');
        $cleanText = trim($Tickets3->Jevix($text, 'Comment'));
        if (empty($cleanText)) {
            return $this->modx->lexicon('ticket_comment_err_empty');
        }

        $this->object->fromArray(array(
            'text' => $cleanText,
            'raw' => $text,
        ));

        $this->object->fromArray(array(
            'editedon' => time(),
            'editedby' => $this->modx->user->isAuthenticated($this->modx->context->key)
                ? $this->modx->user->id
                : 0,
        ));

        if ($this->guest) {
            $_SESSION['TicketComments']['name'] = $this->object->get('name');
            $_SESSION['TicketComments']['email'] = $this->object->get('email');
        }

        return parent::beforeSave();
    }


    /**
     * @return bool
     */
    public function afterSave()
    {
        $this->object->clearTicketCache();
        $this->processFiles();
        return parent::afterSave();
    }

    /**
     * Add uploaded files to comment
     *
     * @return bool|int
     */
    public function processFiles()
    {
        return \tickets3\Model\TicketFile::attachFilesToObject(
            $this->modx,
            'tickets3\Model\TicketComment',
            array('parent' => $this->object->id, 'createdby' => $this->modx->user->id),
            (int)$this->object->id,
            $this->object,
            array('raw', 'text')
        );
    }
}
