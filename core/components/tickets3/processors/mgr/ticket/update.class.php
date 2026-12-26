<?php

namespace Tickets3\Processors\Mgr\Ticket;

/**
 * @phpstan-consistent-constructor
 */
class Update extends \MODX\Revolution\Processors\Resource\Update
{
    /** @var \tickets3\Model\Ticket $object */
    public $object;
    public $classKey = 'tickets3\Model\Ticket';
    public $permission = 'ticket_save';
    public $languageTopics = array('resource', 'tickets3:default');
    private $published = null;
    private $sendEmails = false;

    /**
     * MODX 3 resolves derivative resource processors by class_key
     * ({ClassKey}UpdateProcessor in the model namespace); pin the
     * instance to this processor class instead.
     */
    public static function getInstance(\MODX\Revolution\modX $modx, $className, $properties = [])
    {
        return new static($modx, $properties);
    }



    /**
     * @return bool|null|string
     */
    public function initialize()
    {
        $primaryKey = $this->getProperty($this->primaryKeyField, false);
        if (empty($primaryKey)) {
            return $this->modx->lexicon($this->objectType . '_err_ns');
        }

        if (
            !$this->modx->getCount($this->classKey, array(
                'id' => $primaryKey,
                'class_key' => $this->classKey,
            )) && $res = $this->modx->getObject('MODX\Revolution\modResource', array('id' => $primaryKey))
        ) {
            $res->set('class_key', $this->classKey);
            $res->save();
        }

        $this->setDefaultProperties(array(
            'syncsite' => $this->modx->getOption('syncsite_default', null, 1),
        ));

        return parent::initialize();
    }


    /**
     * @return bool|null|string
     */
    public function beforeSet()
    {
        $this->published = $this->getProperty('published', null);
        if ($this->published && !$this->modx->hasPermission('ticket_publish')) {
            return $this->modx->lexicon('ticket_err_publish');
        }

        if ($this->object->createdby != $this->modx->user->id && !$this->modx->hasPermission('edit_document')) {
            return $this->modx->lexicon('ticket_err_wrong_user');
        }

        // Required fields
        $requiredFields = $this->getProperty('requiredFields', array('parent', 'pagetitle', 'content'));
        foreach ($requiredFields as $field) {
            $value = \Tickets3\Tickets3::trimScalar($this->getProperty($field));
            $this->setProperty($field, $value);
            if (empty($value) && $this->modx->context->key != 'mgr') {
                $this->addFieldError($field, $this->modx->lexicon('field_required'));
            }
        }
        if ($this->modx->context->key != 'mgr') {
            $error = $this->object->checkWebContent($this->getProperty('content'));
            if ($error !== null) {
                return $error;
            }
        }

        $set = parent::beforeSet();
        if ($this->hasErrors()) {
            return $this->modx->lexicon('ticket_err_form');
        }
        $this->setFieldDefault();
        $this->unsetProperty('action');

        return $set;
    }


    /**
     * @return bool
     */
    public function setFieldDefault()
    {
        // Ticket properties
        $properties = $this->modx->context->key == 'mgr'
            ? $this->getProperty('properties')
            : $this->object->getProperties();
        $this->unsetProperty('properties');

        // Define introtext
        $introtext = $this->getProperty('introtext');
        if (empty($introtext) && $this->modx->getOption('tickets3.auto_introtext', null, true)) {
            $introtext = $this->object->getIntroText($this->getProperty('content'), false);
        }
        if (empty($properties['disable_jevix'])) {
            $introtext = $this->object->Jevix($introtext);
            if ($introtext === false) {
                return $this->modx->lexicon('err_no_jevix');
            }
        }

        // Set properties
        if ($this->modx->context->key != 'mgr') {
            $this->unsetProperty('properties');
            $this->unsetProperty('published');
            $tmp = $this->parentResource->getProperties();
            $template = $tmp['template'];
            if (empty($template)) {
                $template = $this->modx->context->getOption(
                    'tickets3.default_template',
                    $this->modx->context->getOption('default_template')
                );
            }
            $this->setProperty('template', $template);
        }
        $this->setProperties(array(
            'class_key' => 'tickets3\Model\Ticket',
            'syncsite' => 0,
            'introtext' => $introtext,
        ));
        if ($this->modx->context->key != 'mgr' && !is_null($this->published)) {
            $this->setProperty('published', $this->published);
        }
        if ($this->modx->context->key == 'mgr') {
            $properties['disable_jevix'] = !empty($properties['disable_jevix']);
            $properties['process_tags'] = !empty($properties['process_tags']);
            $this->object->setProperties($properties, 'tickets3', true);
        }

        return true;
    }


