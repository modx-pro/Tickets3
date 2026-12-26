<?php

namespace tickets3\Model;

use PDO;
use xPDO\xPDO;

/**
 * Class Ticket
 *
 *
 * @package tickets3\Model
 */
class Ticket extends \MODX\Revolution\modResource
{
    public $showInContextMenu = false;
    public $allowChildrenResources = false;
    private $oldAuthor = 0;
    private $jevixSaving = false;
    private $uriIdFixed = false;


    /**
     * @param xPDO $xpdo
     * @param string $className
     * @param mixed $criteria
     * @param bool $cacheFlag
     *
     * @return modAccessibleObject|null|object
     */
    public static function load(xPDO &$xpdo, $className, $criteria = null, $cacheFlag = true)
    {
        if (!is_object($criteria)) {
            $criteria = $xpdo->getCriteria($className, $criteria, $cacheFlag);
        }
        /** @noinspection PhpParamsInspection */
        $xpdo->addDerivativeCriteria($className, $criteria);

        return parent::load($xpdo, $className, $criteria, $cacheFlag);
    }


    /**
     * @param xPDO $xpdo
     * @param string $className
     * @param mixed $criteria
     * @param bool $cacheFlag
     *
     * @return array
     */
    public static function loadCollection(xPDO &$xpdo, $className, $criteria = null, $cacheFlag = true)
    {
        if (!is_object($criteria)) {
            $criteria = $xpdo->getCriteria($className, $criteria, $cacheFlag);
        }
        /** @noinspection PhpParamsInspection */
        $xpdo->addDerivativeCriteria($className, $criteria);

        return parent::loadCollection($xpdo, $className, $criteria, $cacheFlag);
    }


    /**
     * @param xPDO $modx
     *
     * @return string
     */
    public static function getControllerPath(xPDO &$modx)
    {
        return $modx->getOption(
            'tickets3.core_path',
            null,
            $modx->getOption('core_path') . 'components/tickets3/'
        ) . 'controllers/ticket/';
    }


    /**
     * @return array
     */
    public function getContextMenuText()
    {
        $this->xpdo->lexicon->load('tickets3:default');

        return array(
            'text_create' => $this->xpdo->lexicon('tickets3'),
            'text_create_here' => $this->xpdo->lexicon('ticket_create_here'),
        );
    }


    /**
     * @return null|string
     */
    public function getResourceTypeName()
    {
        $this->xpdo->lexicon->load('tickets3:default');

        return $this->xpdo->lexicon('ticket');
    }


    /**
     * @param array|string $k
     * @param null $format
     * @param null $formatTemplate
     *
     * @return int|mixed|string
     */
    public function get($k, $format = null, $formatTemplate = null)
    {
        $fields = array('comments', 'views', 'stars', 'rating', 'date_ago');

        if (is_array($k)) {
            $values = array();
            foreach ($k as $v) {
                $values[$v] = $this->get($v, $format, $formatTemplate);
            }

            return $values;
        } else {
            switch ($k) {
                case 'comments':
                    $values = $this->getVirtualFields();
                    $value = $values['comments'];
                    break;
                case 'views':
                    $values = $this->getVirtualFields();
                    $value = $values['views'];
                    break;
                case 'stars':
                    $values = $this->getVirtualFields();
                    $value = $values['stars'];
                    break;
                case 'rating':
                    $values = $this->getVirtualFields();
                    $value = $values['rating'];
                    break;
                case 'date_ago':
                    $value = $this->getDateAgo();
                    break;
                default:
                    $value = parent::get($k, $format, $formatTemplate);
            }

            if (isset($this->_fieldMeta[$k]) && $this->_fieldMeta[$k]['phptype'] == 'string') {
                $properties = $this->get('properties');
                if (empty($properties['process_tags']) && !in_array($k, $fields)) {
                    $value = str_replace(
                        array('[', ']', '`', '{', '}'),
                        array('&#91;', '&#93;', '&#96;', '&#123;', '&#125;'),
                        $value
                    );
                }
            }
        }

        return $value;
    }


