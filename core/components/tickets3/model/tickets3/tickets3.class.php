<?php

namespace Tickets3;

use MODX\Revolution\modManagerController;
use MODX\Revolution\modX;
use ModxPro\PdoTools\Fetch;

require_once __DIR__ . '/Service/Files.php';
require_once __DIR__ . '/Service/Jevix.php';
require_once __DIR__ . '/Service/Mail.php';
require_once __DIR__ . '/Service/Comments.php';
require_once __DIR__ . '/Service/TicketForms.php';

class Tickets3
{
    /** @var modX $modx */
    public $modx;
    /** @var \ModxPro\PdoTools\Fetch|null $pdoTools */
    public $pdoTools;

    /**
     * Request fields that are service data, never custom comment
     * properties (comment create/update, preview).
     */
    public const COMMENT_SERVICE_KEYS = array(
        'action',
        'csrf_token',
        'form_key',
        'requiredFields',
        'allowGuest',
        'allowGuestEdit',
        'captcha',
        'date',
        'fields',
    );
    public $initialized = array();
    public $authenticated = false;
    /** @var array */
    public $config = array();
    private $prepareCommentCustom = null;
    /** @var \Tickets3\Service\Files|null */
    private $filesService = null;
    /** @var \Tickets3\Service\Jevix|null */
    private $jevixService = null;
    /** @var \Tickets3\Service\Mail|null */
    private $mailService = null;
    /** @var \Tickets3\Service\Comments|null */
    private $commentsService = null;
    /** @var \Tickets3\Service\TicketForms|null */
    private $ticketFormsService = null;


    /**
     * @param modX $modx
     * @param array $config
     */
    public function __construct(modX &$modx, array $config = array())
    {
        $this->modx =& $modx;

        $corePath = $this->modx->getOption(
            'tickets3.core_path',
            $config,
            $this->modx->getOption('core_path') . 'components/tickets3/'
        );
        $assetsPath = $this->modx->getOption(
            'tickets3.assets_path',
            $config,
            $this->modx->getOption('assets_path') . 'components/tickets3/'
        );
        $assetsUrl = $this->modx->getOption(
            'tickets3.assets_url',
            $config,
            $this->modx->getOption('assets_url') . 'components/tickets3/'
        );
        $actionUrl = $this->modx->getOption('tickets3.action_url', $config, $assetsUrl . 'action.php');
        $connectorUrl = $assetsUrl . 'connector.php';

        $this->config = array_merge(array(
            'assetsUrl' => $assetsUrl,
            'cssUrl' => $assetsUrl . 'css/',
            'jsUrl' => $assetsUrl . 'js/',
            'jsPath' => $assetsPath . 'js/',
            'imagesUrl' => $assetsUrl . 'img/',

            'connectorUrl' => $connectorUrl,
            'actionUrl' => $actionUrl,

            'corePath' => $corePath,
            'modelPath' => $corePath . 'model/',
            'chunksPath' => $corePath . 'elements/chunks/',
            'templatesPath' => $corePath . 'elements/templates/',
            'chunkSuffix' => '.chunk.tpl',
            'snippetsPath' => $corePath . 'elements/snippets/',
            'processorsPath' => $corePath . 'processors/',

            'fastMode' => false,
            'dateFormat' => 'd F Y, H:i',
            'dateNow' => 10,
            'dateDay' => 'day H:i',
            'dateMinutes' => 59,
            'dateHours' => 10,
            'charset' => $this->modx->getOption('modx_charset'),
            'snippetPrepareComment' => $this->modx->getOption('tickets3.snippet_prepare_comment'),
            'commentEditTime' => $this->modx->getOption('tickets3.comment_edit_time', null, 180),
            'depth' => 0,

            'gravatarUrl' => 'https://www.gravatar.com/avatar/',
            'gravatarSize' => 24,
            'gravatarIcon' => 'mm',

            'json_response' => true,
            'nestedChunkPrefix' => 'tickets3_',
            'allowGuest' => false,
            'allowGuestEdit' => false,
            'allowGuestEmails' => false,
            'enableCaptcha' => false,

            'requiredFields' => '',
            'validate' => '',
            'allowedFields' => '',
            'bypassFields' => '',
        ), $config);

        $this->modx->addPackage('tickets3\\Model', $this->config['modelPath'], null);
        $this->modx->lexicon->load('tickets3:default');

        if ($name = $this->config['snippetPrepareComment']) {
            if ($snippet = $this->modx->getObject('MODX\Revolution\modSnippet', array('name' => $name))) {
                $this->prepareCommentCustom = $snippet->get('content');
            }
        }

        $this->authenticated = $this->modx->user->isAuthenticated($this->modx->context->get('key'));
    }


