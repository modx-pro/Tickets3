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
                'name' => 'Tickets3 Files',
                'description' => 'Default media source for files of tickets3',
                'class_key' => 'MODX\Revolution\Sources\modFileMediaSource',
                'properties' => array(
                    'basePath' => array(
                        'name' => 'basePath',
                        'desc' => 'prop_file.basePath_desc',
                        'type' => 'textfield',
                        'lexicon' => 'core:source',
                        'value' => $assets . '/images/tickets3/',
                    ),
                    'baseUrl' => array(
                        'name' => 'baseUrl',
                        'desc' => 'prop_file.baseUrl_desc',
                        'type' => 'textfield',
                        'lexicon' => 'core:source',
                        'value' => 'assets/images/tickets3/',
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
                        'desc' => 'tickets3.source_thumbnails_desc',
                        'type' => 'textarea',
                        'lexicon' => 'tickets3:setting',
                        'value' => '{"thumb":{"w":120,"h":90,"q":90,"zc":"1","bg":"000000"}}',
                    ),
                    'maxUploadWidth' => array(
                        'name' => 'maxUploadWidth',
                        'desc' => 'tickets3.source_maxUploadWidth_desc',
                        'type' => 'numberfield',
                        'lexicon' => 'tickets3:setting',
                        'value' => 1920,
                    ),
                    'maxUploadHeight' => array(
                        'name' => 'maxUploadHeight',
                        'desc' => 'tickets3.source_maxUploadHeight_desc',
                        'type' => 'numberfield',
                        'lexicon' => 'tickets3:setting',
                        'value' => 1080,
                    ),
                    'maxUploadSize' => array(
                        'name' => 'maxUploadSize',
                        'desc' => 'tickets3.source_maxUploadSize_desc',
                        'type' => 'numberfield',
                        'lexicon' => 'tickets3:setting',
                        'value' => 3145728,
                    ),
                    'imageNameType' => array(
                        'name' => 'imageNameType',
                        'desc' => 'tickets3.source_imageNameType_desc',
                        'type' => 'list',
                        'lexicon' => 'tickets3:setting',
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
                $modx->log(modX::LOG_LEVEL_ERROR, '[Tickets3] Could not save Tickets3 Files media source.');
            }

            if (
                $setting = $modx->getObject(
                    'MODX\Revolution\modSystemSetting',
                    array('key' => 'tickets3.source_default')
                )
            ) {
                if (!$setting->get('value')) {
                    $setting->set('value', $source->get('id'));
                    if (!$setting->save()) {
                        $modx->log(modX::LOG_LEVEL_ERROR, '[Tickets3] Could not save tickets3.source_default setting.');
                    }
                }
            }

            if (!@mkdir(MODX_ASSETS_PATH . 'images/', 0777, true) && !is_dir(MODX_ASSETS_PATH . 'images/')) {
                $modx->log(modX::LOG_LEVEL_ERROR, '[Tickets3] Could not create assets/images directory.');
            }
            if (
                !@mkdir(MODX_ASSETS_PATH . 'images/tickets3/', 0777, true) && !is_dir(MODX_ASSETS_PATH
                . 'images/tickets3/')
            ) {
                $modx->log(modX::LOG_LEVEL_ERROR, '[Tickets3] Could not create assets/images/tickets3 directory.');
            }
            break;

        case xPDOTransport::ACTION_UNINSTALL:
            if (
                $source = $modx->getObject(
                    'MODX\Revolution\Sources\modMediaSource',
                    array('name' => 'Tickets3 Files')
                )
            ) {
                if (!$source->remove()) {
                    $modx->log(modX::LOG_LEVEL_ERROR, '[Tickets3] Could not remove Tickets3 Files media source.');
                }
            }
            $dir = MODX_ASSETS_PATH . 'images/tickets3/';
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
                    $modx->log(modX::LOG_LEVEL_ERROR, '[Tickets3] Could not remove directory: ' . $dir);
                }
            }
            break;
    }
}
return true;
