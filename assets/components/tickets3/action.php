<?php

if (empty($_REQUEST['action'])) {
    die('Access denied');
} else {
    $action = $_REQUEST['action'];
}

define('MODX_API_MODE', true);
/** @noinspection PhpIncludeInspection */
require_once dirname(dirname(dirname(dirname(__FILE__)))) . '/index.php';

$modx->services->add('error', new \MODX\Revolution\Error\modError($modx));
$modx->error = $modx->services->get('error');
$modx->getRequest();
$modx->setLogLevel(\MODX\Revolution\modX::LOG_LEVEL_ERROR);
$modx->setLogTarget('FILE');
$modx->error->message = null;

// Register the model before any lookup: a failed autoload is cached
// by Composer for the rest of the request, so calling getObject()
// before the Tickets3 service adds the package poisons class loading.
$corePath = $modx->getOption('tickets3.core_path', null, $modx->getOption('core_path') . 'components/tickets3/');
$modx->addPackage('tickets3\\Model', $corePath . 'model/', null);

// Get properties
$properties = array();
/** @var TicketThread $thread */
$formKey = isset($_REQUEST['form_key']) ? (string)$_REQUEST['form_key'] : '';
$formConfig = \Tickets3\Tickets3::getFormConfig($formKey);
if (
    !empty($_REQUEST['thread']) && $thread = $modx->getObject(
        'tickets3\Model\TicketThread',
        array('name' => $_REQUEST['thread'])
    )
) {
    $properties = $thread->get('properties');
    if (is_array($formConfig)) {
        $properties = array_merge($formConfig, $properties);
    }
} elseif (is_array($formConfig)) {
    $properties = $formConfig;
}
// Unknown/missing form_key: use default config, never dump the whole session map.

// Switch context
$context = 'web';
if (!empty($thread) && $thread->get('resource') && $object = $thread->getOne('Resource')) {
    $context = $object->get('context_key');
} elseif (
    !empty($_REQUEST['section']) && $object = $modx->getObject(
        'MODX\Revolution\modResource',
        (int)$_REQUEST['section']
    )
) {
    $context = $object->get('context_key');
} elseif (
    !empty($_REQUEST['parent']) && $object = $modx->getObject(
        'MODX\Revolution\modResource',
        (int)$_REQUEST['parent']
    )
) {
    $context = $object->get('context_key');
} elseif (
    !empty($_REQUEST['ctx']) && $object = $modx->getObject(
        'MODX\Revolution\modContext',
        array('key' => $_REQUEST['ctx'])
    )
) {
    $context = $object->get('key');
}
if ($context != 'web') {
    $modx->switchContext($context);
}

/** @var Tickets3 $Tickets3 */
$Tickets3 = new \Tickets3\Tickets3($modx, $properties);
if ($modx->error->hasError() || !($Tickets3 instanceof \Tickets3\Tickets3)) {
    die('Error');
}

// CSRF protection (#241): state-changing actions require POST and
// the per-session token issued via Tickets3Config.csrfToken. The
// legacy form_key is a deterministic snippet-config hash and is
// not accepted as a substitute. Read-only actions are exempt.
$readOnlyActions = array(
    'comment/preview',
    'ticket/preview',
    'comment/get',
    'comment/getlist',
    'Tickets3\\Processors\\Web\\User\\Search',
);
if (!in_array($action, $readOnlyActions, true)) {
    if (empty($_SESSION['Tickets3CsrfToken'])) {
        $_SESSION['Tickets3CsrfToken'] = bin2hex(random_bytes(32));
    }
    $tokenValid = isset($_POST['csrf_token'])
        && hash_equals($_SESSION['Tickets3CsrfToken'], (string)$_POST['csrf_token']);
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !$tokenValid) {
        die(json_encode(array(
            'success' => false,
            'message' => $modx->lexicon('access_denied'),
        )));
    }
}

switch ($action) {
    case 'comment/preview':
        $response = $Tickets3->previewComment($_POST);
        break;
    case 'comment/save':
        $response = $Tickets3->saveComment($_POST);
        break;
    case 'comment/get':
        $response = $Tickets3->getComment((int)($_POST['id'] ?? 0));
        break;
    case 'comment/getlist':
        $response = $Tickets3->getNewComments($_POST['thread'] ?? '');
        break;
    case 'comment/subscribe':
        $response = $Tickets3->subscribeThread($_POST['thread'] ?? '');
        break;
    case 'comment/vote':
        $response = $Tickets3->voteComment((int)($_POST['id'] ?? 0), (int)($_POST['value'] ?? 0));
        break;
    case 'comment/star':
        $response = $Tickets3->starComment((int)($_POST['id'] ?? 0));
        break;
    case 'comment/file/upload':
        $response = $Tickets3->fileUploadComment($_POST, 'TicketComment');
        break;

    case 'ticket/draft':
    case 'ticket/publish':
    case 'ticket/update':
    case 'ticket/save':
        $response = $Tickets3->saveTicket($_POST);
        break;
    case 'ticket/preview':
        $response = $Tickets3->previewTicket($_POST);
        break;
    case 'ticket/vote':
        $response = $Tickets3->voteTicket((int)($_POST['id'] ?? 0), (int)($_POST['value'] ?? 0));
        break;
    case 'ticket/star':
        $response = $Tickets3->starTicket((int)($_POST['id'] ?? 0));
        break;
    case 'ticket/delete':
        $response = $Tickets3->deleteTicket([
            'id' => (int)($_POST['tid'] ?? 0),
            'form_key' => isset($_POST['form_key']) ? (string)$_POST['form_key'] : '',
        ]);
        break;
    case 'ticket/undelete':
        $response = $Tickets3->deleteTicket([
            'id' => (int)($_POST['tid'] ?? 0),
            'form_key' => isset($_POST['form_key']) ? (string)$_POST['form_key'] : '',
        ], true);
        break;

    case 'section/subscribe':
        $response = $Tickets3->subscribeSection((int)($_POST['section'] ?? 0));
        break;
    case 'author/subscribe':
        $response = $Tickets3->subscribeAuthor((int)($_POST['author'] ?? 0));
        break;

    case 'Tickets3\\Processors\\Web\\User\\Search':
        $processorResponse = $Tickets3->runProcessor('Tickets3\\Processors\\Web\\User\\Search', $_POST);
        $response = $processorResponse instanceof \MODX\Revolution\Processors\ProcessorResponse
            ? $processorResponse->getResponse()
            : $processorResponse;
        break;

    case 'ticket/file/upload':
        $response = $Tickets3->fileUpload($_POST, 'Ticket');
        break;
    case 'ticket/file/delete':
        $response = $Tickets3->fileDelete((int)($_POST['id'] ?? 0));
        break;
    case 'ticket/file/desc':
        $response = $Tickets3->fileDesc((int)($_POST['id'] ?? 0), isset($_POST['desc']) ? $_POST['desc'] : '');
        break;
    case 'ticket/file/sort':
        $response = $Tickets3->fileSort($_POST['rank'] ?? '');
        break;
    default:
        $response = json_encode(array(
            'success' => false,
            'message' => $modx->lexicon('tickets3_err_unknown'),
        ));
}

if (is_array($response)) {
    $response = json_encode($response);
}

@session_write_close();
exit($response);
