<?php

/**
 * HTTP-level gate smoke for the MODX 3 spike (#262 Phase A): renders
 * a real page with TicketComments over php -S on MODX 3, posts a
 * guest comment through action.php, then logs in and verifies that
 * the authenticated Vote/Star joins render the current user's state
 * (#26) and filter rows of other users.
 */

use MODX\Revolution\modX;

$base = getenv('MODX_TEST_BASE');
if (!is_string($base) || $base === '') {
    fwrite(STDERR, "MODX_TEST_BASE is not set\n");
    exit(2);
}
$cmsPassword = getenv('MODX_CMS_PASSWORD');
if (!is_string($cmsPassword) || $cmsPassword === '') {
    fwrite(STDERR, "MODX_CMS_PASSWORD is not set\n");
    exit(2);
}
$base = rtrim($base, '/') . '/';
require $base . 'config.core.php';
require_once MODX_CORE_PATH . 'vendor/autoload.php';

$modx = new modX();
$modx->initialize('mgr');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$fail = function ($message) {
    $serverLog = sys_get_temp_dir() . '/tkt3_http_smoke_server.log';
    if (is_file($serverLog)) {
        $tail = substr(preg_replace('/\s+/', ' ', (string)file_get_contents($serverLog)), -5000);
        if ($tail !== '') {
            fwrite(STDERR, "SMOKE3_SERVERLOG: {$tail}\n");
        }
    }
    $errorLog = MODX_CORE_PATH . 'cache/logs/error.log';
    if (is_file($errorLog)) {
        $tail = substr(preg_replace('/\s+/', ' ', (string)file_get_contents($errorLog)), -3000);
        if ($tail !== '') {
            fwrite(STDERR, "SMOKE3_ERRORLOG: {$tail}\n");
        }
    }
    fwrite(STDERR, "SMOKE3_FAIL: {$message}\n");
    exit(1);
};

// Act as the installer admin for fixture creation.
$admin = $modx->getObject('modUser', 1);
if (!$admin) {
    $fail('admin user #1 not found');
}
$modx->user = $admin;
$_SESSION['modx.user.contextTokens'] = array('web' => 1, 'mgr' => 1);
$_SESSION['webValidated'] = 1;
$_SESSION['mgrValidated'] = 1;

$modx->addPackage('tickets\\Model', MODX_CORE_PATH . 'components/tickets/model/', null);

// Minimal MODX-tag template (the stock MODX 3 Fenom template does
// not re-parse MODX-style tags inside {$content} either); the
// snippet tag lives in the template itself and the head/body tags
// let modResponse inject the TicketsConfig startup script carrying
// the CSRF token the smoke scrapes below.
$smokeTemplate = $modx->newObject('MODX\\Revolution\\modTemplate');
$smokeTemplate->fromArray(array(
    'templatename' => 'Modx3SmokeTpl',
    'content' => '<html><head><title>Smoke</title></head><body>[[!TicketComments? &allowGuest=`1` '
        . '&enableCaptcha=`0`]]</body></html>',
));
$smokeTemplate->save();
$template = (int)$smokeTemplate->get('id');
$alias = 'modx3-smoke-' . bin2hex(random_bytes(4));

// Created directly through the model: the MODX 3 resource-create
// processor HTML-escapes the content field on this stack, which
// would leave the snippet tag unparsed in storage.
$page = $modx->newObject('MODX\\Revolution\\modDocument');
$page->fromArray(array(
    'pagetitle' => 'Modx3SmokePage',
    'alias' => $alias,
    'published' => 1,
    'template' => $template,
    'parent' => 0,
    'context_key' => 'web',
    'content' => 'smoke fixture',
    'content_type' => 1,
    'createdby' => 1,
    'publishedon' => date('Y-m-d H:i:s'),
    'publishedby' => 1,
));
if (!$page->save()) {
    $fail('page fixture creation failed');
}
$pageId = (int)$page->get('id');
$threadName = 'resource-' . $pageId;
$markerSeed = 'Modx3SeedMarker' . bin2hex(random_bytes(3));
$markerPosted = 'Modx3PostedMarker' . bin2hex(random_bytes(3));
$smokeFixtures = array();
// The web login below makes the OnLoadWebDocument plugin create a
// TicketAuthor row for admin; later smokes seed author id=1 too.
// Remember the initial state and restore it on cleanup.
$authorExisted = null;

