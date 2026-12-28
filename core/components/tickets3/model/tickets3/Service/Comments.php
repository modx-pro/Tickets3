<?php

namespace Tickets3\Service;

use MODX\Revolution\modX;
use PDO;
use Tickets3\Tickets3;

/**
 * Comment form, thread rendering, and captcha for the Tickets3 facade.
 */
class Comments
{
    /** @var Tickets3 */
    private $tickets3;

    /** @var int */
    private $last_view = 0;

    /** @var array<int, bool> */
    private $first_unread_marked = array();

    public function __construct(Tickets3 $tickets3)
    {
        $this->tickets3 = $tickets3;
    }

    /**
     * Returns sanitized preview of Comment
     *
     * @access public
     *
     * @param array $data section, pagetitle, comment, etc
     *
     * @return array
     */
    public function previewComment($data = array())
    {
        $data = Tickets3::filterCommentServiceKeys($data);

        // Flatten nested additional fields (properties[...]) submitted by
        // the comment form so they are treated like top-level custom fields.
        if (isset($data['properties']) && is_array($data['properties'])) {
            foreach ($data['properties'] as $pk => $pv) {
                if (!array_key_exists($pk, $data)) {
                    $data[$pk] = $pv;
                }
            }
            unset($data['properties']);
        }

        // Additional properties
        $properties = array();
        $meta = $this->tickets3->modx->getFieldMeta('tickets3\Model\TicketComment');
        foreach ($data as $k => $v) {
            if (!isset($meta[$k])) {
                $properties[$k] = $this->tickets3->modx->stripTags($v);
            }
        }
        $cleanText = $this->tickets3->Jevix($data['text'] ?? '', 'Comment');
        if ($cleanText === false) {
            return $this->tickets3->error($this->tickets3->modx->lexicon('err_no_jevix'));
        }
        // Create comment
        $comment = $this->tickets3->modx->newObject('tickets3\Model\TicketComment', array(
            'text' => $cleanText,
            'createdon' => date('Y-m-d H:i:s'),
            'createdby' => $this->tickets3->modx->user->id,
            'resource' => $this->tickets3->config['resource'],
            'properties' => $properties,
            'mode' => 'preview',
        ));
        $comment = $comment->toArray();

        /** @var modUser|null $user */
        $user = $this->tickets3->authenticated ? $this->tickets3->modx->getObject(
            'MODX\Revolution\modUser',
            $this->tickets3->modx->user->id
        ) : null;
        if ($this->tickets3->authenticated && $user) {
            $comment['name'] =
                ($this->tickets3->modx->user->Profile->fullname == '') ? $this->tickets3->modx->user->username :
                    $this->tickets3->modx->user->Profile->fullname;
            $comment['email'] = $this->tickets3->modx->user->Profile->email;
            /** @var modUserProfile $profile */
            $profile = $this->tickets3->modx->user->Profile;
            $comment = array_merge($profile->toArray(), $user->toArray(), $comment);
        } else {
            $comment['name'] = !empty($data['name'])
                ? $data['name']
                : '';
            $comment['email'] = !empty($data['email'])
                ? $data['email']
                : '';
        }
        $preview = $this->templateNode($comment, $this->tickets3->config['tplCommentGuest']);
        $preview = preg_replace('/\[\[.*?\]\]/', '', $preview);

        return $this->tickets3->success('', array('preview' => $preview));
    }