    /**
     * Initializes component into different contexts.
     *
     * @param string $ctx The context to load. Defaults to web.
     * @param array $scriptProperties
     *
     * @return boolean
     */
    public function initialize($ctx = 'web', $scriptProperties = array())
    {
        $this->config = array_merge($this->config, $scriptProperties);
        if (!$this->pdoTools) {
            $this->loadPdoTools();
        }
        $this->pdoTools->setConfig($this->config);

        $this->config['ctx'] = $ctx;
        if (empty($this->initialized[$ctx])) {
            // Per-session CSRF token for action.php (#241): generated
            // once per session, exposed to the web JS via Tickets3Config.
            if (isset($_SESSION) && empty($_SESSION['Tickets3CsrfToken'])) {
                $_SESSION['Tickets3CsrfToken'] = bin2hex(random_bytes(32));
            }
            $config_js = array(
                'csrfToken' => $_SESSION['Tickets3CsrfToken'] ?? '',
                'ctx' => $ctx,
                'jsUrl' => $this->config['jsUrl'] . 'web/',
                'cssUrl' => $this->config['cssUrl'] . 'web/',
                'actionUrl' => $this->config['actionUrl'],
                'close_all_message' => $this->modx->lexicon('tickets3_message_close_all'),
                'tpanel' => (int)$this->authenticated,
                'enable_editor' => (int)$this->modx->getOption('tickets3.enable_editor'),
                'editorLabels' => array(
                    'toolbar' => $this->modx->lexicon('tickets3_editor_toolbar'),
                    'ok' => $this->modx->lexicon('tickets3_editor_ok'),
                    'cancel' => $this->modx->lexicon('tickets3_editor_cancel'),
                    'file_select' => $this->modx->lexicon('ticket_file_select'),
                ),
            );
            $this->modx->regClientStartupScript(
                '<script type="text/javascript">if (typeof Tickets3Config == "undefined")  {Tickets3Config='
                    . json_encode($config_js) . ';} else {MergeConfig=' . json_encode($config_js) . '; for (var '
                        . 'attrname in MergeConfig) { Tickets3Config[attrname] = MergeConfig[attrname]; }}</script>',
                true
            );
            if ($config_js['enable_editor']) {
                $this->modx->regClientStartupScript(
                    '<script type="text/javascript">Tickets3Config.editor={ticket: '
                        . $this->modx->getOption('tickets3.editor_config.ticket') . ',comment: '
                            . $this->modx->getOption('tickets3.editor_config.comment') . '};</script>',
                    true
                );
                $this->modx->regClientScript($this->config['jsUrl'] . 'web/editor/tickets3-editor.js');
                $this->modx->regClientCSS($this->config['jsUrl'] . 'web/editor/editor.css');
            }
            $this->initialized[$ctx] = true;
        }

        if (!defined('MODX_API_MODE') || !MODX_API_MODE) {
            $config = $this->makePlaceholders($this->config);

            $css = !empty($this->config['frontend_css'])
                ? $this->config['frontend_css']
                : $this->modx->getOption('tickets3.frontend_css');
            if (!empty($css) && preg_match('/\.css/i', $css)) {
                $this->modx->regClientCSS(str_replace($config['pl'], $config['vl'], $css));
            }

            $js = !empty($this->config['frontend_js'])
                ? $this->config['frontend_js']
                : $this->modx->getOption('tickets3.frontend_js');
            if (!empty($js) && preg_match('/\.js/i', $js)) {
                $this->modx->regClientScript(str_replace($config['pl'], $config['vl'], $js));
            }
            // Vanilla file-list sorting (replaces jquery.binding glue, #258).
            $this->modx->regClientScript($this->config['jsUrl'] . 'web/lib/sortable/Sortable.min.js');
        }

        return true;
    }


    /**
     * Invalidate every TicketLatest cache entry (any &cacheKey) by
     * bumping the shared version counter; legacy fixed keys are
     * deleted as well (#254).
     *
     * @return int new version
     */
    public function bumpLatestCacheVersion()
    {
        $version = (int)$this->modx->cacheManager->get('tickets3/latest.version');
        $version++;
        $this->modx->cacheManager->set('tickets3/latest.version', $version);
        $this->modx->cacheManager->delete('tickets3/latest.comments');
        $this->modx->cacheManager->delete('tickets3/latest.tickets3');

        return $version;
    }


    /**
     * Shorthand for the call of processor
     *
     * @access public
     *
     * @param string $action Path to processor
     * @param array $data Data to be transmitted to the processor
     *
     * @return \MODX\Revolution\Processors\ProcessorResponse|false
     */
    public function runProcessor($action = '', $data = array())
    {
        if (empty($action)) {
            return false;
        }
        // Manager processors are never reachable from the web context,
        // regardless of tickets3 permissions a web member may hold.
        if (strpos($action, 'mgr/') === 0 && !$this->modx->user->hasSessionContext('mgr')) {
            return new \MODX\Revolution\Processors\ProcessorResponse($this->modx, array(
                'success' => false,
                'message' => $this->modx->lexicon('access_denied'),
            ));
        }
        // State-changing web processors require POST whenever this is
        // an actual HTTP request (CSRF via GET, #241). Internal/CLI
        // calls without REQUEST_METHOD are unaffected.
        $readOnlyWebActions = array('Tickets3\\Processors\\Web\\Comment\\Get', 'Tickets3\\Processors\\Web\\Thread\\Get',
            'Tickets3\\Processors\\Web\\Section\\GetList', 'Tickets3\\Processors\\Web\\Ticket\\GetList',
            'Tickets3\\Processors\\Web\\User\\Search', 'web/thread/get', 'web/section/getlist', 'web/ticket/getlist',
                'web/user/search');
        if (
            (strpos($action, 'web/') === 0 || strpos($action, 'Tickets3\\Processors\\Web\\') === 0) && !in_array(
                $action,
                $readOnlyWebActions,
                true
            )
            && isset($_SERVER['REQUEST_METHOD']) && strtoupper($_SERVER['REQUEST_METHOD']) !== 'POST'
        ) {
            return new \MODX\Revolution\Processors\ProcessorResponse($this->modx, array(
                'success' => false,
                'message' => $this->modx->lexicon('access_denied'),
            ));
        }
        if (is_object($this->modx->error)) {
            $this->modx->error->reset();
        }
        $processorsPath = !empty($this->config['processorsPath'])
            ? $this->config['processorsPath']
            : MODX_CORE_PATH . 'components/tickets3/processors/';

        return $this->modx->runProcessor($action, $data, array('processors_path' => $processorsPath));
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
        return $this->ticketForms()->previewTicket($data);
    }