$cleanup = function () use (
    $modx,
    &$smokeFixtures,
    &$authorExisted,
    $pageId,
    $threadName,
    $markerSeed,
    $markerPosted,
    &$smokeTemplate
) {
    foreach ($smokeFixtures as $fixture) {
        $fixture->remove();
    }
    $smokeFixtures = array();
    if ($authorExisted === false) {
        if ($author = $modx->getObject('tickets\\Model\\TicketAuthor', 1)) {
            $author->remove();
        }
        $authorExisted = null;
    }
    foreach (array($markerSeed, $markerPosted) as $marker) {
        if ($comment = $modx->getObject('tickets\\Model\\TicketComment', array('raw' => $marker))) {
            $comment->remove();
        }
    }
    if ($thread = $modx->getObject('tickets\\Model\\TicketThread', array('name' => $threadName))) {
        $thread->remove();
    }
    if ($page = $modx->getObject('modResource', $pageId)) {
        $page->remove();
    }
    if (isset($smokeTemplate) && $smokeTemplate) {
        $smokeTemplate->remove();
    }
    $modx->cacheManager->refresh();
};

// Seed thread + published comment directly through the model.
$thread = $modx->newObject('tickets\\Model\\TicketThread');
$thread->fromArray(array(
    'name' => $threadName,
    'resource' => $pageId,
    'createdby' => 1,
    'createdon' => date('Y-m-d H:i:s'),
    'properties' => array('allowGuest' => 1),
));
if (!$thread->save()) {
    $cleanup();
    $fail('seed thread save failed');
}
$comment = $modx->newObject('tickets\\Model\\TicketComment');
$comment->fromArray(array(
    'thread' => (int)$thread->get('id'),
    'parent' => 0,
    'text' => $markerSeed,
    'raw' => $markerSeed,
    'name' => 'Smoke Guest',
    'email' => 'smoke@example.com',
    'ip' => '127.0.0.1',
    'createdby' => 0,
    'createdon' => date('Y-m-d H:i:s'),
    'published' => 1,
    'deleted' => 0,
));
if (!$comment->save()) {
    $cleanup();
    $fail('seed comment save failed');
}
$modx->cacheManager->refresh();
$reloaded = $modx->getObject('tickets\\Model\\TicketComment', array('raw' => $markerSeed));
if (!$reloaded || (int)$reloaded->get('published') !== 1 || (int)$reloaded->get('thread') !== (int)$thread->get('id')) {
    $cleanup();
    $fail('seed comment not readable from DB');
}
$seedCommentId = (int)$reloaded->get('id');

// Built-in server with a minimal router (friendly URLs off).
$socket = stream_socket_server('tcp://127.0.0.1:0');
if (!$socket) {
    $cleanup();
    $fail('could not allocate a free TCP port');
}
$sockName = stream_socket_get_name($socket, false);
fclose($socket);
$port = (int)substr($sockName, strrpos($sockName, ':') + 1);
$routerBase = tempnam(sys_get_temp_dir(), 'tkt3_router_');
$router = $routerBase . '.php';
file_put_contents($router, <<<'PHP'
<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = $_SERVER['DOCUMENT_ROOT'] . $path;
if ($path !== '/' && is_file($file)) {
    return false;
}
require $_SERVER['DOCUMENT_ROOT'] . '/index.php';
PHP
);
@unlink($routerBase);
$serverLog = sys_get_temp_dir() . '/tkt3_http_smoke_server.log';
@unlink($serverLog);
$server = proc_open(
    array(PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $base, $router),
    array(0 => array('pipe', 'r'), 1 => array('file', $serverLog, 'a'), 2 => array('file', $serverLog, 'a')),
    $pipes
);
if (!is_resource($server)) {
    $cleanup();
    $fail('could not start php -S');
}
$jar = tempnam(sys_get_temp_dir(), 'tkt3_cookies_');
register_shutdown_function(function () use (&$server, &$router, &$jar) {
    if (is_resource($server)) {
        proc_terminate($server);
        proc_close($server);
    }
    @unlink($router);
    @unlink($jar);
});

