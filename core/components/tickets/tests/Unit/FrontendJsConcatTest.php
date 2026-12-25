<?php

declare(strict_types=1);

namespace ModxPro\Tickets\Tests\Unit;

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
        $target = dirname(__DIR__, 5) . '/assets/components/tickets/js/web/default.js';
        $actual = file_get_contents($target);

        $this->assertSame(tickets_frontend_js_output(), $actual);
    }

    public function testDefaultJsKeepsPublicTicketsApi(): void
    {
        $js = file_get_contents(dirname(__DIR__, 5) . '/assets/components/tickets/js/web/default.js');
        $this->assertNotFalse($js);

        foreach (
            array(
            'Tickets.initialize',
            'Tickets.ticket',
            'Tickets.comment',
            'Tickets.author',
            'Tickets.forms',
            'Tickets.utils',
            'Tickets.Message',
            'Tickets.Vote',
            'Tickets.Star',
            'Tickets.threadId',
            'Tickets.tpanel',
            ) as $name
        ) {
            $this->assertStringContainsString($name, $js);
        }

        $this->assertStringContainsString('CSS.escape', $js);
        $this->assertStringNotContainsString("return '#' + String(id).replace(/^#/, '');", $js);
    }
}
