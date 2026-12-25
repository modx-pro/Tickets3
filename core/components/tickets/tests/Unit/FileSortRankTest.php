<?php

declare(strict_types=1);

namespace ModxPro\Tickets\Tests\Unit;

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/model/tickets/tickets.class.php';

final class FileSortRankTest extends TestCase
{
    public function testMissingRankReturnsErrorWithoutTypeError(): void
    {
        $processor = $this->makeProcessor(array());
        $response = $processor->process();

        $this->assertTrue($response->isError());
        $this->assertSame('ticket_err_file_ns', $response->getMessage());
    }

    public function testStringRankReturnsErrorWithoutTypeError(): void
    {
        $processor = $this->makeProcessor(array('rank' => '1,2'));
        $response = $processor->process();

        $this->assertTrue($response->isError());
        $this->assertSame('ticket_err_file_ns', $response->getMessage());
    }

    public function testEmptyRankArrayReturnsError(): void
    {
        $processor = $this->makeProcessor(array('rank' => array()));
        $response = $processor->process();

        $this->assertTrue($response->isError());
        $this->assertSame('ticket_err_file_ns', $response->getMessage());
    }

    public function testValidRankArrayPersistsOrder(): void
    {
        $files = array(
            11 => $this->fileDouble(11, 1, 9),
            12 => $this->fileDouble(12, 1, 8),
        );
        $processor = $this->makeProcessor(array('rank' => array(12, 11)), $files);
        $response = $processor->process();

        $this->assertFalse($response->isError());
        $this->assertSame(0, $files[12]->get('rank'));
        $this->assertSame(1, $files[11]->get('rank'));
        $this->assertSame(1, $files[12]->saveCalls);
        $this->assertSame(1, $files[11]->saveCalls);
    }

    public function testForeignFileStillReturnsOwnerError(): void
    {
        $files = array(
            11 => $this->fileDouble(11, 99, 0),
        );
        $processor = $this->makeProcessor(array('rank' => array(11)), $files);
        $response = $processor->process();

        $this->assertTrue($response->isError());
        $this->assertSame('ticket_err_file_owner', $response->getMessage());
        $this->assertSame(0, $files[11]->saveCalls);
    }

    /**
     * @param array<string, mixed> $properties
     * @param array<int, object> $files
     */
    private function makeProcessor(array $properties, array $files = array()): \Tickets\Processors\Web\File\Sort
    {
        $this->ensureGallery3xStubPath();
        require_once dirname(__DIR__, 2) . '/processors/web/file/sort.class.php';

        $modx = new class($files) extends \modX {
            /** @var array<int, object> */
            public $files;

            public function __construct(array $files)
            {
                parent::__construct();
                $this->files = $files;
                $this->user->id = 1;
            }

            public function getObject($class, $criteria = null)
            {
                $class = self::normalizeClass($class);
                if ($class === 'TicketFile') {
                    $id = (int)$criteria;

                    return $this->files[$id] ?? null;
                }

                return parent::getObject($class, $criteria);
            }
        };
        $modx->service = new class($modx) extends \Tickets\Tickets {
            public function __construct(\modX &$modx)
            {
                $this->modx = &$modx;
            }

            public function canManageFile($file)
            {
                return (int)$file->get('createdby') === (int)$this->modx->user->id;
            }
        };

        $processor = new \Tickets\Processors\Web\File\Sort($modx, $properties);
        $processor->modx = $modx;

        return $processor;
    }

    private function fileDouble(int $id, int $createdby, int $rank): object
    {
        $file = new \CommentTestObject();
        $file->fromArray(array(
            'id' => $id,
            'createdby' => $createdby,
            'rank' => $rank,
        ));

        return $file;
    }

    private function ensureGallery3xStubPath(): void
    {
        $src = dirname(__DIR__, 2) . '/model/tickets/Model/Gallery3xSync.php';
        $dest = MODX_CORE_PATH . 'components/tickets/model/tickets/Model/Gallery3xSync.php';
        if (realpath($dest) === realpath($src)) {
            return;
        }
        $dir = dirname($dest);
        if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
            $this->fail('Cannot create ' . $dir);
        }
        if (is_link($dest) || is_file($dest)) {
            unlink($dest);
        }
        if (!symlink($src, $dest)) {
            $this->fail('Cannot link Gallery3xSync into the unit MODX_CORE_PATH');
        }
    }
}
