<?php

namespace tickets3\Model;

use PDO;
use Throwable;

/**
 * Optional Tickets3 → Gallery3x file sync (#12).
 *
 * Writes Gallery3x rows that point at the Tickets3 media source.
 * Missing Gallery3x tables or a disabled setting are a silent no-op.
 */
class Gallery3xSync
{
    public const SETTING = 'tickets3.gallery3x_sync';
    public const MARKER_PREFIX = 'tickets3-file:';

    private const TABLE_FILES = 'gallery3x_files';
    private const TABLE_ATTACHMENTS = 'gallery3x_attachments';

    /** @var array<string, bool> */
    private static $readyCache = array();

    /**
     * @param object $modx
     */
    public static function isEnabled($modx): bool
    {
        if (!method_exists($modx, 'getOption')) {
            return false;
        }
        $value = $modx->getOption(self::SETTING, null, false);
        if ($value === true || $value === 1 || $value === '1') {
            return true;
        }

        return is_string($value) && strtolower($value) === 'true';
    }

    /**
     * @param object $modx
     */
    public static function isReady($modx): bool
    {
        if (!self::isEnabled($modx) || !method_exists($modx, 'query')) {
            return false;
        }
        $cacheKey = spl_object_hash($modx);
        if (isset(self::$readyCache[$cacheKey])) {
            return true;
        }

        self::loadGallery3xPackage($modx);
        $ready = self::tableExists($modx, self::TABLE_FILES)
            && self::tableExists($modx, self::TABLE_ATTACHMENTS);
        if ($ready) {
            self::$readyCache[$cacheKey] = true;
        }

        return $ready;
    }

    public static function markerForFile(int $fileId): string
    {
        return self::MARKER_PREFIX . $fileId;
    }

    public static function fileIdFromMarker($marker): int
    {
        $marker = (string)$marker;
        if (strpos($marker, self::MARKER_PREFIX) !== 0) {
            return 0;
        }

        return (int)substr($marker, strlen(self::MARKER_PREFIX));
    }

    /**
     * @param object $file TicketFile-like
     */
    public static function isImage($file): bool
    {
        $type = strtolower((string)$file->get('type'));
        if ($type === 'image' || strpos($type, 'image/') === 0) {
            return true;
        }
        $mime = (string)(self::fileProperties($file)['mime'] ?? '');

        return strpos($mime, 'image/') === 0;
    }

    /**
     * @param object $file TicketFile-like
     */
    public static function mimeType($file): string
    {
        $properties = self::fileProperties($file);
        if (!empty($properties['mime'])) {
            return (string)$properties['mime'];
        }

        $name = (string)$file->get('file');
        $ext = strtolower((string)pathinfo($name, PATHINFO_EXTENSION));
        $map = array(
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'pdf' => 'application/pdf',
            'zip' => 'application/zip',
            'txt' => 'text/plain',
        );
        if (isset($map[$ext])) {
            return $map[$ext];
        }
        if (self::isImage($file)) {
            return 'image/jpeg';
        }

        return 'application/octet-stream';
    }

    /**
     * Gallery3x snippets read thumbnail URLs from properties.
     * Tickets3 files stay in the Tickets3 source, so point sizes at
     * the original (or the Tickets3 thumb when it exists).
     *
     * @param object $file TicketFile-like
     * @return array<string, mixed>
     */
    public static function imageProperties($file): array
    {
        $path = (string)$file->get('path');
        $filename = (string)$file->get('file');
        $original = $path . $filename;
        $small = $original;
        $thumb = (string)$file->get('thumb');
        if ($thumb !== '') {
            $thumbPath = (string)(parse_url($thumb, PHP_URL_PATH) ?: $thumb);
            $thumbName = basename($thumbPath);
            if ($thumbName !== '') {
                $small = (strpos($thumbPath, '/thumb/') !== false)
                    ? $path . 'thumb/' . $thumbName
                    : $path . $thumbName;
            }
        }

        $properties = self::fileProperties($file);
        $out = array(
            'thumbnails' => array(
                'small' => array('path' => $small),
                'medium' => array('path' => $original),
                'big' => array('path' => $original),
            ),
        );
        if (!empty($properties['width'])) {
            $out['width'] = (int)$properties['width'];
        }
        if (!empty($properties['height'])) {
            $out['height'] = (int)$properties['height'];
        }

        return $out;
    }

    /**
     * @param object $modx
     * @param object $file TicketFile
     */
    public static function resolveResourceId($modx, $file): int
    {
        return self::resourceIdForOwner(
            $modx,
            (string)$file->get('class'),
            (int)$file->get('parent')
        );
    }

