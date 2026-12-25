<?php

declare(strict_types=1);

namespace ModxPro\Tickets\Tests\Unit;

use PHPUnit\Framework\TestCase;
use tickets\Model\Gallery3xSync;

require_once dirname(__DIR__, 2) . '/model/tickets/Model/Gallery3xSync.php';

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
        $this->assertSame('tickets-file:42', Gallery3xSync::markerForFile(42));
        $this->assertSame(42, Gallery3xSync::fileIdFromMarker('tickets-file:42'));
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
            'thumb' => '/assets/images/tickets/15/thumb/photo.jpg',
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
                if ($className === 'tickets\\Model\\TicketComment' && (int)$criteria === 9) {
                    return new class {
                        public function get($key)
                        {
                            return $key === 'thread' ? 3 : null;
                        }
                    };
                }
                if ($className === 'tickets\\Model\\TicketThread' && (int)$criteria === 3) {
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
            'class' => 'tickets\\Model\\Ticket',
            'parent' => 55,
        ));
        $this->assertSame(55, Gallery3xSync::resolveResourceId($modx, $ticketFile));

        $commentFile = $this->fileStub(array(
            'class' => 'tickets\\Model\\TicketComment',
            'parent' => 9,
        ));
        $this->assertSame(77, Gallery3xSync::resolveResourceId($modx, $commentFile));

        $unsaved = $this->fileStub(array(
            'class' => 'tickets\\Model\\Ticket',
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

    /**
     * @param array<string, mixed> $fields
     */
    private function fileStub(array $fields): object
    {
        return new class($fields) {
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
