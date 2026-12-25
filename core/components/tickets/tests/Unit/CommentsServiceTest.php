<?php

declare(strict_types=1);

namespace ModxPro\Tickets\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tickets\Service\Comments;
use Tickets\Tickets;

require_once dirname(__DIR__, 2) . '/model/tickets/tickets.class.php';

final class CommentsServiceTest extends TestCase
{
    public function testFacadeKeepsCommentSignatures(): void
    {
        $modx = new \modX();
        $tickets = new Tickets($modx);

        $this->assertTrue(method_exists($tickets, 'previewComment'));
        $this->assertTrue(method_exists($tickets, 'saveComment'));
        $this->assertTrue(method_exists($tickets, 'voteComment'));
        $this->assertTrue(method_exists($tickets, 'starComment'));
        $this->assertTrue(method_exists($tickets, 'getComment'));
        $this->assertTrue(method_exists($tickets, 'getNewComments'));
        $this->assertTrue(method_exists($tickets, 'templateNode'));
        $this->assertTrue(method_exists($tickets, 'subscribeThread'));
        $this->assertTrue(method_exists($tickets, 'getCaptcha'));
    }

    public function testGetNewCommentsRejectsGuest(): void
    {
        $modx = new \modX();
        $tickets = new Tickets($modx);
        $tickets->authenticated = false;
        $tickets->config['json_response'] = false;

        $result = $tickets->getNewComments('thread-1');

        $this->assertFalse($result['success']);
        $this->assertSame('access_denied', $result['message']);
    }

    public function testSubscribeThreadRejectsGuest(): void
    {
        $modx = new \modX();
        $tickets = new Tickets($modx);
        $tickets->authenticated = false;
        $tickets->config['json_response'] = false;

        $result = $tickets->subscribeThread('thread-1');

        $this->assertFalse($result['success']);
        $this->assertSame('ticket_err_access_denied', $result['message']);
    }

    public function testGetCaptchaStoresSumInSession(): void
    {
        $_SESSION['TicketComments'] = array();
        $modx = new \modX();
        $tickets = new Tickets($modx);
        $tickets->config['minCaptcha'] = 2;
        $tickets->config['maxCaptcha'] = 2;

        $captcha = (new Comments($tickets))->getCaptcha();

        $this->assertSame(2, $captcha['a']);
        $this->assertSame(2, $captcha['b']);
        $this->assertSame(4, $_SESSION['TicketComments']['captcha']);
        $this->assertSame($captcha, $tickets->getCaptcha());
        $this->assertSame(4, $_SESSION['TicketComments']['captcha']);
    }

    public function testTemplateNodeForwardsTplArgument(): void
    {
        $modx = new \modX();
        $tickets = new class ($modx) extends Tickets {
            /** @var list<string|null> */
            public $chunks = array();

            public function getChunk($name, array $properties = array(), $fastMode = false)
            {
                $this->chunks[] = $name;

                return 'chunk:' . $name;
            }

            public function prepareComment($data = array())
            {
                return $data;
            }
        };
        $tickets->authenticated = true;
        $tickets->config['allowGuest'] = true;
        $tickets->config['tplCommentAuth'] = 'AUTH_TPL';
        $tickets->config['tplCommentGuest'] = 'GUEST_TPL';
        $tickets->config['tplCommentDeleted'] = 'DEL_TPL';
        $tickets->config['commentEditTime'] = 180;
        $tickets->config['fastMode'] = false;

        $html = $tickets->templateNode(array(
            'id' => 1,
            'parent' => 0,
            'createdon' => date('Y-m-d H:i:s'),
            'createdby' => 2,
            'email' => 'reader@example.com',
            'rating' => 0,
            'rating_plus' => 0,
            'rating_minus' => 0,
            'deleted' => 0,
            'editedon' => 0,
            'resource' => 0,
        ), 'CUSTOM_LIST_ROW');

        $this->assertSame('chunk:CUSTOM_LIST_ROW', $html);
        $this->assertSame(array('CUSTOM_LIST_ROW'), $tickets->chunks);
    }

    public function testGetNewCommentsSelectsTicketCommentAlias(): void
    {
        $source = file_get_contents(dirname(__DIR__, 2) . '/model/tickets/Service/Comments.php');
        $this->assertNotFalse($source);
        $this->assertStringContainsString(
            "'tickets\\Model\\TicketComment',\n                    'TicketComment',",
            $source
        );
        $this->assertStringNotContainsString(
            "'tickets\\Model\\TicketComment',\n                    'tickets\\Model\\TicketComment',",
            $source
        );
    }

    public function testVoteCommentRejectsEmptyId(): void
    {
        $modx = new \modX();
        $tickets = new Tickets($modx);
        $tickets->config['json_response'] = false;

        $result = $tickets->voteComment(0);

        $this->assertFalse($result['success']);
        $this->assertSame('tickets_err_unknown', $result['message']);
    }
}
