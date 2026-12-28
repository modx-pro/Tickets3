<?php

/**
 * Minimal MODX stubs for unit tests without a live MODX core.
 *
 * Extracted from the former standalone harness
 * _build/test.comment-jevix-contract.php (see #227). The base classes
 * keep the historical global symbols (modX and the modObject* processor
 * bases) the ported code still type-hints/extents; MODX 3 namespaced
 * aliases and processor bases are declared at the bottom of the file.
 */

namespace {

    class modX
    {
        public const LOG_LEVEL_DEBUG = 1;
        public const LOG_LEVEL_INFO = 2;
        public const LOG_LEVEL_ERROR = 3;
        public const LOG_LEVEL_WARN = 4;

        public $context;
        public $error;
        public $lexicon;
        public $cacheManager;
        public $user;
        public $jevixInstalled = true;
        public $logs = array();
        public $request;
        public $service;
        /** @var array|null null = allow everything (legacy default) */
        public $permissionList = null;

        public function __construct()
        {
            $this->context = new class {
                public $key = 'web';

                public function get($k)
                {
                    return $k === 'key' ? 'web' : null;
                }
            };
            $this->lexicon = new class {
                public function load()
                {
                }
            };
            $this->cacheManager = new class {
                public $store = array();
                public $deleted = array();

                public function get($key)
                {
                    return $this->store[$key] ?? null;
                }

                public function set($key, $value, $ttl = 0)
                {
                    unset($ttl);
                    $this->store[$key] = $value;
                }

                public function delete($key)
                {
                    $this->deleted[] = $key;
                    unset($this->store[$key]);
                }
            };
            $this->error = new class {
                public function reset()
                {
                }
            };
            $this->request = new class {
                public function getClientIp()
                {
                    return array('ip' => '127.0.0.1');
                }
            };
            $this->user = new class {
                public $id = 0;
                public $authenticated = false;

                public function get($key)
                {
                    unset($key);

                    return false;
                }

                public function isMember($groups)
                {
                    unset($groups);

                    return false;
                }

                public function hasSessionContext($context)
                {
                    unset($context);

                    return $this->authenticated;
                }

                public function isAuthenticated($context)
                {
                    unset($context);

                    return $this->authenticated;
                }
            };
        }

        public function getOption($key, $options = null, $default = null)
        {
            unset($key, $options);

            return $default;
        }

        public function getService($name, $class = '', $path = '')
        {
            unset($name, $class, $path);

            return $this->service;
        }

        /** @var array<string, int> per-class getCount overrides for tests */
        public $stubCounts = array();

        public function addPackage($name, $path = '')
        {
            unset($name, $path);
        }

        public function runProcessor($action = '', $data = array(), $options = array())
        {
            unset($data, $options);

            return array('action' => $action);
        }

        public function getCount($class, $criteria = null)
        {
            unset($criteria);
            $class = self::normalizeClass($class);
            if (array_key_exists($class, $this->stubCounts)) {
                return $this->stubCounts[$class];
            }

            return $class === 'TicketThread' ? 1 : 0;
        }

        public function newQuery($class, $criteria = null)
        {
            unset($class, $criteria);

            return new class {
                public function andCondition($condition, $conjunction = null, $group = null)
                {
                    unset($condition, $conjunction, $group);

                    return $this;
                }
            };
        }

        public function newObject($class, $fields = array())
        {
            unset($class);
            $object = new CommentTestObject();
            if (is_array($fields)) {
                $object->fromArray($fields);
            }

            return $object;
        }

        /**
         * Map MODX 3 FQCN strings used by the spike-ported code to the
         * stub's short legacy names.
         */
        public static function normalizeClass($class)
        {
            if (!is_string($class)) {
                return $class;
            }
            foreach (array('tickets3\\Model\\', 'MODX\\Revolution\\') as $prefix) {
                if (strpos($class, $prefix) === 0) {
                    return substr($class, strlen($prefix));
                }
            }

            return $class;
        }

        public function getFieldMeta($class)
        {
            unset($class);

            return array_fill_keys(array(
            'createdby',
            'createdon',
            'deleted',
            'deletedby',
            'deletedon',
            'editedby',
            'editedon',
            'email',
            'ip',
            'name',
            'parent',
            'properties',
            'published',
            'raw',
            'text',
            'thread',
            ), true);
        }

