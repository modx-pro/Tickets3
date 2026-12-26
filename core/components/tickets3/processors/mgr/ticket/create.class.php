<?php

namespace Tickets3\Processors\Mgr\Ticket;

/**
 * @phpstan-consistent-constructor
 */
class Create extends \MODX\Revolution\Processors\Resource\Create
{
    /** @var \tickets3\Model\Ticket $object */
    public $object;
    public $classKey = 'tickets3\Model\Ticket';
    public $permission = 'ticket_save';
    public $languageTopics = array('access', 'resource', 'tickets3:default');
    /** @var Tickets3Section $parentResource */
    public $parentResource;
    private $published = null;
    private $sendEmails = false;

    /**
     * MODX 3 resolves derivative resource processors by class_key
     * ({ClassKey}CreateProcessor in the model namespace); pin the
     * instance to this processor class instead.
     */
    public static function getInstance(
        \MODX\Revolution\modX $modx,
        $className,
        $properties = []
    ): \MODX\Revolution\Processors\Model\CreateProcessor {
        return new static($modx, $properties);
    }



    /**
     * MODX 3 Resource\Create builds the object from the class_key
     * request property (default modDocument); pin ours so mgr
     * forms that omit it still create a Ticket.
     *
     * @return bool|string
     */
    public function initialize()
    {
        $this->setDefaultProperties(array('class_key' => 'tickets3\\Model\\Ticket'));

        return parent::initialize();
    }


    /**
     * @return array|null|string
     */
    public function beforeSet()
    {
        $this->published = $this->getProperty('published', null);
        if ($this->published && !$this->modx->hasPermission('ticket_publish')) {
            return $this->modx->lexicon('ticket_err_publish');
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
        $this->unsetProperty('action');

        return $set;
    }


    /**
     * @return mixed
     */
    public function setFieldDefaults()
    {
        $set = parent::setFieldDefaults();

        // Ticket properties
        $properties = $this->modx->context->key == 'mgr'
            ? $this->getProperty('properties')
            : $this->parentResource->getProperties();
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

        $createdon = time();
        // Redefine main parameters if we are not in the manager
        if ($this->modx->context->key == 'mgr') {
            $template = $this->getProperty('template');
            $hidemenu = $this->getProperty('hidemenu');
            $show_in_tree = $this->getProperty('show_in_tree');
            $createdby = $this->getProperty('createdby');
            $published = $this->getProperty('published');
            $publishedon = $this->getProperty('publishedon', $createdon);
            $publishedby = $this->getProperty('publishedby', $createdby);
        } else {
            $template = $properties['template'];
            $hidemenu = $properties['hidemenu'];
            $show_in_tree = $properties['show_in_tree'];
            $createdby = $this->modx->user->id;
            $published = $this->published;
            $publishedon = $this->published
                ? $createdon
                : 0;
            $publishedby = $this->modx->user->id;
        }
        if (empty($template)) {
            $template = $this->modx->context->getOption(
                'tickets3.default_template',
                $this->modx->context->getOption('default_template')
            );
        }

        $tmp = array(
            'disable_jevix' => !empty($properties['disable_jevix']),
            'process_tags' => !empty($properties['process_tags']),
        );
        if (empty($published)) {
            $tmp['was_published'] = false;
        } else {
            $this->sendEmails = true;
        }
        // Set properties
        $this->setProperties(array(
            'class_key' => 'tickets3\Model\Ticket',
            'published' => $published,
            'createdby' => $createdby,
            'createdon' => $createdon,
            'publishedby' => $publishedby,
            'publishedon' => $publishedon,
            'syncsite' => 0,
            'template' => $template,
            'introtext' => $introtext,
            'hidemenu' => $hidemenu,
            'show_in_tree' => $show_in_tree,
            'properties' => array('tickets3' => $tmp),
        ));

        return $set;
    }


    /**
     * @return string
     */
    public function prepareAlias()
    {
        $alias = parent::prepareAlias();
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
     * @return bool|null|string
     */
    public function checkParentPermissions()
    {
        $parentId = intval($this->getProperty('parent'));
        if ($parentId > 0) {
            $sections = $this->getProperty('sections');
            if (!empty($sections) && !in_array($parentId, $sections)) {
                return $this->modx->lexicon('ticket_err_wrong_parent');
            }
            $this->parentResource = $this->modx->getObject('tickets3\Model\Tickets3Section', $parentId);
            if ($this->parentResource) {
                if ($this->parentResource->get('class_key') != 'tickets3\Model\Tickets3Section') {
                    return $this->modx->lexicon('ticket_err_wrong_parent');
                } elseif (!$this->parentResource->checkPolicy(array('section_add_children' => true))) {
                    return $this->modx->lexicon('ticket_err_wrong_parent');
                }
            } else {
                return $this->modx->lexicon('resource_err_nfs', array('id' => $parentId));
            }
        } else {
            return $this->modx->lexicon('ticket_err_access_denied');
        }

        return true;
    }


    /**
     * @return bool|null|string
     */
    public function beforeSave()
    {
        if ($this->getProperty('published')) {
            /** @var Tickets3Section|null $section */
            $section = $this->modx->getObject('tickets3\Model\Tickets3Section', $this->object->get('parent'));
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

        return true;
    }


    /**
     * @return mixed
     */
    public function afterSave()
    {
        $uri = $this->object->get('uri');
        $new_uri = str_replace('%id', $this->object->get('id'), $uri);
        if ($uri != $new_uri) {
            $this->object->set('uri', $new_uri);
            $this->object->save();
        }

        // Updating resourceMap before OnDocSaveForm event
        $results = $this->modx->cacheManager->generateContext(
            $this->object->context_key,
            array('cache_context_settings' => false)
        );
        if (is_array($results)) {
            if (isset($results['resourceMap'])) {
                $this->modx->context->resourceMap = $results['resourceMap'];
            }
            if (isset($results['aliasMap'])) {
                $this->modx->context->aliasMap = $results['aliasMap'];
            }
        }

        if ($this->sendEmails && $this->modx->context->key == 'mgr') {
            $this->sendTicketMails();
        }

        return parent::afterSave();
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
     * @return bool
     */
    public function clearCache()
    {
        $clear = false;
        /** @var Tickets3Section|null $section */
        $section = $this->object->getOne('Section');
        if ($section) {
            $section->clearCache();
            $clear = true;
        }

        // Clear context settings
        if ($this->object->get('published')) {
            /** @var xPDOFileCache $cache */
            $cache = $this->modx->cacheManager->getCacheProvider($this->modx->getOption(
                'cache_context_settings_key',
                null,
                'context_settings'
            ));
            $key = $this->modx->context->getCacheKey();
            $cache->delete($key);
        }

        return $clear;
    }


    /**
     * @return array
     */
    public function addTemplateVariables()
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

        return parent::addTemplateVariables();
    }


    /**
     * @return mixed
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
            array('parent' => 0, 'createdby' => $this->modx->user->id),
            (int)$this->object->get('id'),
            $this->object,
            array('introtext', 'content')
        );
    }
}
