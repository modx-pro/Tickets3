<?php

declare(strict_types=1);

namespace ModxPro\Tickets3\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tickets3\Service\Comments;
use Tickets3\Tickets3;

require_once dirname(__DIR__, 2) . '/model/tickets3/tickets3.class.php';

final class GuestAntispamTest extends TestCase
{
    /** @var array<string, mixed> */
    private $options = array();

    protected function setUp(): void
    {
        $_SESSION = array();
        $this->options = array(
            'tickets3.antispam_guest_honeypot' => false,
            'tickets3.antispam_guest_limit' => 0,
            'tickets3.antispam_guest_window' => 600,
        );
    }

    public function testDisabledLimitAllowsGuest(): void
    {
        $comments = $this->comments();
        $comments->rememberGuestComment();
        $comments->rememberGuestComment();

        $this->assertSame('', $comments->guestRateLimitMessage());
    }

    public function testLimitBlocksAfterAllowedSaves(): void
    {
        $this->options['tickets3.antispam_guest_limit'] = 2;
        $comments = $this->comments();

        $this->assertSame('', $comments->guestRateLimitMessage());
        $comments->rememberGuestComment();
        $this->assertSame('', $comments->guestRateLimitMessage());
        $comments->rememberGuestComment();
        $this->assertSame('ticket_comment_err_guest_limit', $comments->guestRateLimitMessage());
    }

    public function testAuthenticatedVisitorIgnoresLimit(): void
    {
        $this->options['tickets3.antispam_guest_limit'] = 1;
        $comments = $this->comments(true);
        $comments->rememberGuestComment();
        $comments->rememberGuestComment();

        $this->assertSame('', $comments->guestRateLimitMessage());
    }

    public function testFilledHoneypotIsRejected(): void
    {
        $this->options['tickets3.antispam_guest_honeypot'] = true;
        $comments = $this->comments();
        $name = $comments->guestHoneypotName('form-a');

        $this->assertNotSame('', $name);
        $this->assertFalse($comments->guestHoneypotTripped(array('form_key' => 'form-a', $name => '')));
        $this->assertTrue($comments->guestHoneypotTripped(array('form_key' => 'form-a', $name => 'bot')));
        $this->assertTrue($comments->guestHoneypotTripped(array($name => 'bot')));
        $this->assertFalse($comments->guestHoneypotKeyInvalid('form-a'));
        $this->assertTrue($comments->guestHoneypotKeyInvalid(''));
        $this->assertTrue($comments->guestHoneypotKeyInvalid('other-form'));
    }

    public function testDisabledHoneypotIgnoresFilledField(): void
    {
        $comments = $this->comments();

        $this->assertSame('', $comments->guestHoneypotName('form-a'));
        $this->assertFalse($comments->guestHoneypotTripped(array(
            'form_key' => 'form-a',
            'hp_deadbeef' => 'bot',
        )));
        $this->assertFalse($comments->guestHoneypotKeyInvalid(''));
    }

    /**
     * @param bool $authenticated
     *
     * @return Comments
     */
    private function comments($authenticated = false)
    {
        $options = &$this->options;
        $modx = new class ($options) extends \modX {
            /** @var array<string, mixed> */
            private $options;

            /**
             * @param array<string, mixed> $options
             */
            public function __construct(array &$options)
            {
                parent::__construct();
                $this->options = &$options;
            }

            public function getOption($key, $options = null, $default = null)
            {
                if (array_key_exists($key, $this->options)) {
                    return $this->options[$key];
                }

                return parent::getOption($key, $options, $default);
            }
        };
        $tickets3 = new Tickets3($modx);
        $tickets3->authenticated = $authenticated;

        return new Comments($tickets3);
    }
}