        public function getObject($class, $criteria = null)
        {
            $class = self::normalizeClass($class);
            if ($class === 'modSnippet') {
                return $this->jevixInstalled ? (object)array('name' => 'Jevix') : null;
            }
            if ($class === 'TicketThread') {
                $thread = new CommentTestObject();
                $name = 'resource-1';
                $id = 1;
                if (is_array($criteria)) {
                    if (isset($criteria['name'])) {
                        $name = (string)$criteria['name'];
                    }
                    if (isset($criteria['id'])) {
                        $id = (int)$criteria['id'];
                    }
                } elseif (is_numeric($criteria)) {
                    $id = (int)$criteria;
                }
                $thread->fromArray(array('id' => $id, 'name' => $name, 'properties' => array(), 'deleted' => 0, 'closed' => 0));

                return $thread;
            }

            return null;
        }

        public function hasPermission($permission)
        {
            return $this->permissionList === null || in_array($permission, $this->permissionList, true);
        }

        public function lexicon($key, $placeholders = array())
        {
            unset($placeholders);

            return $key;
        }

        public function log($level, $message)
        {
            $this->logs[] = array($level, $message);
        }

        public function stripTags($value)
        {
            return strip_tags((string)$value);
        }
    }

    class modProcessorResponse
    {
        public $modx;
        public $response;

        public function __construct(modX &$modx, $response = array())
        {
            $this->modx = &$modx;
            $this->response = $response;
        }

        public function isError()
        {
            return empty($this->response) || !is_array($this->response) || empty($this->response['success']);
        }

        public function getMessage()
        {
            return isset($this->response['message']) ? $this->response['message'] : '';
        }

        public function getResponse()
        {
            return $this->response;
        }
    }

    class modObjectCreateProcessor
    {
        public $modx;
        public $object;
        public $properties = array();
        public $fieldErrors = array();

        public function addFieldError($field, $message)
        {
            $this->fieldErrors[$field] = $message;
        }

        public function hasErrors()
        {
            return !empty($this->fieldErrors);
        }

        public function beforeSet()
        {
            return true;
        }

        public function beforeSave()
        {
            return true;
        }

        public function getProperties()
        {
            return $this->properties;
        }

        public function getProperty($key, $default = null)
        {
            return array_key_exists($key, $this->properties) ? $this->properties[$key] : $default;
        }

        public function process()
        {
            if (method_exists($this, 'checkPermissions') && !$this->checkPermissions()) {
                return false;
            }

            $beforeSet = $this->beforeSet();
            if ($beforeSet !== true) {
                return $beforeSet;
            }

            $this->object->fromArray($this->properties);
            $beforeSave = $this->beforeSave();
            if ($beforeSave !== true) {
                return $beforeSave;
            }

            $this->object->save();

            return true;
        }

        public function setProperties(array $properties)
        {
            $this->properties = array_merge($this->properties, $properties);
        }

        public function setProperty($key, $value)
        {
            $this->properties[$key] = $value;
        }

        public function unsetProperty($key)
        {
            unset($this->properties[$key]);
        }
    }

    class modObjectUpdateProcessor extends modObjectCreateProcessor
    {
    }

    class CommentTestObject
    {
        public $savedValues = array();
        public $saveCalls = 0;
        public $values = array();

        public function __get($key)
        {
            return $this->values[$key] ?? null;
        }

        public function __set($key, $value)
        {
            $this->values[$key] = $value;
        }

        public function __isset($key)
        {
            return isset($this->values[$key]);
        }

        public function fromArray(array $values)
        {
            $this->values = array_merge($this->values, $values);
        }

        public function get($key)
        {
            return array_key_exists($key, $this->values) ? $this->values[$key] : null;
        }

        public function set($key, $value)
        {
            $this->values[$key] = $value;
        }

        public function getOne($alias)
        {
            unset($alias);

            return null;
        }

        public function checkWebContent($content)
        {
            strip_tags($content);

            return null;
        }

        public function save()
        {
            $this->saveCalls++;
            $this->savedValues = $this->values;

            return true;
        }
    }

// The Tickets3 service lives in the Tickets3\ namespace and its
// constructor type-hints \MODX\Revolution\modX; alias the stub so
// unit tests can instantiate it.
    class_alias('modX', 'MODX\\Revolution\\modX');

}

