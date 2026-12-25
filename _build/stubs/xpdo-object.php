<?php

namespace xPDO {
    class xPDO
    {
        public const LOG_LEVEL_FATAL = 0;
        public const LOG_LEVEL_ERROR = 1;
        public const LOG_LEVEL_WARN = 2;
        public const LOG_LEVEL_INFO = 3;
        public const LOG_LEVEL_DEBUG = 4;

        /**
         * @param mixed $key
         * @param mixed $options
         * @param mixed $default
         * @param mixed $skipEmpty
         *
         * @return mixed
         */
        public function getOption($key, $options = null, $default = null, $skipEmpty = false)
        {
            unset($key, $options, $skipEmpty);

            return $default;
        }

        /**
         * @template T of object
         * @param class-string<T>|string $className
         * @param mixed $criteria
         * @param mixed $cacheFlag
         *
         * @return T|null
         */
        public function getObject($className, $criteria = null, $cacheFlag = true)
        {
            unset($className, $criteria, $cacheFlag);

            return null;
        }

        public function getSelectColumns(
            $className,
            $tableAlias = '',
            $columnPrefix = '',
            $columns = array(),
            $exclude = false
        ) {
            unset($className, $tableAlias, $columnPrefix, $columns, $exclude);

            return '';
        }

        public function getFieldMeta($className, $includeExtended = false)
        {
            unset($className, $includeExtended);

            return array();
        }

        /**
         * @param mixed $className
         * @param mixed $type
         * @param mixed $cacheFlag
         *
         * @return \xPDO\Om\xPDOQuery
         */
        public function getCriteria($className, $type = null, $cacheFlag = true)
        {
            return new \xPDO\Om\xPDOQuery($this, $className, $type);
        }

        public function addDerivativeCriteria($className, $criteria)
        {
            unset($className);

            return $criteria;
        }

        /**
         * @return array<int, \xPDO\Om\xPDOObject>
         */
        public function getCollection($className, $criteria = null)
        {
            unset($className, $criteria);

            return array();
        }

        /**
         * @return array<int, \xPDO\Om\xPDOObject>
         */
        public function getIterator($className, $criteria = null)
        {
            unset($className, $criteria);

            return array();
        }

        public function getCount($className, $criteria = null)
        {
            unset($className, $criteria);

            return 0;
        }

        /**
         * @template T of object
         * @param class-string<T>|string $className
         * @param mixed $fields
         *
         * @return T
         */
        public function newObject($className, $fields = array())
        {
            unset($fields);

            if (is_string($className) && class_exists($className)) {
                return new $className($this);
            }

            return new \xPDO\Om\xPDOObject($this);
        }

        public function newQuery($class, $criteria = null)
        {
            return new \xPDO\Om\xPDOQuery($this, $class, $criteria);
        }

        public function log($level, $msg)
        {
            unset($level, $msg);
        }

        /**
         * @return array<int, mixed>
         */
        public function invokeEvent($name, $params = array())
        {
            unset($name, $params);

            return array();
        }

        public function removeCollection($class, $criteria)
        {
            unset($class, $criteria);

            return true;
        }

        /**
         * @template T of object
         * @param string $name
         * @param class-string<T>|string $class
         * @param string $path
         * @param array<string, mixed> $params
         *
         * @return ($class is class-string<T> ? T|null : object|null)
         */
        public function getService($name, $class = '', $path = '', $params = array())
        {
            unset($name, $class, $path, $params);

            return null;
        }

        public function addPackage($pkg, $path = '', $tablePrefix = null)
        {
            unset($pkg, $path, $tablePrefix);
        }

        public function loadClass($fqn, $path = '', $ignorePkg = false, $transient = false)
        {
            unset($path, $ignorePkg, $transient);

            return $fqn;
        }

        /**
         * @return string|null
         */
        public function getTableName($className, $includeDb = false)
        {
            unset($className, $includeDb);

            return '';
        }

        /**
         * @return \xPDO\Om\xPDOStatement|false
         */
        public function query($query)
        {
            unset($query);

            return new \xPDO\Om\xPDOStatement();
        }

        public function quote($str)
        {
            return "'" . $str . "'";
        }
    }
}

namespace xPDO\Om {
    class xPDOObject
    {
        public $xpdo;
        /** @var int|string|null */
        public $id;
        /** @var bool */
        public $_new = true;

        public function __construct($xpdo = null)
        {
            $this->xpdo = $xpdo;
        }

        /**
         * @param mixed $key
         *
         * @return mixed
         */
        public function __get($key)
        {
            unset($key);

            return null;
        }

