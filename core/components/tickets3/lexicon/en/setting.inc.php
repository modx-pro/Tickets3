<?php

/**
 * Settings English Lexicon Entries
 */

$_lang['area_tickets3.main'] = 'Main';
$_lang['area_tickets3.section'] = 'Tickets3 section';
$_lang['area_tickets3.ticket'] = 'Ticket';
$_lang['area_tickets3.comment'] = 'Comment';
$_lang['area_tickets3.mail'] = 'Email notices';
$_lang['area_tickets3.rating'] = 'Author rating';

$_lang['setting_tickets3.frontend_css'] = 'Frontend styles';
$_lang['setting_tickets3.frontend_css_desc'] =
    'Path to the frontend CSS file. Set your own path, or clear this and load styles from the site template.';
$_lang['setting_tickets3.frontend_js'] = 'Frontend scripts';
$_lang['setting_tickets3.frontend_js_desc'] = 'Path to the frontend JS file. Set your own path, or clear this and load '
    . 'scripts from the site template.';

$_lang['setting_tickets3.date_format'] = 'Date format';
$_lang['setting_tickets3.date_format_desc'] = 'The date output format in the design of the tickets3.';
$_lang['setting_tickets3.default_template'] = 'Default template for new tickets3';
$_lang['setting_tickets3.default_template_desc'] =
    'Default template for new tickets3. Using in manager and when creating tickets3 on frontend.';
$_lang['setting_tickets3.ticket_isfolder_force'] = 'Force "isfolder"';
$_lang['setting_tickets3.ticket_isfolder_force_desc'] = 'Force parameter "isfolder" for tickets3.';
$_lang['setting_tickets3.ticket_hidemenu_force'] = 'Force "hidemenu"';
$_lang['setting_tickets3.ticket_hidemenu_force_desc'] = 'Force parameter "hidemenu" for tickets3.';
$_lang['setting_tickets3.ticket_show_in_tree_default'] = 'Show in tree by default';
$_lang['setting_tickets3.ticket_show_in_tree_default_desc'] = 'When enabled, new tickets3 appear in the resource tree by '
    . 'default.';
$_lang['setting_tickets3.section_content_default'] = 'Default content for new tickets3 section';
$_lang['setting_tickets3.section_content_default_desc'] = 'Content of a new tickets3 section. Empty by default.';

$_lang['setting_tickets3.enable_editor'] = 'Built-in editor (Tickets3Editor)';
$_lang['setting_tickets3.enable_editor_desc'] = 'If true, enables the built-in vanilla editor on the frontend for handy '
    . 'work with tickets3 and comments.';
$_lang['setting_tickets3.mentions'] = '@mentions';
$_lang['setting_tickets3.mentions_desc'] = 'Enables user suggestions on @ input and linkification of @username in comments and tickets.';
$_lang['setting_tickets3.editor_config.ticket'] = 'Settings of tickets3 editor';
$_lang['setting_tickets3.editor_config.ticket_desc'] = 'JSON encoded array of settings for the built-in editor '
    . '(markupSet subset: openWith/closeWith, multiline, blockWith, replaceWith with [![label:!:default]!] prompts, '
    . 'key shortcuts, onTab).';
$_lang['setting_tickets3.editor_config.comment'] = 'Settings of comments editor';
$_lang['setting_tickets3.editor_config.comment_desc'] = 'JSON encoded array of settings for the built-in editor '
    . '(markupSet subset: openWith/closeWith, multiline, blockWith, replaceWith with [![label:!:default]!] prompts, '
    . 'key shortcuts, onTab).';

$_lang['setting_tickets3.disable_jevix_default'] = 'Disable Jevix by default';
$_lang['setting_tickets3.disable_jevix_default_desc'] = 'If true, setting "Disable Jevix" will be disabled for all new '
    . 'tickets3 by default.';
$_lang['setting_tickets3.process_tags_default'] = 'Process tags by default';
$_lang['setting_tickets3.process_tags_default_desc'] = 'If true, setting "Process MODX tags" will be disabled for all '
    . 'new tickets3 by default.';
$_lang['setting_tickets3.private_ticket_page'] = 'Redirect from private ticket';
$_lang['setting_tickets3.private_ticket_page_desc'] = 'Id of existing MODX resource for redirect user without needed '
    . 'permissions for viewing private tickets3 to.';
$_lang['setting_tickets3.unpublished_ticket_page'] = 'Forward from unpublished ticket';
$_lang['setting_tickets3.unpublished_ticket_page_desc'] = 'Id of existing MODX resource for forward user if requested '
    . 'ticket is not published.';