    /**
     * Create or update Comment
     *
     * @param array $data section, pagetitle, comment, etc
     *
     * @return array
     */
    public function saveComment($data = array())
    {
        $validate = $this->tickets3->config['validate'];
        $modelPath = $this->tickets3->modx->getOption(
            'formit.core_path',
            null,
            $this->tickets3->modx->getOption('core_path') . 'components/formit/'
        ) . 'model/formit/';
        if (!empty($validate) && file_exists($modelPath . 'formit.class.php')) {
            $fi = $this->tickets3->modx->getService(
                'formit',
                'FormIt',
                $modelPath,
                $this->tickets3->config
            );

            if ($fi instanceof \FormIt) {
                $fi->initialize($this->tickets3->modx->context->get('key'));
                $fi->loadRequest();

                $fields = $fi->request->prepare();
                $fi->request->handle($fields);

                $errors = $fi->request->validator->getRawErrors();
                if (!empty($errors)) {
                    $data = array();
                    foreach ($errors as $field => $message) {
                        $data[$field] = ['field' => $field, 'message' => $message];
                    }
                    return $this->tickets3->error('', $data);
                }
            }
        }
        unset($data['action'], $data['raw']);
        $data['allowGuest'] = !empty($this->tickets3->config['allowGuest']);
        $data['allowGuestEdit'] = !empty($this->tickets3->config['allowGuestEdit']);
        $data['requiredFields'] = $this->tickets3->config['requiredFields'];
        $data['published'] = (!$this->tickets3->authenticated && empty($this->tickets3->config['autoPublishGuest']))
            || ($this->tickets3->authenticated && empty($this->tickets3->config['autoPublish']))
            ? false
            : true;
        if ($this->tickets3->authenticated) {
            if (empty($data['name'])) {
                $data['name'] =
                    ($this->tickets3->modx->user->Profile->get('fullname') == '') ?
                        $this->tickets3->modx->user->get('username') :
                            $this->tickets3->modx->user->Profile->get('fullname');
            }
            $data['email'] = $this->tickets3->modx->user->Profile->get('email');
        } else {
            if ($this->guestHoneypotTripped($data)) {
                return $this->tickets3->success('', array());
            }
            if ($this->guestHoneypotKeyInvalid((string)($data['form_key'] ?? ''))) {
                return $this->tickets3->error(
                    $this->tickets3->modx->lexicon('ticket_comment_err_guest_rejected')
                );
            }
            $limitMessage = $this->guestRateLimitMessage();
            if ($limitMessage !== '') {
                return $this->tickets3->error($limitMessage);
            }
            foreach (array_keys($data) as $field) {
                if (is_string($field) && preg_match('/^hp_[a-f0-9]{8}$/', $field)) {
                    unset($data[$field]);
                }
            }
            if (!empty($this->tickets3->config['enableCaptcha'])) {
                $expectedCaptcha = $_SESSION['TicketComments']['captcha'] ?? null;
                $actualCaptcha = $data['captcha'] ?? null;
                $captchaValid = $expectedCaptcha !== null
                    && $expectedCaptcha !== ''
                    && $actualCaptcha !== null
                    && $actualCaptcha !== ''
                    && hash_equals((string)$expectedCaptcha, (string)$actualCaptcha);
                if (!$captchaValid) {
                    $captcha = $this->tickets3->modx->lexicon('ticket_comment_captcha', $this->getCaptcha());

                    return $this->tickets3->error(
                        $this->tickets3->modx->lexicon('ticket_comment_err_captcha'),
                        array('captcha' => $captcha)
                    );
                }
                unset($_SESSION['TicketComments']['captcha']);
            }
            $data['name'] = !empty($data['name'])
                ? $data['name']
                : '';
            $data['email'] = !empty($data['email'])
                ? $data['email']
                : '';
        }
        unset($data['rating'], $data['rating_plus'], $data['rating_minus']);

        if (!empty($data['id'])) {
            $response = $this->tickets3->runProcessor('Tickets3\\Processors\\Web\\Comment\\Update', $data);
        } else {
            $response = $this->tickets3->runProcessor('Tickets3\\Processors\\Web\\Comment\\Create', $data);
        }
        /** @var \MODX\Revolution\Processors\ProcessorResponse|false $response */
        if ($response->isError()) {
            $this->tickets3->modx->log(
                modX::LOG_LEVEL_INFO,
                '[Tickets3] Unable to save Comment: ' . $response->getMessage() . print_r(
                    $response->getFieldErrors(),
                    true
                )
            );

            return $this->tickets3->error($response->getMessage(), $response->getFieldErrors());
        } else {
            $comment = $response->getObject();
            $commentId = isset($comment['id']) ? (int)$comment['id'] : 0;
            $comment['mode'] = 'save';
            $comment['new_parent'] = $data['parent'];
            $comment['resource'] = $this->tickets3->config['resource'];
            $comment['vote'] = $comment['star'] = '';

            /** @var modUser|null $user */
            $user = $this->tickets3->modx->getObject('MODX\Revolution\modUser', $comment['createdby']);
            if ($user) {
                /** @var modUserProfile $profile */
                $profile = $user->getOne('Profile');
                $comment = array_merge($profile->toArray(), $user->toArray(), $comment);
            }

            if (empty($data['id'])) {
                $this->tickets3->sendCommentMails($comment);
            }

            $data = array('id' => $commentId);
            $data['captcha'] = empty($comment['createdby']) && !empty($this->tickets3->config['enableCaptcha'])
                ? $this->tickets3->modx->lexicon('ticket_comment_captcha', $this->getCaptcha())
                : '';
            if ($comment['published']) {
                // Comment processors bump the TicketLatest version via
                // TicketComment::clearTicketCache() in afterSave (#254).
                $this->tickets3->modx->cacheManager->delete('tickets3/latest.comments');
                $this->tickets3->modx->cacheManager->delete('tickets3/latest.tickets3');
                $comment = $this->templateNode($comment, $this->tickets3->config['tplCommentAuth']);
                $data['comment'] = preg_replace('/\[\[.*?\]\]/', '', $comment);

                return $this->tickets3->success('', $data);
            } else {
                return $this->tickets3->success($this->tickets3->modx->lexicon('ticket_unpublished_comment'), $data);
            }
        }
    }