$root = "http://127.0.0.1:{$port}";
$pageUrl = $root . "/index.php?id={$pageId}";
$actionUrl = $root . '/assets/components/tickets/action.php';

$http = function ($method, $url, $post = null) use ($jar) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $jar);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $jar);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
    }
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    if ($error) {
        return array(0, '', $error);
    }

    return array((int)$code, (string)$body, '');
};

$html = '';
$code = 0;
for ($i = 0; $i < 30; $i++) {
    list($code, $html) = $http('GET', $pageUrl);
    if ($code === 200 && $html !== '') {
        break;
    }
    usleep(500000);
}
if ($code !== 200) {
    $cleanup();
    $fail("page render failed with HTTP {$code}");
}
if (strpos($html, $markerSeed) === false) {
    $cleanup();
    $fail('seeded comment text not rendered on the page');
}
if (strpos($html, 'comment-form') === false) {
    $cleanup();
    $fail('comment form not rendered on the page');
}
// Fenom flip (increment 13): converted {$field} tags and remaining
// MODX tags (lexicon, dotted placeholders, conditionals) must all
// be resolved by the Fenom-first pipeline — no raw tags may leak.
foreach (array('[[+', '[[%', '{$') as $leak) {
    if (strpos($html, $leak) !== false) {
        $cleanup();
        $fail('unprocessed tag leaked into rendered page: ' . $leak);
    }
}
if (!preg_match('/"csrfToken"\s*:\s*"([a-f0-9]{32,})"/', $html, $m)) {
    $cleanup();
    $fail('csrfToken not found on the rendered page');
}
$token = $m[1];
echo "SMOKE3 page rendered with seeded comment and form\n";

list($code, $body) = $http('POST', $actionUrl, array(
    'action' => 'comment/save',
    'thread' => $threadName,
    'parent' => 0,
    'text' => $markerPosted,
    'name' => 'Smoke Guest',
    'email' => 'smoke@example.com',
    'form_key' => 'smoke-form-key',
    'csrf_token' => $token,
));
$decoded = json_decode($body, true);
if (empty($decoded['success'])) {
    $cleanup();
    $fail('guest comment/save over HTTP failed (HTTP ' . $code . '): ' . substr(preg_replace(
        '/\s+/',
        ' ',
        strip_tags((string)$body)
    ), 0, 400));
}
$modx->cacheManager->refresh();
$posted = $modx->getObject('tickets\\Model\\TicketComment', array('raw' => $markerPosted));
if (!$posted) {
    $cleanup();
    $fail('posted comment row not found in DB');
}
$postedProperties = $posted->get('properties');
$unexpectedProperties = is_array($postedProperties)
    ? array_diff(array_keys($postedProperties), array('was_published'))
    : array('properties is not an array');
if (!empty($unexpectedProperties)) {
    $cleanup();
    $fail('unexpected keys stored in comment properties (#28): ' . json_encode($postedProperties));
}
echo "SMOKE3 guest comment posted and persisted\n";

