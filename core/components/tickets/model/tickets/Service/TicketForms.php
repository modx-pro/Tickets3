<?php

namespace Tickets\Service;

use MODX\Revolution\modX;
use Tickets\Tickets;

/**
 * Ticket form, votes, stars, and section/author subscriptions for the Tickets facade.
 */
class TicketForms
{
    /** @var \Tickets\Tickets */
    private $tickets;

    public function __construct(\Tickets\Tickets $tickets)
    {
        $this->tickets = $tickets;
    }

    /**
     * Returns sanitized preview of Ticket
     *
     * @param array $data section, pagetitle, text, etc
     *
     * @return array
     */
    public function previewTicket($data = array())
    {
        $message = '';
        foreach ($data as $k => $v) {
            if ($k == 'content') {
                if (!$data[$k] = $this->tickets->Jevix($v, 'tickets\Model\Ticket')) {
                    return $this->tickets->error($this->tickets->modx->lexicon('err_no_jevix'));
                }
            } else {
                $data[$k] = $this->tickets->sanitizeString($v);
            }
        }

        $preview = $this->tickets->getChunk($this->tickets->config['tplPreview'], $data);
        $preview = $this->tickets->pdoTools->fastProcess($preview);

        return $this->tickets->success($message, array('preview' => $preview));
    }


    /**
     * Delete/unDelete ticket through processor and redirect to link
     *
     * @param array $data id, redirect
     * @param bool $restore
     *
     * @return array
     */
    public function deleteTicket($data, $restore = false)
    {
        $restore = (bool)$restore;
        $id = (int)$data['id'];
        if (empty($data['id'])) {
            return $this->tickets->error($this->tickets->modx->lexicon('ticket_err_id', array('id' => $id)));
        }
        $fields = array();
        $fields['class_key'] = 'tickets\Model\Ticket';
        $fields['id'] = $id;
        $processorname =
            $restore ? 'Tickets\\Processors\\Web\\Ticket\\Undelete' : 'Tickets\\Processors\\Web\\Ticket\\Delete';
        $response = $this->tickets->runProcessor($processorname, $fields);

        /** @var \MODX\Revolution\Processors\ProcessorResponse|false $response */
        if ($response->isError()) {
            $this->tickets->modx->log(
                modX::LOG_LEVEL_INFO,
                '[Tickets] Unable to delete Ticket: ' . $response->getMessage()
            );

            return $this->tickets->error($response->getMessage(), $response->getFieldErrors());
        } else {
            $message = $this->tickets->modx->lexicon($restore ? 'ticket_undeleted_text' : 'ticket_deleted_text');
            $is_redir = $restore ? 'redirectUnDeleted' : 'redirectDeleted';
            if (!empty($this->tickets->config[$is_redir])) {
                $url = $this->tickets->modx->makeUrl((int)$this->tickets->config[$is_redir], '', '', 'full');
            } else {
                $url = $_SERVER['HTTP_REFERER'] ?? '';
                if ($url !== '') {
                    $url = Tickets::withFormTid(
                        $url,
                        $id,
                        isset($data['form_key']) ? $data['form_key'] : ''
                    );
                }
            }
            if (empty($url)) {
                $url = $this->tickets->modx->getOption('site_url');
            }
            $results['redirect'] = $url;
        }
        $this->tickets->bumpLatestCacheVersion();

        return $this->tickets->success($message, $results);
    }


