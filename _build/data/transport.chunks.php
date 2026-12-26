<?php

$chunks = array();

$tmp = array(
    'tpl.Tickets3.form.create' => 'form_create',
    'tpl.Tickets3.form.update' => 'form_update',
    'tpl.Tickets3.form.preview' => 'form_preview',
    'tpl.Tickets3.form.files' => 'form_files',
    'tpl.Tickets3.form.file' => 'form_file',
    'tpl.Tickets3.form.image' => 'form_image',
    'tpl.Tickets3.comment.form.files' => 'comment_form_files',

    'tpl.Tickets3.ticket.latest' => 'ticket_latest',
    'tpl.Tickets3.ticket.email.bcc' => 'ticket_email_bcc',
    'tpl.Tickets3.ticket.email.subscription' => 'ticket_email_subscription',

    'tpl.Tickets3.comment.form' => 'comment_form',
    'tpl.Tickets3.comment.form.guest' => 'comment_form_guest',
    'tpl.Tickets3.comment.one.auth' => 'comment_one_auth',
    'tpl.Tickets3.comment.one.guest' => 'comment_one_guest',
    'tpl.Tickets3.comment.one.deleted' => 'comment_one_deleted',
    'tpl.Tickets3.comment.wrapper' => 'comment_wrapper',
    'tpl.Tickets3.comment.login' => 'comment_login',
    'tpl.Tickets3.comment.latest' => 'comment_latest',
    'tpl.Tickets3.comment.email.owner' => 'comment_email_owner',
    'tpl.Tickets3.comment.email.reply' => 'comment_email_reply',
    'tpl.Tickets3.comment.email.subscription' => 'comment_email_subscription',
    'tpl.Tickets3.comment.email.bcc' => 'comment_email_bcc',
    'tpl.Tickets3.comment.email.unpublished' => 'comment_email_unpublished',
    'tpl.Tickets3.comment.list.row' => 'comment_list_row',

    'tpl.Tickets3.list.row' => 'ticket_list_row',
    'tpl.Tickets3.sections.row' => 'ticket_sections_row',
    'tpl.Tickets3.sections.wrapper' => 'ticket_sections_wrapper',
    'tpl.Tickets3.meta' => 'ticket_meta',
    'tpl.Tickets3.meta.file' => 'ticket_meta_file',

    'tpl.Tickets3.author.subscribe' => 'ticket_author_subscribe',
    'tpl.Tickets3.author.email.subscription' => 'author_email_subscription',
);

/** @var modx $modx */
/** @var array $sources */
$BUILD_CHUNKS = array();
foreach ($tmp as $k => $v) {
    /** @var modChunk $chunk */
    $chunk = $modx->newObject('MODX\Revolution\modChunk');
    $chunk->fromArray(array(
        'name' => $k,
        'description' => '',
        'snippet' => file_get_contents($sources['source_core'] . '/elements/chunks/chunk.' . $v . '.tpl'),
        'static' => BUILD_CHUNK_STATIC,
        'source' => 1,
        'static_file' => 'core/components/' . PKG_NAME_LOWER . '/elements/chunks/chunk.' . $v . '.tpl',
    ), '', true, true);
    $chunks[] = $chunk;

    $BUILD_CHUNKS[$k] = file_get_contents($sources['source_core'] . '/elements/chunks/chunk.' . $v . '.tpl');
}
ksort($BUILD_CHUNKS);

return $chunks;