$_lang['setting_tickets3.ticket_max_cut'] = 'The maximum size of the text without cut';
$_lang['setting_tickets3.ticket_max_cut_desc'] = 'Maximum number of characters (without tags) allowed before a &lt;cut/'
    . '&gt; tag is required.';


$_lang['setting_tickets3.snippet_prepare_comment'] = 'Snippet for comment prepare';
$_lang['setting_tickets3.snippet_prepare_comment_desc'] = 'Special snippet, that will prepare all comments before '
    . 'returning to frontend. It will be called in class "Tickets3" and will be able to use all it methods and '
    . 'variables.';
$_lang['setting_tickets3.comment_edit_time'] = 'Time to edit';
$_lang['setting_tickets3.comment_edit_time_desc'] = 'Time in seconds for editing own comment.';
$_lang['setting_tickets3.comment_poll_interval'] = 'Comment poll interval';
$_lang['setting_tickets3.comment_poll_interval_desc'] = 'Seconds between comment list polls for a signed-in visitor. '
    . '0 turns polling off. The TicketComments pollInterval property overrides this value.';
$_lang['setting_tickets3.antispam_guest_honeypot'] = 'Guest comment honeypot';
$_lang['setting_tickets3.antispam_guest_honeypot_desc'] = 'Add a hidden field to the guest comment form. '
    . 'A filled field drops the comment without saving it.';
$_lang['setting_tickets3.antispam_guest_limit'] = 'Guest comment limit';
$_lang['setting_tickets3.antispam_guest_limit_desc'] = 'How many guest comments one IP or session may save '
    . 'inside the window. 0 turns the limit off.';
$_lang['setting_tickets3.antispam_guest_window'] = 'Guest comment limit window';
$_lang['setting_tickets3.antispam_guest_window_desc'] = 'Seconds for the guest comment limit. Default 600.';
$_lang['setting_tickets3.clear_cache_on_comment_save'] = 'Clear cache on commenting';
$_lang['setting_tickets3.clear_cache_on_comment_save_desc'] = 'If true, cache of ticket will be cleared on any action '
    . 'with comment: create\update\remove. It needed only if you call snippet "TicketComments" uncached.';

$_lang['setting_tickets3.mail_from'] = 'Mailbox outgoing mail';
$_lang['setting_tickets3.mail_from_desc'] = 'From address for notifications. Falls back to the "emailsender" system '
    . 'setting when empty.';
$_lang['setting_tickets3.mail_from_name'] = 'The name of the sender';
$_lang['setting_tickets3.mail_from_name_desc'] = 'Sender name for notifications. Falls back to the "site_name" system '
    . 'setting when empty.';
$_lang['setting_tickets3.mail_queue'] = 'Messages queue';
$_lang['setting_tickets3.mail_queue_desc'] = 'Whether to use a message queue or send letters immediately. If you '
    . 'activate this option, you need to add to the cron file "/core/components/tickets3/cron/mail_queue.php"';
$_lang['setting_tickets3.mail_bcc'] = 'Admin notifications';
$_lang['setting_tickets3.mail_bcc_desc'] = 'Specify a comma-separated list of <b>id</b> of administrators you want to '
    . 'send messages about new ticket and comments.';
$_lang['setting_tickets3.mail_bcc_level'] = 'Level of admin notifications';
$_lang['setting_tickets3.mail_bcc_level_desc'] = 'There are 3 possible levels of admin notifications: 0 - disabled, 1 - '
    . 'send only messages about new tickets3, 2 - tickets3 + comments. Recommended level is 2. Default BCC user id is 1 '
    . '(admin).';

$_lang['setting_tickets3.count_guests'] = 'Count views of pages by guests';
$_lang['setting_tickets3.count_guests_desc'] =
    'When enabled, component will count views of pages by all users, not just authorized. Keep in mind that with this '
        . 'approach the number of viewings is quite easy to cheat.';

$_lang['setting_tickets3.max_files_upload'] = 'Limit max file uploads';
$_lang['setting_tickets3.max_files_upload_desc'] = 'Maximum files a user may attach to a ticket. 0 means unlimited.';

$_lang['setting_tickets3.section_id_as_alias'] = 'Use id of section as alias';
$_lang['setting_tickets3.section_id_as_alias_desc'] = 'If enabled, a new section gets its id as the alias instead of a '
    . 'generated one.';
