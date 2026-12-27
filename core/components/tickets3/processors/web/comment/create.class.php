<?php

namespace Tickets3\Processors\Web\Comment;

class Create extends \MODX\Revolution\Processors\Model\CreateProcessor
{
    /** @var \tickets3\Model\TicketComment $object */
    public $object;
    public $objectType = 'TicketComment';
    public $classKey = 'tickets3\Model\TicketComment';
    public $languageTopics = array('tickets3:default');
    public $permission = 'comment_save';
    public $beforeSaveEvent = 'OnBeforeCommentSave';
    public $afterSaveEvent = 'OnCommentSave';
    /** @var TicketThread $thread */
    private $thread;
    private $guest = false;
    private $pendingFormKey = '';


    /**
     * @return bool
     */
    public function checkPermissions()
    {
        // Guest mode is decided by the server-side Tickets3 config
        // (snippet properties of the initialized service), never by
        // a request property: an authenticated user can never bypass
        // the comment_save permission by sending allowGuest=1.
        $isGuestRequest = !$this->modx->user->isAuthenticated($this->modx->context->key);
        $this->guest = $isGuestRequest && $this->configAllowsGuest();
        $this->unsetProperty('allowGuest');
        $this->unsetProperty('allowGuestEdit');
        $this->unsetProperty('captcha');

        return !empty($this->permission) && !$this->guest
            ? $this->modx->hasPermission($this->permission)
            : true;
    }


    /**
     * Server-side Tickets3 configuration value: the already initialized
     * service config first (action.php/snippet flow), then the thread
     * properties persisted by the snippet on render. Request
     * properties are never consulted for these keys.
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
        $threadName = $this->getProperty('thread');
        if ($threadName) {
            $thread = $this->modx->getObject('tickets3\Model\TicketThread', array('name' => $threadName));
            if ($thread) {
                $properties = $thread->get('properties');
                if (is_array($properties) && array_key_exists($key, $properties)) {
                    return $properties[$key];
                }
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
     * @return \Tickets3\Service\Comments|null
     */
    private function guestComments()
    {
        $tickets3 = $this->modx->getService(
            'tickets3',
            'Tickets3',
            $this->modx->getOption(
                'tickets3.core_path',
                null,
                $this->modx->getOption('core_path') . 'components/tickets3/'
            ) . 'model/tickets3/'
        );
        if (!$tickets3 instanceof \Tickets3\Tickets3) {
            return null;
        }

        return new \Tickets3\Service\Comments($tickets3);
    }

    /**
     * @return bool|string
     */
    private function guestAntispam()
    {
        $comments = $this->guestComments();
        if (!$comments) {
            return $this->modx->lexicon('tickets3_err_unknown');
        }
        $data = $this->getProperties();
        if (
            $comments->guestHoneypotTripped($data)
            || $comments->guestHoneypotKeyInvalid((string)$this->getProperty('form_key'))
        ) {
            return $this->modx->lexicon('ticket_comment_err_guest_rejected');
        }
        $limitMessage = $comments->guestRateLimitMessage();
        if ($limitMessage !== '') {
            return $limitMessage;
        }
        foreach (array_keys($this->getProperties()) as $field) {
            if (is_string($field) && preg_match('/^hp_[a-f0-9]{8}$/', $field)) {
                $this->unsetProperty($field);
            }
        }

        return true;
    }


