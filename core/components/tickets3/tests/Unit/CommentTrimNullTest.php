<?php

declare(strict_types=1);

namespace ModxPro\Tickets3\Tests\Unit;

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/model/tickets3/tickets3.class.php';
require_once dirname(__DIR__, 2) . '/processors/web/comment/create.class.php';
require_once dirname(__DIR__, 2) . '/processors/web/comment/update.class.php';
require_once dirname(__DIR__, 2) . '/processors/mgr/comment/create.class.php';
require_once dirname(__DIR__, 2) . '/processors/mgr/comment/update.class.php';
require_once dirname(__DIR__, 2) . '/processors/mgr/ticket/create.class.php';
require_once dirname(__DIR__, 2) . '/processors/mgr/ticket/update.class.php';

final class CommentTrimNullTest extends TestCase
{
    public function testCreateWithoutRequiredFieldsDoesNotDeprecateTrim(): void
    {
        $processor = $this->makeWebCreate(array(
            'thread' => 'resource-1',
            'parent' => 0,
        ));

        $deprecations = $this->captureTrimDeprecations(static function () use ($processor) {
            $processor->beforeSet();
        });

        $this->assertSame(array(), $deprecations);
        $this->assertArrayHasKey('name', $this->stubFieldErrors($processor));
        $this->assertArrayHasKey('email', $this->stubFieldErrors($processor));
    }

    public function testCreateWithoutTextDoesNotDeprecateTrim(): void
    {
        $processor = $this->makeWebCreate(array(
            'thread' => 'resource-1',
            'parent' => 0,
            'name' => 'Guest',
            'email' => 'guest@example.test',
        ));

        $result = null;
        $deprecations = $this->captureTrimDeprecations(static function () use ($processor, &$result) {
            $result = $processor->beforeSet();
        });

        $this->assertSame(array(), $deprecations);
        $this->assertSame('ticket_comment_err_empty', $result);
    }

    public function testCreateRejectsArrayRequiredFieldWithoutDeprecation(): void
    {
        $processor = $this->makeWebCreate(array(
            'thread' => 'resource-1',
            'parent' => 0,
            'name' => array('Guest'),
            'email' => 'guest@example.test',
            'text' => 'Hello',
        ));

        $deprecations = $this->captureTrimDeprecations(static function () use ($processor) {
            $processor->beforeSet();
        });

        $this->assertSame(array(), $deprecations);
        $this->assertArrayHasKey('name', $this->stubFieldErrors($processor));
    }

    public function testCreateRejectsArrayEmailAndTextWithoutWarning(): void
    {
        $processor = $this->makeWebCreate(array(
            'thread' => 'resource-1',
            'parent' => 0,
            'name' => 'Guest',
            'email' => array('guest@example.test'),
            'text' => array('Hello'),
        ));

        $result = null;
        $deprecations = $this->captureTrimDeprecations(static function () use ($processor, &$result) {
            $result = $processor->beforeSet();
        });

        $this->assertSame(array(), $deprecations);
        $this->assertArrayHasKey('email', $this->stubFieldErrors($processor));
        $this->assertSame('ticket_comment_err_empty', $result);
    }

    public function testUpdateArrayEmailFallsBackToStoredValueWithoutWarning(): void
    {
        $processor = $this->makeWebUpdate(array(
            'id' => 1,
            'name' => 'Guest',
            'email' => array('guest@example.test'),
            'text' => 'kept text',
        ));

        $result = null;
        $deprecations = $this->captureTrimDeprecations(static function () use ($processor, &$result) {
            $result = $processor->beforeSet();
        });

        $this->assertSame(array(), $deprecations);
        $this->assertTrue($result);
        $this->assertArrayNotHasKey('email', $this->stubFieldErrors($processor));
        $this->assertSame('guest@example.test', $processor->getProperty('email'));
    }

    public function testUpdateWithoutTextDoesNotDeprecateTrim(): void
    {
        $processor = $this->makeWebUpdate(array(
            'id' => 1,
            'name' => 'Guest',
            'email' => 'guest@example.test',
        ));

        $result = null;
        $deprecations = $this->captureTrimDeprecations(static function () use ($processor, &$result) {
            $result = $processor->beforeSet();
        });

        $this->assertSame(array(), $deprecations);
        $this->assertSame('ticket_comment_err_empty', $result);
    }

