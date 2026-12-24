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
    public function getProperties() { return $this->properties; }
    public function setProperties($properties, $merge = false) { return $this; }
    public function success($msg = '', $object = null) { return array('success' => true); }
    public function failure($msg = '', $object = null) { return array('success' => false); }
    public function hasErrors() { return false; }
    public function addFieldError($key, $message = '') {}
}
class ModelProcessor extends Processor {}

namespace MODX\Revolution\Processors\Model;
class GetListProcessor extends \MODX\Revolution\Processors\Processor {
    public $classKey;
    public $object;
    public function prepareQueryBeforeCount(\xPDO\Om\xPDOQuery $c) { return $c; }
    public function prepareQueryAfterCount(\xPDO\Om\xPDOQuery $c) { return $c; }
    public function getData() { return array('results' => array(), 'total' => 0); }
    public function iterate(array $data) { return array(); }
    public function outputArray(array $array, $count = false) { return ''; }
}
class CreateProcessor extends \MODX\Revolution\Processors\Processor {
    public $object;
    public $classKey;
    public $beforeSaveEvent = '';
    public $afterSaveEvent = '';
    public function beforeSet() { return true; }
    public function beforeSave() { return true; }
    public function afterSave() { return true; }
    public function cleanup() { return $this->success(); }
}
class UpdateProcessor extends CreateProcessor {}
class RemoveProcessor extends \MODX\Revolution\Processors\Processor {
    public $object;
    public $classKey;
    public function beforeRemove() { return true; }
    public function afterRemove() { return true; }
    public function cleanup() { return $this->success(); }
}
class Processor extends \MODX\Revolution\Processors\Processor {}
namespace MODX\Revolution\Processors\Resource;
class Create extends \MODX\Revolution\Processors\Model\CreateProcessor { public $classKey = 'modResource'; }
class Update extends \MODX\Revolution\Processors\Model\UpdateProcessor { public $classKey = 'modResource'; }
class Delete extends \MODX\Revolution\Processors\Model\RemoveProcessor { public $classKey = 'modResource'; }
class Undelete extends \MODX\Revolution\Processors\Model\UpdateProcessor { public $classKey = 'modResource'; }
