<?php

namespace Tickets\Service;

use MODX\Revolution\modX;
use PDO;
use Tickets\Tickets;

/**
 * Mail notifications and queue for the Tickets facade.
 */
class Mail
{
    /** @var Tickets */
    private $tickets;

    public function __construct(Tickets $tickets)
    {
        $this->tickets = $tickets;
    }

    /**
     * Email notifications about new comment
     *
     * @param array $ticket
     * @param bool $force
     *
     * @return void
     */
    public function sendTicketMails($ticket = array(), $force = false)
    {
        // We need only the first publication of ticket
        if (!$force) {
            if (empty($ticket['published']) || $ticket['createdon'] != $ticket['publishedon']) {
                return;
            } elseif (($ticket['editedon'] != 0 && $ticket['editedon'] != $ticket['createdon'])) {
                return;
            }
        }

        /** @var TicketsSection|null $section */
        $section = $this->tickets->modx->getObject('tickets\Model\TicketsSection', $ticket['parent'], false);
        if ($section) {
            $properties = $section->get('properties');
            $subscribers = !empty($properties['subscribers'])
                ? $properties['subscribers']
                : array();
            $ticket = array_merge($ticket, $section->toArray('section.'));
        }
        /** @var modUser|null $user */
        $user = $this->tickets->modx->getObject('MODX\Revolution\modUser', $ticket['createdby']);
        if ($user) {
            if ($profile = $user->getOne('Profile')) {
                $ticket = array_merge($ticket, array_merge($profile->toArray('user.'), $user->toArray('user.')));
            }
        }

        // Send notifications to admin
        $sent = array();
        if ($this->tickets->modx->getOption('tickets.mail_bcc_level') >= 1) {
            if ($bcc = $this->tickets->modx->getOption('tickets.mail_bcc')) {
                $bcc = array_map('trim', explode(',', $bcc));
                $bccBody = null;
                foreach ($bcc as $uid) {
                    if ($uid == $ticket['createdby']) {
                        continue;
                    }
                    if ($bccBody === null) {
                        $bccBody = $this->tickets->getChunk(
                            $this->tickets->config['tplTicketEmailBcc'],
                            $ticket,
                            false
                        );
                    }
                    $this->addQueue(
                        $uid,
                        $this->tickets->modx->lexicon('ticket_email_bcc', $ticket),
                        $bccBody
                    );
                    $sent[] = $uid;
                }
            }
        }

        // Send email to subscribers current author
        if (
            $author = $this->tickets->modx->getObject(
                'tickets\Model\TicketAuthor',
                array('id' => $ticket['createdby'])
            )
        ) {
            $properties = $author->get('properties');
            if (!empty($properties['subscribers'])) {
                $authorBody = null;
                foreach ($properties['subscribers'] as $uid) {
                    if (in_array($uid, $sent) || $ticket['createdby'] == $uid) {
                        continue;
                    } else {
                        if ($authorBody === null) {
                            $authorBody =
                                $this->tickets->getChunk($this->tickets->config['tplAuthorEmailSubscription'] ?
                                    $this->tickets->config['tplAuthorEmailSubscription'] :
                                        'tpl.Tickets.author.email.subscription', $ticket, false);
                        }
                        $this->addQueue(
                            $uid,
                            $this->tickets->modx->lexicon('tickets_author_email_subscription', $ticket),
                            $authorBody
                        );
                        $sent[] = $uid;
                    }
                }
            }
        }

        // Then we send emails to subscribers
        if (!empty($subscribers)) {
            $sectionBody = null;
            foreach ($subscribers as $uid) {
                if (in_array($uid, $sent) || $ticket['createdby'] == $uid) {
                    continue;
                } else {
                    if ($sectionBody === null) {
                        $sectionBody = $this->tickets->getChunk(
                            $this->tickets->config['tplTicketEmailSubscription'],
                            $ticket,
                            false
                        );
                    }
                    $this->addQueue(
                        $uid,
                        $this->tickets->modx->lexicon('tickets_section_email_subscription', $ticket),
                        $sectionBody
                    );
                }
            }
        }
    }


