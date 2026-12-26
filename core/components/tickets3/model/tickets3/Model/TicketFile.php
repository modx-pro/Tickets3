<?php

namespace tickets3\Model;

use MODX\Revolution\Sources\modMediaSource;
use MODX\Revolution\modPhpThumb;
use xPDO\xPDO;

/**
 * Class TicketFile
 *
 *
 * @package tickets3\Model
 */
class TicketFile extends \xPDO\Om\xPDOSimpleObject
{
    /** @var modPhpThumb $phpThumb */
    public $phpThumb;
    /** @var modMediaSource|null $mediaSource */
    public $mediaSource = null;


    /**
     * @param modMediaSource|null $mediaSource
     *
     * @return bool|string
     */
    public function prepareSource(?modMediaSource $mediaSource = null)
    {
        if ($mediaSource) {
            $this->mediaSource = $mediaSource;
        } elseif (empty($this->mediaSource) && $source = $this->get('source')) {
            /** @var modMediaSource|null $mediaSource */
            $mediaSource = $this->xpdo->getObject(modMediaSource::class, array('id' => $source));
            if ($mediaSource) {
                /** @noinspection PhpUndefinedFieldInspection */
                $mediaSource->set('ctx', $this->xpdo->context->key);
                $mediaSource->initialize();
                $this->mediaSource = $mediaSource;
            } else {
                return 'Could not initialize media source with id = ' . $source;
            }
        }

        return $this->mediaSource instanceof modMediaSource;
    }


    /**
     * @param modMediaSource|null $mediaSource
     *
     * @return bool|string
     */
    public function generateThumbnails(?modMediaSource $mediaSource = null)
    {
        if ($this->get('type') != 'image') {
            return true;
        }

        $prepare = $this->prepareSource($mediaSource);
        if ($prepare !== true) {
            return $prepare;
        }

        $this->mediaSource->errors = array();
        $filename = $this->get('path') . $this->get('file');
        $info = $this->mediaSource->getObjectContents($filename);
        if (!is_array($info)) {
            return "[Tickets3] Could not retrieve contents of file {$filename} from media source.";
        } elseif (is_array($this->mediaSource->errors) && array_key_exists('file', $this->mediaSource->errors)) {
            return "[Tickets3] Could not retrieve file {$filename} from media source: "
                . $this->mediaSource->errors['file'];
        }

        $properties = $this->mediaSource->getProperties();
        $thumbnails = array();
        if (array_key_exists('thumbnails', $properties) && !empty($properties['thumbnails']['value'])) {
            $thumbnails = json_decode($properties['thumbnails']['value'], true);
        } elseif (array_key_exists('thumbnail', $properties) && !empty($properties['thumbnail']['value'])) {
            $thumbnails = json_decode($properties['thumbnail']['value'], true);
        }

        if (empty($thumbnails)) {
            $thumbnails = array(
                'thumb' => array(
                    'w' => 120,
                    'h' => 90,
                    'q' => 90,
                    'zc' => 1,
                    'bg' => '000000',
                    'f' => !empty($properties['thumbnailType']['value'])
                        ? $properties['thumbnailType']['value']
                        : 'jpg',
                ),
            );
        }

        foreach ($thumbnails as $k => $options) {
            if (empty($options['f'])) {
                $options['f'] = !empty($properties['thumbnailType']['value'])
                    ? $properties['thumbnailType']['value']
                    : 'jpg';
            }
            $options['name'] = !is_numeric($k)
                ? $k
                : 'thumb';
            if ($image = $this->makeThumbnail($info, $options)) {
                $this->saveThumbnail($image, $options);
            }
        }

        return true;
    }


    /**
     * @deprecated
     *
     * @param modMediaSource|null $mediaSource
     *
     * @return bool|string
     */
    public function generateThumbnail(?modMediaSource $mediaSource = null)
    {
        return $this->generateThumbnails($mediaSource);
    }


