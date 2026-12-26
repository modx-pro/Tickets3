<?php

declare(strict_types=1);

namespace ModxPro\Tickets3\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tickets3\Service\Mail;
use Tickets3\Tickets3;

require_once dirname(__DIR__, 2) . '/model/tickets3/tickets3.class.php';

final class MailServiceTest extends TestCase
{
    public function testFacadeKeepsMailSignatures(): void
    {
        $modx = new \modX();
        $tickets3 = new Tickets3($modx);

        $this->assertTrue(method_exists($tickets3, 'sendTicketMails'));
        $this->assertTrue(method_exists($tickets3, 'sendCommentMails'));
        $this->assertTrue(method_exists($tickets3, 'addQueue'));
    }

    public function testAddQueueRejectsGuestWithoutEmail(): void
    {
        $modx = new \modX();
        $tickets3 = new Tickets3($modx);
        $tickets3->config['allowGuestEmails'] = false;
        $mail = new Mail($tickets3);

        $this->assertFalse($mail->addQueue(0, 'subj', 'body', ''));
        $this->assertFalse($tickets3->addQueue(0, 'subj', 'body'));
    }

    public function testAddQueueRejectsInvalidEmail(): void
    {
        $modx = new \modX();
        $tickets3 = new Tickets3($modx);
        $tickets3->config['allowGuestEmails'] = true;
        $mail = new Mail($tickets3);

        $this->assertFalse($mail->addQueue(0, 'subj', 'body', 'not-an-email'));
        $this->assertNotEmpty($modx->logs);
        $this->assertStringContainsString('invalid address', $modx->logs[0][1]);
    }

    public function testAddQueueSavesWhenMailQueueEnabled(): void
    {
        $modx = new class extends \modX {
            /** @var object|null */
            public $lastQueue;

            public function getOption($key, $options = null, $default = null)
            {
                if ($key === 'tickets3.mail_queue') {
                    return true;
                }

                return parent::getOption($key, $options, $default);
            }

            public function newObject($class, $fields = array())
            {
                $this->lastQueue = new class ($fields) {
                    /** @var array<string, mixed> */
                    public $fields;
                    public $saved = 0;

                    /**
                     * @param array<string, mixed> $fields
                     */
                    public function __construct(array $fields)
                    {
                        $this->fields = $fields;
                    }

                    public function save()
                    {
                        $this->saved++;

                        return true;
                    }

                    // phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps -- overrides TicketQueue::Send
                    public function Send()
                    {
                        return false;
                    }
                };

                return $this->lastQueue;
            }
        };
        $tickets3 = new Tickets3($modx);

        $this->assertTrue((new Mail($tickets3))->addQueue(5, 'subj', 'body'));
        $this->assertSame(1, $modx->lastQueue->saved);
        $this->assertSame(5, $modx->lastQueue->fields['uid']);
    }

    public function testPublishedTicketQueuesBccMail(): void
    {
        $modx = $this->mailModx();
        $tickets3 = $this->tickets3WithChunk($modx);

        $tickets3->sendTicketMails($this->publishedTicket());

        $this->assertSame(1, $modx->created);
        $this->assertSame(8, $modx->lastQueue->fields['uid']);
    }

    public function testUnpublishedTicketDoesNotQueueWithoutForce(): void
    {
        $modx = $this->mailModx();
        $tickets3 = $this->tickets3WithChunk($modx);
        $ticket = $this->publishedTicket();
        $ticket['published'] = 0;

        $tickets3->sendTicketMails($ticket);

        $this->assertSame(0, $modx->created);
    }

    public function testUnpublishedTicketQueuesWhenForced(): void
    {
        $modx = $this->mailModx();
        $tickets3 = $this->tickets3WithChunk($modx);
        $ticket = $this->publishedTicket();
        $ticket['published'] = 0;

        $tickets3->sendTicketMails($ticket, true);

        $this->assertSame(1, $modx->created);
        $this->assertSame(8, $modx->lastQueue->fields['uid']);
    }