    /**
     * Strips service request fields from comment data before it is
     * stored in the properties JSON.
     *
     * @param array $data
     *
     * @return array
     */
    public static function filterCommentServiceKeys(array $data)
    {
        foreach (self::COMMENT_SERVICE_KEYS as $key) {
            unset($data[$key]);
        }

        // Service keys nested under the additional-fields container must
        // not be persisted either.
        if (isset($data['properties']) && is_array($data['properties'])) {
            foreach (self::COMMENT_SERVICE_KEYS as $key) {
                unset($data['properties'][$key]);
            }
        }

        return $data;
    }


    /**
     * Trim a processor property. Missing, null and non-scalar values
     * become an empty string so trim() never sees null or array.
     *
     * @param mixed $value
     *
     * @return string
     */
    public static function trimScalar($value)
    {
        return is_scalar($value) ? trim((string)$value) : '';
    }


    /**
     * Checks whether current user can manage a ticket/file by owner id.
     *
     * @param int $ownerId
     * @return bool
     */
    public function canManageFileByOwner($ownerId)
    {
        return $this->files()->canManageFileByOwner($ownerId);
    }

    /**
     * Checks whether current user can manage a ticket file.
     *
     * @param \tickets3\Model\TicketFile $file
     * @return bool
     */
    public function canManageFile($file)
    {
        return $this->canManageFileByOwner((int)$file->get('createdby'));
    }


    /**
     * Stores a form config in session with bounded size/TTL and returns
     * the form key to embed into the rendered form.
     *
     * @param array $config
     * @return string
     */
    public static function storeFormConfig(array $config)
    {
        $key = md5(json_encode($config));
        if (!isset($_SESSION['TicketForm']) || !is_array($_SESSION['TicketForm'])) {
            $_SESSION['TicketForm'] = array();
        }
        // Move the current key to the end so it is treated as recent.
        unset($_SESSION['TicketForm'][$key]);
        $_SESSION['TicketForm'][$key] = array('config' => $config, 'ts' => time(), 'v' => 2);

        $ttl = 86400;
        $max = 20;
        $now = time();
        foreach ($_SESSION['TicketForm'] as $k => $entry) {
            $ts = is_array($entry) && isset($entry['ts']) ? (int)$entry['ts'] : 0;
            if ($ts > 0 && ($now - $ts) > $ttl) {
                unset($_SESSION['TicketForm'][$k]);
            }
        }
        while (count($_SESSION['TicketForm']) > $max) {
            reset($_SESSION['TicketForm']);
            $oldest = key($_SESSION['TicketForm']);
            unset($_SESSION['TicketForm'][$oldest]);
        }

        return $key;
    }


    /**
     * Returns a form config previously stored by storeFormConfig().
     * Returns null when the key is missing/expired/invalid.
     *
     * @param mixed $key
     * @return array|null
     */
    public static function getFormConfig($key)
    {
        if (!is_string($key) || $key === '' || !is_array($_SESSION['TicketForm'] ?? null)) {
            return null;
        }
        $entry = $_SESSION['TicketForm'][$key] ?? null;
        if (!is_array($entry)) {
            return null;
        }
        if (isset($entry['v'], $entry['config']) && $entry['v'] === 2 && is_array($entry['config'])) {
            $ts = isset($entry['ts']) ? (int)$entry['ts'] : 0;
            if ($ts > 0 && (time() - $ts) > 86400) {
                unset($_SESSION['TicketForm'][$key]);
                return null;
            }
            return $entry['config'];
        }
        // Legacy format: config stored directly as an array.
        if (!isset($entry['ts'])) {
            return $entry;
        }

        return null;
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
        return $this->ticketForms()->deleteTicket($data, $restore);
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
        return $this->ticketForms()->saveTicket($data);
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
        return $this->ticketForms()->voteTicket($id, $value);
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
        return $this->ticketForms()->starTicket($id);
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
        return $this->comments()->previewComment($data);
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
        return $this->comments()->saveComment($data);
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
        return $this->comments()->voteComment($id, $value);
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
        return $this->comments()->starComment($id);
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
        return $this->comments()->getComment($id);
    }

