<?php

/**
 * Creates the Tickets3 demo template, resource and sample data for
 * manual QA and documentation screenshots.
 *
 * Usage:
 *   MODX_TEST_BASE=/path/to/modx/ php _build/setup-demo.php
 */

$base = getenv('MODX_TEST_BASE');
if (!is_string($base) || $base === '') {
    $base = dirname(__DIR__, 2) . '/modx/';
}
$base = rtrim($base, '/') . '/';
require $base . 'config.core.php';
require_once MODX_CORE_PATH . 'vendor/autoload.php';

use MODX\Revolution\modChunk;
use MODX\Revolution\modResource;
use MODX\Revolution\modSnippet;
use MODX\Revolution\modSystemSetting;
use MODX\Revolution\modTemplate;
use MODX\Revolution\modUser;
use MODX\Revolution\modX;

$modx = new modX();
$modx->initialize('mgr');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$admin = $modx->getObject(modUser::class, 1);
if (!$admin) {
    fwrite(STDERR, "Admin user #1 not found\n");
    exit(1);
}
$modx->user = $admin;
$modx->addPackage('tickets3\\Model', MODX_CORE_PATH . 'components/tickets3/model/', null);

$core = MODX_CORE_PATH . 'components/tickets3/';
$demoDir = __DIR__ . '/';

// Stand-only demo stylesheet: copy into assets (not part of the transport).
$demoCssTarget = MODX_ASSETS_PATH . 'components/tickets3/css/web/demo.css';
if (is_file($demoDir . 'demo.css')) {
    @copy($demoDir . 'demo.css', $demoCssTarget);
}

// 1) Register the demo chunks in the DB from files (installed packages
//    store chunks in modSiteHtmlSnippets with static=0).
$demoChunks = array(
    'tpl.Tickets3.comment.form' => 'chunk.comment_form.tpl',
    'tpl.Tickets3.comment.form.guest' => 'chunk.comment_form_guest.tpl',
    'tpl.Tickets3.comment.form.files' => 'chunk.comment_form_files.tpl',
    'tpl.Tickets3.comment.form.file' => 'chunk.form_file.tpl',
    'tpl.Tickets3.form.file' => 'chunk.form_file.tpl',
    'tpl.Tickets3.form.image' => 'chunk.form_image.tpl',
);
foreach ($demoChunks as $name => $file) {
    $path = $core . 'elements/chunks/' . $file;
    if (!is_file($path)) {
        continue;
    }
    $chunk = $modx->getObject(modChunk::class, array('name' => $name));
    if ($chunk) {
        $chunk->set('snippet', file_get_contents($path));
        $chunk->save();
    }
}

// Also sync the TicketComments snippet with the checkout.
$snippet = $modx->getObject(modSnippet::class, array('name' => 'TicketComments'));
$snippetFile = $core . 'elements/snippets/snippet.comments.php';
if ($snippet && is_file($snippetFile)) {
    $snippet->set('snippet', file_get_contents($snippetFile));
    $snippet->save();
}

// 2) Create / update the demo template.
$tpl = $modx->getObject(modTemplate::class, array('templatename' => 'Tickets3 Demo'));
if (!$tpl) {
    $tpl = $modx->newObject(modTemplate::class);
    $tpl->set('templatename', 'Tickets3 Demo');
}
$tpl->set('content', file_get_contents($demoDir . 'demo.tpl'));
$tpl->save();

// 3) Create / update the demo resource.
$res = $modx->getObject(modResource::class, array('alias' => 'tickets3-demo', 'context_key' => 'web'));
if (!$res) {
    $res = $modx->newObject(modResource::class);
    $res->fromArray(array(
        'pagetitle' => 'Tickets3 Demo',
        'alias' => 'tickets3-demo',
        'context_key' => 'web',
        'parent' => 0,
        'published' => 1,
        'createdby' => 1,
    ));
}
$res->set('template', $tpl->get('id'));
$res->set('description', 'Демо-страница всех возможностей Tickets3 для тестирования и документации.');
$res->set('content', '');
$res->save();

