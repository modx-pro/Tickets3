<?php

namespace Tickets3\Processors\Mgr\Comment;

class Update extends \MODX\Revolution\Processors\Model\UpdateProcessor
{
    /** @var \tickets3\Model\TicketComment $object */
    public $object;
    public $objectType = 'TicketComment';
    public $classKey = 'tickets3\Model\TicketComment';
    public $languageTopics = array('tickets3:default');
    public $beforeSaveEvent = 'OnBeforeCommentSave';
    public $afterSaveEvent = 'OnCommentSave';
    public $permission = 'comment_save';
    protected $old_thread = 0;


    /**
     * @return bool|null|string
     */
    public function beforeSet()
    {
        if (!$this->getProperty('name')) {
            $this->unsetProperty('name');
        }
        if (!$this->getProperty('email')) {
            $this->unsetProperty('email');
        }
        if (!\Tickets3\Tickets3::trimScalar($this->getProperty('text'))) {
            return $this->modx->lexicon('ticket_err_empty');
        }

        $this->old_thread = $this->object->get('thread');
        $parent = $this->getProperty('parent');
        // New parent is in other thread
        if ($parent != 0 && $parent != $this->object->get('parent')) {
            if ($parent = $this->modx->getObject('tickets3\Model\TicketComment', array('id' => (int)$parent))) {
                $this->setProperty('thread', $parent->get('thread'));
            }
        }
        $this->unsetProperty('action');

        // Additional comment fields from the manager edit window arrive as
        // properties[<name>]. Merge with stored values so other properties
        // (e.g. was_published) are not dropped on edit.
        $requested = $this->getProperty('properties');
        if (is_array($requested) && $requested) {
            $fieldsRaw = (string)$this->modx->getOption('tickets3.fields', null, '');
            $thread = $this->modx->getObject(
                'tickets3\\Model\\TicketThread',
                array('name' => $this->getProperty('thread'))
            );
            if ($thread) {
                $threadProps = $thread->get('properties');
                if (is_array($threadProps) && isset($threadProps['fields'])) {
                    $fieldsRaw = (string)$threadProps['fields'];
                }
            }
            $declared = array();
            $fields = json_decode($fieldsRaw, true);
            if (is_array($fields)) {
                foreach ($fields as $field) {
                    if (!empty($field['name'])) {
                        $declared[(string)$field['name']] = $field;
                    }
                }
            }
            $old = $this->object->get('properties');
            if (is_string($old)) {
                $decoded = json_decode($old, true);
                $old = is_array($decoded) ? $decoded : array();
            }
            if (!is_array($old)) {
                $old = array();
            }
            $old = \Tickets3\Tickets3::filterCommentServiceKeys($old);
            $clean = array();
            foreach ($requested as $name => $value) {
                $name = (string)$name;
                if ($declared && !isset($declared[$name])) {
                    continue;
                }
                if (!is_scalar($value)) {
                    continue;
                }
                $value = $this->modx->stripTags($value);
                if ($declared && isset($declared[$name])) {
                    $type = $declared[$name]['type'] ?? 'text';
                    if (($type === 'number' || $type === 'rating') && $value !== '' && !is_numeric($value)) {
                        $this->addFieldError('properties[' . $name . ']', $this->modx->lexicon('field_invalid'));
                        continue;
                    }
                    if (($type === 'number' || $type === 'rating') && $value !== '') {
                        $num = floatval($value);
                        if (
                            (isset($declared[$name]['min']) && $num < floatval($declared[$name]['min']))
                            || (isset($declared[$name]['max']) && $num > floatval($declared[$name]['max']))
                        ) {
                            $this->addFieldError('properties[' . $name . ']', $this->modx->lexicon('field_invalid'));
                            continue;
                        }
                    }
                }
                $clean[$name] = $value;
            }
            $this->unsetProperty('properties');
            $this->setProperty('properties', array_replace($old, $clean));
        }

        return parent::beforeSet();
    }


    /**
     * @return bool
     */
    public function beforeSave()
    {
        $text = $this->getProperty('text');

        /** @var Tickets3 $Tickets3 */
        $Tickets3 = $this->modx->getService('tickets3');
        if (!($Tickets3 instanceof \Tickets3\Tickets3)) {
            $this->modx->log(\MODX\Revolution\modX::LOG_LEVEL_ERROR, '[Tickets3] Could not load Tickets3 service in mgr '
                . 'TicketCommentUpdateProcessor.');
            return $this->modx->lexicon('tickets3_err_unknown');
        }
        if (!$this->modx->getObject('MODX\Revolution\modSnippet', array('name' => 'Jevix'))) {
            $this->modx->log(\MODX\Revolution\modX::LOG_LEVEL_ERROR, '[Tickets3] Could not load Jevix snippet in mgr '
                . 'TicketCommentUpdateProcessor.');
            return $this->modx->lexicon('err_no_jevix');
        }
        $cleanText = $Tickets3->Jevix($text, 'Comment');
        if ($cleanText === false || trim($cleanText) === '') {
            return $this->modx->lexicon('err_no_jevix');
        }
        $this->object->fromArray(array(
            'editedon' => time(),
            'editedby' => $this->modx->user->id,
            'text' => $cleanText,
            'raw' => $text,
        ));

        return parent::beforeSave();
    }


    /**
     * @return bool
     */
    public function afterSave()
    {
        $new_thread = $this->object->get('thread');
        if ($this->old_thread != $new_thread) {
            $this->object->changeThread($this->old_thread, $new_thread);
        } else {
            $this->object->clearTicketCache();
        }

        return parent::afterSave();
    }
}