    /**
     * Returns TicketFile for TicketComment current author
     *
     * @param int $tid
     *
     * @return string
     */
    public function getFileComment($tid = 0)
    {
        return $this->files()->getFileComment($tid);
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
        return $this->comments()->getNewComments($name, $log);
    }


    /**
     * Sanitize any text through Jevix snippet
     *
     * @param string $text Text for sanitization
     * @param string $setName Name of property set for get parameters from
     * @param boolean $replaceTags Replace MODX tags?
     *
     * @return string|false
     */
    // phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps -- public Tickets3 API
    public function Jevix($text = null, $setName = 'tickets3\Model\Ticket', $replaceTags = true)
    {
        return $this->jevixSanitizer()->sanitize($text, $setName, $replaceTags);
    }


    /**
     * Sanitize MODX tags
     *
     * @param string $string Any string with MODX tags
     *
     * @return string String with html entities
     */
    public function sanitizeString($string = '')
    {
        return $this->jevixSanitizer()->sanitizeString($string);
    }

    /**
     * @return \Tickets3\Service\Jevix
     */
    private function jevixSanitizer()
    {
        if ($this->jevixService === null) {
            $this->jevixService = new \Tickets3\Service\Jevix($this);
        }

        return $this->jevixService;
    }


    /**
     * Recursive template of the comment node
     *
     * @param array $node
     * @param null $tpl
     *
     * @return string
     */
    public function templateNode($node = array(), $tpl = null)
    {
        return $this->comments()->templateNode($node, $tpl);
    }


    /**
     * Render of the comment
     *
     * @param array $data
     *
     * @return array
     */
    public function prepareComment($data = array())
    {
        if (!empty($this->prepareCommentCustom)) {
            return eval($this->prepareCommentCustom);
        } else {
            $data['gravatar'] = $this->config['gravatarUrl'] . md5(strtolower($data['email'])) . '?s='
                . $this->config['gravatarSize'] . '&d=' . $this->config['gravatarIcon'];
            $data['avatar'] = !empty($data['photo'])
                ? $data['photo']
                : $data['gravatar'];
            if (!empty($data['resource'])) {
                $data['url'] = $this->modx->makeUrl($data['resource'], '', '', 'full');
            }
            $data['date_ago'] = $this->dateFormat($data['createdon']);

            return $data;
        }
    }


    /**
     * Adds BEM class-suffix placeholders and ready HTML fragments
     * for the vote/star controls of a comment or a ticket row.
     * Legacy boolean placeholders (can_vote, stared, ...) are kept
     * for custom chunks; the default chunks use the *_class
     * suffixes, {$star_button} and {$vote_middle} fragments, and
     * data-* attributes as JS hooks.
     *
     * @param array $data Row placeholders (can_vote/cant_vote/
     *                    voted_plus/voted_minus/rating_positive/
     *                    rating_negative/can_star/stared/id/rating)
     * @param string $target 'comment' or 'ticket'
     *
     * @return array
     */
    public function decorateVoteStar(array $data, $target = 'ticket')
    {
        unset($target);
        $canVote = !empty($data['can_vote']);
        $cantVote = !empty($data['cant_vote']);
        $data['vote_class'] = $canVote ? ' vote--active' : ($cantVote ? ' vote--inactive' : '');
        $data['vote_value_class'] = !empty($data['rating_positive'])
            ? ' vote__value--positive'
            : (!empty($data['rating_negative']) ? ' vote__value--negative' : '');
        $data['voted_plus_class'] = !empty($data['voted_plus']) ? ' vote__button--voted' : '';
        $data['voted_minus_class'] = !empty($data['voted_minus']) ? ' vote__button--voted' : '';
        $data['star_class'] = !empty($data['can_star']) ? ' star--active' : '';
        $data['star_button'] = '';
        if (!empty($data['can_star'])) {
            $stared = !empty($data['stared']);
            $data['star_button'] = '<button type="button" class="star__button star__button--'
                . ($stared ? 'stared' : 'unstared')
                . '" data-action="star" data-state="' . ($stared ? 'stared' : 'unstared') . '" data-id="'
                    . (int)($data['id'] ?? 0)
                . '" aria-label="' . htmlspecialchars($this->modx->lexicon('ticket_author_stars'), ENT_QUOTES, 'UTF-8')
                . '">' . $this->frontendIcon('star') . '</button>';
        }
        // Middle element of a ticket vote control: the refrain
        // button while voting is allowed, the rating value
        // afterwards. CSS shows/hides both by vote--active.
        $ratingTitle = $this->modx->lexicon('ticket_rating_total') . ' ' . (int)($data['rating_total'] ?? 0)
            . ': ↑' . (int)($data['rating_plus'] ?? 0) . ' ' . $this->modx->lexicon('ticket_rating_and')
            . ' ↓' . (int)($data['rating_minus'] ?? 0);
        $data['vote_title'] = $ratingTitle;
        if ($canVote) {
            $data['vote_middle'] =
                '<button type="button" class="vote__button vote__button--refrain" data-action="vote" data-value="0" '
                    . 'data-id="'
                . (int)($data['id'] ?? 0) . '" title="' . htmlspecialchars(
                    $this->modx->lexicon('ticket_refrain'),
                    ENT_QUOTES,
                    'UTF-8'
                )
                . '" aria-label="' . htmlspecialchars($this->modx->lexicon('ticket_refrain'), ENT_QUOTES, 'UTF-8')
                . '">' . $this->frontendIcon('minus') . '</button>';
        } else {
            $data['vote_middle'] = '<span class="vote__value' . $data['vote_value_class'] . '" data-vote-value title="'
                . htmlspecialchars($ratingTitle, ENT_QUOTES, 'UTF-8') . '">' . ($data['rating'] ?? 0) . '</span>';
        }

        return $data;
    }

