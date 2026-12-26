<?php

declare(strict_types=1);

namespace ModxPro\Tickets3\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tickets3\Service\Jevix;
use Tickets3\Tickets3;

require_once dirname(__DIR__, 2) . '/model/tickets3/tickets3.class.php';

final class JevixServiceTest extends TestCase
{
    public function testFacadeKeepsJevixAndSanitizeSignatures(): void
    {
        $modx = new \modX();
        $tickets3 = new Tickets3($modx);

        $this->assertTrue(method_exists($tickets3, 'Jevix'));
        $this->assertTrue(method_exists($tickets3, 'sanitizeString'));
    }

    public function testEmptyTextReturnsSpaceWithoutSnippet(): void
    {
        $modx = new \modX();
        $jevix = new Jevix(new Tickets3($modx));

        $this->assertSame(' ', $jevix->sanitize(''));
        $this->assertSame(' ', $jevix->sanitize(null));
    }

    public function testMissingSnippetFailsClosed(): void
    {
        $modx = new \modX();
        $modx->jevixInstalled = false;
        $tickets3 = new Tickets3($modx);

        $this->assertFalse($tickets3->Jevix('some text'));
        $this->assertFalse((new Jevix($tickets3))->sanitize('some text'));
    }

    public function testSanitizeStringEscapesModxTagsAndBindings(): void
    {
        $modx = new \modX();
        $jevix = new Jevix(new Tickets3($modx));

        $this->assertSame('&#91;&#91;+pagetitle&#93;&#93;', $jevix->sanitizeString('[[+pagetitle]]'));
        $this->assertSame('', $jevix->sanitizeString('@USER user@example.com'));
        $this->assertSame(
            array('name' => 'A &amp; B', 'nested' => array('x' => '&#123;&#123;$x&#125;&#125;')),
            $jevix->sanitizeString(array('name' => 'A & B', 'nested' => array('x' => '{{$x}}')))
        );
    }

    public function testFacadeDelegatesSanitizeString(): void
    {
        $modx = new \modX();
        $tickets3 = new Tickets3($modx);

        $this->assertSame('&#96;code&#96;', $tickets3->sanitizeString('`code`'));
    }

    public function testInstalledSnippetEscapesTagsWhenReplaceTagsEnabled(): void
    {
        $modx = $this->modxWithSnippet();
        $tickets3 = new Tickets3($modx);

        $this->assertSame(
            '&#91;&#91;+x&#93;&#93; &#123;&#123;$y&#125;&#125; &#96;z&#96;',
            $tickets3->Jevix('[[+x]] {{$y}} `z`', 'Comment', true)
        );
        $this->assertSame('Comment', $modx->snippet->lastSet);
        $this->assertFalse($modx->snippet->cacheable);
        $this->assertSame(1, $modx->parserLoads);
    }

    public function testInstalledSnippetRestoresRawTagsWhenReplaceTagsDisabled(): void
    {
        $modx = $this->modxWithSnippet();
        $tickets3 = new Tickets3($modx);

        $this->assertSame('[[+x]] {{$y}} `z`', $tickets3->Jevix('[[+x]] {{$y}} `z`', false, false));
        $this->assertNull($modx->snippet->lastSet);
        $this->assertSame(
            '[[+x]] {{$y}} `z`',
            (new Jevix($tickets3))->sanitize('[[+x]] {{$y}} `z`', false, false)
        );
    }

    /**
     * @return \modX
     */
    private function modxWithSnippet()
    {
        $modx = new class extends \modX {
            public $parserLoads = 0;
            public $parser = null;
            /** @var object */
            public $snippet;

            public function getObject($class, $criteria = null)
            {
                $class = self::normalizeClass($class);
                if ($class === 'modSnippet') {
                    return $this->snippet;
                }

                return parent::getObject($class, $criteria);
            }

            public function getParser()
            {
                $this->parserLoads++;
                $this->parser = new \stdClass();
            }
        };
        $modx->snippet = new class {
            public $lastSet = null;
            public $cacheable = true;

            public function getPropertySet($setName)
            {
                $this->lastSet = $setName;

                return array();
            }

            public function setCacheable($cacheable)
            {
                $this->cacheable = $cacheable;
            }

            public function process(array $params)
            {
                return $params['input'];
            }
        };

        return $modx;
    }
}