    public function testUnpublishedCommentQueuesBccMail(): void
    {
        if (!defined('MODX_MANAGER_URL')) {
            define('MODX_MANAGER_URL', '/manager/');
        }

        $modx = $this->mailModx();
        $modx->mailBccLevel = 2;
        $tickets3 = $this->tickets3WithChunk($modx);

        $tickets3->sendCommentMails(array(
            'id' => 11,
            'thread' => 1,
            'parent' => 0,
            'published' => 0,
            'createdby' => 3,
            'email' => 'author@example.com',
            'createdon' => date('Y-m-d H:i:s'),
            'properties' => array(),
        ));

        $this->assertSame(1, $modx->created);
        $this->assertSame(8, $modx->lastQueue->fields['uid']);
        $this->assertSame('ticket_comment_email_unpublished_bcc', $modx->lastQueue->fields['subject']);
    }

    /**
     * @return \modX
     */
    private function mailModx()
    {
        return new class extends \modX {
            public $created = 0;
            /** @var object|null */
            public $lastQueue;
            public $mailBccLevel = 1;

            public function getOption($key, $options = null, $default = null)
            {
                if ($key === 'tickets3.mail_queue') {
                    return true;
                }
                if ($key === 'tickets3.mail_bcc_level') {
                    return $this->mailBccLevel;
                }
                if ($key === 'tickets3.mail_bcc') {
                    return '8';
                }
                if ($key === 'site_url') {
                    return 'https://example.test/';
                }

                return parent::getOption($key, $options, $default);
            }

            public function getObject($class, $criteria = null)
            {
                return null;
            }

            public function makeUrl($id, $context = '', $args = '', $scheme = -1)
            {
                return 'https://example.test/ticket';
            }

            public function newQuery($class, $criteria = null)
            {
                $query = new class ($class) {
                    /** @var string */
                    private $class;
                    /** @var object */
                    public $stmt;

                    public function __construct($class)
                    {
                        $this->class = (string)$class;
                        $className = $this->class;
                        $this->stmt = new class ($className) {
                            /** @var string */
                            private $class;

                            public function __construct($class)
                            {
                                $this->class = $class;
                            }

                            public function execute()
                            {
                                return true;
                            }

                            public function fetch($mode = null)
                            {
                                unset($mode);
                                if (strpos($this->class, 'TicketThread') !== false) {
                                    return array(
                                        'uid' => 9,
                                        'resource' => 4,
                                        'pagetitle' => 'Ticket',
                                        'subscribers' => '[]',
                                    );
                                }

                                return false;
                            }
                        };
                    }

                    public function leftJoin($class, $alias = '', $conditions = '')
                    {
                        unset($class, $alias, $conditions);

                        return $this;
                    }

                    public function select($columns)
                    {
                        unset($columns);

                        return $this;
                    }

                    public function where($conditions)
                    {
                        unset($conditions);

                        return $this;
                    }

                    public function prepare()
                    {
                        return true;
                    }
                };

                return $query;
            }

            public function newObject($class, $fields = array())
            {
                $this->created++;
                $this->lastQueue = new class ($fields) {
                    /** @var array<string, mixed> */
                    public $fields;

                    /**
                     * @param array<string, mixed> $fields
                     */
                    public function __construct(array $fields)
                    {
                        $this->fields = $fields;
                    }

                    public function save()
                    {
                        return true;
                    }

                    // phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps -- overrides TicketQueue::Send
                    public function Send()
                    {
                        return true;
                    }
                };

                return $this->lastQueue;
            }
        };
    }

    /**
     * @param \modX $modx
     *
     * @return Tickets3
     */
    private function tickets3WithChunk($modx)
    {
        $tickets3 = new class ($modx) extends Tickets3 {
            public function getChunk($name, array $properties = array(), $fastMode = false)
            {
                return 'chunk:' . $name;
            }
        };
        $tickets3->config['tplTicketEmailBcc'] = 'tpl.Tickets3.ticket.email.bcc';
        $tickets3->config['tplCommentEmailUnpublished'] = 'tpl.Tickets3.comment.email.unpublished';

        return $tickets3;
    }

    /**
     * @return array<string, mixed>
     */
    private function publishedTicket()
    {
        return array(
            'published' => 1,
            'createdon' => '2026-01-01 00:00:00',
            'publishedon' => '2026-01-01 00:00:00',
            'editedon' => 0,
            'createdby' => 1,
            'parent' => 2,
        );
    }
}
