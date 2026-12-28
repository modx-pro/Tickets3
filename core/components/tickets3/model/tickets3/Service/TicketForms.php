<?php

namespace Tickets3\Service;

use MODX\Revolution\modX;
use Tickets3\Tickets3;

/**
 * Ticket form, votes, stars, and section/author subscriptions for the Tickets3 facade.
 */
class TicketForms
{
    /** @var \Tickets3\Tickets3 */
    private $tickets3;

    public function __construct(\Tickets3\Tickets3 $tickets3)
    {
        $this->tickets3 = $tickets3;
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
                if (!$data[$k] = $this->tickets3->Jevix($v, 'tickets3\Model\Ticket')) {
                    return $this->tickets3->error($this->tickets3->modx->lexicon('err_no_jevix'));
                }
            } else {
                $data[$k] = $this->tickets3->sanitizeString($v);
            }
        }

        $preview = $this->tickets3->getChunk($this->tickets3->config['tplPreview'], $data);
        $preview = $this->tickets3->pdoTools->fastProcess($preview);

        return $this->tickets3->success($message, array('preview' => $preview));
    }


    /**
     * Return same-origin redirect target or empty string.
     *
     * @param mixed $url
     * @return string
     */
    private function sanitizeRedirectUrl($url)
    {
        $url = trim((string)$url);
        if ($url === '') {
            return '';
        }
        $url = html_entity_decode($url, ENT_QUOTES, 'UTF-8');
        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $url) && !preg_match('#^https?://#i', $url)) {
            return '';
        }
        if (strpos($url, '//') === 0) {
            return '';
        }
        if (strpos($url, '/') === 0) {
            return $url;
        }

        $siteUrl = (string)$this->tickets3->modx->getOption('site_url', null, '');
        $siteParts = parse_url($siteUrl);
        $urlParts = parse_url($url);
        if (!is_array($siteParts) || !is_array($urlParts)) {
            return '';
        }
        $siteHost = strtolower((string)($siteParts['host'] ?? ''));
        $urlHost = strtolower((string)($urlParts['host'] ?? ''));
        if ($siteHost === '' || $urlHost === '' || $siteHost !== $urlHost) {
            return '';
        }
        $siteScheme = strtolower((string)($siteParts['scheme'] ?? 'http'));
        $urlScheme = strtolower((string)($urlParts['scheme'] ?? $siteScheme));
        if ($siteScheme !== $urlScheme) {
            return '';
        }
        $sitePort = (int)($siteParts['port'] ?? ($siteScheme === 'https' ? 443 : 80));
        $urlPort = (int)($urlParts['port'] ?? ($urlScheme === 'https' ? 443 : 80));
        if ($sitePort !== $urlPort) {
            return '';
        }

        return $url;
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
            return $this->tickets3->error($this->tickets3->modx->lexicon('ticket_err_id', array('id' => $id)));
        }
        $fields = array();
        $fields['class_key'] = 'tickets3\Model\Ticket';
        $fields['id'] = $id;
        $processorname =
            $restore ? 'Tickets3\\Processors\\Web\\Ticket\\Undelete' : 'Tickets3\\Processors\\Web\\Ticket\\Delete';
        $response = $this->tickets3->runProcessor($processorname, $fields);

        /** @var \MODX\Revolution\Processors\ProcessorResponse|false $response */
        if ($response->isError()) {
            $this->tickets3->modx->log(
                modX::LOG_LEVEL_INFO,
                '[Tickets3] Unable to delete Ticket: ' . $response->getMessage()
            );

            return $this->tickets3->error($response->getMessage(), $response->getFieldErrors());
        } else {
            $message = $this->tickets3->modx->lexicon($restore ? 'ticket_undeleted_text' : 'ticket_deleted_text');
            $is_redir = $restore ? 'redirectUnDeleted' : 'redirectDeleted';
            if (!empty($this->tickets3->config[$is_redir])) {
                $url = $this->tickets3->modx->makeUrl((int)$this->tickets3->config[$is_redir], '', '', 'full');
            } else {
                $url = $this->sanitizeRedirectUrl($_SERVER['HTTP_REFERER'] ?? '');
                if ($url !== '') {
                    $url = Tickets3::withFormTid(
                        $url,
                        $id,
                        isset($data['form_key']) ? $data['form_key'] : ''
                    );
                }
            }
            if (empty($url)) {
                $url = $this->tickets3->modx->getOption('site_url');
            }
            $results['redirect'] = $url;
        }
        $this->tickets3->bumpLatestCacheVersion();

        return $this->tickets3->success($message, $results);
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
        $requiredFields = array_map('trim', explode(',', $this->tickets3->config['requiredFields']));
        $requiredFields = array_unique(array_merge($requiredFields, array('parent', 'pagetitle', 'content')));
        $allowedFields = array_map('trim', explode(',', $this->tickets3->config['allowedFields']));
        $allowedFields = array_unique(array_merge($allowedFields, $requiredFields));
        $bypassFields = array_map('trim', explode(',', $this->tickets3->config['bypassFields']));

        $validate = $this->tickets3->config['validate'];
        $modelPath = $this->tickets3->modx->getOption(
            'formit.core_path',
            null,
            $this->tickets3->modx->getOption('core_path') . 'components/formit/'
        ) . 'model/formit/';
        if (!empty($validate) && !file_exists($modelPath . 'formit.class.php')) {
            // FormIt is optional on the MODX 3 line (no official MODX 3
            // release); validation is skipped instead of failing the save.
            $this->tickets3->modx->log(
                \MODX\Revolution\modX::LOG_LEVEL_WARN,
                '[Tickets3] &validate is set but FormIt is not installed; validation skipped.'
            );
        }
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

        // `disable_jevix` is a section/ticket property, not a Tickets3
        // config key: resolve it from the parent section (or the
        // ticket being updated) so trusted sections keep their HTML.
        $disableJevix = !empty($this->tickets3->config['disable_jevix']);
        if (!$disableJevix) {
            $sectionId = !empty($data['parent']) ? (int)$data['parent'] : 0;
            if (
                !$sectionId && !empty($data['tid'])
                && $existingTicket = $this->tickets3->modx->getObject('tickets3\Model\Ticket', (int)$data['tid'])
            ) {
                $sectionId = (int)$existingTicket->get('parent');
            }
            if ($sectionId && $section = $this->tickets3->modx->getObject('tickets3\Model\Tickets3Section', $sectionId)) {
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
                    $value = $this->tickets3->Jevix($value, 'tickets3\Model\Ticket');
                    if ($value === false) {
                        return $this->tickets3->error($this->tickets3->modx->lexicon('err_no_jevix'));
                    }
                } elseif ($field !== 'content' && !in_array($field, $bypassFields)) {
                    $value = $this->tickets3->sanitizeString($value);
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
        $fields['class_key'] = 'tickets3\Model\Ticket';
        if (!empty($this->tickets3->config['sections']) && is_array($this->tickets3->config['sections'])) {
            $fields['sections'] = $this->tickets3->config['sections'];
        }
        if (!empty($data['tid'])) {
            $fields['id'] = (int)$data['tid'];
            if (
                $ticket = $this->tickets3->modx->getObject(
                    'tickets3\Model\Ticket',
                    array('class_key' => 'tickets3\Model\Ticket', 'id' => $fields['id'])
                )
            ) {
                $fields['context_key'] = $ticket->get('context_key');
                $fields['alias'] = $ticket->get('alias');
                $response = $this->tickets3->modx->runProcessor('resource/update', $fields);
            } else {
                return $this->tickets3->error($this->tickets3->modx->lexicon(
                    'ticket_err_id',
                    array('id' => $fields['id'])
                ));
            }
        } else {
            $response = $this->tickets3->modx->runProcessor('resource/create', $fields);
        }

        /** @var \MODX\Revolution\Processors\ProcessorResponse|false $response */
        if ($response->isError()) {
            $this->tickets3->modx->log(
                modX::LOG_LEVEL_INFO,
                '[Tickets3] Unable to save Ticket: ' . $response->getMessage() . print_r(
                    $response->getFieldErrors(),
                    true
                )
            );

            return $this->tickets3->error($response->getMessage(), $response->getFieldErrors());
        } elseif (
            $ticket = $this->tickets3->modx->getObject(
                'tickets3\Model\Ticket',
                $response->response['object']['id']
            )
        ) {
            $ticket = $ticket->toArray();
            $this->tickets3->sendTicketMails($ticket);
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
                $message = $this->tickets3->modx->lexicon('ticket_saved');
                break;
            case 'ticket/draft':
                if (!empty($this->tickets3->config['redirectUnpublished'])) {
                    $url = $this->tickets3->modx->makeUrl(
                        (int)$this->tickets3->config['redirectUnpublished'],
                        '',
                        '',
                        'full'
                    );
                } else {
                    $url = $this->sanitizeRedirectUrl($_SERVER['HTTP_REFERER'] ?? '');
                    if ($url !== '') {
                        $url = Tickets3::withFormTid(
                            $url,
                            $id,
                            isset($data['form_key']) ? $data['form_key'] : ''
                        );
                    }
                }
                if (empty($url)) {
                    $url = $this->tickets3->modx->getOption('site_url');
                }
                $results['redirect'] = $url;
                break;
            default:
                $redirectTo =
                    !empty($this->tickets3->config['redirectTo']) ? (int)$this->tickets3->config['redirectTo'] : 0;
                $target = ($redirectTo > 0 && empty($data['tid'])) ? $redirectTo : $id;
                $url = $this->tickets3->modx->makeUrl($target, '', '', 'full');
                if (empty($url) && $target !== $id) {
                    $url = $this->tickets3->modx->makeUrl($id, '', '', 'full');
                }
                if (empty($url)) {
                    $url = $this->tickets3->modx->getOption('site_url');
                }
                $results['redirect'] = $url;
        }

        // File rows attach in ticket create/update processors.
        // Gallery3x sync runs from TicketFile after attach when
        // tickets3.gallery3x_sync is on.
        $this->tickets3->bumpLatestCacheVersion();

        return $this->tickets3->success($message, $results);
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
            $response = $this->tickets3->runProcessor('Tickets3\\Processors\\Web\\Ticket\\Vote', $data);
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
            $response = $this->tickets3->runProcessor('Tickets3\\Processors\\Web\\Ticket\\Star', $data);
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
     * This method subscribe or unsubscribe users for notifications about new tickets3 in section.
     *
     * @param $id
     *
     * @return array
     */
    public function subscribeSection($id)
    {
        if (!$this->tickets3->authenticated) {
            return $this->tickets3->error('ticket_err_access_denied');
        }
        /** @var Tickets3Section|null $section */
        $section = $this->tickets3->modx->getObject('tickets3\Model\Tickets3Section', array('id' => $id,
            'class_key' => 'tickets3\Model\Tickets3Section'));
        if ($section) {
            $message = $section->Subscribe()
                ? 'tickets3_section_subscribed'
                : 'tickets3_section_unsubscribed';

            return $this->tickets3->success($this->tickets3->modx->lexicon($message));
        } else {
            return $this->tickets3->error($this->tickets3->modx->lexicon('ticket_err_wrong_section'));
        }
    }


    /**
     * This method subscribe or unsubscribe users for notifications about new tickets3 specified author.
     *
     * @param $id
     *
     * @return array
     */
    public function subscribeAuthor($id)
    {
        if (!$this->tickets3->authenticated) {
            return $this->tickets3->error('ticket_err_access_denied');
        }
        /** @var \tickets3\Model\TicketAuthor|null $profile */
        $profile = $this->tickets3->modx->getObject('tickets3\Model\TicketAuthor', array('id' => $id));
        if ($profile) {
            $message = $profile->Subscribe()
                ? 'tickets3_author_subscribed'
                : 'tickets3_author_unsubscribed';

            return $this->tickets3->success($this->tickets3->modx->lexicon($message));
        } else {
            return $this->tickets3->error($this->tickets3->modx->lexicon('ticket_err_wrong_author'));
        }
    }
}