    /**
     * Vote for comment
     *
     * @param $id
     * @param int $value
     *
     * @return array|string
     */
    public function voteComment($id, $value = 1)
    {
        $data = array('id' => $id, 'value' => $value);

        if (!empty($id)) {
            /** @var \MODX\Revolution\Processors\ProcessorResponse|false $response */
            $response = $this->tickets3->runProcessor('Tickets3\\Processors\\Web\\Comment\\Vote', $data);
            if ($response->isError()) {
                return $this->tickets3->error($response->getMessage());
            } else {
                $this->tickets3->bumpLatestCacheVersion();
                $data = $response->getObject();
                $rating = abs($data['rating_plus']) + abs($data['rating_minus']);
                $data['title'] = $this->tickets3->modx->lexicon('ticket_rating_total')
                    . " {$rating}: ↑{$data['rating_plus']} "
                    . $this->tickets3->modx->lexicon('ticket_rating_and')
                    . ' ↓' . abs((int)$data['rating_minus']);
                if ($data['rating'] > 0) {
                    $data['rating'] = '+' . $data['rating'];
                    $data['status'] = 1;
                } elseif ($data['rating'] < 0) {
                    $data['status'] = -1;
                } else {
                    $data['status'] = 0;
                }

                return $this->tickets3->success('', $data);
            }
        }

        return $this->tickets3->error('tickets3_err_unknown');
    }


    /**
     * Star for comment
     *
     * @param $id
     *
     * @return array|string
     */
    public function starComment($id)
    {
        $data = array('id' => $id);
        if (!empty($id)) {
            /** @var \MODX\Revolution\Processors\ProcessorResponse|false $response */
            $response = $this->tickets3->runProcessor('Tickets3\\Processors\\Web\\Comment\\Star', $data);
            if ($response->isError()) {
                return $this->tickets3->error($response->getMessage());
            } else {
                $this->tickets3->bumpLatestCacheVersion();
                $data = $response->getObject();

                return $this->tickets3->success('', $data);
            }
        }

        return $this->tickets3->error('tickets3_err_unknown');
    }