        /**
         * @param mixed $key
         * @param mixed $value
         */
        public function __set($key, $value)
        {
            unset($key, $value);
        }

        /**
         * @param mixed $k
         *
         * @return mixed
         */
        public function get($k, $format = null, $formatTemplate = null)
        {
            unset($k, $format, $formatTemplate);

            return null;
        }

        /**
         * @param mixed $k
         * @param mixed $v
         * @param mixed $vType
         */
        public function set($k, $v = null, $vType = '')
        {
            unset($k, $v, $vType);

            return true;
        }

        /**
         * @param mixed $cacheFlag
         *
         * @phpstan-impure
         *
         * @return bool
         */
        public function save($cacheFlag = null)
        {
            unset($cacheFlag);

            return true;
        }

        public function remove(array $ancestors = array())
        {
            unset($ancestors);

            return true;
        }

        public function toArray($keyPrefix = '', $rawValues = false, $excludeLazy = false, $includeRelated = false)
        {
            unset($keyPrefix, $rawValues, $excludeLazy, $includeRelated);

            return array();
        }

        public function fromArray(
            $flds,
            $keyPrefix = '',
            $setPrimaryKeys = false,
            $rawValues = false,
            $adhocValues = false
        ) {
            unset($flds, $keyPrefix, $setPrimaryKeys, $rawValues, $adhocValues);

            return true;
        }

        /**
         * @return xPDOObject|null
         */
        public function getOne($alias, $criteria = null, $cacheFlag = true)
        {
            unset($alias, $criteria, $cacheFlag);

            return null;
        }

        /**
         * @return array<int, xPDOObject>
         */
        public function getMany($alias, $criteria = null, $cacheFlag = true)
        {
            unset($alias, $criteria, $cacheFlag);

            return array();
        }

        public function getOption($key, $options = null, $default = null)
        {
            unset($key, $options);

            return $default;
        }

        /**
         * @param \xPDO\xPDO $xpdo
         * @param mixed $className
         * @param mixed $criteria
         * @param mixed $cacheFlag
         *
         * @return static|null
         */
        public static function load(\xPDO\xPDO &$xpdo, $className, $criteria = null, $cacheFlag = true)
        {
            unset($xpdo, $className, $criteria, $cacheFlag);

            return null;
        }

        /**
         * @param \xPDO\xPDO $xpdo
         * @param mixed $className
         * @param mixed $criteria
         * @param mixed $cacheFlag
         *
         * @return array
         */
        public static function loadCollection(\xPDO\xPDO &$xpdo, $className, $criteria = null, $cacheFlag = true)
        {
            unset($xpdo, $className, $criteria, $cacheFlag);

            return array();
        }

        public function addOne($obj, $alias = '')
        {
            unset($obj, $alias);

            return true;
        }

        public function addMany(&$obj, $alias = '')
        {
            unset($obj, $alias);

            return true;
        }

        public function isNew()
        {
            return false;
        }

        /**
         * @param mixed $key
         *
         * @return bool
         */
        public function isDirty($key = '')
        {
            unset($key);

            return false;
        }
    }

    class xPDOSimpleObject extends xPDOObject
    {
    }

    class xPDOQuery
    {
        public $stmt;

        public function __construct($xpdo = null, $class = '', $criteria = null)
        {
            unset($xpdo, $class, $criteria);
            $this->stmt = new xPDOStatement();
        }

        public function where($criteria)
        {
            unset($criteria);

            return $this;
        }

        public function andCondition($criteria, $conjunction = null, $binding = null)
        {
            unset($criteria, $conjunction, $binding);

            return $this;
        }

        public function orCondition($criteria, $binding = null)
        {
            unset($criteria, $binding);

            return $this;
        }

        public function sortby($column, $direction = 'ASC')
        {
            unset($column, $direction);

            return $this;
        }

        public function limit($limit, $offset = 0)
        {
            unset($limit, $offset);

            return $this;
        }

        public function select($columns = '*')
        {
            unset($columns);

            return $this;
        }

        public function leftJoin($class, $alias = '', $conditions = null)
        {
            unset($class, $alias, $conditions);

            return $this;
        }

        public function innerJoin($class, $alias = '', $conditions = null)
        {
            unset($class, $alias, $conditions);

            return $this;
        }

        public function groupby($column)
        {
            unset($column);

            return $this;
        }

        public function prepare($options = array())
        {
            unset($options);

            return true;
        }

        public function stmt()
        {
            return $this->stmt;
        }
    }

    class xPDOStatement
    {
        public function execute($inputs = null)
        {
            unset($inputs);

            return true;
        }

        public function fetch($mode = null)
        {
            unset($mode);

            return false;
        }