    /**
     * @param string $keyPrefix
     * @param bool $rawValues
     * @param bool $excludeLazy
     * @param bool $includeRelated
     *
     * @return array
     */
    public function toArray($keyPrefix = '', $rawValues = false, $excludeLazy = false, $includeRelated = false)
    {
        $fields = $this->getVirtualFields();
        if (!empty($keyPrefix)) {
            foreach ($fields as $k => $v) {
                $fields[$keyPrefix . $k] = $v;
                unset($fields[$k]);
            }
        }

        $array = array_merge(
            parent::toArray($keyPrefix, $rawValues, $excludeLazy, $includeRelated),
            $fields
        );

        return $array;
    }


    /**
     * @return string
     */
    public function process()
    {
        if (
            $this->privateweb && !$this->xpdo->hasPermission('ticket_view_private') && $id =
            $this->getOption('tickets3.private_ticket_page')
        ) {
            $this->xpdo->sendForward($id);
            die;
        } else {
            //$this->xpdo->setPlaceholders($this->getVirtualFields(), 'ticket_');

            return parent::process();
        }
    }


    /**
     * @param array $options
     *
     * @return mixed
     */
    public function getContent(array $options = array())
    {
        $content = parent::get('content');
        $properties = $this->get('properties');

        if (empty($properties['disable_jevix'])) {
            $content = $this->Jevix($content, false);
            if ($content === false) {
                $this->xpdo->log(
                    \MODX\Revolution\modX::LOG_LEVEL_ERROR,
                    '[Tickets3] Jevix snippet is unavailable: ticket content for #' . $this->get('id')
                        . ' is not displayed.'
                );
                $content = '';
            }
        }
        if (empty($properties['process_tags'])) {
            $content = str_replace(
                array('[', ']', '`', '{', '}'),
                array('&#91;', '&#93;', '&#96;', '&#123;', '&#125;'),
                $content
            );
        }
        $content = preg_replace('/<cut(.*?)>/i', '<a name="cut"></a>', $content);

        return $content;
    }


    /**
     * Html filter and typograf
     *
     * @param mixed $text for processing
     * @param bool $replaceTags
     *
     * @return mixed Filtered text
     */
    // phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps -- public Ticket API
    public function Jevix($text, $replaceTags = true)
    {
        /** @var Tickets3|null $Tickets3 */
        $Tickets3 = $this->xpdo->getService('tickets3');
        if ($Tickets3) {
            return $Tickets3->Jevix($text, 'tickets3\Model\Ticket', $replaceTags);
        }

        // Fail closed (see Tickets3::Jevix): never return an error
        // string that callers could save/display as content.
        return false;
    }


    /**
     * Teaser length for content without <cut/> (tickets3.autocut_text_length), 0 if disabled
     *
     * @return int
     */
    public function getAutocutLength()
    {
        if (!$this->xpdo->getOption('tickets3.auto_introtext', null, true)) {
            return 0;
        }

        return max(0, (int)$this->xpdo->getOption('tickets3.autocut_text_length', null, 0, true));
    }


    /**
     * Front-end content check: not empty, and <cut/> above tickets3.ticket_max_cut
     * unless the teaser is auto-cut
     *
     * @param string $content
     *
     * @return string|null Error message
     */
    public function checkWebContent($content)
    {
        if (empty($content)) {
            return $this->xpdo->lexicon('ticket_err_empty');
        }
        $length = mb_strlen(strip_tags($content), $this->xpdo->getOption('modx_charset', null, 'UTF-8', true));
        $max = $this->xpdo->getOption('tickets3.ticket_max_cut', null, 1000, true);
        if (!preg_match('#<cut\b.*?>#', $content) && $length > $max && !$this->getAutocutLength()) {
            return $this->xpdo->lexicon('ticket_err_cut', array('length' => $length, 'max_cut' => $max));
        }

        return null;
    }


    /**
     * First $max characters of text outside tags. Tags are kept as is, unclosed ones are left to Jevix.
     *
     * @param string $content
     * @param int $max
     *
     * @return string
     */
    public function cutVisibleText($content, $max)
    {
        $charset = $this->xpdo->getOption('modx_charset', null, 'UTF-8', true);
        $left = (int)$max;
        $out = '';
        foreach (preg_split('/(<[^>]*>)/', $content, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) as $part) {
            if ($part[0] === '<') {
                $out .= $part;
                continue;
            }
            $length = mb_strlen($part, $charset);
            if ($length >= $left) {
                return $out . mb_substr($part, 0, $left, $charset);
            }
            $out .= $part;
            $left -= $length;
        }

        return $out;
    }


