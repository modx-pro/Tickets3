<?php

declare(strict_types=1);

namespace ModxPro\Tickets3\Tests\Unit;

use PHPUnit\Framework\TestCase;
use tickets3\Model\Gallery3xSync;

final class Gallery3xSyncTest extends TestCase
{
    public function testSettingOffByDefault(): void
    {
        $modx = new \modX();
        $this->assertFalse(Gallery3xSync::isEnabled($modx));
        $this->assertFalse(Gallery3xSync::isReady($modx));
    }

    public function testMarkerRoundtrip(): void
    {
        $this->assertSame('tickets3-file:42', Gallery3xSync::markerForFile(42));
        $this->assertSame(42, Gallery3xSync::fileIdFromMarker('tickets3-file:42'));
        $this->assertSame(0, Gallery3xSync::fileIdFromMarker('other'));
    }

    public function testImageDetectionAndMime(): void
    {
        $image = $this->fileStub(array(
            'type' => 'image',
            'file' => 'photo.jpg',
            'properties' => array('mime' => 'image/jpeg', 'width' => 800, 'height' => 600),
        ));
        $this->assertTrue(Gallery3xSync::isImage($image));
        $this->assertSame('image/jpeg', Gallery3xSync::mimeType($image));

        $pdf = $this->fileStub(array(
            'type' => 'pdf',
            'file' => 'manual.pdf',
            'properties' => array(),
        ));
        $this->assertFalse(Gallery3xSync::isImage($pdf));
        $this->assertSame('application/pdf', Gallery3xSync::mimeType($pdf));
    }

    public function testImagePropertiesPointAtOriginalAndThumb(): void
    {
        $file = $this->fileStub(array(
            'path' => '15/',
            'file' => 'photo.jpg',
            'thumb' => '/assets/images/tickets3/15/thumb/photo.jpg',
            'properties' => array('width' => 640, 'height' => 480),
        ));
        $properties = Gallery3xSync::imageProperties($file);
        $this->assertSame('15/thumb/photo.jpg', $properties['thumbnails']['small']['path']);
        $this->assertSame('15/photo.jpg', $properties['thumbnails']['medium']['path']);
        $this->assertSame(640, $properties['width']);
        $this->assertSame(480, $properties['height']);
    }

    public function testResolveResourceIdForTicketAndComment(): void
    {
        $modx = new class extends \modX {
            public function getObject($className, $criteria = null)
            {
                if ($className === 'tickets3\\Model\\TicketComment' && (int)$criteria === 9) {
                    return new class {
                        public function get($key)
                        {
                            return $key === 'thread' ? 3 : null;
                        }
                    };
                }
                if ($className === 'tickets3\\Model\\TicketThread' && (int)$criteria === 3) {
                    return new class {
                        public function get($key)
                        {
                            return $key === 'resource' ? 77 : null;
                        }
                    };
                }

                return null;
            }
        };

        $ticketFile = $this->fileStub(array(
            'class' => 'tickets3\\Model\\Ticket',
            'parent' => 55,
        ));
        $this->assertSame(55, Gallery3xSync::resolveResourceId($modx, $ticketFile));

        $commentFile = $this->fileStub(array(
            'class' => 'tickets3\\Model\\TicketComment',
            'parent' => 9,
        ));
        $this->assertSame(77, Gallery3xSync::resolveResourceId($modx, $commentFile));

        $unsaved = $this->fileStub(array(
            'class' => 'tickets3\\Model\\Ticket',
            'parent' => 0,
        ));
        $this->assertSame(0, Gallery3xSync::resolveResourceId($modx, $unsaved));
    }

    public function testDeactivateFileIsIdleWhenSyncDisabled(): void
    {
        $modx = new \modX();
        $this->assertFalse(Gallery3xSync::deactivateFile($modx, 42));
        $this->assertFalse(Gallery3xSync::deactivateFile($modx, 0));
    }

    public function testLocalFileHashUsesMd5WithoutLoadingContents(): void
    {
        $base = $this->tempDir();
        $dir = $base . '/15';
        $this->assertTrue(mkdir($dir, 0777, true) || is_dir($dir));
        $bytes = str_repeat('g3x-bytes-', 2000);
        $this->assertNotFalse(file_put_contents($dir . '/photo.jpg', $bytes));

        $source = $this->fileSource($base);
        $file = $this->readableFile($source, array(
            'path' => '15/',
            'file' => 'photo.jpg',
            'hash' => sha1('prefix-only'),
        ));

        $this->assertSame(md5($bytes), $this->invokeFileHash($file));
        $this->assertSame(0, $source->contentsCalls);
        $this->assertSame(md5($bytes), $this->invokeFileHash($file));
    }

