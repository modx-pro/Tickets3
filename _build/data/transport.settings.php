<?php

$settings = array();

$tmp = array(
    // No tickets3. prefix: the resource tree reads mgr_tree_icon_{lowercase class_key}.
    // Lexicon keys are setting_mgr_tree_icon_*, matching the stored key.
    'mgr_tree_icon_tickets3section' => array(
        'xtype' => 'textfield',
        'value' => 'icon icon-comments-o',
        'area' => 'tickets3.main',
        'key' => 'mgr_tree_icon_tickets3section',
    ),
    'mgr_tree_icon_ticket' => array(
        'xtype' => 'textfield',
        'value' => 'icon icon-comment-o',
        'area' => 'tickets3.main',
        'key' => 'mgr_tree_icon_ticket',
    ),
    'date_format' => array(
        'xtype' => 'textfield',
        'value' => '%d.%m.%y <small>%H:%M</small>',
        'area' => 'tickets3.main',
    ),
    'enable_editor' => array(
        'xtype' => 'combo-boolean',
        'value' => true,
        'area' => 'tickets3.main',
    ),
    'mentions' => array(
        'xtype' => 'combo-boolean',
        'value' => false,
        'area' => 'tickets3.main',
    ),
    'frontend_css' => array(
        'value' => '[[+cssUrl]]web/default.css',
        'xtype' => 'textfield',
        'area' => 'tickets3.main',
    ),
    'frontend_js' => array(
        'value' => '[[+jsUrl]]web/default.js',
        'xtype' => 'textfield',
        'area' => 'tickets3.main',
    ),
    'editor_config.ticket' => array(
        'xtype' => 'textarea',
        'value' => '{onTab: {keepDefault:false, replaceWith:"	"},
        markupSet: [
            {name:"Bold", className: "btn-bold", key:"B", openWith:"<b>", closeWith:"</b>" },
            {name:"Italic", className: "btn-italic", key:"I", openWith:"<i>", closeWith:"</i>"  },
            {name:"Underline", className: "btn-underline", key:"U", openWith:"<u>", closeWith:"</u>" },
            {name:"Stroke through", className: "btn-stroke", key:"S", openWith:"<s>", closeWith:"</s>" },
            {separator:"---------------" },
            {name:"Bulleted List", className: "btn-bulleted", openWith:"	<li>", closeWith:"</li>", multiline:true,
openBlockWith:"<ul>\n", closeBlockWith:"\n</ul>"},
            {name:"Numeric List", className: "btn-numeric", openWith:"	<li>", closeWith:"</li>", multiline:true,
openBlockWith:"<ol>\n", closeBlockWith:"\n</ol>"},
            {separator:"---------------" },
            {name:"Quote", className: "btn-quote", openWith:"<blockquote>", closeWith:"</blockquote>"},
            {name:"Code", className: "btn-code", openWith:"<code>", closeWith:"</code>"},
            {name:"Link", className: "btn-link", openWith:"<a href=\"[![Link:!:http://]!]\">", closeWith:"</a>" },
            {name:"Picture", className: "btn-picture", replaceWith:"<img src=\"[![Source:!:http://]!]\" />" },
            {separator:"---------------" },
            {name:"Cut", className: "btn-cut", openWith:"<cut/>" }
        ]}',
        'area' => 'tickets3.ticket',
    ),
    'editor_config.comment' => array(
        'xtype' => 'textarea',
        'value' => '{onTab: {keepDefault:false, replaceWith:"	"},
        markupSet: [
            {name:"Bold", className: "btn-bold", key:"B", openWith:"<b>", closeWith:"</b>" },
            {name:"Italic", className: "btn-italic", key:"I", openWith:"<i>", closeWith:"</i>"  },
            {name:"Underline", className: "btn-underline", key:"U", openWith:"<u>", closeWith:"</u>" },
            {name:"Stroke through", className: "btn-stroke", key:"S", openWith:"<s>", closeWith:"</s>" },
            {separator:"---------------" },
            {name:"Quote", className: "btn-quote", openWith:"<blockquote>", closeWith:"</blockquote>"},
            {name:"Code", className: "btn-code", openWith:"<code>", closeWith:"</code>"},
            {name:"Link", className: "btn-link", openWith:"<a href=\"[![Link:!:http://]!]\">", closeWith:"</a>" },
            {name:"Picture", className: "btn-picture", replaceWith:"<img src=\"[![Source:!:http://]!]\" />" },
            {name:"Colors", className: "btn-colors", dropMenu: [
                {name:"Red", openWith:"<span style=\"color:red\">", closeWith:"</span>"},
                {name:"Blue", openWith:"<span style=\"color:blue\">", closeWith:"</span>"}
            ] }
        ]}',
        'area' => 'tickets3.comment',
    ),
    'default_template' => array(
        'xtype' => 'modx-combo-template',
        'value' => '',
        'area' => 'tickets3.ticket',
    ),
    'snippet_prepare_comment' => array(
        'xtype' => 'textfield',
        'value' => '',
        'area' => 'tickets3.comment',
    ),
    'comment_edit_time' => array(
        'xtype' => 'numberfield',
        'value' => 600,
        'area' => 'tickets3.comment',
    ),
    'comment_poll_interval' => array(
        'xtype' => 'numberfield',
        'value' => 0,
        'area' => 'tickets3.comment',
    ),
    'antispam_guest_honeypot' => array(
        'xtype' => 'combo-boolean',
        'value' => false,
        'area' => 'tickets3.comment',
    ),
    'antispam_guest_limit' => array(
        'xtype' => 'numberfield',
        'value' => 0,
        'area' => 'tickets3.comment',
    ),
    'antispam_guest_window' => array(
        'xtype' => 'numberfield',
        'value' => 600,
        'area' => 'tickets3.comment',
    ),
    'clear_cache_on_comment_save' => array(
        'xtype' => 'combo-boolean',
        'value' => false,
        'area' => 'tickets3.comment',
    ),
    'private_ticket_page' => array(
        'xtype' => 'numberfield',
        'value' => 0,
        'area' => 'tickets3.ticket',
    ),
    'gallery3x_sync' => array(
        'xtype' => 'combo-boolean',
        'value' => false,
        'area' => 'tickets3.ticket',
    ),
    'unpublished_ticket_page' => array(
        'xtype' => 'numberfield',
        'value' => 0,
        'area' => 'tickets3.ticket',
    ),
    'ticket_max_cut' => array(
        'xtype' => 'numberfield',
        'value' => 1000,
        'area' => 'tickets3.ticket',
    ),

    'mail_from' => array(
        'xtype' => 'textfield',
        'value' => '',
        'area' => 'tickets3.mail',
    ),
    'mail_from_name' => array(
        'xtype' => 'textfield',
        'value' => '',
        'area' => 'tickets3.mail',
    ),
    'mail_queue' => array(
        'xtype' => 'combo-boolean',
        'value' => false,
        'area' => 'tickets3.mail',
    ),
    'mail_bcc' => array(
        'xtype' => 'textfield',
        'value' => '1',
        'area' => 'tickets3.mail',
    ),
    'mail_bcc_level' => array(
        'xtype' => 'numberfield',
        'value' => 2,
        'area' => 'tickets3.mail',
    ),
    'section_content_default' => array(
        'value' => '',
        'xtype' => 'textarea',
        'area' => 'tickets3.section',
    ),

    'source_default' => array(
        'value' => 0,
        'xtype' => 'modx-combo-source',
        'area' => 'tickets3.main',
    ),

    'count_guests' => array(
        'xtype' => 'combo-boolean',
        'value' => false,
        'area' => 'tickets3.ticket',
    ),

    'auto_introtext' => array(
        'xtype' => 'combo-boolean',
        'value' => true,
        'area' => 'tickets3.ticket',
    ),
    'autocut_text_length' => array(
        'xtype' => 'numberfield',
        'value' => 0,
        'area' => 'tickets3.ticket',
    ),

    'max_files_upload' => array(
        'xtype' => 'numberfield',
        'value' => 0,
        'area' => 'tickets3.ticket',
    ),

    'disable_jevix_default' => array(
        'xtype' => 'combo-boolean',
        'value' => false,
        'area' => 'tickets3.ticket',
    ),
    'process_tags_default' => array(
        'xtype' => 'combo-boolean',
        'value' => false,
        'area' => 'tickets3.ticket',
    ),
    'ticket_show_in_tree_default' => array(
        'xtype' => 'combo-boolean',
        'value' => false,
        'area' => 'tickets3.ticket',
    ),
    'section_id_as_alias' => array(
        'xtype' => 'combo-boolean',
        'value' => false,
        'area' => 'tickets3.section',
    ),

    'rating_ticket_default' => array(
        'xtype' => 'numberfield',
        'value' => 10,
        'area' => 'tickets3.rating',
    ),
    'rating_comment_default' => array(
        'xtype' => 'numberfield',
        'value' => 1,
        'area' => 'tickets3.rating',
    ),
    'rating_view_default' => array(
        'xtype' => 'numberfield',
        'value' => '0.1',
        'area' => 'tickets3.rating',
    ),
    'rating_vote_ticket_default' => array(
        'xtype' => 'numberfield',
        'value' => 1,
        'area' => 'tickets3.rating',
    ),
    'rating_vote_comment_default' => array(
        'xtype' => 'numberfield',
        'value' => '0.2',
        'area' => 'tickets3.rating',
    ),
    'rating_star_ticket_default' => array(
        'xtype' => 'numberfield',
        'value' => 3,
        'area' => 'tickets3.rating',
    ),
    'rating_star_comment_default' => array(
        'xtype' => 'numberfield',
        'value' => '0.6',
        'area' => 'tickets3.rating',
    ),
);

/** @var modx $modx */
foreach ($tmp as $k => $v) {
    /** @var modSystemSetting $setting */
    $setting = $modx->newObject('MODX\Revolution\modSystemSetting');
    $setting->fromArray(array_merge(
        array(
            'key' => PKG_NAME_LOWER . '.' . $k,
            'namespace' => PKG_NAME_LOWER,
        ),
        $v
    ), '', true, true);
    $settings[] = $setting;
}

return $settings;
