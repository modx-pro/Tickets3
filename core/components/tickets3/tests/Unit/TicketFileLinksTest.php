<?php

declare(strict_types=1);

namespace ModxPro\Tickets3\Tests\Unit;

use PHPUnit\Framework\TestCase;

if (!class_exists('\\xPDO\\Om\\xPDOSimpleObject')) {
    eval('namespace xPDO\\Om; class xPDOSimpleObject {}');
}

require_once dirname(__DIR__, 2) . '/model/tickets3/Model/TicketFile.php';

final class TicketFileLinksTest extends TestCase
{
    public function testRewritesNewThumbnailLinks(): void
    {
        $text = '<p><a href="/assets/images/0/file.jpg"><img src="/assets/images/0/thumb/file.jpg"></a></p>';
        $replace = array(
            '/assets/images/0/file.jpg' => array(
                'url' => '/assets/images/15/file.jpg',
                'thumb' => '/assets/images/15/thumb/file.jpg',
                'thumbs' => array('thumb' => '/assets/images/15/thumb/file.jpg'),
            ),
        );

        $result = \tickets3\Model\TicketFile::rewriteFileLinks($text, $replace, 15);

        $this->assertStringContainsString('/assets/images/15/file.jpg', $result);
        $this->assertStringContainsString('/assets/images/15/thumb/file.jpg', $result);
        $this->assertStringNotContainsString('/assets/images/0/', $result);
    }

    public function testRewritesOldThumbnailLinks(): void
    {
        $text = '<p><a href="/assets/images/0/file.jpg"><img src="/assets/images/0/file_thumb.jpg"></a></p>';
        $replace = array(
            '/assets/images/0/file.jpg' => array(
                'url' => '/assets/images/15/file.jpg',
                'thumb' => '/assets/images/15/file_thumb.jpg',
                'thumbs' => array('file_thumb' => '/assets/images/15/file_thumb.jpg'),
            ),
        );

        $result = \tickets3\Model\TicketFile::rewriteFileLinks($text, $replace, 15);

        $this->assertStringContainsString('/assets/images/15/file.jpg', $result);
        $this->assertStringContainsString('/assets/images/15/file_thumb.jpg', $result);
        $this->assertStringNotContainsString('/assets/images/0/', $result);
    }

    public function testRemovesDeletedFileTag(): void
    {
        $text = '<p>before <img src="/assets/images/0/gone.jpg"> after</p>';
        $replace = array('/assets/images/0/gone.jpg' => '');

        $result = \tickets3\Model\TicketFile::rewriteFileLinks($text, $replace, 15);

        $this->assertSame('<p>before  after</p>', $result);
    }
}