    /**
     * Save ticket through processor and redirect to it
     *
     * @param array $data section, pagetitle, text, etc
     *
     * @return array
     */
    public function saveTicket($data = array())
    {
        $requiredFields = array_map('trim', explode(',', $this->tickets->config['requiredFields']));
        $requiredFields = array_unique(array_merge($requiredFields, array('parent', 'pagetitle', 'content')));
        $allowedFields = array_map('trim', explode(',', $this->tickets->config['allowedFields']));
        $allowedFields = array_unique(array_merge($allowedFields, $requiredFields));
        $bypassFields = array_map('trim', explode(',', $this->tickets->config['bypassFields']));

        $validate = $this->tickets->config['validate'];
        $modelPath = $this->tickets->modx->getOption(
            'formit.core_path',
            null,
            $this->tickets->modx->getOption('core_path') . 'components/formit/'
        ) . 'model/formit/';
        if (!empty($validate) && !file_exists($modelPath . 'formit.class.php')) {
            // FormIt is optional on the MODX 3 line (no official MODX 3
            // release); validation is skipped instead of failing the save.
            $this->tickets->modx->log(
                \MODX\Revolution\modX::LOG_LEVEL_WARN,
                '[Tickets] &validate is set but FormIt is not installed; validation skipped.'
            );
        }
        if (!empty($validate) && file_exists($modelPath . 'formit.class.php')) {
            $fi = $this->tickets->modx->getService(
                'formit',
                'FormIt',
                $modelPath,
                $this->tickets->config
            );

            if ($fi instanceof \FormIt) {
                $fi->initialize($this->tickets->modx->context->get('key'));
                $fi->loadRequest();

                $fields = $fi->request->prepare();
                $fi->request->handle($fields);

                $errors = $fi->request->validator->getRawErrors();
                if (!empty($errors)) {
                    $data = array();
                    foreach ($errors as $field => $message) {
                        $data[$field] = ['field' => $field, 'message' => $message];
                    }
                    return $this->tickets->error('', $data);
                }
            }
        }

        // `disable_jevix` is a section/ticket property, not a Tickets
        // config key: resolve it from the parent section (or the
        // ticket being updated) so trusted sections keep their HTML.
        $disableJevix = !empty($this->tickets->config['disable_jevix']);
        if (!$disableJevix) {
            $sectionId = !empty($data['parent']) ? (int)$data['parent'] : 0;
            if (
                !$sectionId && !empty($data['tid'])
                && $existingTicket = $this->tickets->modx->getObject('tickets\Model\Ticket', (int)$data['tid'])
            ) {
                $sectionId = (int)$existingTicket->get('parent');
            }
            if ($sectionId && $section = $this->tickets->modx->getObject('tickets\Model\TicketsSection', $sectionId)) {
                $sectionProperties = $section->get('properties');
                $disableJevix = !empty($sectionProperties['disable_jevix']);
            }
        }

        $fields = array();
        foreach ($allowedFields as $field) {
            if (in_array($field, $allowedFields) && array_key_exists($field, $data)) {
                $value = $data[$field];
                if (
                    $field === 'content' && !$disableJevix
                    && !in_array($field, $bypassFields)
                ) {
                    // Never store unsanitized ticket content (stored-XSS
                    // hardening; output filtering in Ticket::getContent()
                    // remains as a second layer). Fail closed without Jevix.
                    $value = $this->tickets->Jevix($value, 'tickets\Model\Ticket');
                    if ($value === false) {
                        return $this->tickets->error($this->tickets->modx->lexicon('err_no_jevix'));
                    }
                } elseif ($field !== 'content' && !in_array($field, $bypassFields)) {
                    $value = $this->tickets->sanitizeString($value);
                }
                $fields[$field] = $value;
            }
        }

        switch ($data['action']) {
            case 'ticket/save':
                $fields['published'] = null;
                break;
            case 'ticket/draft':
                $fields['published'] = false;
                break;
            default:
                $fields['published'] = true;
        }

        $fields['requiredFields'] = $requiredFields;
        $fields['class_key'] = 'tickets\Model\Ticket';
        if (!empty($this->tickets->config['sections']) && is_array($this->tickets->config['sections'])) {
            $fields['sections'] = $this->tickets->config['sections'];
        }
        if (!empty($data['tid'])) {
            $fields['id'] = (int)$data['tid'];
            if (
                $ticket = $this->tickets->modx->getObject(
                    'tickets\Model\Ticket',
                    array('class_key' => 'tickets\Model\Ticket', 'id' => $fields['id'])
                )
            ) {
                $fields['context_key'] = $ticket->get('context_key');
                $fields['alias'] = $ticket->get('alias');
                $response = $this->tickets->modx->runProcessor('resource/update', $fields);
            } else {
                return $this->tickets->error($this->tickets->modx->lexicon(
                    'ticket_err_id',
                    array('id' => $fields['id'])
                ));
            }
        } else {
            $response = $this->tickets->modx->runProcessor('resource/create', $fields);
        }

        /** @var \MODX\Revolution\Processors\ProcessorResponse|false $response */
        if ($response->isError()) {
            $this->tickets->modx->log(
                modX::LOG_LEVEL_INFO,
                '[Tickets] Unable to save Ticket: ' . $response->getMessage() . print_r(
                    $response->getFieldErrors(),
                    true
                )
            );

            return $this->tickets->error($response->getMessage(), $response->getFieldErrors());
        } elseif (
            $ticket = $this->tickets->modx->getObject(
                'tickets\Model\Ticket',
                $response->response['object']['id']
            )
        ) {
            $ticket = $ticket->toArray();
            $this->tickets->sendTicketMails($ticket);
        }

        $id = $response->response['object']['id'];
        $message = '';
        $results = array(
            'id' => $id,
            'content' => !empty($ticket['content'])
                ? html_entity_decode($ticket['content'])
                : '',
        );
        switch ($data['action']) {
            case 'ticket/save':
                $message = $this->tickets->modx->lexicon('ticket_saved');
                break;
            case 'ticket/draft':
                if (!empty($this->tickets->config['redirectUnpublished'])) {
                    $url = $this->tickets->modx->makeUrl(
                        (int)$this->tickets->config['redirectUnpublished'],
                        '',
                        '',
                        'full'
                    );
                } else {
                    $url = $_SERVER['HTTP_REFERER'] ?? '';
                    if ($url !== '') {
                        $url = Tickets::withFormTid(
                            $url,
                            $id,
                            isset($data['form_key']) ? $data['form_key'] : ''
                        );
                    }
                }
                if (empty($url)) {
                    $url = $this->tickets->modx->getOption('site_url');
                }
                $results['redirect'] = $url;
                break;
            default:
                $redirectTo =
                    !empty($this->tickets->config['redirectTo']) ? (int)$this->tickets->config['redirectTo'] : 0;
                $target = ($redirectTo > 0 && empty($data['tid'])) ? $redirectTo : $id;
                $url = $this->tickets->modx->makeUrl($target, '', '', 'full');
                if (empty($url) && $target !== $id) {
                    $url = $this->tickets->modx->makeUrl($id, '', '', 'full');
                }
                if (empty($url)) {
                    $url = $this->tickets->modx->getOption('site_url');
                }
                $results['redirect'] = $url;
        }

        // File rows attach in ticket create/update processors.
        // Gallery3x sync runs from TicketFile after attach when
        // tickets.gallery3x_sync is on.
        $this->tickets->bumpLatestCacheVersion();

        return $this->tickets->success($message, $results);
    }


