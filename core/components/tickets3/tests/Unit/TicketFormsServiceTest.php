<?php

declare(strict_types=1);

namespace ModxPro\Tickets3\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tickets3\Tickets3;

require_once dirname(__DIR__, 2) . '/model/tickets3/tickets3.class.php';

final class TicketFormsServiceTest extends TestCase
{
    public function testFacadeKeepsTicketFormSignatures(): void
    {
        $modx = new \modX();
        $tickets3 = new Tickets3($modx);

        $this->assertTrue(method_exists($tickets3, 'previewTicket'));
        $this->assertTrue(method_exists($tickets3, 'deleteTicket'));
        $this->assertTrue(method_exists($tickets3, 'saveTicket'));
        $this->assertTrue(method_exists($tickets3, 'voteTicket'));
        $this->assertTrue(method_exists($tickets3, 'starTicket'));
        $this->assertTrue(method_exists($tickets3, 'subscribeSection'));
        $this->assertTrue(method_exists($tickets3, 'subscribeAuthor'));
    }

    public function testVoteTicketRejectsEmptyId(): void
    {
        $tickets3 = $this->tickets3();

        $result = $tickets3->voteTicket(0);

        $this->assertFalse($result['success']);
        $this->assertSame('tickets3_err_unknown', $result['message']);
    }

    public function testStarTicketRejectsEmptyId(): void
    {
        $tickets3 = $this->tickets3();

        $result = $tickets3->starTicket(0);

        $this->assertFalse($result['success']);
        $this->assertSame('tickets3_err_unknown', $result['message']);
    }

    public function testDeleteTicketRejectsEmptyId(): void
    {
        $tickets3 = $this->tickets3();

        $result = $tickets3->deleteTicket(array('id' => 0));

        $this->assertFalse($result['success']);
        $this->assertSame('ticket_err_id', $result['message']);
    }

    public function testDeleteTicketForwardsRestoreFlag(): void
    {
        $modx = new \modX();
        $tickets3 = new class ($modx) extends Tickets3 {
            /** @var string */
            public $capturedAction = '';

            public function runProcessor($action = '', $data = array())
            {
                $this->capturedAction = $action;

                return new class {
                    public function isError()
                    {
                        return true;
                    }

                    public function getMessage()
                    {
                        return 'denied';
                    }

                    public function getFieldErrors()
                    {
                        return array();
                    }
                };
            }
        };
        $tickets3->config['json_response'] = false;

        $tickets3->deleteTicket(array('id' => 12), true);

        $this->assertSame('Tickets3\\Processors\\Web\\Ticket\\Undelete', $tickets3->capturedAction);
    }

    public function testSubscribeSectionRejectsGuest(): void
    {
        $tickets3 = $this->tickets3();
        $tickets3->authenticated = false;

        $result = $tickets3->subscribeSection(3);

        $this->assertFalse($result['success']);
        $this->assertSame('ticket_err_access_denied', $result['message']);
    }

    public function testSubscribeAuthorRejectsGuest(): void
    {
        $tickets3 = $this->tickets3();
        $tickets3->authenticated = false;

        $result = $tickets3->subscribeAuthor(3);

        $this->assertFalse($result['success']);
        $this->assertSame('ticket_err_access_denied', $result['message']);
    }

    /**
     * @return Tickets3
     */
    private function tickets3()
    {
        $modx = new \modX();
        $tickets3 = new Tickets3($modx);
        $tickets3->config['json_response'] = false;

        return $tickets3;
    }
}
