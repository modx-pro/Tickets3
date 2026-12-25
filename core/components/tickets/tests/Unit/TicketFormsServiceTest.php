<?php

declare(strict_types=1);

namespace ModxPro\Tickets\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tickets\Tickets;

require_once dirname(__DIR__, 2) . '/model/tickets/tickets.class.php';

final class TicketFormsServiceTest extends TestCase
{
    public function testFacadeKeepsTicketFormSignatures(): void
    {
        $modx = new \modX();
        $tickets = new Tickets($modx);

        $this->assertTrue(method_exists($tickets, 'previewTicket'));
        $this->assertTrue(method_exists($tickets, 'deleteTicket'));
        $this->assertTrue(method_exists($tickets, 'saveTicket'));
        $this->assertTrue(method_exists($tickets, 'voteTicket'));
        $this->assertTrue(method_exists($tickets, 'starTicket'));
        $this->assertTrue(method_exists($tickets, 'subscribeSection'));
        $this->assertTrue(method_exists($tickets, 'subscribeAuthor'));
    }

    public function testVoteTicketRejectsEmptyId(): void
    {
        $tickets = $this->tickets();

        $result = $tickets->voteTicket(0);

        $this->assertFalse($result['success']);
        $this->assertSame('tickets_err_unknown', $result['message']);
    }

    public function testStarTicketRejectsEmptyId(): void
    {
        $tickets = $this->tickets();

        $result = $tickets->starTicket(0);

        $this->assertFalse($result['success']);
        $this->assertSame('tickets_err_unknown', $result['message']);
    }

    public function testDeleteTicketRejectsEmptyId(): void
    {
        $tickets = $this->tickets();

        $result = $tickets->deleteTicket(array('id' => 0));

        $this->assertFalse($result['success']);
        $this->assertSame('ticket_err_id', $result['message']);
    }

    public function testDeleteTicketForwardsRestoreFlag(): void
    {
        $modx = new \modX();
        $tickets = new class ($modx) extends Tickets {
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
        $tickets->config['json_response'] = false;

        $tickets->deleteTicket(array('id' => 12), true);

        $this->assertSame('Tickets\\Processors\\Web\\Ticket\\Undelete', $tickets->capturedAction);
    }

    public function testSubscribeSectionRejectsGuest(): void
    {
        $tickets = $this->tickets();
        $tickets->authenticated = false;

        $result = $tickets->subscribeSection(3);

        $this->assertFalse($result['success']);
        $this->assertSame('ticket_err_access_denied', $result['message']);
    }

    public function testSubscribeAuthorRejectsGuest(): void
    {
        $tickets = $this->tickets();
        $tickets->authenticated = false;

        $result = $tickets->subscribeAuthor(3);

        $this->assertFalse($result['success']);
        $this->assertSame('ticket_err_access_denied', $result['message']);
    }

    /**
     * @return Tickets
     */
    private function tickets()
    {
        $modx = new \modX();
        $tickets = new Tickets($modx);
        $tickets->config['json_response'] = false;

        return $tickets;
    }
}
