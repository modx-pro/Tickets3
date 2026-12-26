<?php

declare(strict_types=1);

namespace ModxPro\Tickets3\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tickets3\Service\Comments;
use Tickets3\Tickets3;

require_once dirname(__DIR__, 2) . '/model/tickets3/tickets3.class.php';

final class CommentsServiceTest extends TestCase
{
    public function testFacadeKeepsCommentSignatures(): void
    {
        $modx = new \modX();
        $tickets3 = new Tickets3($modx);

        $this->assertTrue(method_exists($tickets3, 'previewComment'));
        $this->assertTrue(method_exists($tickets3, 'saveComment'));
        $this->assertTrue(method_exists($tickets3, 'voteComment'));
        $this->assertTrue(method_exists($tickets3, 'starComment'));
        $this->assertTrue(method_exists($tickets3, 'getComment'));
        $this->assertTrue(method_exists($tickets3, 'getNewComments'));
        $this->assertTrue(method_exists($tickets3, 'templateNode'));
        $this->assertTrue(method_exists($tickets3, 'subscribeThread'));
        $this->assertTrue(method_exists($tickets3, 'getCaptcha'));
    }

    public function testGetNewCommentsRejectsGuest(): void
    {
        $modx = new \modX();
        $tickets3 = new Tickets3($modx);
        $tickets3->authenticated = false;
        $tickets3->config['json_response'] = false;

        $result = $tickets3->getNewComments('thread-1');

        $this->assertFalse($result['success']);
        $this->assertSame('access_denied', $result['message']);
    }

    public function testSubscribeThreadRejectsGuest(): void
    {
        $modx = new \modX();
        $tickets3 = new Tickets3($modx);
        $tickets3->authenticated = false;
        $tickets3->config['json_response'] = false;

        $result = $tickets3->subscribeThread('thread-1');

        $this->assertFalse($result['success']);
        $this->assertSame('ticket_err_access_denied', $result['message']);
    }

    public function testGetCaptchaStoresSumInSession(): void
    {
        $_SESSION['TicketComments'] = array();
        $modx = new \modX();
        $tickets3 = new Tickets3($modx);
        $tickets3->config['minCaptcha'] = 2;
        $tickets3->config['maxCaptcha'] = 2;

        $captcha = (new Comments($tickets3))->getCaptcha();

        $this->assertSame(2, $captcha['a']);
        $this->assertSame(2, $captcha['b']);
        $this->assertSame(4, $_SESSION['TicketComments']['captcha']);
        $this->assertSame($captcha, $tickets3->getCaptcha());
        $this->assertSame(4, $_SESSION['TicketComments']['captcha']);
    }

    public function testTemplateNodeForwardsTplArgument(): void
    {
        $modx = new \modX();
        $tickets3 = new class ($modx) extends Tickets3 {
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
        $tickets3->authenticated = true;
        $tickets3->config['allowGuest'] = true;
        $tickets3->config['tplCommentAuth'] = 'AUTH_TPL';
        $tickets3->config['tplCommentGuest'] = 'GUEST_TPL';
        $tickets3->config['tplCommentDeleted'] = 'DEL_TPL';
        $tickets3->config['commentEditTime'] = 180;
        $tickets3->config['fastMode'] = false;

        $html = $tickets3->templateNode(array(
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
        $this->assertSame(array('CUSTOM_LIST_ROW'), $tickets3->chunks);
    }

    public function testGetNewCommentsSelectsTicketCommentAlias(): void
    {
        $source = file_get_contents(dirname(__DIR__, 2) . '/model/tickets3/Service/Comments.php');
        $this->assertNotFalse($source);
        $this->assertStringContainsString(
            "'tickets3\\Model\\TicketComment',\n                    'TicketComment',",
            $source
        );
        $this->assertStringNotContainsString(
            "'tickets3\\Model\\TicketComment',\n                    'tickets3\\Model\\TicketComment',",
            $source
        );
    }

    public function testVoteCommentRejectsEmptyId(): void
    {
        $modx = new \modX();
        $tickets3 = new Tickets3($modx);
        $tickets3->config['json_response'] = false;

        $result = $tickets3->voteComment(0);

        $this->assertFalse($result['success']);
        $this->assertSame('tickets3_err_unknown', $result['message']);
    }
}