// 4) Seed a demo section and a demo ticket.
$section = $modx->getObject('tickets3\\Model\\Tickets3Section', array('alias' => 'demo-section'));
if (!$section) {
    $section = $modx->newObject('tickets3\\Model\\Tickets3Section');
    $section->fromArray(array(
        'pagetitle' => 'Demo Section',
        'alias' => 'demo-section',
        'context_key' => 'web',
        'parent' => 0,
        'published' => 1,
        'createdby' => 1,
        'content' => 'Демо-раздел с тикетами.',
        'content_type' => 1,
    ));
    $section->save();
}

$ticket = $modx->getObject('tickets3\\Model\\Ticket', array('alias' => 'demo-ticket'));
if (!$ticket) {
    $ticket = $modx->newObject('tickets3\\Model\\Ticket');
    $ticket->fromArray(array(
        'pagetitle' => 'Demo Ticket — обзор возможностей',
        'alias' => 'demo-ticket',
        'context_key' => 'web',
        'parent' => $section->get('id'),
        'published' => 1,
        'createdby' => 1,
        'content' => 'Пример тикета для демонстрации рейтинга, голосования, звёзд, комментариев и подписок.',
        'introtext' => 'Пример тикета для демонстрации всех возможностей Tickets3.',
        'content_type' => 1,
    ));
    $ticket->save();
}

// 5) Store demo ticket id and sample fields config as system settings.
foreach (array(
    'tickets3.demo_ticket_id' => (string)$ticket->get('id'),
    'tickets3.mentions' => '1',
    'tickets3.fields' => json_encode(array(
        array('name' => 'rating', 'label' => 'Оценка', 'type' => 'number', 'required' => true, 'min' => 1, 'max' => 5),
        array('name' => 'title', 'label' => 'Заголовок отзыва', 'type' => 'text', 'required' => true),
        array('name' => 'pros', 'label' => 'Достоинства', 'type' => 'textarea', 'required' => false),
        array('name' => 'recommend', 'label' => 'Рекомендую', 'type' => 'checkbox', 'required' => false),
    ), JSON_UNESCAPED_UNICODE),
) as $key => $value) {
    $setting = $modx->getObject(modSystemSetting::class, array('key' => $key));
    if (!$setting) {
        $setting = $modx->newObject(modSystemSetting::class);
        $setting->set('key', $key);
        $setting->set('namespace', 'tickets3');
        $setting->set('area', 'tickets3.main');
        $setting->set('xtype', 'textfield');
    }
    $setting->set('value', $value);
    $setting->save();
}

// 6) Ensure a sample comment with @mention and extra fields exists.
$threadName = 'demo-thread';
$thread = $modx->getObject('tickets3\\Model\\TicketThread', array('name' => $threadName));
if (!$thread) {
    $thread = $modx->newObject('tickets3\\Model\\TicketThread');
    $thread->fromArray(array(
        'name' => $threadName,
        'resource' => $res->get('id'),
        'createdby' => 1,
        'createdon' => date('Y-m-d H:i:s'),
        'subscribers' => array(1),
    ));
    $thread->save();
}
$comment = $modx->getObject('tickets3\\Model\\TicketComment', array('thread' => $thread->get('id'), 'raw' => 'Demo comment @admin'));
if (!$comment) {
    $comment = $modx->newObject('tickets3\\Model\\TicketComment');
    $comment->fromArray(array(
        'thread' => $thread->get('id'),
        'parent' => 0,
        'name' => 'Demo Author',
        'email' => 'demo@example.com',
        'raw' => 'Demo comment @admin — отличный компонент для отзывов!',
        'text' => 'Demo comment @admin — отличный компонент для отзывов!',
        'createdby' => 0,
        'createdon' => date('Y-m-d H:i:s'),
        'published' => 1,
        'properties' => array('rating' => '5', 'title' => 'Отличный компонент', 'pros' => 'Гибкие поля и @mentions', 'recommend' => '1'),
    ));
    $comment->save();
}

$modx->cacheManager->refresh();

echo "DEMO_READY\n";
echo "URL: /index.php?id={$res->get('id')}\n";
echo "Template: {$tpl->get('id')}, Resource: {$res->get('id')}, Section: {$section->get('id')}, Ticket: {$ticket->get('id')}\n";
