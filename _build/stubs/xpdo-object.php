<?php
namespace xPDO\Om {
    class xPDOObject {
        public $xpdo;
        public function __construct($xpdo = null) { $this->xpdo = $xpdo; }
        public function get($k) { return null; }
        public function set($k, $v = null) { return true; }
        public function save($cacheFlag = null) { return true; }
        public function remove(array $ancestors = array()) { return true; }
        public function toArray($keyPrefix = '', $rawValues = false, $excludeLazy = false) { return array(); }
        public function fromArray($flds, $keyPrefix = '', $setPrimaryKeys = false, $rawValues = false, $adhocValues = false) { return true; }
        public function getOne($alias) { return null; }
        public function getMany($alias, $criteria = null) { return array(); }
        public function addOne($obj, $alias = '') { return true; }
        public function addMany(&$obj, $alias = '') { return true; }
        public function isNew() { return false; }
        public function isDirty($key = '') { return false; }
    }
    class xPDOSimpleObject extends xPDOObject {}
    class xPDOQuery {
        public function where($criteria) { return $this; }
        public function andCondition($criteria, $conjunction = null, $binding = null) { return $this; }
        public function orCondition($criteria, $binding = null) { return $this; }
        public function sortby($column, $direction = 'ASC') { return $this; }
        public function limit($limit, $offset = 0) { return $this; }
        public function select($columns = '*') { return $this; }
        public function leftJoin($class, $alias = '', $conditions = null) { return $this; }
        public function innerJoin($class, $alias = '', $conditions = null) { return $this; }
        public function groupby($column) { return $this; }
        public function prepare($options = array()) { return true; }
        public function stmt() { return null; }
    }
}
namespace MODX\Revolution {
    class modX {
        public const LOG_LEVEL_FATAL = 0;
        public const LOG_LEVEL_ERROR = 1;
        public const LOG_LEVEL_WARN = 2;
        public const LOG_LEVEL_INFO = 3;
        public const LOG_LEVEL_DEBUG = 4;

        public $user;
        public $context;
        public $resource;
        public $placeholders = array();
        public $lexicon;
        public $cacheManager;
        public $request;
        public $event;
        public $services;
        public function getOption($key, $options = null, $default = null) { return $default; }
        public function getObject($className, $criteria = null) { return null; }
        public function getCollection($className, $criteria = null) { return array(); }
        public function getIterator($className, $criteria = null) { return array(); }
        public function getCount($className, $criteria = null) { return 0; }
        public function newObject($className, $fields = array()) { return null; }
        public function newQuery($class, $criteria = null) { return new \xPDO\Om\xPDOQuery(); }
        public function setPlaceholder($key, $value) {}
        public function getChunk($name, $properties = array()) { return ''; }
        public function lexicon($key, $params = array()) { return $key; }
        public function log($level, $msg) {}
        public function sendError($type = '', $options = array()) {}
        public function makeUrl($id, $context = '', $args = '', $scheme = -1) { return ''; }
        public function invokeEvent($name, $params = array()) { return array(); }
        public function removeCollection($class, $criteria) { return true; }
        public function hasPermission($permission) { return true; }
        public function isLoggedIn($context = '') { return false; }
        public function getService($name, $class = '', $path = '', $params = array()) { return null; }
        public function addPackage($pkg, $path = '', $tablePrefix = null) {}
        public function quote($str) { return "'".$str."'"; }
    }
    class modResource extends \xPDO\Om\xPDOSimpleObject {}
    class modUser extends \xPDO\Om\xPDOSimpleObject {}
    class modUserProfile extends \xPDO\Om\xPDOSimpleObject {}
    class modFileMediaSource extends \xPDO\Om\xPDOSimpleObject {}
}