    /**
     * @return bool
     */
    public function beforeSave()
    {
        $time = time();
        if ($this->published) {
            $properties = $this->object->getProperties();
            // First publication
            if (isset($properties['was_published']) && empty($properties['was_published'])) {
                $this->object->set('createdon', $time, 'integer');
                $this->object->set('publishedon', $time, 'integer');
                unset($properties['was_published']);
                $this->object->set('properties', $properties);
                $this->sendEmails = true;

                /** @var Tickets3Section|null $section */
                $section = $this->object->getOne('Section');
                if ($section) {
                    $ratings = $section->getProperties('ratings');
                    if (isset($ratings['min_ticket_create']) && $ratings['min_ticket_create'] !== '') {
                        if (
                            $profile = $this->modx->getObject(
                                'tickets3\Model\TicketAuthor',
                                $this->object->get('createdby')
                            )
                        ) {
                            $min = (float)$ratings['min_ticket_create'];
                            $rating = $profile->get('rating');
                            if ($rating < $min) {
                                return $this->modx->lexicon('ticket_err_rating_ticket', array('rating' => $min));
                            }
                        }
                    }
                }
            }
        }
        $this->object->set('editedby', $this->modx->user->get('id'));
        $this->object->set('editedon', $time, 'integer');

        return !$this->hasErrors();
    }


    /**
     * @return bool
     */
    public function afterSave()
    {
        $parent = parent::afterSave();
        if ($this->sendEmails && $this->modx->context->key == 'mgr') {
            $this->sendTicketMails();
        }

        return $parent;
    }


    /**
     * Call method for notify users about new ticket in section
     */
    protected function sendTicketMails()
    {
        /** @var Tickets3|null $Tickets3 */
        $Tickets3 = $this->modx->getService('tickets3');
        if ($Tickets3) {
            $Tickets3->config['tplTicketEmailBcc'] = 'tpl.Tickets3.ticket.email.bcc';
            $Tickets3->config['tplTicketEmailSubscription'] = 'tpl.Tickets3.ticket.email.subscription';
            $Tickets3->sendTicketMails($this->object->toArray());
        }
    }


    /**
     * @return mixed|string
     */
    public function checkFriendlyAlias()
    {
        $alias = parent::checkFriendlyAlias();

        if ($this->modx->context->key != 'mgr') {
            foreach ($this->modx->error->errors as $k => $v) {
                if ($v['id'] == 'alias' || $v['id'] == 'uri') {
                    unset($this->modx->error->errors[$k]);
                }
            }
        }

        return $alias;
    }


    /**
     * @return int|mixed|null|string
     */
    public function handleParent()
    {
        if ($this->modx->context->key == 'manager') {
            return parent::handleParent();
        }

        $parent = null;
        $parentId = intval($this->getProperty('parent'));
        if ($parentId > 0) {
            $sections = $this->getProperty('sections');
            if (!empty($sections) && !in_array($parentId, $sections)) {
                return $this->modx->lexicon('ticket_err_wrong_parent');
            }
            $this->parentResource = $this->modx->getObject('tickets3\Model\Tickets3Section', $parentId);
            if ($this->parentResource) {
                if ($this->parentResource->get('class_key') != 'tickets3\Model\Tickets3Section') {
                    $this->addFieldError('parent', $this->modx->lexicon('ticket_err_wrong_parent'));
                } elseif (!$this->parentResource->checkPolicy(array('section_add_children' => true))) {
                    $this->addFieldError('parent', $this->modx->lexicon('ticket_err_wrong_parent'));
                }
            } else {
                $this->addFieldError('parent', $this->modx->lexicon('resource_err_nfs', array('id' => $parentId)));
            }
        }

        return $parent;
    }


    /**
     * @return bool
     */
    public function checkPublishingPermissions()
    {
        if ($this->modx->context->key == 'mgr') {
            return parent::checkPublishingPermissions();
        }

        return true;
    }


    /**
     *
     */
    public function clearCache()
    {
        parent::clearCache();
        if (empty($this->getProperty('syncsite'))) {
            return;
        }
        /** @var Tickets3Section|null $section */
        $section = $this->object->getOne('Section');
        if ($section) {
            $section->clearCache();
        }
    }


    /**
     * @return array|mixed
     */
    public function saveTemplateVariables()
    {
        if ($this->modx->context->key != 'mgr') {
            $values = array();
            $tvs = $this->object->getMany('TemplateVars');

            /** @var modTemplateVarResource $tv */
            foreach ($tvs as $tv) {
                $values['tv' . $tv->get('id')] = $this->getProperty($tv->get('name'), $tv->get('value'));
            }

            if (!empty($values)) {
                $this->setProperties($values);
                $this->setProperty('tvs', 1);
            }
        }

        return parent::saveTemplateVariables();
    }


    /**
     * @return array
     */
    public function cleanup()
    {
        $this->processFiles();

        return parent::cleanup();
    }


    /**
     * Add uploaded files to ticket
     *
     * @return bool|int
     */
    public function processFiles()
    {
        return \tickets3\Model\TicketFile::attachFilesToObject(
            $this->modx,
            'tickets3\Model\Ticket',
            array('parent' => $this->object->id, 'createdby' => $this->modx->user->id),
            (int)$this->object->id,
            $this->object,
            array('introtext', 'content')
        );
    }
}