    public function testUpdateWithoutRequiredFieldsDoesNotDeprecateTrim(): void
    {
        $processor = $this->makeWebUpdate(array(
            'id' => 1,
            'text' => 'kept text',
        ));

        $deprecations = $this->captureTrimDeprecations(static function () use ($processor) {
            $processor->beforeSet();
        });

        $this->assertSame(array(), $deprecations);
    }

    public function testMgrCommentCreateWithoutTextDoesNotDeprecateTrim(): void
    {
        $modx = new \modX();
        $processor = new \Tickets3\Processors\Mgr\Comment\Create();
        $processor->modx = $modx;
        $processor->object = new \CommentTestObject();
        $processor->properties = array('thread' => 1, 'parent' => 0);

        $result = null;
        $deprecations = $this->captureTrimDeprecations(static function () use ($processor, &$result) {
            $result = $processor->beforeSet();
        });

        $this->assertSame(array(), $deprecations);
        $this->assertSame('ticket_err_empty', $result);
    }

    public function testMgrCommentCreateRejectsArrayText(): void
    {
        $modx = new \modX();
        $processor = new \Tickets3\Processors\Mgr\Comment\Create();
        $processor->modx = $modx;
        $processor->object = new \CommentTestObject();
        $processor->properties = array('thread' => 1, 'parent' => 0, 'text' => array('Hello'));

        $result = null;
        $deprecations = $this->captureTrimDeprecations(static function () use ($processor, &$result) {
            $result = $processor->beforeSet();
        });

        $this->assertSame(array(), $deprecations);
        $this->assertSame('ticket_err_empty', $result);
    }

    public function testMgrCommentUpdateWithoutTextDoesNotDeprecateTrim(): void
    {
        $modx = new \modX();
        $processor = new \Tickets3\Processors\Mgr\Comment\Update();
        $processor->modx = $modx;
        $processor->object = new \CommentTestObject();
        $processor->properties = array('id' => 1);

        $result = null;
        $deprecations = $this->captureTrimDeprecations(static function () use ($processor, &$result) {
            $result = $processor->beforeSet();
        });

        $this->assertSame(array(), $deprecations);
        $this->assertSame('ticket_err_empty', $result);
    }

    public function testMgrTicketCreateWithoutRequiredFieldsDoesNotDeprecateTrim(): void
    {
        $modx = new \modX();
        $processor = new \Tickets3\Processors\Mgr\Ticket\Create();
        $processor->modx = $modx;
        $processor->object = new \CommentTestObject();
        $processor->properties = array();

        $result = null;
        $deprecations = $this->captureTrimDeprecations(static function () use ($processor, &$result) {
            $result = $processor->beforeSet();
        });

        $this->assertSame(array(), $deprecations);
        $this->assertSame('ticket_err_form', $result);
        $this->assertArrayHasKey('pagetitle', $this->stubFieldErrors($processor));
    }

    public function testMgrTicketCreateRejectsArrayContentWithoutTypeError(): void
    {
        $modx = new \modX();
        $processor = new \Tickets3\Processors\Mgr\Ticket\Create();
        $processor->modx = $modx;
        $processor->object = new \CommentTestObject();
        $processor->properties = array(
            'parent' => 1,
            'pagetitle' => array('Title'),
            'content' => array('Body'),
        );

        $result = null;
        $deprecations = $this->captureTrimDeprecations(static function () use ($processor, &$result) {
            $result = $processor->beforeSet();
        });

        $this->assertSame(array(), $deprecations);
        $this->assertSame('ticket_err_form', $result);
        $this->assertArrayHasKey('pagetitle', $this->stubFieldErrors($processor));
        $this->assertArrayHasKey('content', $this->stubFieldErrors($processor));
        $this->assertSame('', $processor->getProperty('content'));
    }