    /**
     * @param array $info
     * @param array $options
     *
     * @return bool|null
     */
    public function makeThumbnail(array $info, $options = array())
    {
        /** @noinspection PhpParamsInspection */
        $phpThumb = new modPhpThumb($this->xpdo);
        $phpThumb->initialize();

        $tf = tempnam(sys_get_temp_dir(), 'tkt_');
        if ($tf === false) {
            $tf = tempnam(MODX_CORE_PATH . 'cache/', 'tkt_');
        }
        if ($tf === false) {
            return false;
        }

        try {
            file_put_contents($tf, $info['content']);
            $phpThumb->setSourceFilename($tf);
            foreach ($options as $k => $v) {
                $phpThumb->setParameter($k, $v);
            }

            if ($phpThumb->GenerateThumbnail() && $phpThumb->RenderOutput()) {
                $this->xpdo->log(\MODX\Revolution\modX::LOG_LEVEL_INFO, '[Tickets3] phpThumb messages for "'
                    . $this->get('url') . '". ' .
                    print_r($phpThumb->debugmessages, true));

                return $phpThumb->outputImageData;
            }
        } finally {
            @unlink($phpThumb->sourceFilename);
            @unlink($tf);
        }

        $this->xpdo->log(\MODX\Revolution\modX::LOG_LEVEL_ERROR, '[Tickets3] Could not generate thumbnail for "' .
            $this->get('url') . '". ' . print_r($phpThumb->debugmessages, true));

        return false;
    }


    /**
     * @param $raw_image
     * @param array $options
     *
     * @return bool
     */
    public function saveThumbnail($raw_image, $options = array())
    {
        $filename = preg_replace('#\.[a-z]+$#i', '', $this->get('file')) . '.' . $options['f'];
        $name = !empty($options['name'])
            ? $options['name']
            : 'thumb';
        $thumb_dir = preg_replace('#[^\w]#', '', $name);
        $path = $this->get('path') . $thumb_dir . '/';

        $this->mediaSource->createContainer($path, '/');
        if ($file = $this->mediaSource->createObject($path, $filename, $raw_image)) {
            $url = $this->mediaSource->getObjectUrl($path . $filename);
            // Add thumbs
            $thumbs = $this->get('thumbs');
            if (!is_array($thumbs)) {
                $thumbs = array();
            }
            $thumbs[$name] = $url;
            $this->set('thumbs', $thumbs);
            // Main thumb
            if ($name == 'thumb') {
                $this->set('thumb', $url);
            }

            return $this->save();
        }

        return false;
    }


    /**
     * @param null $cacheFlag
     *
     * @return bool
     */
    public function save($cacheFlag = null)
    {
        if ($this->isDirty('parent')) {
            if ($this->prepareSource() === true) {
                $old_path = $this->get('path');
                $file = $this->get('file');
                $new_path = $this->get('parent') . '/';

                $this->mediaSource->createContainer($new_path, '/');
                if ($this->mediaSource->moveObject($old_path . $file, $new_path)) {
                    $this->set('path', $new_path);
                    $this->set('url', $this->mediaSource->getObjectUrl($new_path . $file));
                }
                if (!$thumbs = $this->get('thumbs')) {
                    $thumbs = array('thumb' => $this->get('thumb'));
                }
                foreach ($thumbs as $key => $thumb) {
                    if (empty($thumb)) {
                        continue;
                    }
                    if (strpos($thumb, '/' . $key . '/') !== false) {
                        $old_path_thumb = $old_path . $key . '/';
                        $new_path_thumb = $new_path . $key . '/';
                        $this->mediaSource->createContainer($new_path_thumb, '/');
                    } else {
                        $old_path_thumb = $old_path;
                        $new_path_thumb = $new_path;
                    }
                    $tmp = explode('/', $thumb);
                    $thumb = end($tmp);
                    if ($this->mediaSource->moveObject($old_path_thumb . $thumb, $new_path_thumb)) {
                        $thumbs[$key] = $this->mediaSource->getObjectUrl($new_path_thumb . $thumb);
                        if ($key == 'thumb') {
                            $this->set('thumb', $this->mediaSource->getObjectUrl($new_path_thumb . $thumb));
                        }
                    }
                }
                $this->set('thumbs', $thumbs);
            }
        }

        return parent::save($cacheFlag);
    }


    /**
     * @param array $ancestors
     *
     * @return bool
     */
    public function remove(array $ancestors = array())
    {
        if ($this->prepareSource() === true) {
            if ($this->mediaSource->removeObject($this->get('path') . $this->get('file'))) {
                if (!$thumbs = $this->get('thumbs')) {
                    $thumbs = array('thumb' => $this->get('thumb'));
                }
                foreach ($thumbs as $key => $thumb) {
                    if (empty($thumb)) {
                        continue;
                    }
                    $path = strpos($thumb, '/' . $key . '/') !== false
                        ? $this->get('path') . $key . '/'
                        : $this->get('path');
                    $tmp = explode('/', $thumb);
                    $filename = end($tmp);
                    $this->mediaSource->removeObject($path . $filename);
                }
            }
            /*
            else {
                $this->xpdo->log(\xPDO\xPDO::LOG_LEVEL_ERROR,
                    '[Tickets3] Could not remove file at "' . $this->get('path')
                        . $this->get('file') . '": ' . $this->mediaSource->errors['file']
                );
            }
            */
        }

        $fileId = (int)$this->get('id');
        $removed = parent::remove($ancestors);
        if ($removed) {
            Gallery3xSync::deactivateFile($this->xpdo, $fileId);
        }

        return $removed;
    }

