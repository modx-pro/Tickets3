<?php

/** @var xPDOTransport $transport */
/** @var array $options */
/** @var modX $modx */
if ($transport->xpdo) {
    $modx =& $transport->xpdo;
    switch ($options[xPDOTransport::PACKAGE_ACTION]) {
        case xPDOTransport::ACTION_INSTALL:
        case xPDOTransport::ACTION_UPGRADE:
            $tmp = explode('/', MODX_ASSETS_URL);
            $assets = $tmp[count($tmp) - 2];

            $properties = array(
                'name' => 'Tickets Files',
                'description' => 'Default media source for files of tickets',
                'class_key' => 'MODX\Revolution\Sources\modFileMediaSource',
                'properties' => array(
                    'basePath' => array(
                        'name' => 'basePath',
                        'desc' => 'prop_file.basePath_desc',
                        'type' => 'textfield',
                        'lexicon' => 'core:source',
                        'value' => $assets . '/images/tickets/',
                    ),
                    'baseUrl' => array(
                        'name' => 'baseUrl',
                        'desc' => 'prop_file.baseUrl_desc',
                        'type' => 'textfield',
                        'lexicon' => 'core:source',
                        'value' => 'assets/images/tickets/',
                    ),
                    'imageExtensions' => array(
                        'name' => 'imageExtensions',
                        'desc' => 'prop_file.imageExtensions_desc',
                        'type' => 'textfield',
                        'lexicon' => 'core:source',
                        'value' => 'jpg,jpeg,png,gif',
                    ),
                    'allowedFileTypes' => array(
                        'name' => 'allowedFileTypes',
                        'desc' => 'prop_file.allowedFileTypes_desc',
                        'type' => 'textfield',
                        'lexicon' => 'core:source',
                        'value' => 'jpg,jpeg,png,gif',
                    ),
                    'thumbnailType' => array(
                        'name' => 'thumbnailType',
                        'desc' => 'prop_file.thumbnailType_desc',
                        'type' => 'list',
                        'lexicon' => 'core:source',
                        'options' => array(
                            array('text' => 'Png', 'value' => 'png'),
                            array('text' => 'Jpg', 'value' => 'jpg'),
                        ),
                        'value' => 'jpg',
                    ),
                    'thumbnails' => array(
                        'name' => 'thumbnails',
                        'desc' => 'tickets.source_thumbnails_desc',
                        'type' => 'textarea',
                        'lexicon' => 'tickets:setting',
                        'value' => '{"thumb":{"w":120,"h":90,"q":90,"zc":"1","bg":"000000"}}',
                    ),
                    'maxUploadWidth' => array(
                        'name' => 'maxUploadWidth',
                        'desc' => 'tickets.source_maxUploadWidth_desc',
                        'type' => 'numberfield',
                        'lexicon' => 'tickets:setting',
                        'value' => 1920,
                    ),
                    'maxUploadHeight' => array(
                        'name' => 'maxUploadHeight',
                        'desc' => 'tickets.source_maxUploadHeight_desc',
                        'type' => 'numberfield',
                        'lexicon' => 'tickets:setting',
                        'value' => 1080,
                    ),
                    'maxUploadSize' => array(
                        'name' => 'maxUploadSize',
                        'desc' => 'tickets.source_maxUploadSize_desc',
                        'type' => 'numberfield',
                        'lexicon' => 'tickets:setting',
                        'value' => 3145728,
                    ),
                    'imageNameType' => array(
                        'name' => 'imageNameType',
                        'desc' => 'tickets.source_imageNameType_desc',
                        'type' => 'list',
                        'lexicon' => 'tickets:setting',
                        'options' => array(
                            array('text' => 'Hash', 'value' => 'hash'),
                            array('text' => 'Friendly', 'value' => 'friendly'),
                        ),
                        'value' => 'hash',
                    ),
                ),
                'is_stream' => 1,
            );
            /** @var $source modMediaSource */
            if (
                !$source = $modx->getObject(
                    'MODX\Revolution\Sources\modMediaSource',
                    array('name' => $properties['name'])
                )
            ) {
                $source = $modx->newObject('MODX\Revolution\Sources\modMediaSource', $properties);
            } else {
                $default = $source->get('properties');
                foreach ($properties['properties'] as $k => $v) {
                    if (!array_key_exists($k, $default)) {
                        $default[$k] = $v;
                    }
                }
                $source->set('properties', $default);
            }
            if (!$source->save()) {
                $modx->log(modX::LOG_LEVEL_ERROR, '[Tickets] Could not save Tickets Files media source.');
            }

            if (
                $setting = $modx->getObject(
                    'MODX\Revolution\modSystemSetting',
                    array('key' => 'tickets.source_default')
                )
            ) {
                if (!$setting->get('value')) {
                    $setting->set('value', $source->get('id'));
                    if (!$setting->save()) {
                        $modx->log(modX::LOG_LEVEL_ERROR, '[Tickets] Could not save tickets.source_default setting.');
                    }
                }
            }

            if (!@mkdir(MODX_ASSETS_PATH . 'images/', 0777, true) && !is_dir(MODX_ASSETS_PATH . 'images/')) {
                $modx->log(modX::LOG_LEVEL_ERROR, '[Tickets] Could not create assets/images directory.');
            }
            if (
                !@mkdir(MODX_ASSETS_PATH . 'images/tickets/', 0777, true) && !is_dir(MODX_ASSETS_PATH
                . 'images/tickets/')
            ) {
                $modx->log(modX::LOG_LEVEL_ERROR, '[Tickets] Could not create assets/images/tickets directory.');
            }
            break;

        case xPDOTransport::ACTION_UNINSTALL:
            if (
                $source = $modx->getObject(
                    'MODX\Revolution\Sources\modMediaSource',
                    array('name' => 'Tickets Files')
                )
            ) {
                if (!$source->remove()) {
                    $modx->log(modX::LOG_LEVEL_ERROR, '[Tickets] Could not remove Tickets Files media source.');
                }
            }
            $dir = MODX_ASSETS_PATH . 'images/tickets/';
            if (is_dir($dir)) {
                $files = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
                    RecursiveIteratorIterator::CHILD_FIRST
                );
                foreach ($files as $file) {
                    if ($file->isDir()) {
                        @rmdir($file->getRealPath());
                    } else {
                        @unlink($file->getRealPath());
                    }
                }
                if (!@rmdir($dir)) {
                    $modx->log(modX::LOG_LEVEL_ERROR, '[Tickets] Could not remove directory: ' . $dir);
                }
            }
            break;
    }
}
return true;