    /**
     * Generate intro text from content buy cutting text before tag <cut/>
     * Without <cut/> the text is cut to tickets3.autocut_text_length, if set
     *
     * @param string $content Any text for processing, with tag <cut/>
     * @param boolean $jevix
     *
     * @return mixed $introtext
     */
    public function getIntroText($content = null, $jevix = true)
    {
        if (empty($content)) {
            $content = parent::get('content');
        }
        $content = preg_replace('/<cut(.*?)>/i', '<cut/>', $content);

        if (!preg_match('/<cut\/>/', $content)) {
            $introtext = $content;
            $autocut = $this->getAutocutLength();
            $charset = $this->xpdo->getOption('modx_charset', null, 'UTF-8', true);
            if ($autocut && mb_strlen(strip_tags($content), $charset) > $autocut) {
                $introtext = $this->cutVisibleText($content, $autocut);
                if ($jevix) {
                    $introtext = $this->Jevix($introtext);
                }
            }
        } else {
            $tmp = explode('<cut/>', $content);
            $introtext = reset($tmp);
            if ($jevix) {
                $introtext = $this->Jevix($introtext);
            }
        }
        if ($introtext === false) {
            $introtext = '';
        }

        return $introtext;
    }


    /**
     * @param string $alias
     * @param mixed $criteria
     * @param bool $cacheFlag
     *
     * @return array
     */
    public function & getMany($alias, $criteria = null, $cacheFlag = true)
    {
        if ($alias == 'Files' || $alias == 'Votes') {
            $criteria = array('class' => $this->class_key);
        }

        return parent::getMany($alias, $criteria, $cacheFlag);
    }


    /**
     * @param mixed $obj
     * @param string $alias
     *
     * @return bool
     */
    public function addMany(&$obj, $alias = '')
    {
        $added = false;
        if (is_array($obj)) {
            foreach ($obj as $o) {
                if (is_object($o)) {
                    $o->set('class', $this->class_key);
                    $added = parent::addMany($obj, $alias);
                }
            }

            return $added;
        } else {
            return parent::addMany($obj, $alias);
        }
    }


    /** @var array|null */
    private $virtualFields = null;

    /**
     * Shorthand for getting virtual Ticket fields
     *
     * @return array $array Array with virtual fields
     */
    protected function getVirtualFields()
    {
        if (is_array($this->virtualFields)) {
            return $this->virtualFields;
        }

        /** @var TicketTotal|null $total */
        $total = $this->getOne('Total');
        if ($total) {
            $this->virtualFields = $total->get(TicketTotal::fieldsFor('tickets3\Model\Ticket'));
            return $this->virtualFields;
        }
        if (!$this->get('id')) {
            // Unsaved ticket: there is nothing to aggregate yet, and a
            // stub row would be inserted with id 0 (then collide on the
            // next call).
            $this->virtualFields = TicketTotal::emptyValues('tickets3\Model\Ticket');
            return $this->virtualFields;
        }

        $this->virtualFields = TicketTotal::createAndFetch($this->xpdo, $this->id, 'tickets3\Model\Ticket');
        return $this->virtualFields;
    }


    /**
     * Returns count of views of Ticket by users
     *
     * @return integer $count Total count of views
     */
    public function getViewsCount()
    {
        return $this->xpdo->getCount('tickets3\Model\TicketView', array('parent' => $this->id));
    }