    /**
     * Attach uploaded files to a target object and update file links in its fields.
     *
     * @param \xPDO\xPDO $xpdo
     * @param string $class
     * @param array $where
     * @param int $targetId
     * @param \xPDO\Om\xPDOObject $target
     * @param array $fields
     * @return int
     */
    public static function attachFilesToObject($xpdo, $class, array $where, $targetId, $target, array $fields)
    {
        $q = $xpdo->newQuery('tickets3\Model\TicketFile');
        $q->where(array('class' => $class));
        $q->andCondition($where, null, 1);
        $q->sortby('createdon', 'ASC');
        $collection = $xpdo->getIterator('tickets3\Model\TicketFile', $q);

        $replace = array();
        $count = 0;
        /** @var TicketFile $item */
        foreach ($collection as $item) {
            if ($item->get('deleted')) {
                $replace[$item->get('url')] = '';
                $item->remove();
            } else {
                $old_url = $item->get('url');
                $item->set('parent', $targetId);
                $item->save();
                $replace[$old_url] = array(
                    'url' => $item->get('url'),
                    'thumb' => $item->get('thumb'),
                    'thumbs' => $item->get('thumbs'),
                );
                $count++;
            }
        }

        if (!empty($replace)) {
            $update = false;
            foreach ($fields as $field) {
                $original = (string)$target->get($field);
                $text = self::rewriteFileLinks($original, $replace, $targetId);
                if ($text !== $original) {
                    $target->set($field, $text);
                    $update = true;
                }
            }
            if ($update) {
                $target->save();
            }
        }

        Gallery3xSync::syncAfterAttach($xpdo, $class, (int)$targetId);

        return $count;
    }

    /**
     * Form key stored on a pending upload, or an empty string.
     *
     * @param mixed $properties
     *
     * @return string
     */
    public static function pendingFormKey($properties)
    {
        if (!is_array($properties) || empty($properties['form_key'])) {
            return '';
        }
        $formKey = (string)$properties['form_key'];

        return preg_match('/^[a-f0-9]{32}$/', $formKey) ? $formKey : '';
    }

    /**
     * Pending files without a form key stay visible to every form.
     * Tagged files belong only to the form that uploaded them.
     *
     * @param mixed $properties
     * @param string $formKey
     *
     * @return bool
     */
    public static function pendingBelongsToForm($properties, $formKey)
    {
        $stored = self::pendingFormKey($properties);
        if ($stored === '' || (string)$formKey === '') {
            return true;
        }

        return $stored === $formKey;
    }

    /**
     * Replace file URLs/thumb URLs in HTML text.
     *
     * @param string $text
     * @param array $replace
     * @param int $targetId
     * @return string
     */
    public static function rewriteFileLinks($text, array $replace, $targetId)
    {
        $pcre = '#<a.*?>.*?</a>|<img.*?>#s';
        preg_match_all($pcre, $text, $matches);
        $src = $dst = array();
        foreach ($matches[0] as $tag) {
            foreach ($replace as $from => $to) {
                if (strpos($tag, $from) !== false) {
                    if (is_array($to)) {
                        $src[] = $from;
                        $dst[] = $to['url'];
                        if (empty($to['thumbs'])) {
                            $to['thumbs'] = array($to['thumb']);
                        }
                        foreach ($to['thumbs'] as $key => $thumb) {
                            if (strpos($thumb, '/' . $key . '/') === false) {
                                // Old thumbnails
                                $src[] = preg_replace('#\.[a-z]+$#i', '_thumb$0', $from);
                                $dst[] = preg_replace('#\.[a-z]+$#i', '_thumb$0', $to['url']);
                            } else {
                                // New thumbnails
                                $src[] = str_replace('/' . $targetId . '/', '/0/', $thumb);
                                $dst[] = str_replace('/0/', '/' . $targetId . '/', $thumb);
                            }
                        }
                    } else {
                        $src[] = $tag;
                        $dst[] = '';
                    }
                    break;
                }
            }
        }
        if (!empty($src)) {
            $text = str_replace($src, $dst, $text);
        }

        return $text;
    }
}
