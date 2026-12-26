<?php

declare(strict_types=1);

namespace ModxPro\Tickets3\Tests\Unit;

use PHPUnit\Framework\TestCase;
use tickets3\Model\TicketFile;

require_once dirname(__DIR__, 2) . '/model/tickets3/Model/TicketFile.php';

final class TicketFilePendingFormTest extends TestCase
{
    public function testUntaggedPendingFileStaysVisibleToEveryForm(): void
    {
        $this->assertTrue(TicketFile::pendingBelongsToForm(array('size' => 12), str_repeat('a', 32)));
        $this->assertSame('', TicketFile::pendingFormKey(array('form_key' => 'not-a-key')));
    }

    public function testTaggedPendingFileStaysOnItsOwnForm(): void
    {
        $own = str_repeat('a', 32);
        $other = str_repeat('b', 32);
        $properties = array('form_key' => $own);

        $this->assertSame($own, TicketFile::pendingFormKey($properties));
        $this->assertTrue(TicketFile::pendingBelongsToForm($properties, $own));
        $this->assertFalse(TicketFile::pendingBelongsToForm($properties, $other));
    }
}
