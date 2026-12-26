<?php

declare(strict_types=1);

namespace ModxPro\Tickets3\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tickets3\Processors\Web\File\Upload;

final class FileUploadSaveTest extends TestCase
{
    /** @var list<string> */
    private $tmpFiles = array();

    protected function tearDown(): void
    {
        foreach ($this->tmpFiles as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        $this->tmpFiles = array();
    }

    public function testFailedSaveReturnsErrorAndRemovesUploadedObject(): void
    {
        $file = $this->fileDouble(false);
        list($modx, $source, $processor) = $this->makeProcessor($file);

        $this->assertTrue($processor->initialize());
        $response = $processor->run();

        $this->assertTrue($response->isError());
        $this->assertSame('ticket_err_file_save', $response->getMessage());
        $this->assertSame(1, $file->saveCalls);
        $this->assertSame(0, $file->thumbCalls);
        $this->assertContains('0/' . $file->get('file'), $source->removed);
        $this->assertNotEmpty($modx->logs);
    }

    public function testFailedSaveRemovesFileAfterParentPathMove(): void
    {
        $file = $this->fileDouble(false);
        list($modx, $source, $processor) = $this->makeProcessor($file, 15);

        $this->assertTrue($processor->initialize());
        $response = $processor->run();

        $this->assertTrue($response->isError());
        $this->assertSame('ticket_err_file_save', $response->getMessage());
        $this->assertSame('15/', $file->get('path'));
        $this->assertContains('15/' . $file->get('file'), $source->removed);
        $this->assertContains('0/' . $file->get('file'), $source->removed);
        $this->assertSame(0, $file->thumbCalls);
        $this->assertNotEmpty($modx->logs);
    }

    public function testSuccessfulSaveCreatesRowThumbnailsAndKeepsObject(): void
    {
        $file = $this->fileDouble(true);
        list($modx, $source, $processor) = $this->makeProcessor($file);

        $this->assertTrue($processor->initialize());
        $response = $processor->run();

        $this->assertFalse($response->isError());
        $this->assertSame(1, $file->saveCalls);
        $this->assertSame(1, $file->thumbCalls);
        $this->assertSame(array(), $source->removed);
        $this->assertSame(array(), $modx->logs);
    }

    /**
     * @return array{0: \modX, 1: object, 2: Upload}
     */
    private function makeProcessor(object $file, int $tid = 0): array
    {
        require_once dirname(__DIR__, 2) . '/processors/web/file/upload.class.php';

        $modx = new class ($file, $tid) extends \modX {
            /** @var object|null */
            public $source;
            /** @var object */
            public $file;
            /** @var int */
            public $tid;

            public function __construct($file, $tid)
            {
                parent::__construct();
                $this->file = $file;
                $this->tid = $tid;
                $this->user->id = 1;
            }

            public function getOption($key, $options = null, $default = null)
            {
                if ($key === 'tickets3.source_default' || $key === 'default_media_source') {
                    return 5;
                }

                return $default;
            }

            public function getObject($class, $criteria = null)
            {
                $class = self::normalizeClass($class);
                if ($class === 'modMediaSource' || $class === 'Sources\\modMediaSource') {
                    return $this->source;
                }
                if ($class === 'Ticket' && (int)$criteria === $this->tid && $this->tid > 0) {
                    $ticket = new \CommentTestObject();
                    $ticket->fromArray(array('id' => $this->tid, 'createdby' => 1));

                    return $ticket;
                }

                return parent::getObject($class, $criteria);
            }

            public function newObject($class, $fields = array())
            {
                $class = self::normalizeClass($class);
                if ($class === 'TicketFile') {
                    if (is_array($fields)) {
                        $this->file->fromArray($fields);
                    }

                    return $this->file;
                }
                if ($class === 'Ticket') {
                    $ticket = new \CommentTestObject();
                    $ticket->fromArray(array('id' => 0));

                    return $ticket;
                }

                return parent::newObject($class, $fields);
            }
        };

        $source = new class ($modx) extends \MODX\Revolution\Sources\modFileMediaSource {
            public $removed = array();

            public function __construct($xpdo)
            {
                unset($xpdo);
            }

            public function get($key)
            {
                return $key === 'id' ? 5 : null;
            }

            public function getPropertyList()
            {
                return array(
                    'imageExtensions' => 'jpg,jpeg,png,gif',
                    'allowedFileTypes' => 'jpg,jpeg,png,gif',
                );
            }

            public function removeObject($path)
            {
                $this->removed[] = $path;

                return true;
            }
        };
        $modx->source = $source;

        $tmp = tempnam(sys_get_temp_dir(), 'tktup');
        $this->assertNotFalse($tmp);
        file_put_contents($tmp, 'jpeg-bytes');
        $this->tmpFiles[] = $tmp;

        $processor = new class ($modx, $tmp, $tid) extends Upload {
            /** @var string */
            private $tmp;

            public function __construct($modx, $tmp, $tid)
            {
                parent::__construct($modx, array('tid' => $tid));
                $this->tmp = $tmp;
            }

            public function handleFile()
            {
                $size = filesize($this->tmp);

                return array(
                    'name' => 'photo.jpg',
                    'tmp_name' => $this->tmp,
                    'hash' => sha1_file($this->tmp),
                    'size' => $size,
                    'properties' => array('size' => $size),
                );
            }
        };

        return array($modx, $source, $processor);
    }

    private function fileDouble(bool $saveResult): object
    {
        return new class ($saveResult) extends \CommentTestObject {
            public $saveResult;
            public $thumbCalls = 0;

            public function __construct($saveResult)
            {
                $this->saveResult = $saveResult;
            }

            public function save()
            {
                $this->saveCalls++;
                $parent = (int)$this->get('parent');
                if ($parent > 0) {
                    $this->set('path', $parent . '/');
                }
                $this->savedValues = $this->values;

                return $this->saveResult;
            }

            public function generateThumbnails($mediaSource = null)
            {
                unset($mediaSource);
                $this->thumbCalls++;

                return true;
            }
        };
    }
}
