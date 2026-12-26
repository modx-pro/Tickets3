<?php

namespace Tickets3\Processors\Mgr\Ticket;

class GetList extends \MODX\Revolution\Processors\Model\GetListProcessor
{
    public $classKey = 'tickets3\Model\Ticket';
    public $permission = 'ticket_save';
    public $defaultSortField = 'id';
    public $defaultSortDirection = 'DESC';


    /**
     * @param \xPDO\Om\xPDOQuery $c
     *
     * @return \xPDO\Om\xPDOQuery
     */
    public function prepareQueryBeforeCount(\xPDO\Om\xPDOQuery $c)
    {
        $c->leftJoin('MODX\Revolution\modUser', 'CreatedBy');
        $c->leftJoin('MODX\Revolution\modUserProfile', 'UserProfile', 'UserProfile.internalKey = Ticket.createdby');
        $c->select($this->modx->getSelectColumns('tickets3\Model\Ticket', 'Ticket'));
        $c->select(array(
            'username' => 'CreatedBy.username',
            'author' => 'UserProfile.fullname',
        ));
        $c->where(array(
            'class_key' => 'tickets3\Model\Ticket',
        ));
        if ($this->getProperty('parent', 0)) {
            $c->where(array(
                'parent' => $this->getProperty('parent'),
            ));
        } else {
            $c->leftJoin('MODX\Revolution\modResource', 'Parent');
            $c->select(array(
                'section_id' => 'Parent.id',
                'section' => 'Parent.pagetitle',
            ));
        }
        if ($query = $this->getProperty('query', null)) {
            $c->where(array(
                'pagetitle:LIKE' => "%{$query}%",
                'OR:description:LIKE' => "%{$query}%",
                'OR:introtext:LIKE' => "%{$query}%",
                'OR:CreatedBy.username:LIKE' => "%{$query}%",
                'OR:UserProfile.fullname:LIKE' => "%{$query}%",
            ));
        }

        return $c;
    }


    /**
     * @param \xPDO\Om\xPDOQuery $c
     *
     * @return \xPDO\Om\xPDOQuery
     */
    public function prepareQueryAfterCount(\xPDO\Om\xPDOQuery $c)
    {
        // Count published comments across all threads of the ticket.
        // A subselect keeps the result set free of thread-join duplicates
        // and gives the grid a sortable "comments" alias.
        $commentTable = $this->modx->getTableName('tickets3\Model\TicketComment');
        $threadTable = $this->modx->getTableName('tickets3\Model\TicketThread');
        $c->select(array(
            "(SELECT COUNT(`tc`.`id`) FROM {$commentTable} AS `tc` "
            . "INNER JOIN {$threadTable} AS `tt` ON `tt`.`id` = `tc`.`thread` "
            . "WHERE `tt`.`resource` = `Ticket`.`id` AND `tc`.`published` = 1 AND `tc`.`deleted` = 0) AS `comments`",
        ));

        // "comments" is a subselect alias, not a Ticket field, so the
        // default sort resolver cannot map it through getSelectColumns().
        if ((string)$this->getProperty('sort') === 'comments') {
            $dir = strtoupper((string)$this->getProperty('dir', 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
            $c->sortby('comments', $dir);
            $this->setProperty('sort', $this->defaultSortField);
            $this->setProperty('dir', $this->defaultSortDirection);
        }

        return $c;
    }


    /**
     * @param \xPDO\Om\xPDOObject $object
     *
     * @return array
     */
    public function prepareRow(\xPDO\Om\xPDOObject $object)
    {
        $array = parent::prepareRow($object);

        if (empty($array['author'])) {
            $array['author'] = $array['username'];
        }
        $this->modx->getContext($array['context_key']);
        $array['preview_url'] = $this->modx->makeUrl($array['id'], $array['context_key']);

        $array['actions'] = array();
        // View
        if (!empty($array['preview_url'])) {
            $array['actions'][] = array(
                'cls' => '',
                'icon' => 'icon icon-eye',
                'title' => $this->modx->lexicon('tickets3_action_view'),
                'action' => 'viewTicket',
                'button' => true,
                'menu' => true,
            );
        }

        // Edit
        $array['actions'][] = array(
            'cls' => '',
            'icon' => 'icon icon-edit',
            'title' => $this->modx->lexicon('tickets3_action_edit'),
            'action' => 'editTicket',
            'button' => false,
            'menu' => true,
        );

        // Duplicate
        $array['actions'][] = array(
            'cls' => '',
            'icon' => 'icon icon-files-o',
            'title' => $this->modx->lexicon('tickets3_action_duplicate'),
            'action' => 'duplicateTicket',
            'button' => false,
            'menu' => true,
        );

        // Publish
        if (!$array['published']) {
            $array['actions'][] = array(
                'cls' => '',
                'icon' => 'icon icon-power-off action-green',
                'title' => $this->modx->lexicon('tickets3_action_publish'),
                'multiple' => $this->modx->lexicon('tickets3_action_publish'),
                'action' => 'publishTicket',
                'button' => true,
                'menu' => true,
            );
        } else {
            $array['actions'][] = array(
                'cls' => '',
                'icon' => 'icon icon-power-off action-gray',
                'title' => $this->modx->lexicon('tickets3_action_unpublish'),
                'multiple' => $this->modx->lexicon('tickets3_action_unpublish'),
                'action' => 'unpublishTicket',
                'button' => true,
                'menu' => true,
            );
        }

        // Delete
        if (!$array['deleted']) {
            $array['actions'][] = array(
                'cls' => '',
                'icon' => 'icon icon-trash-o action-red',
                'title' => $this->modx->lexicon('tickets3_action_delete'),
                'multiple' => $this->modx->lexicon('tickets3_action_delete'),
                'action' => 'deleteTicket',
                'button' => false,
                'menu' => true,
            );
        } else {
            $array['actions'][] = array(
                'cls' => '',
                'icon' => 'icon icon-undo action-green',
                'title' => $this->modx->lexicon('tickets3_action_undelete'),
                'multiple' => $this->modx->lexicon('tickets3_action_undelete'),
                'action' => 'undeleteTicket',
                'button' => true,
                'menu' => true,
            );
        }

        // Menu
        $array['actions'][] = array(
            'cls' => '',
            'icon' => 'icon icon-cog actions-menu',
            'menu' => false,
            'button' => true,
            'action' => 'showMenu',
            'type' => 'menu',
        );

        return $array;
    }
}