    /**
     * Returns count of comments to Ticket
     *
     * @return integer $count Total count of comment
     */
    public function getCommentsCount()
    {
        // Count comments on all threads of this resource (not only resource-{id})
        $q = $this->xpdo->newQuery('tickets3\Model\TicketThread', array('resource' => $this->id));
        $q->leftJoin(
            'tickets3\Model\TicketComment',
            'TicketComment',
            "`TicketThread`.`id` = `TicketComment`.`thread` AND `TicketComment`.`published` = 1 AND "
                . "`TicketComment`.`deleted` = 0"
        );
        $q->select('COUNT(`TicketComment`.`id`) as `comments`');

        $count = 0;
        $tstart = microtime(true);
        if ($q->prepare() && $q->stmt->execute()) {
            $this->xpdo->startTime += microtime(true) - $tstart;
            $this->xpdo->executedQueries++;
            $count = (int)$q->stmt->fetchColumn();
        }

        return $count;
    }


    /**
     * Returns number of stars for Ticket
     *
     * @return integer
     */
    public function getStarsCount()
    {
        return $this->xpdo->getCount('tickets3\Model\TicketStar', array('id' => $this->id,
            'class' => 'tickets3\Model\Ticket'));
    }


    /**
     * Return formatted date of ticket creation
     *
     * @return string
     */
    public function getDateAgo()
    {
        $createdon = parent::get('createdon');
        /** @var Tickets3|null $Tickets3 */
        $Tickets3 = $this->xpdo->getService('tickets3');
        if ($Tickets3) {
            $createdon = $Tickets3->dateFormat($createdon);
        }

        return $createdon;
    }


    /**
     * Returns vote of current user for this ticket
     *
     * @return int|mixed
     */
    public function getVote()
    {
        $q = $this->xpdo->newQuery('tickets3\Model\TicketVote');
        $q->where(array(
            'id' => $this->id,
            'createdby' => $this->xpdo->user->id,
            'class' => 'tickets3\Model\Ticket',
        ));
        $q->select('`value`');

        $vote = 0;
        $tstart = microtime(true);
        if ($q->prepare() && $q->stmt->execute()) {
            $this->xpdo->startTime += microtime(true) - $tstart;
            $this->xpdo->executedQueries++;
            $vote = $q->stmt->fetchColumn();
        }

        return $vote;
    }


    /**
     * Get rating
     *
     * @return array
     */
    public function getRating()
    {
        $rating = array('rating' => 0, 'rating_plus' => 0, 'rating_minus' => 0);

        $q = $this->xpdo->newQuery('tickets3\Model\TicketVote');
        $q->innerJoin('tickets3\Model\Ticket', 'Ticket', 'Ticket.id = TicketVote.id');
        $q->where(array(
            'class' => 'tickets3\Model\Ticket',
            'id' => $this->id,
            'Ticket.deleted' => 0,
            'Ticket.published' => 1,
        ));
        $q->select('value');
        $tstart = microtime(true);
        if ($q->prepare() && $q->stmt->execute()) {
            $this->xpdo->startTime += microtime(true) - $tstart;
            $this->xpdo->executedQueries++;
            $rows = $q->stmt->fetchAll(PDO::FETCH_COLUMN);
            foreach ($rows as $value) {
                $rating['rating'] += $value;
                if ($value > 0) {
                    $rating['rating_plus'] += $value;
                } elseif ($value < 0) {
                    $rating['rating_minus'] += abs($value);
                }
            }
        }

        return $rating;
    }


    /**
     * Regenerate unique alias and uri after the resource was duplicated.
     *
     * @return bool
     */
    public function regenerateAliasUri()
    {
        $alias = $this->cleanAlias($this->get('pagetitle'));
        if ($alias === '') {
            $alias = 'ticket';
        }
        $alias .= '-' . $this->get('id');
        $this->set('alias', $alias);
        $this->set('uri', '');
        if ($this->setUri($alias) === false) {
            $this->set('uri_override', false);
            $this->set('uri', $alias);
        }

        return $this->save();
    }