        public function fetchAll($mode = null)
        {
            unset($mode);

            return array();
        }

        public function rowCount()
        {
            return 0;
        }
    }
}

namespace MODX\Revolution {
    class modX extends \xPDO\xPDO
    {
        public $user;
        public $context;
        public $resource;
        public $placeholders = array();
        public $lexicon;
        public $cacheManager;
        public $request;
        public $event;
        public $services;
        public $parser;
        public $error;
        public $startTime;
        public $executedQueries = 0;
        public $queryTime = 0;
        /** @var array<string, mixed>|null */
        public $version;

        public function setPlaceholders($placeholders, $namespace = '')
        {
            unset($placeholders, $namespace);
        }

        public function stripTags($html, $allowed = '', $patterns = array(), $depth = 10)
        {
            unset($allowed, $patterns, $depth);

            return $html;
        }

        /**
         * @return \MODX\Revolution\Processors\ProcessorResponse|null
         */
        public function runProcessor($action = '', $scriptProperties = array(), $options = array())
        {
            unset($action, $scriptProperties, $options);

            return null;
        }

        public function getChildIds($id = null, $depth = 10, array $options = array())
        {
            unset($id, $depth, $options);

            return array();
        }

        public function getParser()
        {
            return $this->parser;
        }

        public function getVersionData()
        {
            return $this->version;
        }

        public function regClientCSS($src, $media = null)
        {
            unset($src, $media);

            return true;
        }

        public function regClientStartupScript($src, $plaintext = false)
        {
            unset($src, $plaintext);

            return true;
        }

        public function regClientScript($src, $plaintext = false)
        {
            unset($src, $plaintext);

            return true;
        }

        public function sendForward($id, $options = null, $sendErrorPage = true)
        {
            unset($id, $options, $sendErrorPage);
        }

        public function setPlaceholder($key, $value)
        {
            unset($key, $value);
        }

        public function getChunk($name, $properties = array())
        {
            unset($name, $properties);

            return '';
        }

        public function lexicon($key, $params = array())
        {
            unset($params);

            return $key;
        }

        public function sendError($type = '', $options = array())
        {
            unset($type, $options);
        }

        public function makeUrl($id, $context = '', $args = '', $scheme = -1)
        {
            unset($id, $context, $args, $scheme);

            return '';
        }

        public function hasPermission($permission)
        {
            unset($permission);

            return true;
        }

        public function isLoggedIn($context = '')
        {
            unset($context);

            return false;
        }

        public function getRequest()
        {
            return $this->request;
        }

        public function setLogLevel($level)
        {
            unset($level);
        }

        public function setLogTarget($target)
        {
            unset($target);
        }

        /**
         * @return int|false
         */
        public function findResource($uri, $context = '')
        {
            unset($uri, $context);

            return false;
        }

        public function sendRedirect($url, $options = false, $type = '', $responseCode = '')
        {
            unset($url, $options, $type, $responseCode);
        }

        public function runSnippet($snippetName, array $params = array())
        {
            unset($snippetName, $params);

            return '';
        }

        public function getParentIds($id = null, $height = 10, array $options = array())
        {
            unset($id, $height, $options);

            return array();
        }
    }

    class modResource extends \xPDO\Om\xPDOSimpleObject
    {
        /** @var string|null */
        public $class_key;
        /** @var string|null */
        public $alias;
        /** @var string|null */
        public $context_key;
        /** @var int|null */
        public $createdby;
        /** @var int|null */
        public $parent;
        /** @var mixed */
        public $privateweb;

        public function process()
        {
            return '';
        }

        public function getContent(array $options = array())
        {
            unset($options);

            return '';
        }

        public function cleanAlias($alias, array $options = array())
        {
            unset($options);

            return $alias;
        }

        public function getAliasPath($alias = '', array $fields = array())
        {
            unset($fields);

            return $alias;
        }

        /**
         * @return mixed
         */
        public function getProperties($namespace = 'core')
        {
            unset($namespace);

            return array();
        }

        public function setProperties(array $newProperties, $namespace = 'core', $merge = true)
        {
            unset($newProperties, $namespace, $merge);

            return true;
        }

        public function clearCache($context = '')
        {
            unset($context);

            return true;
        }
    }

    class modUser extends \xPDO\Om\xPDOSimpleObject
    {
        public function isMember($groups, $matchAll = false)
        {
            unset($groups, $matchAll);

            return false;
        }
    }

    class modContentType extends \xPDO\Om\xPDOSimpleObject
    {
        public function getExtension()
        {
            return '';
        }
    }

