<?php

namespace Tickets3\Processors\Web\User;

use MODX\Revolution\Processors\Processor;

class Search extends Processor
{
    public $languageTopics = array('tickets3:default');

    public function checkPermissions()
    {
        if (! (bool) $this->modx->getOption('tickets3.mentions', null, false)) {
            return false;
        }

        return true;
    }

    public function process()
    {
        $query = trim((string)$this->getProperty('query', ''));
        if (mb_strlen($query) < 2) {
            return $this->success('', array('results' => array()));
        }

        // Guard against oversized input.
        if (mb_strlen($query) > 50) {
            $query = mb_substr($query, 0, 50);
        }

        // Strip backslashes (LIKE escape char) and escape wildcards.
        $query = str_replace('\\', '', $query);
        $query = str_replace(array('%', '_'), array('\\%', '\\_'), $query);

        $limit = (int)$this->getProperty('limit', 10);
        if ($limit < 1 || $limit > 50) {
            $limit = 10;
        }

        $q = $this->modx->newQuery('MODX\\Revolution\\modUser');
        $q->innerJoin(
            'MODX\\Revolution\\modUserProfile',
            'Profile',
            'Profile.internalKey = modUser.id'
        );
        $q->select(array(
            'id' => 'modUser.id',
            'username' => 'modUser.username',
            'fullname' => 'Profile.fullname',
        ));
        $q->where(array(
            'modUser.username:LIKE' => '%' . $query . '%',
            'OR:Profile.fullname:LIKE' => '%' . $query . '%',
        ));
        $q->where(array(
            'modUser.active' => 1,
            'Profile.blocked' => 0,
        ));
        $q->sortby('modUser.username', 'ASC');
        $q->limit($limit);

        $users = array();
        if ($q->prepare() && $q->stmt->execute()) {
            while ($row = $q->stmt->fetch(\PDO::FETCH_ASSOC)) {
                $author = $this->modx->getObject('tickets3\\Model\\TicketAuthor', (int)$row['id']);
                $users[] = array(
                    'id' => (int)$row['id'],
                    'username' => (string)$row['username'],
                    'fullname' => !empty($row['fullname']) ? (string)$row['fullname'] : '',
                    'rating' => $author ? (float)$author->get('rating') : 0.0,
                );
            }
        }

        return $this->success('', array('results' => $users));
    }
}