    /**
     * Build custom uri with respect to section settings
     *
     * @param string $alias
     *
     * @return string|bool
     */
    public function setUri($alias = '')
    {
        /*
        if (!$this->get('published')) {
            $this->set('uri', '');
            $this->set('uri_override', 0);
            return true;
        }
        */

        if (empty($alias)) {
            $alias = $this->get('alias');
        }
        /** @var Tickets3Section|null $section */
        $section = $this->xpdo->getObject('tickets3\Model\Tickets3Section', $this->get('parent'));
        if ($section) {
            $properties = $section->getProperties();
        } else {
            return false;
        }
        $template = $properties['uri'];
        if (empty($template) || strpos($template, '%') === false) {
            return false;
        }

        if ($this->get('pub_date')) {
            $date = $this->get('pub_date');
        } else {
            $date = $this->get('published')
                ? $this->get('publishedon')
                : $this->get('createdon');
        }
        $date = strtotime($date);

        $pls = array(
            'pl' => array('%y', '%m', '%d', '%id', '%alias', '%ext'),
            'vl' => array(
                date('y', $date),
                date('m', $date),
                date('d', $date),
                $this->get('id')
                    ? $this->get('id')
                    : '%id',
                $alias,
            ),
        );

        /** @var modContentType|null $contentType */
        $contentType = $this->xpdo->getObject('MODX\Revolution\modContentType', $this->get('content_type'));
        if ($contentType) {
            $pls['vl'][] = $contentType->getExtension();
        } else {
            $pls['vl'][] = '';
        }

        $uri = rtrim($section->getAliasPath($section->get('alias')), '/') . '/' . str_replace(
            $pls['pl'],
            $pls['vl'],
            $template
        );
        $this->set('uri', $uri);
        $this->set('uri_override', true);

        return $uri;
    }


    /**
     * Get the properties for the specific namespace for the Resource
     *
     * @param string $namespace
     *
     * @return array
     */
    public function getProperties($namespace = 'tickets3')
    {
        $properties = parent::getProperties($namespace);

        // Convert old settings
        if (empty($this->reloadOnly)) {
            $flag = false;
            $tmp = array('disable_jevix', 'process_tags', 'rating');
            if ($old = parent::get('properties')) {
                foreach ($tmp as $v) {
                    if (array_key_exists($v, $old)) {
                        $properties[$v] = $old[$v];
                        $flag = true;
                        unset($old[$v]);
                    }
                }
                if ($flag) {
                    $old['tickets3'] = $properties;
                    $this->set('properties', $old);
                    $this->save();
                }
            }
        }
        // --

        if (empty($properties)) {
            /** @var Tickets3Section|null $parent */
            $parent = $this->getOne('Parent');
            if (!$parent) {
                $parent = $this->xpdo->newObject('tickets3\Model\Tickets3Section');
            }
            $default_properties = $parent->getProperties($namespace);
            if (!empty($default_properties)) {
                foreach ($default_properties as $key => $value) {
                    if (!isset($properties[$key])) {
                        $properties[$key] = $value;
                    } elseif ($properties[$key] === 'true') {
                        $properties[$key] = true;
                    } elseif ($properties[$key] === 'false') {
                        $properties[$key] = false;
                    } elseif (is_numeric($value) && $key == 'disable_jevix' || $key == 'process_tags') {
                        $properties[$key] = boolval(intval($value));
                    }
                }
            }
        }

        return $properties;
    }


    /**
     * @param mixed $k
     * @param mixed $v
     * @param string $vType
     *
     * @return bool
     */
    public function set($k, $v = null, $vType = '')
    {
        if (is_string($k) && $k == 'createdby' && empty($this->oldAuthor)) {
            $this->oldAuthor = parent::get('createdby');
        }

        return parent::set($k, $v, $vType);
    }