    /**
     * Returns Comment for edit by its author
     *
     * @param integer $id Id of an comment
     *
     * @return array
     */
    public function getComment($id)
    {
        $response = $this->tickets3->runProcessor('Tickets3\\Processors\\Web\\Comment\\Get', array('id' => $id));
        if ($response->isError()) {
            return $this->tickets3->error($response->getMessage());
        }

        $comment = $response->getObject();
        $time = time() - strtotime($comment['createdon']);
        $time_limit = $this->tickets3->config['commentEditTime'];

        if ($this->tickets3->authenticated && $this->tickets3->modx->user->id != $comment['createdby']) {
            return $this->tickets3->error($this->tickets3->modx->lexicon('ticket_comment_err_wrong_user'));
        } elseif (!$this->tickets3->authenticated) {
            if (!$this->tickets3->config['allowGuest'] || !$this->tickets3->config['allowGuestEdit']) {
                return $this->tickets3->error($this->tickets3->modx->lexicon('ticket_comment_err_guest_edit'));
            } elseif (!isset($_SESSION['TicketComments']['ids'][$id])) {
                return $this->tickets3->error($this->tickets3->modx->lexicon('ticket_comment_err_wrong_user'));
            }
        }
        // Same rules the update processor enforces for every actor;
        // guests must not see an edit form the save will reject.
        if ($this->tickets3->modx->getCount('tickets3\Model\TicketComment', array('parent' => $comment['id']))) {
            return $this->tickets3->error($this->tickets3->modx->lexicon('ticket_comment_err_has_replies'));
        } elseif ($time >= $time_limit) {
            return $this->tickets3->error($this->tickets3->modx->lexicon('ticket_comment_err_no_time'));
        } elseif (!empty($comment['deleted'])) {
            return $this->tickets3->error($this->tickets3->modx->lexicon('ticket_err_deleted_comment'));
        } elseif (empty($comment['published'])) {
            return $this->tickets3->error($this->tickets3->modx->lexicon('ticket_err_unpublished_comment'));
        }

        $props = $comment['properties'] ?? array();
        if (is_string($props)) {
            $decoded = json_decode($props, true);
            $props = is_array($decoded) ? $decoded : array();
        }
        if (!is_array($props)) {
            $props = array();
        }
        $data = array(
            'raw' => $comment['raw'],
            'time' => $time_limit - $time,
            'files' => $this->tickets3->getFileComment($id),
            'properties' => $props,
        );
        if (empty($comment['createdby'])) {
            $data['name'] = $comment['name'];
            $data['email'] = $comment['email'];
        }

        return $this->tickets3->success('', $data);
    }