    /**
     * @param object $modx
     * @param object $file TicketFile
     */
    public static function syncFile($modx, $file): bool
    {
        if (!self::isReady($modx)) {
            return false;
        }
        $fileId = (int)$file->get('id');
        $resourceId = self::resolveResourceId($modx, $file);
        if ($fileId <= 0 || $resourceId <= 0) {
            return false;
        }

        $active = empty($file->get('deleted')) ? 1 : 0;
        try {
            return self::upsert($modx, $file, $resourceId, $active);
        } catch (Throwable $throwable) {
            self::log($modx, 'Gallery3x sync failed for file #' . $fileId . ': ' . $throwable->getMessage());

            return false;
        }
    }

    /**
     * Hard delete: the Tickets3 row is already gone, so deactivate by marker.
     *
     * @param object $modx
     */
    public static function deactivateFile($modx, int $fileId): bool
    {
        if (!self::isReady($modx) || $fileId <= 0) {
            return false;
        }

        $marker = self::markerForFile($fileId);
        try {
            foreach (array(self::TABLE_FILES, self::TABLE_ATTACHMENTS) as $table) {
                $existing = self::findByMarker($modx, $table, $marker);
                if ($existing) {
                    self::setActive($modx, $table, (int)$existing['id'], 0);
                }
            }

            return true;
        } catch (Throwable $throwable) {
            self::log($modx, 'Gallery3x deactivate failed for file #' . $fileId . ': ' . $throwable->getMessage());

            return false;
        }
    }

    /**
     * After TicketFile::attachFilesToObject(): refresh the ticket
     * gallery, including comment files of that ticket.
     *
     * @param object $modx
     */
    public static function syncAfterAttach($modx, string $class, int $targetId): void
    {
        if (!self::isReady($modx) || $targetId <= 0) {
            return;
        }
        $resourceId = self::resourceIdForOwner($modx, $class, $targetId);
        if ($resourceId <= 0) {
            return;
        }
        self::syncResource($modx, $resourceId);
    }

    /**
     * @param object $modx
     */
    public static function syncResource($modx, int $resourceId): void
    {
        if (!self::isReady($modx) || $resourceId <= 0) {
            return;
        }

        $seen = array();
        self::syncOwnedFiles($modx, 'tickets3\\Model\\Ticket', $resourceId, $seen);

        $threads = $modx->getCollection('tickets3\\Model\\TicketThread', array(
            'resource' => $resourceId,
        ));
        foreach ($threads as $thread) {
            $comments = $modx->getCollection('tickets3\\Model\\TicketComment', array(
                'thread' => (int)$thread->get('id'),
            ));
            foreach ($comments as $comment) {
                self::syncOwnedFiles(
                    $modx,
                    'tickets3\\Model\\TicketComment',
                    (int)$comment->get('id'),
                    $seen
                );
            }
        }

        self::deactivateMissing($modx, $resourceId, $seen);
    }

    /**
     * @param object $file TicketFile-like
     * @return array<string, mixed>
     */
    private static function fileProperties($file): array
    {
        $properties = $file->get('properties');
        if (is_string($properties) && $properties !== '') {
            $decoded = json_decode($properties, true);
            $properties = is_array($decoded) ? $decoded : array();
        }

        return is_array($properties) ? $properties : array();
    }

    /**
     * @param object $modx
     */
    private static function resourceIdForOwner($modx, string $class, int $ownerId): int
    {
        if ($ownerId <= 0) {
            return 0;
        }
        if ($class === 'tickets3\\Model\\Ticket' || $class === 'Ticket') {
            return $ownerId;
        }
        if ($class !== 'tickets3\\Model\\TicketComment' && $class !== 'TicketComment') {
            return 0;
        }

        $comment = $modx->getObject('tickets3\\Model\\TicketComment', $ownerId);
        if (!$comment) {
            return 0;
        }
        $thread = $modx->getObject('tickets3\\Model\\TicketThread', (int)$comment->get('thread'));
        if (!$thread) {
            return 0;
        }

        return (int)$thread->get('resource');
    }

    /**
     * @param object $modx
     * @param array<int, bool> $seen
     */
    private static function syncOwnedFiles($modx, string $class, int $parent, array &$seen): void
    {
        $files = $modx->getCollection('tickets3\\Model\\TicketFile', array(
            'class' => $class,
            'parent' => $parent,
        ));
        foreach ($files as $file) {
            $seen[(int)$file->get('id')] = true;
            self::syncFile($modx, $file);
        }
    }