    /**
     * Vote for ticket
     *
     * @param $id
     * @param int $value
     *
     * @return array|string
     */
    public function voteTicket($id, $value = 1)
    {
        $data = array('id' => $id, 'value' => $value);
        if (!empty($id)) {
            /** @var \MODX\Revolution\Processors\ProcessorResponse|false $response */
            $response = $this->tickets->runProcessor('Tickets\\Processors\\Web\\Ticket\\Vote', $data);
            if ($response->isError()) {
                return $this->tickets->error($response->getMessage());
            } else {
                $this->tickets->bumpLatestCacheVersion();
                $data = $response->getObject();
                $rating = abs($data['rating_plus']) + abs($data['rating_minus']);
                $data['title'] = $this->tickets->modx->lexicon('ticket_rating_total')
                    . " {$rating}: ↑{$data['rating_plus']} "
                    . $this->tickets->modx->lexicon('ticket_rating_and')
                    . ' ↓' . abs((int)$data['rating_minus']);
                if ($data['rating'] > 0) {
                    $data['rating'] = '+' . $data['rating'];
                    $data['status'] = 1;
                } elseif ($data['rating'] < 0) {
                    $data['status'] = -1;
                } else {
                    $data['status'] = 0;
                }

                return $this->tickets->success('', $data);
            }
        }

        return $this->tickets->error('tickets_err_unknown');
    }


    /**
     * Star for ticket
     *
     * @param $id
     *
     * @return array|string
     */
    public function starTicket($id)
    {
        $data = array('id' => $id);
        if (!empty($id)) {
            /** @var \MODX\Revolution\Processors\ProcessorResponse|false $response */
            $response = $this->tickets->runProcessor('Tickets\\Processors\\Web\\Ticket\\Star', $data);
            if ($response->isError()) {
                return $this->tickets->error($response->getMessage());
            } else {
                $this->tickets->bumpLatestCacheVersion();
                $data = $response->getObject();

                return $this->tickets->success('', $data);
            }
        }

        return $this->tickets->error('tickets_err_unknown');
    }


    /**
     * This method subscribe or unsubscribe users for notifications about new tickets in section.
     *
     * @param $id
     *
     * @return array
     */
    public function subscribeSection($id)
    {
        if (!$this->tickets->authenticated) {
            return $this->tickets->error('ticket_err_access_denied');
        }
        /** @var TicketsSection|null $section */
        $section = $this->tickets->modx->getObject('tickets\Model\TicketsSection', array('id' => $id,
            'class_key' => 'tickets\Model\TicketsSection'));
        if ($section) {
            $message = $section->Subscribe()
                ? 'tickets_section_subscribed'
                : 'tickets_section_unsubscribed';

            return $this->tickets->success($this->tickets->modx->lexicon($message));
        } else {
            return $this->tickets->error($this->tickets->modx->lexicon('ticket_err_wrong_section'));
        }
    }


    /**
     * This method subscribe or unsubscribe users for notifications about new tickets specified author.
     *
     * @param $id
     *
     * @return array
     */
    public function subscribeAuthor($id)
    {
        if (!$this->tickets->authenticated) {
            return $this->tickets->error('ticket_err_access_denied');
        }
        /** @var \tickets\Model\TicketAuthor|null $profile */
        $profile = $this->tickets->modx->getObject('tickets\Model\TicketAuthor', array('id' => $id));
        if ($profile) {
            $message = $profile->Subscribe()
                ? 'tickets_author_subscribed'
                : 'tickets_author_unsubscribed';

            return $this->tickets->success($this->tickets->modx->lexicon($message));
        } else {
            return $this->tickets->error($this->tickets->modx->lexicon('ticket_err_wrong_author'));
        }
    }
}