    /**
     * Return unseen comments of thread for user
     *
     * @param string $name
     * @param bool $log
     *
     * @return array
     */
    public function getNewComments($name, $log = true)
    {
        if (!$this->tickets3->authenticated) {
            return $this->tickets3->error($this->tickets3->modx->lexicon('access_denied'));
        } elseif ($thread = $this->tickets3->modx->getObject('tickets3\Model\TicketThread', array('name' => $name))) {
            $view = $this->tickets3->modx->getObject(
                'tickets3\Model\TicketView',
                array('uid' => $this->tickets3->modx->user->id, 'parent' => $thread->get('resource'))
            );
            if ($view) {
                $date = $view->get('timestamp');
                $q = $this->tickets3->modx->newQuery('tickets3\Model\TicketComment');
                $q->leftJoin('MODX\Revolution\modUser', 'User', '`User`.`id` = `TicketComment`.`createdby`');
                $q->leftJoin('MODX\Revolution\modUserProfile', 'Profile', '`Profile`.`internalKey` = '
                    . '`TicketComment`.`createdby`');
                $q->where(array(
                    '`TicketComment`.`published`' => 1,
                    '`TicketComment`.`deleted`' => 0,
                    '`TicketComment`.`thread`' => $thread->id,
                    '`TicketComment`.`createdby`:!=' => $this->tickets3->modx->user->id,
                ));
                $q->andCondition(array(
                    '`TicketComment`.`createdon`:>' => $date,
                    'OR:`TicketComment`.`editedon`:>' => $date,
                ));

                $q->sortby('`TicketComment`.`id`', 'ASC');
                // Bounded fetch: probe one extra row for has_more (#255).
                $q->limit(101);
                $q->select($this->tickets3->modx->getSelectColumns(
                    'tickets3\Model\TicketComment',
                    'TicketComment',
                    '',
                    array('raw'),
                    true
                ));
                $q->select($this->tickets3->modx->getSelectColumns(
                    'MODX\Revolution\modUser',
                    'User',
                    '',
                    array('username')
                ));
                $q->select($this->tickets3->modx->getSelectColumns(
                    'MODX\Revolution\modUserProfile',
                    'Profile',
                    '',
                    array('id'),
                    true
                ));

                $comments = array();
                if ($q->prepare() && $q->stmt->execute()) {
                    $fetched = array();
                    while ($row = $q->stmt->fetch(PDO::FETCH_ASSOC)) {
                        $fetched[] = $row;
                    }
                    $hasMore = count($fetched) > 100;
                    $fetched = array_slice($fetched, 0, 100);

                    $maxTimestamp = '';
                    $lastTimestamp = '';
                    foreach ($fetched as $row) {
                        $row['resource'] = $thread->resource;
                        $row['new_parent'] = $row['parent'];
                        // The timestamp that qualified this row (new or
                        // edited after the watermark). Never advance the
                        // watermark past unreturned rows: when more rows
                        // remain, use the last returned row's timestamp,
                        // not the slice max, or unseen comments sharing
                        // the same second would be skipped forever (#255).
                        $rowTimestamp = max((string)$row['createdon'], (string)($row['editedon'] ?? ''));
                        $lastTimestamp = $rowTimestamp;
                        if ($rowTimestamp > $maxTimestamp) {
                            $maxTimestamp = $rowTimestamp;
                        }

                        $tmp = $this->templateNode($row);
                        $comments[$row['id']] = $tmp;
                    }

                    if ($log === true && $maxTimestamp !== '') {
                        // Advance the gate view's watermark (instead of
                        // logView's "now": comments arriving during
                        // processing must not be skipped) and drop the
                        // guest view row for this resource, mirroring
                        // logView()'s cleanup.
                        $sessionKey = 'Tickets3_User';
                        if (!empty($_SESSION[$sessionKey])) {
                            $this->tickets3->modx->removeCollection('tickets3\Model\TicketView', array(
                                'uid' => 0,
                                'guest_key' => $_SESSION[$sessionKey],
                                'parent' => $thread->get('resource'),
                            ));
                        }
                        $view->set('timestamp', $hasMore ? $lastTimestamp : $maxTimestamp);
                        $view->save();
                    }

                    return $this->tickets3->success('', array(
                        'comments' => $comments,
                        'has_more' => $hasMore,
                    ));
                }
            }
        }

        return $this->tickets3->error('');
    }