    class modAccessibleObject extends modResource
    {
        /**
         * @param mixed $criteria
         * @param mixed $targets
         *
         * @return bool
         */
        public function checkPolicy($criteria, $targets = null, ?modUser $user = null)
        {
            unset($criteria, $targets, $user);

            return true;
        }
    }

    class modUserProfile extends \xPDO\Om\xPDOSimpleObject
    {
    }

    class modFileMediaSource extends \xPDO\Om\xPDOSimpleObject
    {
    }

    class modSnippet extends \xPDO\Om\xPDOSimpleObject
    {
        public function getPropertySet($name)
        {
            unset($name);

            return array();
        }

        public function setCacheable($cacheable)
        {
            unset($cacheable);
        }

        public function process($properties = array())
        {
            unset($properties);

            return '';
        }
    }
}

namespace MODX\Revolution\Sources {
    class modMediaSource extends \xPDO\Om\xPDOSimpleObject
    {
        /** @var array<string, mixed> */
        public $errors = array();

        public function initialize()
        {
            return true;
        }

        public function getErrors()
        {
            return $this->errors;
        }

        /**
         * @return array<string, mixed>
         */
        public function getPropertyList()
        {
            return array();
        }

        /**
         * @return array<string, mixed>|false
         */
        public function getObjectContents($path)
        {
            unset($path);
            $contents = array();

            return $contents;
        }

        /**
         * @return array<string, mixed>
         */
        public function getProperties($parsed = false)
        {
            unset($parsed);

            return array();
        }

        public function createContainer($name, $parentContainer)
        {
            unset($name, $parentContainer);

            return true;
        }

        public function createObject($path, $name, $content)
        {
            unset($path, $name, $content);

            return true;
        }

        /**
         * @return string|false
         */
        public function getObjectUrl($object = '')
        {
            unset($object);

            return '';
        }

        public function moveObject($from, $to, $point = 'append', $to_source = 0)
        {
            unset($from, $to, $point, $to_source);

            return true;
        }

        public function removeObject($path)
        {
            unset($path);

            return true;
        }

        public function uploadObjectsToContainer($container, array $objects = array())
        {
            unset($container, $objects);

            return true;
        }
    }
}

namespace MODX\Revolution\Mail {
    class modMail
    {
        public const MAIL_BODY = 'body';
        public const MAIL_FROM = 'from';
        public const MAIL_FROM_NAME = 'from_name';
        public const MAIL_SENDER = 'sender';
        public const MAIL_SUBJECT = 'subject';
    }

    class modPHPMailer
    {
        /** @var object */
        public $mailer;

        public function __construct()
        {
            $this->mailer = (object) array('ErrorInfo' => '');
        }

        public function setHTML($html)
        {
            unset($html);
        }

        public function set($key, $value)
        {
            unset($key, $value);
        }

        public function address($type, $email, $name = '')
        {
            unset($type, $email, $name);

            return true;
        }

        public function send(array $attributes = array())
        {
            unset($attributes);

            return true;
        }

        public function reset(array $attributes = array())
        {
            unset($attributes);
        }
    }
}

namespace MODX\Revolution\Error {
    class modError
    {
        public $message;

        public function __construct($modx = null)
        {
            unset($modx);
        }
    }
}

namespace ModxPro\PdoTools {
    class Fetch
    {
        /** @var array<string, mixed> */
        public $config = array();
        /** @var int */
        public $idx = 0;

        public function setConfig(array $config = array(), $clean_timings = true)
        {
            unset($config, $clean_timings);
        }

        public function addTime($message, $delta = null)
        {
            unset($message, $delta);
        }

        public function run()
        {
            return '';
        }

        public function getObject($class, $where = '', $config = array())
        {
            unset($class, $where, $config);

            return array();
        }

        public function getCollection($class, $where = '', array $config = array())
        {
            unset($class, $where, $config);

            return array();
        }

        public function defineChunk(array $properties = array())
        {
            unset($properties);

            return '';
        }

        public function fastProcess($content, $processUncacheable = true)
        {
            unset($processUncacheable);

            return $content;
        }

        public function makePlaceholders(array $array = array(), $prefix = '')
        {
            unset($array, $prefix);

            return array();
        }

        public function getChunk($name, array $properties = array(), $fastMode = false)
        {
            unset($name, $properties, $fastMode);

            return '';
        }

        public function getTime()
        {
            return array();
        }
    }
}

namespace {
    if (!defined('MODX_CORE_PATH')) {
        define('MODX_CORE_PATH', '');
    }
    if (!defined('MODX_MANAGER_URL')) {
        define('MODX_MANAGER_URL', '');
    }
}
