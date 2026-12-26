<?php

declare(strict_types=1);

namespace ModxPro\Tickets3\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class FrontendJsConcatTest extends TestCase
{
    protected function setUp(): void
    {
        $script = dirname(__DIR__, 5) . '/_build/concat-frontend-js.php';
        if (!is_file($script)) {
            $this->markTestSkipped('Frontend JS concat script is only in the repository tree.');
        }
        require_once $script;
    }

    public function testDefaultJsMatchesModules(): void
    {
        $target = dirname(__DIR__, 5) . '/assets/components/tickets3/js/web/default.js';
        $actual = file_get_contents($target);

        $this->assertSame(tickets3_frontend_js_output(), $actual);
    }

    public function testDefaultJsKeepsPublicTickets3Api(): void
    {
        $js = file_get_contents(dirname(__DIR__, 5) . '/assets/components/tickets3/js/web/default.js');
        $this->assertNotFalse($js);

        foreach (
            array(
            'Tickets3.initialize',
            'Tickets3.ticket',
            'Tickets3.comment',
            'Tickets3.author',
            'Tickets3.forms',
            'Tickets3.utils',
            'Tickets3.Message',
            'Tickets3.Vote',
            'Tickets3.Star',
            'Tickets3.threadId',
            'Tickets3.tpanel',
            ) as $name
        ) {
            $this->assertStringContainsString($name, $js);
        }

        $this->assertStringContainsString('CSS.escape', $js);
        $this->assertStringNotContainsString("return '#' + String(id).replace(/^#/, '');", $js);
    }
}