    /**
     * @return bool|null|string
     */
    public function beforeSet()
    {
        $this->pendingFormKey = (string)$this->getProperty('form_key');
        if ($this->guest) {
            $guard = $this->guestAntispam();
            if ($guard !== true) {
                return $guard;
            }
        }
        $tid = $this->getProperty('thread');
        if (
            !$this->thread = $this->modx->getObject(
                'tickets3\Model\TicketThread',
                array('name' => $tid, 'deleted' => 0, 'closed' => 0)
            )
        ) {
            return $this->modx->lexicon('ticket_err_wrong_thread');
        } elseif ($pid = $this->getProperty('parent')) {
            if (
                !$this->modx->getObject(
                    'tickets3\Model\TicketComment',
                    array('id' => $pid, 'published' => 1, 'deleted' => 0)
                )
            ) {
                return $this->modx->lexicon('ticket_comment_err_parent');
            }
        }

        // Required fields from server-side config, never from the request
        $requiredFields = array_map('trim', explode(',', (string)$this->tickets3ConfigValue(
            'requiredFields',
            'name,email'
        )));
        foreach ($requiredFields as $field) {
            $value = $this->modx->stripTags(\Tickets3\Tickets3::trimScalar($this->getProperty($field)));
            if (empty($value)) {
                $this->addFieldError($field, $this->modx->lexicon('field_required'));
            } elseif ($field == 'email' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                $this->setProperty('email', '');
                $this->addFieldError($field, $this->modx->lexicon('ticket_comment_err_email'));
            } else {
                if ($field == 'email') {
                    $value = strtolower($value);
                }
                $this->setProperty($field, $value);
            }
        }
        // Email is validated unconditionally when present, even if a
        // tampered requiredFields list tried to skip it above.
        $email = \Tickets3\Tickets3::trimScalar($this->getProperty('email'));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->setProperty('email', '');
            $this->addFieldError('email', $this->modx->lexicon('ticket_comment_err_email'));
        }
        if (!$text = \Tickets3\Tickets3::trimScalar($this->getProperty('text'))) {
            return $this->modx->lexicon('ticket_comment_err_empty');
        }

        // Validate additional comment fields declared in the snippet.
        $threadProps = $this->thread->get('properties');
        if (is_array($threadProps) && isset($threadProps['fields'])) {
            $fieldsRaw = $threadProps['fields'];
        } else {
            $fieldsRaw = $this->tickets3ConfigValue('fields', '');
        }
        if (is_string($fieldsRaw) && $fieldsRaw !== '') {
            $fields = json_decode($fieldsRaw, true);
            if (is_array($fields)) {
                foreach ($fields as $field) {
                    if (empty($field['name'])) {
                        continue;
                    }
                    $name = (string)$field['name'];
                    if (!empty($field['required'])) {
                        $props = $this->getProperty('properties');
                        $value = (is_array($props) && isset($props[$name])) ? $props[$name] : '';
                        if (\Tickets3\Tickets3::trimScalar($value) === '') {
                            $this->addFieldError('properties[' . $name . ']', $this->modx->lexicon('field_required'));
                        }
                    }
                }
            }
        }
        if (!$this->getProperty('email') && $this->modx->user->isAuthenticated($this->modx->context->key)) {
            return $this->modx->lexicon('ticket_comment_err_no_email');
        }

        // Comment values
        $date = date('Y-m-d H:i:s');
        $customDate = \Tickets3\Tickets3::trimScalar($this->getProperty('date', ''));
        $this->unsetProperty('date');
        if ($customDate !== '') {
            // Import/mgr only: group name is spoofable on frontend
            $canSetDate = (bool)$this->modx->user->get('sudo')
                || $this->modx->user->hasSessionContext('mgr');
            if (!$canSetDate) {
                return $this->modx->lexicon('ticket_err_access_denied');
            }
            $dt = \DateTime::createFromFormat('Y-m-d H:i:s', $customDate);
            $errors = \DateTime::getLastErrors();
            $valid = $dt instanceof \DateTime
                && $dt->format('Y-m-d H:i:s') === $customDate
                && empty($errors['warning_count'])
                && empty($errors['error_count']);
            if (!$valid) {
                return $this->modx->lexicon('ticket_err_form');
            }
            $date = $customDate;
        }

        // Publication is decided solely by server-side autoPublish
        // config. The request value is never honored, and neither is
        // the comment_publish permission: it ships in the default
        // member policies, so consulting it here would let every
        // member bypass moderation. Moderators publish via the mgr
        // processors. Tickets3::saveComment() computes the same value
        // from the same config, so the action.php flow is unchanged.
        $autoPublish = $this->guest
            ? !empty($this->tickets3ConfigValue('autoPublishGuest'))
            : !empty($this->tickets3ConfigValue('autoPublish'));
        $this->setProperty('published', (bool)$autoPublish);
        unset($this->properties['rating'], $this->properties['rating_plus'], $this->properties['rating_minus']);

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