    /**
     * Id suffix for one form instance on the current page.
     * Snippets construct Tickets3 per call, so counters stay static.
     * The first automatic instance keeps legacy ids. Later instances
     * get -2, -3. An explicit &instance= value always becomes a suffix
     * and later automatic calls skip a suffix that is already used.
     *
     * @param string $kind ticket|comment
     * @param string $requested Snippet &instance value
     *
     * @return string
     */
    public function formInstanceSuffix($kind, $requested = '')
    {
        static $counts = array();
        static $used = array();
        $requested = preg_replace('/[^A-Za-z0-9_-]/', '', (string)$requested);
        if (!isset($used[$kind])) {
            $used[$kind] = array();
        }
        if ($requested !== '') {
            $suffix = '-' . $requested;
            if (!empty($used[$kind][$suffix])) {
                $n = 2;
                while (!empty($used[$kind][$suffix . '-' . $n])) {
                    $n++;
                }
                $suffix .= '-' . $n;
            }
            $used[$kind][$suffix] = true;

            return $suffix;
        }
        if (!isset($counts[$kind])) {
            $counts[$kind] = 0;
        }
        $counts[$kind]++;
        if ($counts[$kind] === 1 && empty($used[$kind][''])) {
            $used[$kind][''] = true;

            return '';
        }
        $n = max(2, $counts[$kind]);
        while (!empty($used[$kind]['-' . $n])) {
            $n++;
        }
        $counts[$kind] = $n;
        $used[$kind]['-' . $n] = true;

        return '-' . $n;
    }

    /**
     * Query parameter that opens one TicketForm for editing.
     * The first form keeps tid. A later form uses tid plus its id suffix.
     *
     * @param string $suffix Value from formInstanceSuffix()
     *
     * @return string
     */
    public static function formTidParam($suffix)
    {
        return 'tid' . (string)$suffix;
    }

    /**
     * Adds or replaces the edit query parameter for the form that posted.
     *
     * @param string $url
     * @param int $id Ticket id
     * @param mixed $formKey Posted form_key
     *
     * @return string
     */
    public static function withFormTid($url, $id, $formKey)
    {
        $config = self::getFormConfig(is_string($formKey) ? $formKey : '');
        $suffix = is_array($config) && isset($config['id_suffix'])
            ? (string)$config['id_suffix']
            : '';
        $param = self::formTidParam($suffix);
        $pair = $param . '=' . (int)$id;
        // MODX escapes HTTP_REFERER with htmlspecialchars, so a URL that
        // already has a query string arrives with &amp; instead of &.
        $url = html_entity_decode((string)$url, ENT_QUOTES, 'UTF-8');
        $pattern = '/([?&])' . preg_quote($param, '/') . '=[^&]*/';
        if (preg_match($pattern, $url)) {
            return (string)preg_replace($pattern, '$1' . $pair, $url, 1);
        }

        return $url . (strpos($url, '?') !== false ? '&' : '?') . $pair;
    }

    /**
     * Inline SVG for default frontend chrome. Custom chunks that still
     * use glyphicon keep working when the host theme ships Bootstrap.
     *
     * @param string $name calendar|user|folder|eye|comment|arrow-up|arrow-down|minus|star|list
     *
     * @return string
     */
    public function frontendIcon($name)
    {
        switch ($name) {
            case 'calendar':
                $path = 'M3 2h1v1h8V2h1v1h2v11H1V3h2V2zm0 4v7h10V6H3z';
                break;
            case 'user':
                $path = 'M8 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM2 14c0-2.8 2.7-5 6-5s6 2.2 6 5H2z';
                break;
            case 'folder':
                $path = 'M1 3h5l1.5 2H15v9H1V3zm1 3v7h12V7H2z';
                break;
            case 'eye':
                $path = 'M8 3C4.5 3 1.7 5.6 1 8c.7 2.4 3.5 5 7 5s6.3-2.6 7-5'
                    . 'c-.7-2.4-3.5-5-7-5zm0 8a3 3 0 1 1 0-6 3 3 0 0 1 0 6z';
                break;
            case 'comment':
                $path = 'M2 2h12v8H6.5L3 13.5V10H2V2z';
                break;
            case 'arrow-up':
                $path = 'M8 2l6 7h-4v5H6V9H2l6-7z';
                break;
            case 'arrow-down':
                $path = 'M8 14L2 7h4V2h4v5h4l-6 7z';
                break;
            case 'minus':
                $path = 'M3 7h10v2H3V7z';
                break;
            case 'star':
                $path = 'M8 1.4l1.9 3.9 4.3.6-3.1 3 .7 4.3L8 11.2l-3.8 2 .7-4.3-3.1-3 4.3-.6L8 1.4z';
                break;
            case 'list':
                $path = 'M2 3h2v2H2V3zm3.5 0H14v2H5.5V3zM2 7h2v2H2V7z'
                    . 'm3.5 0H14v2H5.5V7zM2 11h2v2H2v-2zm3.5 0H14v2H5.5v-2z';
                break;
            default:
                return '';
        }

        return '<svg class="tickets3-icon" viewBox="0 0 16 16" width="1em" height="1em"'
            . ' aria-hidden="true" focusable="false">'
            . '<path fill="currentColor" d="' . $path . '"/></svg>';
    }


