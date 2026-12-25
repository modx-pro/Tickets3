<?php

declare(strict_types=1);

namespace ModxPro\Tickets\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tickets\Tickets;

require_once dirname(__DIR__, 2) . '/model/tickets/tickets.class.php';

final class FrontendIconTest extends TestCase
{
    public function testDefaultFrontendChunksUseInlineSvg(): void
    {
        $dir = dirname(__DIR__, 2) . '/elements/chunks';
        $chunks = array(
            'chunk.ticket_sections_row.tpl',
            'chunk.ticket_meta.tpl',
            'chunk.ticket_list_row.tpl',
            'chunk.ticket_latest.tpl',
            'chunk.comment_one_guest.tpl',
            'chunk.comment_one_auth.tpl',
            'chunk.comment_list_row.tpl',
            'chunk.comment_latest.tpl',
        );

        foreach ($chunks as $chunk) {
            $html = file_get_contents($dir . '/' . $chunk);
            $this->assertNotFalse($html, $chunk);
            $this->assertStringNotContainsString('glyphicon', $html, $chunk);
            $this->assertStringContainsString('class="tickets-icon"', $html, $chunk);
            $this->assertStringContainsString('fill="currentColor"', $html, $chunk);
        }
    }

    public function testVoteAndStarButtonsUseInlineSvg(): void
    {
        $modx = new \modX();
        $tickets = new Tickets($modx);
        $row = $tickets->decorateVoteStar(array(
            'id' => 15,
            'can_vote' => true,
            'can_star' => true,
            'stared' => false,
            'rating' => 0,
        ));

        $this->assertStringNotContainsString('glyphicon', $row['star_button']);
        $this->assertStringNotContainsString('glyphicon', $row['vote_middle']);
        $this->assertStringContainsString('tickets-icon', $row['star_button']);
        $this->assertStringContainsString('tickets-icon', $row['vote_middle']);
        $this->assertSame('', $tickets->frontendIcon('missing'));
    }
}