        // Restrict to declared additional fields when a fields config is
        // present, so arbitrary request keys cannot be persisted.
        $threadProps = $this->thread->get('properties');
        $fieldsRaw = (is_array($threadProps) && isset($threadProps['fields']))
            ? $threadProps['fields']
            : $this->tickets3ConfigValue('fields', '');
        if (is_string($fieldsRaw) && $fieldsRaw !== '') {
            $declared = array();
            $decoded = json_decode($fieldsRaw, true);
            if (is_array($decoded)) {
                foreach ($decoded as $f) {
                    if (!empty($f['name'])) {
                        $declared[(string)$f['name']] = $f;
                    }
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
            }
        }
        if (!$this->getProperty('published')) {
            $add['was_published'] = false;
        }
        $ip = $this->modx->request->getClientIp();
        $this->setProperties(array(
            'text' => $text,
            'thread' => $this->thread->id,
            'ip' => $ip['ip'],
            'createdon' => $date,
            'createdby' => $this->modx->user->isAuthenticated($this->modx->context->key)
                ? $this->modx->user->id
                : 0,
            'editedon' => '',
            'editedby' => 0,
            'deleted' => 0,
            'deletedon' => '',
            'deletedby' => 0,
            'properties' => $add,
        ));
        $this->unsetProperty('action');
        $this->unsetProperty('raw');

        return parent::beforeSet();
    }


    /**
     * @return bool|null|string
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
                . 'TicketCommentCreateProcessor.');
            return $this->modx->lexicon('tickets3_err_unknown');
        }
        if (!$this->modx->getObject('MODX\Revolution\modSnippet', array('name' => 'Jevix'))) {
            $this->modx->log(\MODX\Revolution\modX::LOG_LEVEL_ERROR, '[Tickets3] Could not load Jevix snippet in '
                . 'TicketCommentCreateProcessor.');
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

        /** @var TicketThread|null $thread */
        $thread = $this->object->getOne('Thread');
        if ($thread) {
            /** @var Ticket|null $ticket */
            $ticket = $thread->getOne('Ticket');
            if ($ticket) {
                /** @var Tickets3Section|null $section */
                $section = $ticket->getOne('Section');
                if ($section) {
                    $sectionProperties = $section->get('properties');
                    $ratings = is_array($sectionProperties) ? ($sectionProperties['ratings'] ?? null) : null;
                    if (isset($ratings['min_comment_create']) && $ratings['min_comment_create'] !== '') {
                        if (
                            $profile = $this->modx->getObject(
                                'tickets3\Model\TicketAuthor',
                                $this->object->get('createdby')
                            )
                        ) {
                            $min = (float)$ratings['min_comment_create'];
                            $rating = $profile->get('rating');
                            if ($rating < $min) {
                                return $this->modx->lexicon('ticket_err_rating_comment', array('rating' => $min));
                            }
                        }
                    }
                }
            }
        }

        return true;
    }


    /**
     * @return bool
     */
    public function afterSave()
    {
        if ($this->object->get('published')) {
            $this->thread->fromArray(array(
                'comment_last' => $this->object->get('id'),
                'comment_time' => $this->object->get('createdon'),
            ));
            $this->thread->save();
        }

        if ($this->guest) {
            if (!isset($_SESSION['TicketComments'])) {
                $_SESSION['TicketComments'] = array('ids' => array());
            }
            $_SESSION['TicketComments']['name'] = $this->object->get('name');
            $_SESSION['TicketComments']['email'] = $this->object->get('email');
            $_SESSION['TicketComments']['ids'][$this->object->get('id')] = 1;
            $comments = $this->guestComments();
            if ($comments) {
                $comments->rememberGuestComment();
            }
        }

        $this->thread->updateCommentsCount();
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
        $formKey = $this->pendingFormKey;
        $ids = array();
        $files = $this->modx->getIterator('tickets3\Model\TicketFile', array(
            'class' => 'tickets3\Model\TicketComment',
            'parent' => 0,
            'createdby' => $this->modx->user->id,
        ));
        foreach ($files as $file) {
            if (\tickets3\Model\TicketFile::pendingBelongsToForm($file->get('properties'), $formKey)) {
                $ids[] = (int)$file->get('id');
            }
        }
        if (!$ids) {
            return 0;
        }

        return \tickets3\Model\TicketFile::attachFilesToObject(
            $this->modx,
            'tickets3\Model\TicketComment',
            array('id:IN' => $ids),
            (int)$this->object->get('id'),
            $this->object,
            array('raw', 'text')
        );
    }
}
