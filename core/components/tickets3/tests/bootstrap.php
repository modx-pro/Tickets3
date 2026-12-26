<?php

$vendor = dirname(__DIR__) . '/vendor/autoload.php';
if (!is_file($vendor)) {
    fwrite(STDERR, "Run composer install in core/components/tickets3 first.\n");
    exit(1);
}

require $vendor;

error_reporting(E_ALL & ~E_DEPRECATED);

$tmp = __DIR__ . '/tmp';
if (!is_dir($tmp) && !mkdir($tmp, 0777, true) && !is_dir($tmp)) {
    fwrite(STDERR, "Cannot create {$tmp}\n");
    exit(1);
}

if (!defined('MODX_CORE_PATH')) {
    $core = $tmp . '/core/';
    if (!is_dir($core . 'cache') && !mkdir($core . 'cache', 0777, true) && !is_dir($core . 'cache')) {
        fwrite(STDERR, "Cannot create {$core}cache\n");
        exit(1);
    }
    define('MODX_CORE_PATH', $core);
}
if (!defined('MODX_ASSETS_PATH')) {
    define('MODX_ASSETS_PATH', $tmp . '/assets/');
}
if (!defined('MODX_BASE_PATH')) {
    define('MODX_BASE_PATH', $tmp . '/');
}
if (!defined('MODX_ASSETS_URL')) {
    define('MODX_ASSETS_URL', '/assets/');
}

require __DIR__ . '/Stubs/ModxStub.php';

require_once dirname(__DIR__) . '/autoload.php';
tickets3_register_model_autoload(dirname(__DIR__));
