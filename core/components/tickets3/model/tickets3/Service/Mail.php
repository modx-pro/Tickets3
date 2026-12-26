<?php

namespace Tickets3\Service;

use MODX\Revolution\modX;
use PDO;
use Tickets3\Tickets3;

/**
 * Mail notifications and queue for the Tickets3 facade.
 */
class Mail
{
    /** @var Tickets3 */
    private $tickets3;

    public function __construct(Tickets3 $tickets3)
    {
        $this->tickets3 = $tickets3;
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

        /** @var Tickets3Section|null $section */
        $section = $this->tickets3->modx->getObject('tickets3\Model\Tickets3Section', $ticket['parent'], false);
        if ($section) {
            $properties = $section->get('properties');
            $subscribers = !empty($properties['subscribers'])
                ? $properties['subscribers']
                : array();
            $ticket = array_merge($ticket, $section->toArray('section.'));
        }
        /** @var modUser|null $user */
        $user = $this->tickets3->modx->getObject('MODX\Revolution\modUser', $ticket['createdby']);
        if ($user) {
            if ($profile = $user->getOne('Profile')) {
                $ticket = array_merge($ticket, array_merge($profile->toArray('user.'), $user->toArray('user.')));
            }
        }

        // Send notifications to admin
        $sent = array();
        if ($this->tickets3->modx->getOption('tickets3.mail_bcc_level') >= 1) {
            if ($bcc = $this->tickets3->modx->getOption('tickets3.mail_bcc')) {
                $bcc = array_map('trim', explode(',', $bcc));
                $bccBody = null;
                foreach ($bcc as $uid) {
                    if ($uid == $ticket['createdby']) {
                        continue;
                    }
                    if ($bccBody === null) {
                        $bccBody = $this->tickets3->getChunk(
                            $this->tickets3->config['tplTicketEmailBcc'],
                            $ticket,
                            false
                        );
                    }
                    $this->addQueue(
                        $uid,
                        $this->tickets3->modx->lexicon('ticket_email_bcc', $ticket),
                        $bccBody
                    );
                    $sent[] = $uid;
                }
            }
        }

        // Send email to subscribers current author
        if (
            $author = $this->tickets3->modx->getObject(
                'tickets3\Model\TicketAuthor',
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
                                $this->tickets3->getChunk($this->tickets3->config['tplAuthorEmailSubscription'] ?
                                    $this->tickets3->config['tplAuthorEmailSubscription'] :
                                        'tpl.Tickets3.author.email.subscription', $ticket, false);
                        }
                        $this->addQueue(
                            $uid,
                            $this->tickets3->modx->lexicon('tickets3_author_email_subscription', $ticket),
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
                        $sectionBody = $this->tickets3->getChunk(
                            $this->tickets3->config['tplTicketEmailSubscription'],
                            $ticket,
                            false
                        );
                    }
                    $this->addQueue(
                        $uid,
                        $this->tickets3->modx->lexicon('tickets3_section_email_subscription', $ticket),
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
        $q = $this->tickets3->modx->newQuery('tickets3\Model\TicketThread');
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

        $comment = $this->tickets3->prepareComment($comment);
        $sent = array();

        // It is a reply for a comment
        if ($comment['parent']) {
            $q = $this->tickets3->modx->newQuery('tickets3\Model\TicketComment');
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
            $this->tickets3->modx->getOption('site_url'),
            '/'
        ) . MODX_MANAGER_URL . '?a=home&namespace=tickets3';

        if ($published) {
            // We always send replies for comments
            if (
                ($reply_uid && $reply_uid != $comment['createdby']) || ($reply_email
                && $reply_email != $comment['email'])
            ) {
                $this->addQueue(
                    $reply_uid,
                    $this->tickets3->modx->lexicon('ticket_comment_email_reply', $comment),
                    $this->tickets3->getChunk($this->tickets3->config['tplCommentEmailReply'], $comment, false),
                    $reply_email
                );
                $sent[] = $reply_uid;
            }
        }

        // Then we make blind copy to administrators
        if ($this->tickets3->modx->getOption('tickets3.mail_bcc_level') >= 2 || !$published) {
            if ($bcc = $this->tickets3->modx->getOption('tickets3.mail_bcc')) {
                $bcc = array_map('trim', explode(',', $bcc));
                $bccBody = null;
                foreach ($bcc as $uid) {
                    if ($published && (in_array($uid, $sent) || $uid == $owner_uid || $uid == $comment['createdby'])) {
                        continue;
                    }
                    // Same template + same $comment for every BCC
                    // recipient: render once per run (#277).
                    if ($bccBody === null) {
                        $bccBody = $this->tickets3->getChunk(
                            !$published ? $this->tickets3->config['tplCommentEmailUnpublished'] :
                                $this->tickets3->config['tplCommentEmailBcc'],
                            $comment,
                            false
                        );
                    }
                    $this->addQueue(
                        $uid,
                        !$published
                            ? $this->tickets3->modx->lexicon('ticket_comment_email_unpublished_bcc', $comment)
                            : $this->tickets3->modx->lexicon('ticket_comment_email_bcc', $comment),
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
                            $ownerBody = $this->tickets3->getChunk(
                                $this->tickets3->config['tplCommentEmailOwner'],
                                $comment,
                                false
                            );
                        }
                        $this->addQueue(
                            $uid,
                            $this->tickets3->modx->lexicon('ticket_comment_email_owner', $comment),
                            $ownerBody
                        );
                    } else {
                        if ($subscriptionBody === null) {
                            $subscriptionBody =
                                $this->tickets3->getChunk(
                                    $this->tickets3->config['tplCommentEmailSubscription'],
                                    $comment,
                                    false
                                );
                        }
                        $this->addQueue(
                            $uid,
                            $this->tickets3->modx->lexicon('ticket_comment_email_subscription', $comment),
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

        if (empty($uid) && (empty($this->tickets3->config['allowGuestEmails']) || empty($email))) {
            return false;
        }
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->tickets3->modx->log(modX::LOG_LEVEL_ERROR, '[Tickets3] Refusing to queue email for invalid address: '
                . $email);

            return false;
        }

        /** @var TicketQueue $queue */
        $queue = $this->tickets3->modx->newObject('tickets3\Model\TicketQueue', array(
                'uid' => $uid,
                'subject' => $subject,
                'body' => $body,
                'email' => $email,
            ));

        return $this->tickets3->modx->getOption('tickets3.mail_queue', null, false, true)
            ? $queue->save()
            : $queue->Send();
    }
}