    /**
     * @param null $cacheFlag
     *
     * @return bool
     */
    public function save($cacheFlag = null)
    {
        // Sanitize content on every save path (front-end, mgr, API),
        // not only in Tickets3::saveTicket(). Fail closed when Jevix
        // is required but unavailable instead of storing raw markup.
        // The guard prevents recursion via getProperties() legacy
        // conversion, which may call save() itself.
        if (
            !$this->jevixSaving && $this->isDirty('content') && $this->get('content') !== ''
            && $this->get('content') !== null
        ) {
            $this->jevixSaving = true;
            $properties = $this->get('properties');
            if (empty($properties['disable_jevix'])) {
                $cleanContent = $this->Jevix($this->get('content'));
                if ($cleanContent === false) {
                    $this->jevixSaving = false;
                    $this->xpdo->log(
                        \MODX\Revolution\modX::LOG_LEVEL_ERROR,
                        '[Tickets3] Refusing to save Ticket #' . $this->get('id') . ': Jevix snippet is unavailable.'
                    );
                    return false;
                }
                if ($cleanContent !== $this->get('content')) {
                    $this->set('content', $cleanContent);
                }
            }
            $this->jevixSaving = false;
        }
        if (
            $this->xpdo->getOption('tickets3.auto_introtext', null, true)
            && $this->get('content') !== ''
            && $this->get('content') !== null
            && ($this->get('introtext') === '' || $this->get('introtext') === null)
        ) {
            $this->set('introtext', $this->getIntroText($this->get('content'), false));
        }
        $isNew = $this->isNew();
        $action = $isNew || $this->isDirty('deleted') || $this->isDirty('published');
        $enabled = $this->get('published') && !$this->get('deleted');
        $new_parent = $this->isDirty('parent');
        $new_author = $this->isDirty('createdby');
        // Custom section-template URIs apply to new tickets3 and
        // to tickets3 whose URI is frozen (uri_override). When the
        // freeze was explicitly removed in the manager, do not
        // re-freeze and overwrite the URI here: modResource::save
        // regenerates the standard URI from alias/parent instead.
        if (
            ($isNew || $this->get('uri_override')) && ($new_parent || $this->isDirty('alias')
            || $this->isDirty('published') || ($this->get('uri_override') && !$this->get('uri')))
        ) {
            $this->setUri($this->get('alias'));
        }
        $save = parent::save();
        // %id in the section URI template is substituted before
        // the insert assigns an id, leaving a literal '%id' in
        // the URI of frontend/mgr-created tickets3. Replace it
        // with the real id and persist (addAction is upsert-based,
        // so the second save is idempotent).
        if ($save && $isNew && !$this->uriIdFixed && strpos((string)$this->get('uri'), '%id') !== false) {
            $this->uriIdFixed = true;
            $this->set('uri', str_replace('%id', $this->get('id'), $this->get('uri')));
            $this->save();
        }

        /** @var TicketAuthor|null $profile */
        $profile = $new_author ? $this->xpdo->getObject('tickets3\Model\TicketAuthor', $this->oldAuthor) : null;
        if ($new_author && $profile) {
            $profile->removeAction('ticket', $this->id, $this->get('createdby'));
        }
        if ($profile = $this->xpdo->getObject('tickets3\Model\TicketAuthor', $this->get('createdby'))) {
            if (($action || $new_author) && $enabled) {
                $profile->addAction('ticket', $this->id, $this->id, $this->get('createdby'));
            } elseif (!$enabled) {
                $profile->removeAction('ticket', $this->id, $this->get('createdby'));
            }
        }
        if ($new_parent && !$isNew) {
            $this->updateAuthorsActions();
        }

        $this->virtualFields = null;

        return $save;
    }