    public function testMissingLocalFileFallsBackToStoredHash(): void
    {
        $source = $this->fileSource($this->tempDir());
        $sha1 = sha1('g3x-missing');
        $file = $this->readableFile($source, array(
            'path' => '15/',
            'file' => 'gone.jpg',
            'hash' => $sha1,
        ));

        $this->assertSame(md5($sha1), $this->invokeFileHash($file));
        $this->assertSame(0, $source->contentsCalls);
    }

    public function testNonFileSourceFallsBackWithoutReadingContents(): void
    {
        $source = new class (new \modX()) extends \MODX\Revolution\Sources\modMediaSource {
            public $contentsCalls = 0;

            public function __construct($xpdo)
            {
                unset($xpdo);
            }

            public function getObjectContents($path)
            {
                $this->contentsCalls++;

                return array('content' => 'should-not-load');
            }
        };
        $sha1 = sha1('remote-file');
        $file = $this->readableFile($source, array(
            'path' => '15/',
            'file' => 'remote.jpg',
            'hash' => $sha1,
        ));

        $this->assertSame(md5($sha1), $this->invokeFileHash($file));
        $this->assertSame(0, $source->contentsCalls);
    }

    public function testPrepareSourceFailureFallsBackToStoredHash(): void
    {
        $md5 = md5('already-md5');
        $file = new class ($md5) {
            public $mediaSource;
            private $hash;

            public function __construct($hash)
            {
                $this->hash = $hash;
            }

            public function get($key)
            {
                return $key === 'hash' ? $this->hash : null;
            }

            public function prepareSource()
            {
                return false;
            }
        };

        $this->assertSame($md5, $this->invokeFileHash($file));
    }

    public function testEscapedPathFallsBackAndDoesNotHashOutsideBase(): void
    {
        $root = $this->tempDir();
        $base = $root . '/source';
        $this->assertTrue(mkdir($base, 0777, true) || is_dir($base));
        $this->assertNotFalse(file_put_contents($root . '/secret.txt', 'outside'));

        $source = $this->fileSource($base);
        $sha1 = sha1('escaped');
        $file = $this->readableFile($source, array(
            'path' => '../',
            'file' => 'secret.txt',
            'hash' => $sha1,
        ));

        $this->assertSame(md5($sha1), $this->invokeFileHash($file));
        $this->assertSame(0, $source->contentsCalls);
    }

    public function testEmptyStoredHashFallsBackToEmptyString(): void
    {
        $source = $this->fileSource($this->tempDir());
        $file = $this->readableFile($source, array(
            'path' => '15/',
            'file' => 'missing.bin',
            'hash' => '',
        ));

        $this->assertSame('', $this->invokeFileHash($file));
    }

    /**
     * @param object $file
     */
    private function invokeFileHash($file): string
    {
        $method = new \ReflectionMethod(Gallery3xSync::class, 'fileHash');

        return (string)$method->invoke(null, $file);
    }

    private function tempDir(): string
    {
        $dir = sys_get_temp_dir() . '/tkt-g3x-' . bin2hex(random_bytes(4));
        $this->assertTrue(mkdir($dir, 0777, true) || is_dir($dir));

        return $dir;
    }

    /**
     * @return object
     */
    private function fileSource(string $base)
    {
        return new class ($base) extends \MODX\Revolution\Sources\modFileMediaSource {
            public $contentsCalls = 0;
            /** @var string */
            private $base;

            public function __construct($base)
            {
                $this->base = $base;
            }

            public function getBasePath($context = '')
            {
                return $this->base;
            }

            public function getObjectContents($path)
            {
                $this->contentsCalls++;

                return array('content' => (string)@file_get_contents($this->base . '/' . $path));
            }
        };
    }

    /**
     * @param object $source
     * @param array<string, mixed> $fields
     */
    private function readableFile($source, array $fields): object
    {
        return new class ($source, $fields) {
            /** @var object */
            public $mediaSource;
            /** @var array<string, mixed> */
            private $fields;

            /**
             * @param object $source
             * @param array<string, mixed> $fields
             */
            public function __construct($source, array $fields)
            {
                $this->mediaSource = $source;
                $this->fields = $fields;
            }

            public function prepareSource()
            {
                return true;
            }

            /**
             * @return mixed
             */
            public function get($key)
            {
                return $this->fields[$key] ?? null;
            }
        };
    }

    /**
     * @param array<string, mixed> $fields
     */
    private function fileStub(array $fields): object
    {
        return new class ($fields) {
            /** @var array<string, mixed> */
            private $fields;

            /**
             * @param array<string, mixed> $fields
             */
            public function __construct(array $fields)
            {
                $this->fields = $fields;
            }

            /**
             * @return mixed
             */
            public function get($key)
            {
                return $this->fields[$key] ?? null;
            }
        };
    }
}