    /**
     * Adds BEM class suffix and preview fragment to a file item
     * row rendered by the form file/image chunks.
     *
     * @param array $item File row (deleted/new/thumb/file/name)
     *
     * @return array
     */
    public function decorateFileItem(array $item)
    {
        return $this->files()->decorateFileItem($item);
    }


    /**
     * Method for transform array to placeholders
     *
     * @param array $array With keys and values
     * @param string $prefix Prefix for array keys
     *
     * @return array $array Two nested arrays with placeholders and values
     */
    public function makePlaceholders(array $array = array(), $prefix = '')
    {
        if (!$this->pdoTools) {
            $this->loadPdoTools();
        }

        return $this->pdoTools->makePlaceholders($array, $prefix);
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
        $this->mail()->sendTicketMails($ticket, $force);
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
        $this->mail()->sendCommentMails($comment);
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
        return $this->mail()->addQueue($uid, $subject, $body, $email);
    }

    /**
     * @return \Tickets3\Service\Mail
     */
    private function mail()
    {
        if ($this->mailService === null) {
            $this->mailService = new \Tickets3\Service\Mail($this);
        }

        return $this->mailService;
    }


    /** @deprecated
     * @param $name
     *
     * @return array
     */
    public function subscribe($name)
    {
        return $this->subscribeThread($name);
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
        return $this->comments()->subscribeThread($name);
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
        return $this->ticketForms()->subscribeSection($id);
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
        return $this->ticketForms()->subscribeAuthor($id);
    }

    /**
     * @return \Tickets3\Service\TicketForms
     */
    private function ticketForms()
    {
        if ($this->ticketFormsService === null) {
            $this->ticketFormsService = new \Tickets3\Service\TicketForms($this);
        }

        return $this->ticketFormsService;
    }


    /**
     * Loads an instance of pdoTools
     *
     * @return boolean
     */
    public function loadPdoTools()
    {
        if (!is_object($this->pdoTools)) {
            $this->pdoTools = $this->modx->getService('pdoFetch');
            $this->pdoTools->setConfig($this->config);
        }

        return !empty($this->pdoTools) && $this->pdoTools instanceof Fetch;
    }


    /**
     * Process and return the output from a Chunk by name.
     *
     * @param string $name The name of the chunk.
     * @param array $properties An associative array of properties to process the Chunk with, treated as placeholders
     * within the scope of the Element.
     * @param boolean $fastMode If false, all MODX tags in chunk will be processed.
     *
     * @return string The processed output of the Chunk.
     */
    public function getChunk($name, array $properties = array(), $fastMode = false)
    {
        if (!$this->modx->parser) {
            $this->modx->getParser();
        }
        if (!$this->pdoTools) {
            $this->loadPdoTools();
        }

        return $this->pdoTools->getChunk($name, $properties, $fastMode);
    }


    /**
     * Formats date to "10 minutes ago" or "Yesterday in 22:10"
     * This algorithm taken from
     * https://github.com/livestreet/livestreet/blob/7a6039b21c326acf03c956772325e1398801c5fe/engine/modules/viewer/plug
     * s/function.date_format.php
     *
     * @param string $date Timestamp to format
     * @param string $dateFormat
     *
     * @return string
     */
    public function dateFormat($date, $dateFormat = null)
    {
        $date = preg_match('/^\d+$/', $date)
            ? $date
            : strtotime($date);
        $dateFormat = !empty($dateFormat)
            ? $dateFormat
            : $this->config['dateFormat'];
        $current = time();
        $delta = $current - $date;

        if ($this->config['dateNow']) {
            if ($delta < $this->config['dateNow']) {
                return $this->modx->lexicon('ticket_date_now');
            }
        }

        if ($this->config['dateMinutes']) {
            $minutes = round(($delta) / 60);
            if ($minutes < $this->config['dateMinutes']) {
                if ($minutes > 0) {
                    return $this->declension(
                        (int) $minutes,
                        $this->modx->lexicon('ticket_date_minutes_back', array('minutes' => $minutes))
                    );
                } else {
                    return $this->modx->lexicon('ticket_date_minutes_back_less');
                }
            }
        }

        if ($this->config['dateHours']) {
            $hours = round(($delta) / 3600);
            if ($hours < $this->config['dateHours']) {
                if ($hours > 0) {
                    return $this->declension(
                        (int) $hours,
                        $this->modx->lexicon('ticket_date_hours_back', array('hours' => $hours))
                    );
                } else {
                    return $this->modx->lexicon('ticket_date_hours_back_less');
                }
            }
        }

        if ($this->config['dateDay']) {
            switch (date('Y-m-d', $date)) {
                case date('Y-m-d'):
                    $day = $this->modx->lexicon('ticket_date_today');
                    break;
                case date('Y-m-d', mktime(0, 0, 0, (int) date('m'), (int) date('d') - 1, (int) date('Y'))):
                    $day = $this->modx->lexicon('ticket_date_yesterday');
                    break;
                case date('Y-m-d', mktime(0, 0, 0, (int) date('m'), (int) date('d') + 1, (int) date('Y'))):
                    $day = $this->modx->lexicon('ticket_date_tomorrow');
                    break;
                default:
                    $day = null;
            }
            if ($day) {
                $format = str_replace("day", preg_replace("#(\w{1})#", '\\\${1}', $day), $this->config['dateDay']);

                return date($format, $date);
            }
        }

        $m = date("n", $date);
        $month_arr = json_decode($this->modx->lexicon('ticket_date_months'), true);
        $month = $month_arr[$m - 1];

        $format = preg_replace("~(?<!\\\\)F~U", preg_replace('~(\w{1})~u', '\\\${1}', $month), $dateFormat);

        return date($format, $date);
    }


