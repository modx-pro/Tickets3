<?php
namespace MODX\Revolution\Processors;
class Processor {
    public $modx;
    public $properties = array();
    public function __construct($modx = null, array $properties = array()) {}
    public function initialize() { return true; }
    public function process() { return array(); }
    public function getProperty($k, $default = null) { return $default; }
    public function setProperty($k, $v) {}
    public function unsetProperty($key) { unset($this->properties[$key]); }
    public function setDefaultProperties(array $properties = array()) { $this->properties = array_merge($properties, $this->properties); }
    public function getProperties() { return $this->properties; }
    public function setProperties($properties, $merge = false) { return $this; }
    public function success($msg = '', $object = null) { return array('success' => true); }
    public function failure($msg = '', $object = null) { return array('success' => false); }
    public function hasErrors() { return false; }
    public function addFieldError($key, $message = '') {}
    public function outputArray(array $array, $count = false) { return ''; }
}
class ModelProcessor extends Processor {
    public $object;
    public $objectType = 'object';
    public $classKey;
    public $primaryKeyField = 'id';
    public $languageTopics = array();
}

namespace MODX\Revolution\Processors\Model;
class GetListProcessor extends \MODX\Revolution\Processors\ModelProcessor {
    public $defaultSortField = 'name';
    public $defaultSortDirection = 'ASC';
    public $checkListPermission = true;
    public $currentIndex = 0;
    public $listTotal = 0;
    public function beforeQuery() { return true; }
    public function beforeIteration(array $list) { return $list; }
    public function afterIteration(array $list) { return $list; }
    public function getSortClassKey() { return $this->classKey; }
    public function prepareQueryBeforeCount(\xPDO\Om\xPDOQuery $c) { return $c; }
    public function prepareQueryAfterCount(\xPDO\Om\xPDOQuery $c) { return $c; }
    public function getData() { return array('results' => array(), 'total' => 0); }
    public function iterate(array $data) { return array(); }
    public function outputArray(array $array, $count = false) { return ''; }
    public function prepareRow(\xPDO\Om\xPDOObject $object) { return $object->toArray(); }
}
class CreateProcessor extends \MODX\Revolution\Processors\ModelProcessor {
    public $beforeSaveEvent = '';
    public $afterSaveEvent = '';
    public function initialize() { return true; }
    public function beforeSet() { return true; }
    public function beforeSave() { return true; }
    public function afterSave() { return true; }
    public function cleanup() { return $this->success(); }
}
class UpdateProcessor extends \MODX\Revolution\Processors\ModelProcessor {
    public $beforeSaveEvent = '';
    public $afterSaveEvent = '';
    public function initialize() { return true; }
    public function beforeSet() { return true; }
    public function beforeSave() { return true; }
    public function afterSave() { return true; }
    public function cleanup() { return $this->success(); }
}
class GetProcessor extends \MODX\Revolution\Processors\ModelProcessor {
    public function initialize() { return true; }
    public function cleanup() { return $this->success(); }
}
class RemoveProcessor extends \MODX\Revolution\Processors\ModelProcessor {
    public function initialize() { return true; }
    public function beforeRemove() { return true; }
    public function afterRemove() { return true; }
    public function cleanup() { return $this->success(); }
}
class Processor extends \MODX\Revolution\Processors\Processor {}
namespace MODX\Revolution\Processors\Resource;
class Create extends \MODX\Revolution\Processors\Model\CreateProcessor {
    public $classKey = 'modResource';
    public $parentResource;
    public $workingContext;
    public function setFieldDefaults() { return true; }
    public function prepareAlias() { return ''; }
    public function addTemplateVariables() { return true; }
    public function clearCache() {}
}
class Update extends \MODX\Revolution\Processors\Model\UpdateProcessor {
    public $classKey = 'modResource';
    public $parentResource;
    public $workingContext;
    public function handleParent() { return true; }
    public function checkFriendlyAlias() { return ''; }
    public function checkPublishingPermissions() { return true; }
    public function saveTemplateVariables() { return true; }
    public function clearCache() {}
}
class Delete extends \MODX\Revolution\Processors\Processor {
    public $resource;
    public $deletedTime = 0;
}
class Undelete extends \MODX\Revolution\Processors\Processor {
    public $resource;
}
class Publish extends \MODX\Revolution\Processors\Processor {
    public $resource;
    public function fireAfterPublish() {}
}
class Unpublish extends \MODX\Revolution\Processors\Processor {
    public $resource;
}