    /**
     * Recursive template of the comment node
     *
     * @param array $node
     * @param string|null $tpl
     *
     * @return string
     */
    public function templateNode($node = array(), $tpl = null)
    {
        $children = null;
        if (!empty($node['children'])) {
            foreach ($node['children'] as $v) {
                $children .= $this->templateNode($v, $tpl);
            }
        }
        $node['has_parent'] = !empty($node['parent']);
        // Handle rating
        if (isset($node['ratings']['days_comment_vote'])) {
            if ($node['ratings']['days_comment_vote'] !== '') {
                $max = strtotime($node['createdon']) + ((float)$node['ratings']['days_comment_vote'] * 86400);
                if (time() > $max) {
                    $node['cant_vote'] = 1;
                }
            }
        }
        if (!isset($node['cant_vote'])) {
            if (!$this->tickets3->authenticated || $this->tickets3->modx->user->id == $node['createdby']) {
                $node['cant_vote'] = 1;
            } elseif (array_key_exists('vote', $node)) {
                if (empty($node['vote'])) {
                    $node['can_vote'] = 1;
                } elseif ($node['vote'] > 0) {
                    $node['voted_plus'] = 1;
                    $node['cant_vote'] = 1;
                } elseif ($node['vote'] < 0) {
                    $node['voted_minus'] = 1;
                    $node['cant_vote'] = 1;
                }
            }
        }
        if ($node['rating'] > 0) {
            $node['rating'] = '+' . $node['rating'];
            $node['rating_positive'] = 1;
            $node['bad'] = '';
        } elseif ($node['rating'] < 0) {
            $node['rating_negative'] = 1;
            $node['bad'] = $node['rating'] >= -5
                ? ' comment__body--bad comment__body--bad' . abs($node['rating'])
                : ' comment__body--bad comment__body--bad5';
        } else {
            $node['bad'] = '';
        }
        // Legacy rows stored rating_minus as a negative number; the
        // chunk prints it raw, so normalize it to a count here.
        $node['rating_minus'] = abs((int)$node['rating_minus']);
        $node['rating_total'] = abs($node['rating_plus']) + $node['rating_minus'];

        // Handle stars
        if ($this->tickets3->authenticated && array_key_exists('star', $node)) {
            $node['can_star'] = 1;
            $node['stared'] = !empty($node['star']);
            $node['unstared'] = empty($node['star']);
        }

        // Check comment novelty
        if (isset($node['resource']) && $this->last_view === 0) {
            if (
                $this->tickets3->authenticated && $view = $this->tickets3->modx->getObject(
                    'tickets3\Model\TicketView',
                    array('parent' => $node['resource'], 'uid' => $this->tickets3->modx->user->id)
                )
            ) {
                $this->last_view = strtotime($view->get('timestamp'));
            } else {
                $this->last_view = -1;
            }
        }

        // Processing comment and selecting needed template
        $node = $this->tickets3->prepareComment($node);
        if (empty($tpl)) {
            $tpl = $this->tickets3->authenticated || !empty($this->tickets3->config['allowGuest'])
                ? $this->tickets3->config['tplCommentAuth']
                : $this->tickets3->config['tplCommentGuest'];
        }
        if ($node['deleted']) {
            $tpl = $this->tickets3->config['tplCommentDeleted'];
        }
        // Special processing for guests
        if (!empty($node['user_email'])) {
            $node['email'] = $node['user_email'];
        }
        unset($node['user_email']);
        if (empty($node['fullname']) && !empty($node['name'])) {
            $node['fullname'] = $node['name'];
        }
        $node['guest'] = empty($node['createdby']) ? ' comment--guest' : '';
        $node['bad_class'] = $node['bad'] ?? '';
        // --

        if (!empty($children) || !empty($node['has_children'])) {
            $node['children'] = $children;
            $node['comment_edit_link'] = false;
        } elseif ((time() - strtotime($node['createdon']) <= $this->tickets3->config['commentEditTime'])) {
            if ($this->tickets3->modx->user->id && $node['createdby'] == $this->tickets3->modx->user->id) {
                $node['comment_edit_link'] = true;
            } elseif ($this->tickets3->config['allowGuest'] && $this->tickets3->config['allowGuestEdit']) {
                if (isset($_SESSION['TicketComments']['ids'][$node['id']])) {
                    $node['comment_edit_link'] = true;
                }
            }
            $node['children'] = '';
        } else {
            $node['children'] = '';
        }
        $node['comment_was_edited'] = (bool)$node['editedon'];
        $node['comment_new'] = $this->tickets3->authenticated && $node['createdby'] != $this->tickets3->modx->user->id
            && $this->last_view > 0 && strtotime($node['createdon']) > $this->last_view;
        $node['comment_first_unread'] = false;
        $unreadKey = !empty($node['resource']) ? (int)$node['resource'] : 0;
        if (!empty($node['comment_new']) && empty($this->first_unread_marked[$unreadKey])) {
            $node['comment_first_unread'] = true;
            $this->first_unread_marked[$unreadKey] = true;
        }

        // BEM class suffixes and ready HTML fragments for the default
        // chunks. The Fenom pipeline renders {$field} directly, so
        // the legacy <!--tickets3_*--> nested-chunk definitions are
        // not expanded there; fragments are built here instead.
        $node['comment_new_class'] = !empty($node['comment_new']) ? ' comment--new' : '';
        $node['comment_new_attr'] = !empty($node['comment_new']) ? ' data-comment-new' : '';
        $node['first_unread_mark'] = !empty($node['comment_first_unread'])
            ? '<span id="first_unread" data-first-unread></span>'
            : '';
        $node['edited_mark'] = $node['comment_was_edited']
            ? '<span class="comment__edited">(' . $this->tickets3->modx->lexicon('ticket_comment_was_edited')
                . ')</span>'
            : '';
        $node['parent_link'] = '';
        if (!empty($node['has_parent']) && !empty($node['url'])) {
            $node['parent_link'] = '<span class="comment__up"><a href="' . $node['url'] . '#comment-'
                . (int)$node['parent']
                . '" data-action="goto-parent" data-id="' . (int)$node['id'] . '" data-parent="' . (int)$node['parent']
                    . '">&uarr;</a></span>';
        }
        $node['edit_button'] = '';
        if (!empty($node['comment_edit_link'])) {
            $node['edit_button'] = '<button type="button" class="comment__edit" data-action="edit">'
                . $this->tickets3->modx->lexicon('ticket_comment_edit') . '</button>';
        }
        $node = $this->tickets3->decorateVoteStar($node, 'comment');

        return $this->tickets3->getChunk($tpl, $node, $this->tickets3->config['fastMode']);
    }


