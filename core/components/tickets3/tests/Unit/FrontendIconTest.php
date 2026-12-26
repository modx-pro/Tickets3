<?php

declare(strict_types=1);

namespace ModxPro\Tickets3\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tickets3\Tickets3;

require_once dirname(__DIR__, 2) . '/model/tickets3/tickets3.class.php';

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
            $this->assertStringContainsString('class="tickets3-icon"', $html, $chunk);
            $this->assertStringContainsString('fill="currentColor"', $html, $chunk);
        }
    }

    public function testVoteAndStarButtonsUseInlineSvg(): void
    {
        $modx = new \modX();
        $tickets3 = new Tickets3($modx);
        $row = $tickets3->decorateVoteStar(array(
            'id' => 15,
            'can_vote' => true,
            'can_star' => true,
            'stared' => false,
            'rating' => 0,
        ));

        $this->assertStringNotContainsString('glyphicon', $row['star_button']);
        $this->assertStringNotContainsString('glyphicon', $row['vote_middle']);
        $this->assertStringContainsString('tickets3-icon', $row['star_button']);
        $this->assertStringContainsString('tickets3-icon', $row['vote_middle']);
        $this->assertSame('', $tickets3->frontendIcon('missing'));
    }
}