$_lang['setting_tickets3.ticket_id_as_alias'] = 'Use id of ticket as alias';
$_lang['setting_tickets3.ticket_id_as_alias_desc'] = 'Create this setting manually. If the key exists, new sections use '
    . 'the old uri template: %id or %alias, plus / when tickets3.ticket_isfolder_force is on, otherwise %ext.';

$_lang['setting_mgr_tree_icon_ticket'] = 'Icon of ticket';
$_lang['setting_mgr_tree_icon_ticket_desc'] = 'Icon of ticket in the resource tree.';
$_lang['setting_mgr_tree_icon_tickets3section'] = 'Icon of tickets3 section';
$_lang['setting_mgr_tree_icon_tickets3section_desc'] = 'Icon of tickets3 section in the resource tree.';

$_lang['setting_tickets3.source_default'] = 'Media source for tickets3';
$_lang['setting_tickets3.source_default_desc'] = 'Specify media source that will be used for uploading tickets3 files.';

$_lang['tickets3.source_thumbnails_desc'] = 'JSON encoded array of options for generating thumbnail.';
$_lang['tickets3.source_maxUploadWidth_desc'] = 'Maximum width of image for upload. Larger images are resized to this '
    . 'width.';
$_lang['tickets3.source_maxUploadHeight_desc'] = 'Maximum height of image for upload. Larger images are resized to this '
    . 'height.';
$_lang['tickets3.source_maxUploadSize_desc'] = 'Maximum size of file for upload (in bytes).';
$_lang['tickets3.source_imageNameType_desc'] = 'This setting specifies how to rename a file after upload. Hash is the '
    . 'generation of a unique name depending on the contents of the file. Friendly builds a name with the same rules '
    . 'as friendly URLs (system settings).';

$_lang['setting_tickets3.auto_introtext'] = 'Auto-fill ticket introtext';
$_lang['setting_tickets3.auto_introtext_desc'] = 'If enabled, an empty introtext is generated from ticket content (text '
    . 'before &lt;cut/&gt; or the full content).';
$_lang['setting_tickets3.autocut_text_length'] = 'Auto-cut length for introtext';
$_lang['setting_tickets3.autocut_text_length_desc'] = 'Works with tickets3.auto_introtext. If the content has no &lt;cut/'
    . '&gt; tag, an empty introtext is filled with the first N characters, and a front-end ticket longer than '
    . 'tickets3.ticket_max_cut is saved without asking for a cut. 0 keeps the cut tag required.';

$_lang['setting_tickets3.rating_ticket_default'] = 'Points for a new ticket';
$_lang['setting_tickets3.rating_ticket_default_desc'] = 'Author points for creating a ticket. Default is 10.';
$_lang['setting_tickets3.rating_comment_default'] = 'Points for a comment';
$_lang['setting_tickets3.rating_comment_default_desc'] = 'Author points for a new comment. Default is 1.';
$_lang['setting_tickets3.rating_view_default'] = 'Points for a view';
$_lang['setting_tickets3.rating_view_default_desc'] = 'Author points for a ticket view. Default is 0.1.';
$_lang['setting_tickets3.rating_vote_ticket_default'] = 'Points for a ticket vote';
$_lang['setting_tickets3.rating_vote_ticket_default_desc'] = 'Author points when someone votes for the ticket. Default '
    . 'is 1.';
$_lang['setting_tickets3.rating_vote_comment_default'] = 'Points for a comment vote';
$_lang['setting_tickets3.rating_vote_comment_default_desc'] =
    'Author points when someone votes for the comment. Default is 0.2.';
$_lang['setting_tickets3.rating_star_ticket_default'] = 'Points for starring a ticket';
$_lang['setting_tickets3.rating_star_ticket_default_desc'] = 'Author points when the ticket is added to favorites. '
    . 'Default is 3.';
$_lang['setting_tickets3.rating_star_comment_default'] = 'Points for starring a comment';
$_lang['setting_tickets3.rating_star_comment_default_desc'] = 'Author points when the comment is added to favorites. '
    . 'Default is 0.6.';

$_lang['setting_tickets3.gallery3x_sync'] = 'Sync files with Gallery3x';
$_lang['setting_tickets3.gallery3x_sync_desc'] =
    'If enabled and Gallery3x is installed, ticket and comment files appear in the ticket gallery. Images go to '
        . 'gallery3x_files, other files to gallery3x_attachments. Deleting a file in the form deactivates the '
        . 'Gallery3x row. Disabled by default.';