    /**
     * Declension of words
     * This algorithm taken from
     * https://github.com/livestreet/livestreet/blob/eca10c0186c8174b774a2125d8af3760e1c34825/engine/modules/viewer/plug
     * s/modifier.declension.php
     *
     * @param int $count
     * @param string $forms
     * @param string $lang
     *
     * @return string
     */
    public function declension($count, $forms, $lang = null)
    {
        if (empty($lang)) {
            $lang = $this->modx->getOption('cultureKey', null, 'en');
        }
        $forms = json_decode($forms, true);

        if ($lang == 'ru') {
            $mod100 = $count % 100;
            switch ($count % 10) {
                case 1:
                    if ($mod100 == 11) {
                        $text = $forms[2];
                    } else {
                        $text = $forms[0];
                    }
                    break;
                case 2:
                case 3:
                case 4:
                    if (($mod100 > 10) && ($mod100 < 20)) {
                        $text = $forms[2];
                    } else {
                        $text = $forms[1];
                    }
                    break;
                case 5:
                case 6:
                case 7:
                case 8:
                case 9:
                case 0:
                default:
                    $text = $forms[2];
            }
        } else {
            if ($count == 1) {
                $text = $forms[0];
            } else {
                $text = $forms[1];
            }
        }

        return $text;
    }


    /**
     * Logs user views of a Resource. Need for new comments feature.
     *
     * @param integer $resource An id of resource
     *
     * @return void
     */
    public function logView($resource)
    {
        $key = 'Tickets3_User';

        $resource = (int)$resource;
        if (!$this->authenticated) {
            if (!$this->modx->getOption('tickets3.count_guests', false)) {
                return;
            }
            $guest_key = $_SESSION[$key] ?? '';
        } else {
            if (!empty($_SESSION[$key])) {
                // Bound criteria instead of string interpolation: the
                // session value originates from a cookie (#237).
                $this->modx->removeCollection('tickets3\Model\TicketView', array(
                    'uid' => 0,
                    'guest_key' => $_SESSION[$key],
                    'parent' => $resource,
                ));
            }
            $guest_key = '';
        }

        $key = array(
            'uid' => $this->modx->user->get('id'),
            'guest_key' => $guest_key,
            'parent' => $resource,
        );
        if (!$view = $this->modx->getObject('tickets3\Model\TicketView', $key)) {
            $view = $this->modx->newObject('tickets3\Model\TicketView');
            $view->fromArray($key, '', true, true);
        }
        $view->set('timestamp', date('Y-m-d H:i:s'));
        $view->save();
    }


    /**
     * Generate captcha and set it to session
     *
     * @return array
     */
    public function getCaptcha()
    {
        return $this->comments()->getCaptcha();
    }

    /**
     * @return \Tickets3\Service\Comments
     */
    private function comments()
    {
        if ($this->commentsService === null) {
            $this->commentsService = new \Tickets3\Service\Comments($this);
        }

        return $this->commentsService;
    }



    /**
     * Upload file for ticket
     *
     * @param $data
     * @param string $class
     *
     * @return array|string
     */
    public function fileUpload($data, $class = 'tickets3\Model\Ticket')
    {
        return $this->files()->fileUpload($data, $class);
    }

    /**
     * Upload file for ticket comment
     *
     * @param $data
     * @param string $class
     *
     * @return array|string
     */
    public function fileUploadComment($data, $class = 'tickets3\Model\TicketComment')
    {
        return $this->files()->fileUploadComment($data, $class);
    }

    /**
     * Delete or restore uploaded file
     *
     * @param $id
     *
     * @return array|string
     */
    public function fileDelete($id)
    {
        return $this->files()->fileDelete($id);
    }


    /**
     * Edit description of uploaded file
     *
     * @param int $id
     * @param string $description
     *
     * @return array|string
     */
    public function fileDesc($id, $description)
    {
        return $this->files()->fileDesc($id, $description);
    }