// #26: the authenticated Vote/Star joins must match the FQCN class
// values stored by the vote/star processors, so the current user's
// state renders in the comment chunk. fromArray() skips primary
// keys by default and these tables have composite PKs.
$smokeVote = $modx->newObject('tickets\\Model\\TicketVote');
$smokeVote->fromArray(array(
    'id' => $seedCommentId,
    'class' => 'tickets\\Model\\TicketComment',
    'owner' => 0,
    'value' => 1,
    'createdon' => date('Y-m-d H:i:s'),
    'createdby' => 1,
    'ip' => '127.0.0.1',
), '', true);
if (!$smokeVote->save()) {
    $cleanup();
    $fail('seed comment vote save failed');
}
$smokeFixtures[] = $smokeVote;
$smokeStar = $modx->newObject('tickets\\Model\\TicketStar');
$smokeStar->fromArray(array(
    'id' => $seedCommentId,
    'class' => 'tickets\\Model\\TicketComment',
    'owner' => 0,
    'createdon' => date('Y-m-d H:i:s'),
    'createdby' => 1,
), '', true);
if (!$smokeStar->save()) {
    $cleanup();
    $fail('seed comment star save failed');
}
$smokeFixtures[] = $smokeStar;

// Web-context login so the snippet renders the authenticated chunk.
$authorExisted = (bool)$modx->getObject('tickets\\Model\\TicketAuthor', 1);
list($code, $body) = $http('POST', $root . '/connectors/index.php', array(
    'action' => 'Security/Login',
    'username' => 'admin',
    'password' => $cmsPassword,
    'login_context' => 'web',
));
$decoded = json_decode($body, true);
if (empty($decoded['success'])) {
    $cleanup();
    $fail('web login over HTTP failed (HTTP ' . $code . '): ' . substr(preg_replace(
        '/\s+/',
        ' ',
        strip_tags((string)$body)
    ), 0, 400));
}

// Seed-comment fragment: assertions are scoped to this comment so
// other comments on the page cannot satisfy them by accident.
$seedFragment = function ($html) use ($seedCommentId) {
    $pos = strpos($html, 'id="comment-' . $seedCommentId . '"');

    return $pos === false ? '' : substr($html, $pos, 2000);
};

list($code, $html) = $http('GET', $pageUrl);
$fragment = $seedFragment($html);
if (
    $code !== 200
    || strpos($fragment, 'vote__button--plus vote__button--voted') === false
    || strpos($fragment, 'star__button--stared') === false
) {
    $cleanup();
    $fail('current user vote/star state not rendered (HTTP ' . $code . ', #26)');
}
echo "SMOKE3 current user vote/star rendered\n";

// Negative: rows of another user must not leak into this user's
// state (the joins filter by class and createdby).
foreach ($smokeFixtures as $i => $fixture) {
    $fixture->remove();
    unset($smokeFixtures[$i]);
}
$otherVote = $modx->newObject('tickets\\Model\\TicketVote');
$otherVote->fromArray(array(
    'id' => $seedCommentId,
    'class' => 'tickets\\Model\\TicketComment',
    'owner' => 0,
    'value' => -1,
    'createdon' => date('Y-m-d H:i:s'),
    'createdby' => 2,
    'ip' => '127.0.0.1',
), '', true);
if (!$otherVote->save()) {
    $cleanup();
    $fail('other user vote save failed');
}
$smokeFixtures[] = $otherVote;
$otherStar = $modx->newObject('tickets\\Model\\TicketStar');
$otherStar->fromArray(array(
    'id' => $seedCommentId,
    'class' => 'tickets\\Model\\TicketComment',
    'owner' => 0,
    'createdon' => date('Y-m-d H:i:s'),
    'createdby' => 2,
), '', true);
if (!$otherStar->save()) {
    $cleanup();
    $fail('other user star save failed');
}
$smokeFixtures[] = $otherStar;

list($code, $html) = $http('GET', $pageUrl);
$fragment = $seedFragment($html);
if (
    $code !== 200
    || strpos($fragment, 'vote__button--voted') !== false
    || strpos($fragment, 'star__button--unstared') === false
) {
    $cleanup();
    $fail('other user vote/star leaked into the current user state (HTTP ' . $code . ', #26)');
}
echo "SMOKE3 other user vote/star filtered\n";

$cleanup();
@unlink($jar);
echo "SMOKE3_OK\n";
exit(0);