    /**
     * This method subscribe or unsubscribe users for notifications about new comments in thread.
     *
     * @param string $name Name of tickets3 thread for subscribe or unsubscribe
     *
     * @return array
     */
    public function subscribeThread($name)
    {
        if (!$this->tickets3->authenticated) {
            return $this->tickets3->error('ticket_err_access_denied');
        }
        /** @var TicketThread|null $thread */
        $thread = $this->tickets3->modx->getObject('tickets3\Model\TicketThread', array('name' => $name));
        if ($thread) {
            $message = $thread->Subscribe()
                ? 'ticket_thread_subscribed'
                : 'ticket_thread_unsubscribed';

            return $this->tickets3->success($this->tickets3->modx->lexicon($message));
        } else {
            return $this->tickets3->error($this->tickets3->modx->lexicon('ticket_err_wrong_thread'));
        }
    }


    /**
     * Generate captcha and set it to session
     *
     * @return array
     */
    public function getCaptcha()
    {
        $min = !empty($this->tickets3->config['minCaptcha'])
            ? (int)$this->tickets3->config['minCaptcha']
            : 1;
        $max = !empty($this->tickets3->config['maxCaptcha'])
            ? (int)$this->tickets3->config['maxCaptcha']
            : 10;
        $a = random_int($min, $max);
        $b = random_int($min, $max);
        if (!isset($_SESSION['TicketComments']) || !is_array($_SESSION['TicketComments'])) {
            $_SESSION['TicketComments'] = array();
        }
        $_SESSION['TicketComments']['captcha'] = $a + $b;

        return array('a' => $a, 'b' => $b);
    }

    /**
     * Hidden field name for one guest form. Empty when honeypot is off.
     *
     * @param string $formKey
     *
     * @return string
     */
    public function guestHoneypotName($formKey)
    {
        if (!$this->guestHoneypotEnabled() || $formKey === '') {
            return '';
        }
        if (!isset($_SESSION['Tickets3GuestHoneypot']) || !is_array($_SESSION['Tickets3GuestHoneypot'])) {
            $_SESSION['Tickets3GuestHoneypot'] = array();
        }
        if (empty($_SESSION['Tickets3GuestHoneypot'][$formKey])) {
            $_SESSION['Tickets3GuestHoneypot'][$formKey] = 'hp_' . bin2hex(random_bytes(4));
        }

        return (string)$_SESSION['Tickets3GuestHoneypot'][$formKey];
    }