    /**
     * Email notifications about new comment
     *
     * @param array $comment
     *
     * @return void
     */
    public function sendCommentMails($comment = array())
    {
        $owner_uid = $reply_uid = $reply_email = null;
        $subscribers = array();
        $q = $this->tickets->modx->newQuery('tickets\Model\TicketThread');
        $q->leftJoin('MODX\Revolution\modResource', 'modResource', 'TicketThread.resource = modResource.id');
        $q->select('modResource.createdby as uid, modResource.id as resource, modResource.pagetitle, '
            . 'TicketThread.subscribers');
        $q->where(array('TicketThread.id' => $comment['thread']));
        if ($q->prepare() && $q->stmt->execute()) {
            $res = $q->stmt->fetch(PDO::FETCH_ASSOC);
            if (!empty($res)) {
                $comment = array_merge($comment, array(
                    'resource' => $res['resource'],
                    'pagetitle' => $res['pagetitle'],
                    'author' => $res['uid'],
                ));
                $owner_uid = $res['uid'];
                $subscribers = json_decode($res['subscribers'], true);
            }
        }

        $comment = $this->tickets->prepareComment($comment);
        $sent = array();

        // It is a reply for a comment
        if ($comment['parent']) {
            $q = $this->tickets->modx->newQuery('tickets\Model\TicketComment');
            $q->select('TicketComment.createdby as uid, TicketComment.text, TicketComment.email');
            $q->where(array('TicketComment.id' => $comment['parent']));
            if ($q->prepare() && $q->stmt->execute()) {
                if ($res = $q->stmt->fetch(PDO::FETCH_ASSOC)) {
                    $reply_uid = $res['uid'];
                    $reply_email = $res['email'];
                    $comment['parent_text'] = $res['text'];
                }
            }
        }

        $commentProperties = isset($comment['properties']) && is_array($comment['properties'])
            ? $comment['properties']
            : array();
        $published = !empty($comment['published']) && !array_key_exists('was_published', $commentProperties);
        $comment['manager_url'] = trim(
            $this->tickets->modx->getOption('site_url'),
            '/'
        ) . MODX_MANAGER_URL . '?a=home&namespace=tickets';

        if ($published) {
            // We always send replies for comments
            if (
                ($reply_uid && $reply_uid != $comment['createdby']) || ($reply_email
                && $reply_email != $comment['email'])
            ) {
                $this->addQueue(
                    $reply_uid,
                    $this->tickets->modx->lexicon('ticket_comment_email_reply', $comment),
                    $this->tickets->getChunk($this->tickets->config['tplCommentEmailReply'], $comment, false),
                    $reply_email
                );
                $sent[] = $reply_uid;
            }
        }

        // Then we make blind copy to administrators
        if ($this->tickets->modx->getOption('tickets.mail_bcc_level') >= 2 || !$published) {
            if ($bcc = $this->tickets->modx->getOption('tickets.mail_bcc')) {
                $bcc = array_map('trim', explode(',', $bcc));
                $bccBody = null;
                foreach ($bcc as $uid) {
                    if ($published && (in_array($uid, $sent) || $uid == $owner_uid || $uid == $comment['createdby'])) {
                        continue;
                    }
                    // Same template + same $comment for every BCC
                    // recipient: render once per run (#277).
                    if ($bccBody === null) {
                        $bccBody = $this->tickets->getChunk(
                            !$published ? $this->tickets->config['tplCommentEmailUnpublished'] :
                                $this->tickets->config['tplCommentEmailBcc'],
                            $comment,
                            false
                        );
                    }
                    $this->addQueue(
                        $uid,
                        !$published
                            ? $this->tickets->modx->lexicon('ticket_comment_email_unpublished_bcc', $comment)
                            : $this->tickets->modx->lexicon('ticket_comment_email_bcc', $comment),
                        $bccBody
                    );
                    $sent[] = $uid;
                }
            }
        }

        if ($published) {
            $ownerBody = null;
            $subscriptionBody = null;
            if (!empty($subscribers)) {
                // And send emails to subscribers
                foreach ($subscribers as $uid) {
                    if (in_array($uid, $sent) || $uid == $comment['createdby']) {
                        continue;
                    } elseif ($uid == $owner_uid) {
                        if ($ownerBody === null) {
                            $ownerBody = $this->tickets->getChunk(
                                $this->tickets->config['tplCommentEmailOwner'],
                                $comment,
                                false
                            );
                        }
                        $this->addQueue(
                            $uid,
                            $this->tickets->modx->lexicon('ticket_comment_email_owner', $comment),
                            $ownerBody
                        );
                    } else {
                        if ($subscriptionBody === null) {
                            $subscriptionBody =
                                $this->tickets->getChunk(
                                    $this->tickets->config['tplCommentEmailSubscription'],
                                    $comment,
                                    false
                                );
                        }
                        $this->addQueue(
                            $uid,
                            $this->tickets->modx->lexicon('ticket_comment_email_subscription', $comment),
                            $subscriptionBody
                        );
                    }
                }
            }
        }
    }


    /**
     * Adds emails to queue
     *
     * @param $uid
     * @param $subject
     * @param $body
     * @param $email
     *
     * @return bool|string
     */
    public function addQueue($uid, $subject, $body, $email = '')
    {
        $uid = (int)$uid;
        $email = trim($email);

        if (empty($uid) && (empty($this->tickets->config['allowGuestEmails']) || empty($email))) {
            return false;
        }
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->tickets->modx->log(modX::LOG_LEVEL_ERROR, '[Tickets] Refusing to queue email for invalid address: '
                . $email);

            return false;
        }

        /** @var TicketQueue $queue */
        $queue = $this->tickets->modx->newObject('tickets\Model\TicketQueue', array(
                'uid' => $uid,
                'subject' => $subject,
                'body' => $body,
                'email' => $email,
            ));

        return $this->tickets->modx->getOption('tickets.mail_queue', null, false, true)
            ? $queue->save()
            : $queue->Send();
    }
}