    /**
     * @param object $modx
     * @param array<int, bool> $seen
     */
    private static function deactivateMissing($modx, int $resourceId, array $seen): void
    {
        foreach (array(self::TABLE_FILES, self::TABLE_ATTACHMENTS) as $table) {
            $rows = self::selectMarkers($modx, $table, $resourceId);
            foreach ($rows as $row) {
                $fileId = self::fileIdFromMarker($row['extra_text2'] ?? '');
                if ($fileId <= 0 || isset($seen[$fileId])) {
                    continue;
                }
                self::setActive($modx, $table, (int)$row['id'], 0);
            }
        }
    }

    /**
     * @param object $modx
     * @param object $file
     */
    private static function upsert($modx, $file, int $resourceId, int $active): bool
    {
        $image = self::isImage($file);
        $table = $image ? self::TABLE_FILES : self::TABLE_ATTACHMENTS;
        $other = $image ? self::TABLE_ATTACHMENTS : self::TABLE_FILES;
        $marker = self::markerForFile((int)$file->get('id'));

        $existing = self::findByMarker($modx, $table, $marker);
        $misplaced = self::findByMarker($modx, $other, $marker);
        if ($misplaced) {
            self::setActive($modx, $other, (int)$misplaced['id'], 0);
        }

        $now = date('Y-m-d H:i:s');
        $userId = self::currentUserId($modx, $file);

        $fields = array(
            'resource_id' => $resourceId,
            'source_id' => (int)$file->get('source'),
            'name' => (string)$file->get('name'),
            'description' => (string)$file->get('description'),
            'path' => (string)$file->get('path'),
            'file' => (string)$file->get('file'),
            'type' => self::mimeType($file),
            'size' => (int)$file->get('size'),
            'hash' => self::fileHash($file),
            'position' => (int)$file->get('rank'),
            'extra_text2' => $marker,
            'extra_num' => (int)$file->get('id'),
            'active' => $active,
            'updatedon' => $now,
            'updatedby' => $userId,
        );
        if ($image) {
            $fields['alt'] = (string)$file->get('name');
            $fields['properties'] = json_encode(self::imageProperties($file));
        }

        if ($existing) {
            return self::updateRow($modx, $table, (int)$existing['id'], $fields);
        }

        $fields['createdon'] = $file->get('createdon') ?: $now;
        $fields['createdby'] = (int)$file->get('createdby') ?: $userId;
        $fields['group'] = '';
        $fields['extra_text'] = '';
        if ($image) {
            $fields['special'] = 0;
            $fields['parent_id'] = 0;
        }

        return self::insertRow($modx, $table, $fields);
    }

    /**
     * @param object $modx
     * @param object $file
     */
    private static function currentUserId($modx, $file): int
    {
        $userId = 0;
        if (isset($modx->user) && is_object($modx->user) && method_exists($modx->user, 'get')) {
            $userId = (int)$modx->user->get('id');
        }
        if ($userId <= 0) {
            $userId = (int)$file->get('createdby');
        }

        return $userId;
    }

    /**
     * Gallery3x stores varchar(32). A local File source hashes the
     * whole file with hash_file('md5'), so PHP never holds the bytes.
     * Remote or unreadable sources skip getObjectContents and fall
     * back to TicketFile.hash: a 32-char value as-is, otherwise
     * md5 of the stored sha1 of the first 8KB.
     *
     * @param object $file
     */
    private static function fileHash($file): string
    {
        $path = self::localFilePath($file);
        if ($path !== null) {
            $hash = @hash_file('md5', $path);
            if (is_string($hash) && strlen($hash) === 32) {
                return $hash;
            }
        }

        return self::storedFileHash($file);
    }

    /**
     * @param object $file
     */
    private static function storedFileHash($file): string
    {
        $hash = (string)$file->get('hash');
        if (strlen($hash) === 32) {
            return $hash;
        }

        return $hash !== '' ? md5($hash) : '';
    }