// Stub for the MODX 3 processor response: the real class lives in
// MODX\Revolution\Processors and the unit harness only needs
// success/isError/message behavior.
namespace MODX\Revolution\Processors {
    class ProcessorResponse
    {
        public $modx;
        public $response;

        public function __construct($modx = null, $response = array())
        {
            $this->modx = $modx;
            $this->response = $response;
        }

        public function isError()
        {
            return empty($this->response['success']);
        }

        public function getMessage()
        {
            return isset($this->response['message']) ? $this->response['message'] : '';
        }

        public function getResponse()
        {
            return $this->response;
        }

        public function getObject()
        {
            return isset($this->response['object']) ? $this->response['object'] : array();
        }

        public function getFieldErrors()
        {
            return array();
        }
    }

    class ModelProcessor
    {
        public $modx;
        public $properties = array();
        public $classKey = '';

        public function __construct($modx = null, array $properties = array())
        {
            $this->modx = $modx;
            $this->properties = $properties;
        }

        public function getProperty($key, $default = null)
        {
            return array_key_exists($key, $this->properties) ? $this->properties[$key] : $default;
        }

        public function setProperties(array $properties)
        {
            $this->properties = array_merge($this->properties, $properties);
        }

        public function initialize()
        {
            return true;
        }

        public function process()
        {
            return $this->failure();
        }

        public function success($msg = '', $object = null)
        {
            return array('success' => true, 'message' => $msg, 'object' => $object);
        }

        public function failure($msg = '', $object = null)
        {
            return array('success' => false, 'message' => $msg, 'object' => $object);
        }

        public function run()
        {
            $initialized = $this->initialize();
            if ($initialized !== true) {
                $payload = $this->failure(is_string($initialized) ? $initialized : '');
            } else {
                $payload = $this->process();
            }
            if ($payload instanceof ProcessorResponse) {
                return $payload;
            }
            if (!is_array($payload)) {
                $payload = array(
                    'success' => $payload === true,
                    'message' => is_string($payload) ? $payload : '',
                );
            }

            return new ProcessorResponse($this->modx, $payload);
        }
    }
}

// Stub MODX 3 processor bases: the ported Tickets3 processors
// extend these; behavior mirrors the base stubs above.
namespace MODX\Revolution\Processors\Model {
    class CreateProcessor extends \modObjectCreateProcessor
    {
    }

    class UpdateProcessor extends \modObjectUpdateProcessor
    {
    }

    class GetProcessor extends \modObjectCreateProcessor
    {
        public function initialize()
        {
            return true;
        }

        public function cleanup()
        {
            return $this->success('', $this->object ? $this->object->toArray() : array());
        }

        public function success($msg = '', $object = null)
        {
            return new \MODX\Revolution\Processors\ProcessorResponse(
                $this->modx,
                array('success' => true, 'message' => $msg, 'object' => $object)
            );
        }
    }
}

namespace MODX\Revolution\Sources {
    class modMediaSource
    {
        public $errors = array();

        public function get($key)
        {
            unset($key);

            return null;
        }

        public function set($key, $value)
        {
            unset($key, $value);
        }

        public function initialize()
        {
            return true;
        }

        public function getPropertyList()
        {
            return array();
        }

        public function createContainer($path, $slash = '/')
        {
            unset($path, $slash);

            return true;
        }

        public function getObjectUrl($path)
        {
            return $path;
        }

        public function removeObject($path)
        {
            unset($path);

            return true;
        }

        public function uploadObjectsToContainer($path, array $objects)
        {
            unset($path, $objects);

            return true;
        }
    }

    class modFileMediaSource extends modMediaSource
    {
        public function createObject($path, $name, $content)
        {
            unset($path, $name, $content);

            return true;
        }
    }
}

namespace {

    class_alias('modObjectCreateProcessor', 'MODX\\Revolution\\Processors\\Resource\\Create');
    class_alias('modObjectUpdateProcessor', 'MODX\\Revolution\\Processors\\Resource\\Update');
}

namespace xPDO\Om {

    if (!class_exists(xPDOSimpleObject::class, false)) {
        class xPDOSimpleObject
        {
        }
    }
}
