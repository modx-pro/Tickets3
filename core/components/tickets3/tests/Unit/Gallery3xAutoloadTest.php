<?php

declare(strict_types=1);

namespace ModxPro\Tickets3\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class Gallery3xAutoloadTest extends TestCase
{
    /** @var list<string> */
    private $tmpDirs = array();

    protected function tearDown(): void
    {
        foreach ($this->tmpDirs as $dir) {
            $this->removeTree($dir);
        }
        $this->tmpDirs = array();
        unset($GLOBALS['tickets3_autoload_traversal']);
    }

    public function testPhpunitBootstrapLoadsGallery3xSyncWithoutDirectRequire(): void
    {
        $this->assertTrue(class_exists(\tickets3\Model\Gallery3xSync::class, true));
    }

    public function testExtraBootstrapRegistersModelAutoload(): void
    {
        $source = (string)file_get_contents(dirname(__DIR__, 2) . '/bootstrap.php');
        $this->assertStringContainsString("autoload.php", $source);
        $this->assertStringContainsString('tickets3_register_model_autoload(', $source);
        $this->assertStringContainsString('tickets3\\\\Model\\\\Tickets3SectionUpdateProcessor', $source);
        $this->assertStringContainsString('Tickets3\\\\Processors\\\\Mgr\\\\Section\\\\Update', $source);
    }

    public function testAutoloadDoesNotLoadTraversalClassNames(): void
    {
        $root = sys_get_temp_dir() . '/tickets3-autoload-' . bin2hex(random_bytes(4));
        $this->tmpDirs[] = $root;
        $modelDir = $root . '/model/tickets3/Model';
        $this->assertTrue(mkdir($modelDir, 0777, true) || is_dir($modelDir));
        file_put_contents(
            $root . '/model/tickets3/evil.php',
            "<?php\n\$GLOBALS['tickets3_autoload_traversal'] = true;\n"
        );

        tickets3_register_model_autoload($root);

        foreach (spl_autoload_functions() as $loader) {
            if (is_callable($loader)) {
                $loader('tickets3\\Model\\..\\evil');
            }
        }

        $this->assertArrayNotHasKey('tickets3_autoload_traversal', $GLOBALS);
    }

    public function testFileProcessorsDoNotRequireGallery3xSyncPath(): void
    {
        $processors = dirname(__DIR__, 2) . '/processors/web/file/';
        foreach (array('upload', 'delete', 'desc', 'sort') as $name) {
            $source = (string)file_get_contents($processors . $name . '.class.php');
            $this->assertStringNotContainsString('Gallery3xSync.php', $source, $name);
            $this->assertStringContainsString('use tickets3\\Model\\Gallery3xSync;', $source, $name);
        }
    }

    public function testTicketFileDoesNotRequireGallery3xSyncPath(): void
    {
        $source = (string)file_get_contents(
            dirname(__DIR__, 2) . '/model/tickets3/Model/TicketFile.php'
        );
        $this->assertStringNotContainsString('Gallery3xSync.php', $source);
        $this->assertStringContainsString('Gallery3xSync::', $source);
    }

    private function removeTree(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = scandir($dir);
        if ($items === false) {
            return;
        }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . '/' . $item;
            if (is_dir($path)) {
                $this->removeTree($path);
            } elseif (is_file($path) || is_link($path)) {
                unlink($path);
            }
        }
        rmdir($dir);
    }
}
