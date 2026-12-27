<?php

namespace tickets3\Model;

use PDO;
use xPDO\xPDO;

/**
 * Class Tickets3Section
 *
 *
 * @package tickets3\Model
 */
class Tickets3Section extends \MODX\Revolution\modResource
{
    public $showInContextMenu = true;
    public $allowChildrenResources = false;
    private $oldUri = '';
    private $oldRatings = '';


    /**
     * @param xPDO $xpdo
     */
    public function __construct(xPDO &$xpdo)
    {
        parent:: __construct($xpdo);

        $this->set('class_key', 'tickets3\Model\Tickets3Section');
    }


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
        ) . 'controllers/section/';
    }


    /**
     * @return array
     */
    public function getContextMenuText()
    {
        $this->xpdo->lexicon->load('tickets3:default');

        return array(
            'text_create' => $this->xpdo->lexicon('tickets3_section'),
            'text_create_here' => $this->xpdo->lexicon('tickets3_section_create_here'),
        );
    }


    /**
     * @return null|string
     */
    public function getResourceTypeName()
    {
        $this->xpdo->lexicon->load('tickets3:default');

        return $this->xpdo->lexicon('tickets3_section');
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
        if (is_string($k) && ($k == 'alias' || $k == 'uri')) {
            $this->oldUri = parent::get('uri');
        } elseif (is_string($k) && $k == 'properties' && empty($this->oldRatings)) {
            if ($properties = parent::get('properties')) {
                if (!empty($properties['ratings'])) {
                    unset(
                        $properties['ratings']['min_ticket_create'],
                        $properties['ratings']['min_comment_create'],
                        $properties['ratings']['days_ticket_vote'],
                        $properties['ratings']['days_comment_vote']
                    );
                    $this->oldRatings = implode(array_values($properties['ratings']));
                }
            }
        }

        return parent::set($k, $v, $vType);
    }


    /**
     * @param array|string $k
     * @param null $format
     * @param null $formatTemplate
     *
     * @return int|mixed
     */
    public function get($k, $format = null, $formatTemplate = null)
    {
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
                case 'tickets3':
                    $values = $this->getVirtualFields();
                    $value = $values['tickets3'];
                    break;
                default:
                    $value = parent::get($k, $format, $formatTemplate);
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
     * @param array $options
     *
     * @return string
     */
    public function getContent(array $options = array())
    {
        $content = parent::getContent($options);

        return $content;
    }


    /**
     * Shorthand for get virtual Ticket fields
     *
     * @return array
     */
    protected function getVirtualFields()
    {
        /** @var TicketTotal|null $total */
        $total = $this->getOne('Total');
        if ($total) {
            return $total->get(TicketTotal::fieldsFor('tickets3\Model\Tickets3Section'));
        }

        return TicketTotal::createAndFetch($this->xpdo, $this->id, 'tickets3\Model\Tickets3Section');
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
        $q->innerJoin('tickets3\Model\Tickets3Section', 'Section', 'Section.id = Ticket.parent');
        $q->where(array(
            'class' => 'tickets3\Model\Ticket',
            'Section.id' => $this->id,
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
     * Returns the number of views of Tickets3 in this Section
     *
     * @return integer $count Total count of views
     */
    public function getViewsCount()
    {
        $q = $this->xpdo->newQuery('tickets3\Model\Ticket', array('parent' => $this->id, 'published' => 1,
            'deleted' => 0));
        $q->leftJoin('tickets3\Model\TicketView', 'Views', '`Views`.`parent` = `Ticket`.`id`');
        $q->select('COUNT(`Views`.`parent`) as `views`');

        $count = 0;
        if ($q->prepare() && $q->stmt->execute()) {
            $count = (int)$q->stmt->fetch(PDO::FETCH_COLUMN);
        }

        return $count;
    }


    /**
     * Returns the number of stars for Tickets3 in this Section
     *
     * @return integer
     */
    public function getStarsCount()
    {
        $q = $this->xpdo->newQuery('tickets3\Model\Ticket', array('parent' => $this->id, 'published' => 1,
            'deleted' => 0));
        $q->leftJoin('tickets3\Model\TicketStar', 'Stars', '`Stars`.`id` = `Ticket`.`id` AND `Stars`.`class` = \'tickets3\\Model\\Ticket\'');
        $q->select('COUNT(`Stars`.`owner`) as `stars`');

        $count = 0;
        if ($q->prepare() && $q->stmt->execute()) {
            $count = (int)$q->stmt->fetch(PDO::FETCH_COLUMN);
        }

        return $count;
    }


    /**
     * Returns count of comments to Tickets3 in this Section
     *
     * @return integer $count Total count of comment
     */
    public function getCommentsCount()
    {
        $q = $this->xpdo->newQuery('tickets3\Model\Ticket', array('parent' => $this->id, 'published' => 1,
            'deleted' => 0));
        $q->leftJoin('tickets3\Model\TicketThread', 'TicketThread', "`TicketThread`.`resource` = `Ticket`.`id`");
        $q->leftJoin(
            'tickets3\Model\TicketComment',
            'TicketComment',
            "`TicketThread`.`id` = `TicketComment`.`thread` AND `TicketComment`.`published` = 1 AND "
                . "`TicketComment`.`deleted` = 0"
        );
        $q->select('COUNT(`TicketComment`.`id`) as `comments`');

        $count = 0;
        if ($q->prepare() && $q->stmt->execute()) {
            $count = (int)$q->stmt->fetch(PDO::FETCH_COLUMN);
        }

        return $count;
    }


    /**
     * Returns count of tickets3 in this Section
     *
     * @return integer $count Total sum of votes
     */
    public function getTickets3Count()
    {
        return $this->xpdo->getCount('tickets3\Model\Ticket', array('parent' => $this->id, 'published' => 1,
            'deleted' => 0));
    }


    /**
     * @param array $node
     *
     * @return array
     */
    public function prepareTreeNode(array $node = array())
    {
        $this->xpdo->lexicon->load('tickets3:default');
        $menu = array();

        $idNote = $this->xpdo->hasPermission('tree_show_resource_ids')
            ? ' <span dir="ltr">(' . $this->id . ')</span>'
            : '';
        $menu[] = array(
            'text' => '<b>' . $this->get('pagetitle') . '</b>' . $idNote,
            'handler' => 'Ext.emptyFn',
        );
        $menu[] = '-';
        $menu[] = array(
            'text' => $this->xpdo->lexicon('tickets3_section_management'),
            'handler' => 'this.editResource',
        );
        /*
        $menu[] = array(
            'text' => $this->xpdo->lexicon('create')
            ,'handler' => 'Ext.emptyFn'
            ,'menu' => array('items' => array(
                array(
                    'text' => $this->xpdo->lexicon('ticket')
                    ,'handler' => 'function(itm,e) { var tree = Ext.getCmp("modx-resource-tree"); '
                        . 'itm.classKey = "tickets3\\\\Model\\\\Ticket"; tree.createResourceHere(itm,e); }'
                )
            ))
        );
        */
        $menu[] = array(
            'text' => $this->xpdo->lexicon('ticket_create_here'),
            'handler' => 'function(itm,e) { var tree = Ext.getCmp("modx-resource-tree"); itm.classKey = '
                . '"tickets3\\\\Model\\\\Ticket"; tree.createResourceHere(itm,e); }',
        );

        $menu[] = '-';
        $menu[] = array(
            'text' => $this->xpdo->lexicon('tickets3_section_duplicate'),
            'handler' => 'function(itm,e) {itm.classKey = "tickets3\\\\Model\\\\Tickets3Section"; '
                . 'this.duplicateResource(itm,e); }',
        );

        if ($this->get('published')) {
            $menu[] = array(
                'text' => $this->xpdo->lexicon('tickets3_section_unpublish'),
                'handler' => 'this.unpublishDocument',
            );
        } else {
            $menu[] = array(
                'text' => $this->xpdo->lexicon('tickets3_section_publish'),
                'handler' => 'this.publishDocument',
            );
        }
        if ($this->get('deleted')) {
            $menu[] = array(
                'text' => $this->xpdo->lexicon('tickets3_section_undelete'),
                'handler' => 'this.undeleteDocument',
            );
        } else {
            $menu[] = array(
                'text' => $this->xpdo->lexicon('tickets3_section_delete'),
                'handler' => 'this.deleteDocument',
            );
        }
        $menu[] = '-';
        $menu[] = array(
            'text' => $this->xpdo->lexicon('tickets3_section_view'),
            'handler' => 'this.preview',
        );

        $node['menu'] = array('items' => $menu);
        $node['hasChildren'] = true;

        return $node;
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
        if ($namespace == 'tickets3') {
            $default_properties = array(
                'template' => $this->xpdo->context->getOption('tickets3.default_template', 0),
                'uri' => '%id-%alias%ext',
                'show_in_tree' => $this->xpdo->context->getOption('tickets3.ticket_show_in_tree_default', false),
                'hidemenu' => $this->xpdo->context->getOption(
                    'tickets3.ticket_hidemenu_force',
                    $this->xpdo->context->getOption('hidemenu_default')
                ),
                'disable_jevix' => $this->xpdo->context->getOption('tickets3.disable_jevix_default', false),
                'process_tags' => $this->xpdo->context->getOption('tickets3.process_tags_default', false),
            );

            // Old default values
            if (array_key_exists('tickets3.ticket_id_as_alias', $this->xpdo->config)) {
                $default_properties['uri'] = $this->xpdo->context->getOption('tickets3.ticket_id_as_alias')
                    ? '%id'
                    : '%alias';
                $default_properties['uri'] .= $this->xpdo->context->getOption('tickets3.ticket_isfolder_force')
                    ? '/'
                    : '%ext';
            }

            foreach ($default_properties as $key => $value) {
                if (!isset($properties[$key])) {
                    $properties[$key] = $value;
                } elseif ($properties[$key] === 'true') {
                    $properties[$key] = true;
                } elseif ($properties[$key] === 'false') {
                    $properties[$key] = false;
                } elseif (is_numeric($value) && ($key == 'disable_jevix' || $key == 'process_tags')) {
                    $properties[$key] = (bool)intval($value);
                }
            }
        } elseif ($namespace == 'ratings') {
            $default_properties = array(
                'ticket' => $this->xpdo->context->getOption('tickets3.rating_ticket_default', 10),
                'comment' => $this->xpdo->context->getOption('tickets3.rating_comment_default', 1),
                'view' => $this->xpdo->context->getOption('tickets3.rating_view_default', 0.1),
                'vote_ticket' => $this->xpdo->context->getOption('tickets3.rating_vote_ticket_default', 1),
                'vote_comment' => $this->xpdo->context->getOption('tickets3.rating_vote_comment_default', 0.2),
                'star_ticket' => $this->xpdo->context->getOption('tickets3.rating_star_ticket_default', 3),
                'star_comment' => $this->xpdo->context->getOption('tickets3.rating_star_comment_default', 0.6),
                'min_ticket_create' => '',
                'min_comment_create' => '',
                'days_ticket_vote' => '',
                'days_comment_vote' => '',
            );

            foreach ($default_properties as $key => $value) {
                if (!isset($properties[$key])) {
                    $properties[$key] = $value;
                }
            }
        }

        return $properties;
    }


    /**
     * @param null $cacheFlag
     *
     * @return bool
     */
    public function save($cacheFlag = null)
    {
        $this->set('isfolder', 1);
        $update_actions = false;
        if ($properties = parent::get('properties')) {
            if (!empty($properties['ratings'])) {
                unset(
                    $properties['ratings']['min_ticket_create'],
                    $properties['ratings']['min_comment_create'],
                    $properties['ratings']['days_ticket_vote'],
                    $properties['ratings']['days_comment_vote']
                );
                $ratings = implode(array_values($properties['ratings']));
                $update_actions = !empty($this->oldRatings) && $this->oldRatings != $ratings;
            }
        }

        $new = $this->isNew();
        $saved = parent::save($cacheFlag);
        if ($saved && !$new) {
            $this->updateChildrenURIs();
        }
        if ($saved && $update_actions) {
            $this->updateAuthorsActions();
        }

        return $saved;
    }


    /**
     * Update all children URIs if section uri was changed
     *
     * @return int
     */
    public function updateChildrenURIs()
    {
        $count = 0;
        $oldUri = (string)$this->oldUri;
        $newUri = (string)$this->get('uri');
        if (!empty($this->oldUri) && $oldUri !== $newUri) {
            $table = $this->xpdo->getTableName('tickets3\Model\Ticket');
            $sql = "UPDATE {$table} SET `uri` = REPLACE(`uri`, ?, ?) WHERE `parent` = ?";
            $stmt = $this->xpdo->prepare($sql);
            if ($stmt) {
                $stmt->execute(array($oldUri, $newUri, (int)$this->get('id')));
                $count = (int)$stmt->rowCount();
            }
        }

        return $count;
    }


    /**
     * @param int $uid
     *
     * @return bool
     */
    // phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps -- public Tickets3Section API
    public function Subscribe($uid = 0)
    {
        if (!$uid) {
            $uid = $this->xpdo->user->id;
        }

        $subscribers = $this->getProperties('subscribers');

        $found = array_search($uid, $subscribers);
        if ($found === false) {
            $subscribers[] = $uid;
        } else {
            unset($subscribers[$found]);
        }
        $this->setProperties(array_values($subscribers), 'subscribers', false);
        $this->save();

        return ($found === false);
    }


    /**
     * @param int $uid
     *
     * @return bool
     */
    public function isSubscribed($uid = 0)
    {
        if (!$uid) {
            $uid = $this->xpdo->user->id;
        }

        $properties = array();
        $q = $this->xpdo->newQuery('tickets3\Model\Tickets3Section', array('id' => $this->id));
        $q->select('properties');
        $tstart = microtime(true);
        if ($q->prepare() && $q->stmt->execute()) {
            $this->xpdo->queryTime += microtime(true) - $tstart;
            $this->xpdo->executedQueries++;
            $properties = $this->xpdo->fromJSON($q->stmt->fetchColumn());
        }
        $subscribers = !empty($properties['subscribers'])
            ? $properties['subscribers']
            : array();

        return in_array($uid, $subscribers);
    }


    /**
     * Update ratings for authors actions in section
     */
    public function updateAuthorsActions()
    {
        $ratings = $this->getProperties('ratings');
        $table = $this->xpdo->getTableName('tickets3\Model\TicketAuthorAction');
        $sql = "UPDATE {$table} SET `rating` = `multiplier` * ? WHERE `section` = ? AND `action` = ?";
        $stmt = $this->xpdo->prepare($sql);
        if ($stmt) {
            foreach ($ratings as $action => $rating) {
                $stmt->execute(array((float)$rating, (int)$this->id, (string)$action));
            }
        }

        $c = $this->xpdo->newQuery('tickets3\Model\TicketAuthorAction', array('section' => $this->id));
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
