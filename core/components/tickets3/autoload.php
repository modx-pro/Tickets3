<?php

/**
 * Autoload plain tickets3\Model classes that xPDO addPackage does not map.
 * Gallery3xSync is a helper, not an xPDO object, so processors cannot
 * rely on the model package alone.
 *
 * @param string $extraPath Extra root, with or without a trailing slash.
 */
function tickets3_register_model_autoload($extraPath)
{
    static $registered = array();

    $extraPath = rtrim((string)$extraPath, '/\\') . '/';
    if (isset($registered[$extraPath])) {
        return;
    }
    $registered[$extraPath] = true;

    $modelDir = $extraPath . 'model/tickets3/Model/';

    spl_autoload_register(static function ($class) use ($modelDir) {
        $prefix = 'tickets3\\Model\\';
        if (!is_string($class) || strpos($class, $prefix) !== 0) {
            return;
        }

        $relative = substr($class, strlen($prefix));
        if ($relative === '' || strpos($relative, '\\') !== false) {
            return;
        }
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $relative)) {
            return;
        }

        $file = $modelDir . $relative . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    }, true, false);
}