    public function testMgrTicketUpdateWithoutRequiredFieldsDoesNotDeprecateTrim(): void
    {
        $modx = new \modX();
        $processor = new \Tickets3\Processors\Mgr\Ticket\Update();
        $processor->modx = $modx;
        $processor->object = new \CommentTestObject();
        $processor->object->values = array('createdby' => 0);
        $processor->properties = array('id' => 1);

        $result = null;
        $deprecations = $this->captureTrimDeprecations(static function () use ($processor, &$result) {
            $result = $processor->beforeSet();
        });

        $this->assertSame(array(), $deprecations);
        $this->assertSame('ticket_err_form', $result);
        $this->assertArrayHasKey('pagetitle', $this->stubFieldErrors($processor));
    }

    public function testMgrTicketUpdateRejectsArrayContentWithoutTypeError(): void
    {
        $modx = new \modX();
        $processor = new \Tickets3\Processors\Mgr\Ticket\Update();
        $processor->modx = $modx;
        $processor->object = new \CommentTestObject();
        $processor->object->values = array('createdby' => 0);
        $processor->properties = array(
            'id' => 1,
            'parent' => 1,
            'pagetitle' => array('Title'),
            'content' => array('Body'),
        );

        $result = null;
        $deprecations = $this->captureTrimDeprecations(static function () use ($processor, &$result) {
            $result = $processor->beforeSet();
        });

        $this->assertSame(array(), $deprecations);
        $this->assertSame('ticket_err_form', $result);
        $this->assertArrayHasKey('content', $this->stubFieldErrors($processor));
        $this->assertSame('', $processor->getProperty('content'));
    }

    /**
     * @param array<string, mixed> $properties
     */
    private function makeWebCreate(array $properties): \Tickets3\Processors\Web\Comment\Create
    {
        $modx = new \modX();
        $modx->service = new CommentTrimTestTickets3($modx);
        $processor = new \Tickets3\Processors\Web\Comment\Create();
        $processor->modx = $modx;
        $processor->object = new \CommentTestObject();
        $processor->properties = $properties;

        return $processor;
    }

    /**
     * @param array<string, mixed> $properties
     */
    private function makeWebUpdate(array $properties): \Tickets3\Processors\Web\Comment\Update
    {
        $modx = new \modX();
        $modx->service = new CommentTrimTestTickets3($modx);
        $_SESSION['TicketComments']['ids'][1] = 1;
        $processor = new \Tickets3\Processors\Web\Comment\Update();
        $processor->modx = $modx;
        $processor->object = new \CommentTestObject();
        $processor->object->values = array(
            'id' => 1,
            'createdby' => 0,
            'createdon' => date('Y-m-d H:i:s'),
            'deleted' => false,
            'published' => true,
            'ip' => '127.0.0.1',
            'name' => 'Guest',
            'email' => 'guest@example.test',
            'text' => 'kept',
        );
        $processor->properties = $properties;

        return $processor;
    }

    /**
     * Unit stubs record field errors on the processor. Real MODX keeps them
     * on the error handler, so the tests read the stub property through vars.
     *
     * @return array<string, string>
     */
    private function stubFieldErrors(object $processor): array
    {
        $vars = get_object_vars($processor);
        if (!isset($vars['fieldErrors']) || !is_array($vars['fieldErrors'])) {
            return array();
        }

        return $vars['fieldErrors'];
    }

    /**
     * @return list<string>
     */
    private function captureTrimDeprecations(callable $callback): array
    {
        $deprecations = array();
        $previous = error_reporting(E_ALL);
        set_error_handler(static function ($severity, $message) use (&$deprecations) {
            if ($severity === E_DEPRECATED && strpos($message, 'trim(): Passing null') !== false) {
                $deprecations[] = $message;

                return true;
            }

            return false;
        });
        try {
            $callback();
        } finally {
            restore_error_handler();
            error_reporting($previous);
        }

        return $deprecations;
    }
}

class CommentTrimTestTickets3 extends \Tickets3\Tickets3
{
    /** @var array */
    public $config;

    public function __construct(\modX &$modx, array $config = array())
    {
        $this->modx = &$modx;
        $this->config = array_merge(array(
            'allowGuest' => true,
            'allowGuestEdit' => true,
            'requiredFields' => 'name,email',
        ), $config);
    }
}