    /**
     * Markup for the guest honeypot. Empty when honeypot is off.
     *
     * @param string $formKey
     *
     * @return string
     */
    public function guestHoneypotHtml($formKey)
    {
        $name = $this->guestHoneypotName($formKey);
        if ($name === '') {
            return '';
        }
        $safe = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');

        return '<div class="comment-form__hp" aria-hidden="true" style="position:absolute;left:-10000px;'
            . 'width:1px;height:1px;overflow:hidden;">'
            . '<label for="' . $safe . '">' . $safe . '</label>'
            . '<input type="text" name="' . $safe . '" id="' . $safe . '" value="" tabindex="-1" '
            . 'autocomplete="off"/>'
            . '</div>';
    }

    /**
     * True when the guest filled the honeypot that belongs to this form.
     *
     * @param array $data
     *
     * @return bool
     */
    public function guestHoneypotTripped(array $data)
    {
        if (!$this->guestHoneypotEnabled()) {
            return false;
        }
        $names = array();
        if (isset($_SESSION['Tickets3GuestHoneypot']) && is_array($_SESSION['Tickets3GuestHoneypot'])) {
            foreach ($_SESSION['Tickets3GuestHoneypot'] as $stored) {
                if (is_string($stored) && $stored !== '') {
                    $names[$stored] = true;
                }
            }
        }
        foreach (array_keys($data) as $field) {
            if (is_string($field) && preg_match('/^hp_[a-f0-9]{8}$/', $field)) {
                $names[$field] = true;
            }
        }
        foreach (array_keys($names) as $name) {
            if (!array_key_exists($name, $data)) {
                continue;
            }
            $value = $data[$name];
            if (is_array($value) || trim((string)$value) !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * True when honeypot is on and the form key was not issued in this session.
     *
     * @param string $formKey
     *
     * @return bool
     */
    public function guestHoneypotKeyInvalid($formKey)
    {
        if (!$this->guestHoneypotEnabled()) {
            return false;
        }
        if ($formKey === '' || !isset($_SESSION['Tickets3GuestHoneypot'][$formKey])) {
            return true;
        }
        $stored = $_SESSION['Tickets3GuestHoneypot'][$formKey];

        return !is_string($stored) || $stored === '';
    }

    /**
     * Lexicon error when the guest is over the comment limit. Empty when allowed.
     *
     * @return string
     */
    public function guestRateLimitMessage()
    {
        $limit = (int)$this->tickets3->modx->getOption('tickets3.antispam_guest_limit', null, 0);
        if ($limit < 1 || $this->tickets3->authenticated) {
            return '';
        }
        foreach ($this->guestRateKeys() as $key) {
            $row = $this->tickets3->modx->cacheManager->get($key);
            $count = is_array($row) ? (int)($row['count'] ?? 0) : 0;
            if ($count >= $limit) {
                return $this->tickets3->modx->lexicon('ticket_comment_err_guest_limit');
            }
        }

        return '';
    }

    /**
     * Count one accepted guest comment against the IP and the session.
     *
     * @return void
     */
    public function rememberGuestComment()
    {
        $limit = (int)$this->tickets3->modx->getOption('tickets3.antispam_guest_limit', null, 0);
        if ($limit < 1 || $this->tickets3->authenticated) {
            return;
        }
        $window = (int)$this->tickets3->modx->getOption('tickets3.antispam_guest_window', null, 600);
        if ($window < 1) {
            $window = 600;
        }
        foreach ($this->guestRateKeys() as $key) {
            $row = $this->tickets3->modx->cacheManager->get($key);
            $count = is_array($row) ? (int)($row['count'] ?? 0) : 0;
            $payload = array('count' => $count + 1);
            $this->tickets3->modx->cacheManager->set($key, $payload, $window);
        }
    }

    /**
     * @return bool
     */
    private function guestHoneypotEnabled()
    {
        $value = $this->tickets3->modx->getOption('tickets3.antispam_guest_honeypot', null, false);

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @return string[]
     */
    private function guestRateKeys()
    {
        $ip = $this->tickets3->modx->request->getClientIp();
        $address = is_array($ip) ? (string)($ip['ip'] ?? '') : '';
        $session = session_id();
        if ($session === '') {
            $session = 'none';
        }

        return array(
            'tickets3/antispam/ip/' . sha1($address),
            'tickets3/antispam/session/' . sha1($session),
        );
    }
}