    /**
     * @param array $ancestors
     *
     * @return bool
     */
    public function remove(array $ancestors = array())
    {
        // TicketLatest feeds must not keep listing deleted tickets3 (#254).
        $latestVersion = (int)$this->xpdo->cacheManager->get('tickets3/latest.version');
        $latestVersion++;
        $this->xpdo->cacheManager->set('tickets3/latest.version', $latestVersion);

        $id = (int)$this->id;
        $parent = (int)$this->parent;
        $ticketClass = 'tickets3\Model\Ticket';

        // Remove files (and physical media) before the record is gone.
        $files = $this->xpdo->getIterator('tickets3\Model\TicketFile', array('class' => $ticketClass, 'parent' => $id));
        /** @var TicketFile $file */
        foreach ($files as $file) {
            $file->remove();
        }

        // Remove all threads of this resource (including custom names).
        $threads = $this->xpdo->getIterator('tickets3\Model\TicketThread', array('resource' => $id));
        /** @var TicketThread $thread */
        foreach ($threads as $thread) {
            $thread->remove();
        }

        // Remove votes/stars/views rows for this ticket.
        $this->xpdo->removeCollection('tickets3\Model\TicketVote', array('id' => $id, 'class' => $ticketClass));
        $this->xpdo->removeCollection('tickets3\Model\TicketStar', array('id' => $id, 'class' => $ticketClass));
        $this->xpdo->removeCollection('tickets3\Model\TicketView', array('parent' => $id));

        // Remove author actions tied to this ticket (ticket action plus
        // voters/starrers actions) so ratings/totals are not orphaned.
        $q = $this->xpdo->newQuery('tickets3\Model\TicketAuthorAction', array('ticket' => $id));
        $q->select($this->xpdo->getSelectColumns(
            'tickets3\Model\TicketAuthorAction',
            'TicketAuthorAction',
            '',
            array('id', 'action', 'owner', 'createdby')
        ));
        $actions = array();
        if ($q->prepare() && $q->stmt->execute()) {
            $actions = $q->stmt->fetchAll(PDO::FETCH_ASSOC) ?: array();
        }
        foreach ($actions as $row) {
            /** @var TicketAuthor|null $profile */
            $profile = $this->xpdo->getObject('tickets3\Model\TicketAuthor', (int)$row['owner']);
            if ($profile) {
                $profile->removeAction($row['action'], (int)$row['id'], (int)$row['createdby']);
            }
        }
        $this->xpdo->removeCollection('tickets3\Model\TicketAuthorAction', array('ticket' => $id));

        /** @var TicketTotal|null $total */
        $total = $this->xpdo->getObject('tickets3\Model\TicketTotal', array('id' => $id, 'class' => $ticketClass));
        if ($total) {
            $total->remove();
        }
        if (
            $total = $this->xpdo->getObject('tickets3\Model\TicketTotal', array('id' => $parent,
            'class' => 'tickets3\Model\Tickets3Section'))
        ) {
            $total->set('children', max(0, (int)$total->get('children') - 1));
            $total->save();
        }

        return parent::remove($ancestors);
    }


    /**
     * Update ratings for authors actions in section
     */
    public function updateAuthorsActions()
    {
        if (!$section = $this->getOne('Section')) {
            $section = $this->xpdo->newObject('tickets3\Model\Tickets3Section');
        }

        $ratings = $section->getProperties('ratings');
        $table = $this->xpdo->getTableName('tickets3\Model\TicketAuthorAction');
        $sql = "UPDATE {$table} SET `rating` = `multiplier` * ?, `section` = ? WHERE `ticket` = ? AND `action` = ?";
        $stmt = $this->xpdo->prepare($sql);
        if ($stmt) {
            foreach ($ratings as $action => $rating) {
                $stmt->execute(array((float)$rating, (int)$section->id, (int)$this->id, (string)$action));
            }
        }

        $c = $this->xpdo->newQuery('tickets3\Model\TicketAuthorAction', array('ticket' => $this->id));
        $c->select('DISTINCT(owner)');
        $owners = array();
        if ($c->prepare() && $c->stmt->execute()) {
            $owners = $c->stmt->fetchAll(PDO::FETCH_COLUMN);
        }

        $authors = $this->xpdo->getIterator('tickets3\Model\TicketAuthor', array('id:IN' => $owners));
        /** @var TicketAuthor $author */
        foreach ($authors as $author) {
            $author->updateTotals();
        }
    }

    /**
     * Returns array with all neighborhood tickets3
     *
     * @return array $arr Array with neighborhood from left and right
     */
    public function getNeighborhood()
    {
        $arr = array();
        $q = $this->xpdo->newQuery('tickets3\Model\Ticket', array('parent' => $this->parent,
            'class_key' => 'tickets3\Model\Ticket'));
        $q->sortby('id', 'ASC');
        $q->select('id');
        if ($q->prepare() && $q->stmt->execute()) {
            $ids = $q->stmt->fetchAll(PDO::FETCH_COLUMN);
            $current = array_search($this->get('id'), $ids);
            $right = $left = array();
            foreach ($ids as $k => $v) {
                if ($k > $current) {
                    $right[] = $v;
                } elseif ($k < $current) {
                    $left[] = $v;
                }
            }
            $arr = array(
                'left' => array_reverse($left),
                'right' => $right,
            );
        }
        return $arr;
    }

    /**
     * @param string $context
     */
    public function clearCache($context = '')
    {
        if (!$context) {
            $context = $this->get('context_key');
        }
        parent::clearCache($context);
    }
}