    /**
     * Canonical local path inside the File source, or null when the
     * file is missing or the resolved path leaves the source base.
     *
     * @param object $file
     */
    private static function localFilePath($file): ?string
    {
        if (!method_exists($file, 'prepareSource') || $file->prepareSource() !== true) {
            return null;
        }
        $source = isset($file->mediaSource) ? $file->mediaSource : null;
        if (
            !($source instanceof \MODX\Revolution\Sources\modFileMediaSource)
            || !method_exists($source, 'getBasePath')
        ) {
            return null;
        }

        $baseReal = realpath((string)$source->getBasePath());
        if ($baseReal === false) {
            return null;
        }
        $relative = ltrim(str_replace('\\', '/', (string)$file->get('path') . (string)$file->get('file')), '/');
        $real = realpath($baseReal . DIRECTORY_SEPARATOR . $relative);
        if ($real === false || !is_file($real)) {
            return null;
        }
        $prefix = rtrim($baseReal, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (strpos($real, $prefix) !== 0) {
            return null;
        }

        return $real;
    }

    /**
     * @param object $modx
     */
    private static function loadGallery3xPackage($modx): void
    {
        if (!method_exists($modx, 'addPackage') || !method_exists($modx, 'getOption')) {
            return;
        }
        $corePath = (string)$modx->getOption('core_path', null, defined('MODX_CORE_PATH') ? MODX_CORE_PATH : '');
        if ($corePath === '') {
            return;
        }
        $modelPath = rtrim($corePath, '/') . '/components/gallery3x/model/';
        if (is_dir($modelPath)) {
            $modx->addPackage('Gallery3x\\Model', $modelPath, $modx->getOption('table_prefix'));
        }
    }

    /**
     * @param object $modx
     */
    private static function tableExists($modx, string $suffix): bool
    {
        $table = self::tableName($modx, $suffix);
        $stmt = $modx->query('SHOW TABLES LIKE ' . $modx->quote($table));
        if (!$stmt) {
            return false;
        }

        return (bool)$stmt->fetch();
    }

    /**
     * @param object $modx
     */
    private static function tableName($modx, string $suffix): string
    {
        $prefix = '';
        if (method_exists($modx, 'getOption')) {
            $prefix = (string)$modx->getOption('table_prefix', null, '');
        }
        if ($prefix === '' && isset($modx->config['table_prefix'])) {
            $prefix = (string)$modx->config['table_prefix'];
        }

        return $prefix . $suffix;
    }

    /**
     * @param object $modx
     * @return array<string, mixed>|null
     */
    private static function findByMarker($modx, string $table, string $marker): ?array
    {
        $sql = 'SELECT `id` FROM `' . self::tableName($modx, $table) . '` WHERE `extra_text2` = '
            . $modx->quote($marker) . ' LIMIT 1';
        $stmt = $modx->query($sql);
        if (!$stmt) {
            return null;
        }
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    /**
     * @param object $modx
     * @return array<int, array<string, mixed>>
     */
    private static function selectMarkers($modx, string $table, int $resourceId): array
    {
        $sql = 'SELECT `id`, `extra_text2` FROM `' . self::tableName($modx, $table)
            . '` WHERE `resource_id` = ' . (int)$resourceId
            . ' AND `extra_text2` LIKE ' . $modx->quote(self::MARKER_PREFIX . '%');
        $stmt = $modx->query($sql);
        if (!$stmt) {
            return array();
        }
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return is_array($rows) ? $rows : array();
    }

    /**
     * @param object $modx
     * @param array<string, mixed> $fields
     */
    private static function insertRow($modx, string $table, array $fields): bool
    {
        $columns = array();
        $values = array();
        foreach ($fields as $column => $value) {
            $columns[] = '`' . $column . '`';
            $values[] = self::sqlValue($modx, $value);
        }
        $sql = 'INSERT INTO `' . self::tableName($modx, $table) . '` (' . implode(', ', $columns)
            . ') VALUES (' . implode(', ', $values) . ')';

        return (bool)$modx->query($sql);
    }

    /**
     * @param object $modx
     * @param array<string, mixed> $fields
     */
    private static function updateRow($modx, string $table, int $id, array $fields): bool
    {
        $sets = array();
        foreach ($fields as $column => $value) {
            $sets[] = '`' . $column . '` = ' . self::sqlValue($modx, $value);
        }
        $sql = 'UPDATE `' . self::tableName($modx, $table) . '` SET ' . implode(', ', $sets)
            . ' WHERE `id` = ' . (int)$id;

        return (bool)$modx->query($sql);
    }

    /**
     * @param object $modx
     */
    private static function setActive($modx, string $table, int $id, int $active): void
    {
        $sql = 'UPDATE `' . self::tableName($modx, $table) . '` SET `active` = ' . (int)$active
            . ', `updatedon` = ' . $modx->quote(date('Y-m-d H:i:s'))
            . ' WHERE `id` = ' . (int)$id;
        $modx->query($sql);
    }

    /**
     * @param object $modx
     * @param mixed $value
     */
    private static function sqlValue($modx, $value): string
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_int($value) || is_float($value)) {
            return (string)$value;
        }

        return $modx->quote((string)$value);
    }

    /**
     * @param object $modx
     */
    private static function log($modx, string $message): void
    {
        if (method_exists($modx, 'log')) {
            $level = defined('MODX\\Revolution\\modX::LOG_LEVEL_ERROR')
                ? \MODX\Revolution\modX::LOG_LEVEL_ERROR
                : 3;
            $modx->log($level, '[Tickets3] ' . $message);
        }
    }
}
