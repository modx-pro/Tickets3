<?php

namespace Tickets3\Processors\Mgr\Author;

class GetList extends \MODX\Revolution\Processors\Model\GetListProcessor
{
    public $classKey = 'tickets3\Model\TicketAuthor';
    public $permission = 'ticket_save';
    public $defaultSortField = 'rating';
    public $defaultSortDirection = 'DESC';


    /**
     * @return bool
     */
    public function initialize()
    {
        $parent = parent::initialize();

        if ($this->getProperty('sort') == 'stars') {
            $dir = $this->getProperty('dir', 'DESC');
            $this->setProperty('sort', "stars_tickets3 {$dir}, stars_comments");
        }

        return $parent;
    }


    /**
     * @param \xPDO\Om\xPDOQuery $c
     *
     * @return \xPDO\Om\xPDOQuery
     */
    public function prepareQueryBeforeCount(\xPDO\Om\xPDOQuery $c)
    {
        $c->innerJoin('MODX\Revolution\modUser', 'User');
        $c->innerJoin('MODX\Revolution\modUserProfile', 'UserProfile');
        $c->select($this->modx->getSelectColumns($this->classKey, 'TicketAuthor'));
        $c->select(array(
            'username' => 'User.username',
            'fullname' => 'UserProfile.fullname',
            'active' => 'User.active',
            'blocked' => 'UserProfile.blocked',
        ));

        if ($query = $this->getProperty('query', null)) {
            $c->where(array(
                'User.username:LIKE' => "%{$query}%",
                'OR:UserProfile.fullname:LIKE' => "%{$query}%",
            ));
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

        if (empty($array['fullname'])) {
            $array['fullname'] = $array['username'];
        }
        $array['stars'] = $array['stars_tickets3'] + $array['stars_comments'];

        return $array;
    }
}
