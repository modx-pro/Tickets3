<?php

declare(strict_types=1);

namespace ModxPro\Tickets3\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tickets3\Tickets3;

require_once dirname(__DIR__, 2) . '/model/tickets3/tickets3.class.php';

final class FormInstanceSuffixTest extends TestCase
{
    public function testFirstInstanceKeepsLegacyIdsAndLaterInstancesAreNumbered(): void
    {
        $modx = new \modX();
        $tickets3 = new Tickets3($modx);

        $this->assertSame('', $tickets3->formInstanceSuffix('ticket'));
        $this->assertSame('-2', $tickets3->formInstanceSuffix('ticket'));
        $this->assertSame('', $tickets3->formInstanceSuffix('comment'));
        $this->assertSame('-2', $tickets3->formInstanceSuffix('comment'));
    }

    public function testExplicitInstanceAlwaysBecomesASuffix(): void
    {
        $modx = new \modX();
        $tickets3 = new Tickets3($modx);

        $this->assertSame('-sidebar', $tickets3->formInstanceSuffix('explicit-ticket', 'sidebar'));
        $this->assertSame('-2', $tickets3->formInstanceSuffix('explicit-ticket', '2!'));
    }

    public function testAutomaticSuffixSkipsAnExplicitNumericInstance(): void
    {
        $modx = new \modX();
        $tickets3 = new Tickets3($modx);

        $this->assertSame('', $tickets3->formInstanceSuffix('skip-comment'));
        $this->assertSame('-2', $tickets3->formInstanceSuffix('skip-comment', '2'));
        $this->assertSame('-3', $tickets3->formInstanceSuffix('skip-comment'));
    }

    public function testExplicitSuffixDoesNotRepeatAnIssuedAutomaticSuffix(): void
    {
        $modx = new \modX();
        $tickets3 = new Tickets3($modx);

        $this->assertSame('', $tickets3->formInstanceSuffix('explicit-skip'));
        $this->assertSame('-2', $tickets3->formInstanceSuffix('explicit-skip'));
        $this->assertSame('-2-2', $tickets3->formInstanceSuffix('explicit-skip', '2'));
    }

    public function testLaterFormKeepsItsOwnEditQueryParameter(): void
    {
        $this->assertSame('tid', Tickets3::formTidParam(''));
        $this->assertSame('tid-2', Tickets3::formTidParam('-2'));

        $_SESSION['TicketForm'] = array();
        $key = Tickets3::storeFormConfig(array('id_suffix' => '-2'));
        $url = Tickets3::withFormTid('https://example.test/form?tid=15', 22, $key);

        $this->assertSame('https://example.test/form?tid=15&tid-2=22', $url);
        $this->assertSame(
            'https://example.test/form?tid=15&tid-2=23',
            Tickets3::withFormTid($url, 23, $key)
        );
        $this->assertSame(
            'https://example.test/form?id=9003&tid=15&tid-2=22',
            Tickets3::withFormTid('https://example.test/form?id=9003&amp;tid=15', 22, $key)
        );
    }

    public function testDefaultFormChunksExposeInstanceSuffix(): void
    {
        $dir = dirname(__DIR__, 2) . '/elements/chunks';
        $needles = array(
            'chunk.form_create.tpl' => array('id="ticketForm{$id_suffix}"', 'id="ticket-editor{$id_suffix}"'),
            'chunk.form_update.tpl' => array('id="ticketForm{$id_suffix}"', 'id="ticket-editor{$id_suffix}"'),
            'chunk.form_files.tpl' => array('data-upload-select'),
            'chunk.comment_form_files.tpl' => array('data-upload-list'),
            'chunk.comment_form.tpl' => array('id="comment-form{$id_suffix}"', 'id="comment-editor{$id_suffix}"'),
            'chunk.comment_form_guest.tpl' => array('id="comment-name{$id_suffix}"', 'id="comment-editor{$id_suffix}"'),
            'chunk.comment_wrapper.tpl' => array('id="comments{$id_suffix}"', 'id="comment-total{$id_suffix}"'),
        );

        foreach ($needles as $chunk => $ids) {
            $html = file_get_contents($dir . '/' . $chunk);
            $this->assertNotFalse($html, $chunk);
            foreach ($ids as $id) {
                $this->assertStringContainsString($id, $html, $chunk);
            }
        }

        foreach (array('chunk.form_files.tpl', 'chunk.comment_form_files.tpl') as $chunk) {
            $html = file_get_contents($dir . '/' . $chunk);
            $this->assertNotFalse($html, $chunk);
            $this->assertStringNotContainsString('id="ticket-files-', $html, $chunk);
        }
    }
}