    /**
     * Sort uploaded files
     *
     * @param $rank
     *
     * @return array|string
    */
    public function fileSort($rank)
    {
        return $this->files()->fileSort($rank);
    }

    /**
     * @return \Tickets3\Service\Files
     */
    private function files()
    {
        if ($this->filesService === null) {
            $this->filesService = new \Tickets3\Service\Files($this);
        }

        return $this->filesService;
    }


    /**
     * This method returns an error of the cart
     *
     * @param string $message A lexicon key for error message
     * @param array|string $data Additional data
     * @param array $placeholders Array with placeholders for lexicon entry
     *
     * @return array|string $response
     */
    public function error($message = '', $data = array(), $placeholders = array())
    {
        $response = array(
            'success' => false,
            'message' => $this->modx->lexicon($message, $placeholders),
            'data' => $data,
        );

        return $this->config['json_response']
            ? json_encode($response)
            : $response;
    }


    /**
     * This method returns an success of the cart
     *
     * @param string $message
     * @param array|string $data
     * @param array $placeholders
     *
     * @return array|string
     */
    public function success($message = '', $data = array(), $placeholders = array())
    {
        $response = array(
            'success' => true,
            'message' => $this->modx->lexicon($message, $placeholders),
            'data' => $data,
        );

        return $this->config['json_response']
            ? json_encode($response)
            : $response;
    }


    /**
     * Compares MODX version
     *
     * @param string $version
     * @param string $dir
     *
     * @return bool
     */
    public function systemVersion($version = '2.3.0', $dir = '>=')
    {
        $this->modx->getVersionData();

        return !empty($this->modx->version) && version_compare($this->modx->version['full_version'], $version, $dir);
    }


    /**
     * @param modManagerController $controller
     * @param array $properties
     */
    public function loadManagerFiles(modManagerController $controller, array $properties = array())
    {
        $tickets3AssetsUrl = $this->config['assetsUrl'];
        $connectorUrl = $this->config['connectorUrl'];
        $tickets3CssUrl = $this->config['cssUrl'] . 'mgr/';
        $tickets3JsUrl = $this->config['jsUrl'] . 'mgr/';

        if (!empty($properties['config'])) {
            $tmp = array(
                'assets_js' => $tickets3AssetsUrl,
                'connector_url' => $connectorUrl,
            );
            $controller->addHtml('<script type="text/javascript">Tickets3.config = ' . json_encode($tmp) . ';</script>');
        }
        if (!empty($properties['utils'])) {
            $controller->addJavascript($tickets3JsUrl . 'tickets3.js');
            $controller->addLastJavascript($tickets3JsUrl . 'misc/utils.js');
            $controller->addLastJavascript($tickets3JsUrl . 'misc/combos.js');
        }
        if (!empty($properties['css'])) {
            // No Bootstrap 3 buttons css: it overrode MODX 3 manager
            // styles on Tickets3 pages. The grid action buttons get
            // minimal scoped styles from tickets3.css instead.
            $controller->addCss($tickets3CssUrl . 'tickets3.css');
        }

        if (!empty($properties['section'])) {
            $controller->addLastJavascript($tickets3JsUrl . 'section/section.common.js');
            $controller->addLastJavascript($tickets3JsUrl . 'ticket/tickets3.panel.js');
            $controller->addLastJavascript($tickets3JsUrl . 'ticket/tickets3.grid.js');
        }
        if (!empty($properties['subscribe'])) {
            $controller->addLastJavascript($tickets3JsUrl . 'subscribe/subscribes.panel.js');
            $controller->addLastJavascript($tickets3JsUrl . 'subscribe/subscribes.grid.js');
        }
        if (!empty($properties['ticket'])) {
            $controller->addLastJavascript($tickets3JsUrl . 'ticket/ticket.common.js');
        }
        if (!empty($properties['tickets3'])) {
            $controller->addLastJavascript($tickets3JsUrl . 'ticket/tickets3.panel.js');
            $controller->addLastJavascript($tickets3JsUrl . 'ticket/tickets3.grid.js');
        }
        if (!empty($properties['threads'])) {
            $controller->addLastJavascript($tickets3JsUrl . 'thread/threads.panel.js');
            $controller->addLastJavascript($tickets3JsUrl . 'thread/threads.grid.js');
            $controller->addLastJavascript($tickets3JsUrl . 'thread/thread.window.js');
            $controller->addLastJavascript($tickets3JsUrl . 'comment/comments.grid.js');
            $controller->addLastJavascript($tickets3JsUrl . 'comment/comment.window.js');
        }
        if (!empty($properties['comments'])) {
            $controller->addLastJavascript($tickets3JsUrl . 'comment/comments.panel.js');
            $controller->addLastJavascript($tickets3JsUrl . 'comment/comments.grid.js');
            $controller->addLastJavascript($tickets3JsUrl . 'comment/comment.window.js');
        }
        if (!empty($properties['authors'])) {
            $controller->addLastJavascript($tickets3JsUrl . 'author/authors.panel.js');
            $controller->addLastJavascript($tickets3JsUrl . 'author/authors.grid.js');
        }
    }
}
