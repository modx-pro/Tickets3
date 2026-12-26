<?php

/**
 * Settings Ukrainian Lexicon Entries
 */

$_lang['area_tickets3.main'] = 'Основні';
$_lang['area_tickets3.section'] = 'Розділ тікетів';
$_lang['area_tickets3.ticket'] = 'Тікет';
$_lang['area_tickets3.comment'] = 'Коментар';
$_lang['area_tickets3.mail'] = 'Поштові сповіщення';
$_lang['area_tickets3.rating'] = 'Рейтинг автора';

$_lang['setting_tickets3.frontend_css'] = 'Стилі фронтенду';
$_lang['setting_tickets3.frontend_css_desc'] =
    'Шлях до CSS-файлу фронтенду. Вкажіть свій шлях або очистіть '
        . 'параметр і підключіть стилі в шаблоні сайту.';
$_lang['setting_tickets3.frontend_js'] = 'Скрипти фронтенду';
$_lang['setting_tickets3.frontend_js_desc'] = 'Шлях до JS-файлу фронтенду. Вкажіть свій '
    . 'шлях або очистіть параметр і підключіть скрипти в шаблоні '
    . 'сайту.';

$_lang['setting_tickets3.date_format'] = 'Формат дати';
$_lang['setting_tickets3.date_format_desc'] = 'Формат дати в оформленні тікетів.';
$_lang['setting_tickets3.default_template'] = 'Шаблон для нових тікетів';
$_lang['setting_tickets3.default_template_desc'] = 'Шаблон за замовчуванням для нових '
    . 'тікетів. Використовується в адмінці й під час створення '
    . 'тікета на сайті.';
$_lang['setting_tickets3.ticket_isfolder_force'] = 'Усі тікети як контейнери';
$_lang['setting_tickets3.ticket_isfolder_force_desc'] = 'Примусово вмикає параметр isfolder '
    . 'для тікетів.';
$_lang['setting_tickets3.ticket_hidemenu_force'] = 'Не показувати тікети в меню';
$_lang['setting_tickets3.ticket_hidemenu_force_desc'] = 'Примусово вмикає параметр hidemenu '
    . 'для тікетів.';
$_lang['setting_tickets3.ticket_show_in_tree_default'] = 'Показувати в дереві за '
    . 'замовчуванням';
$_lang['setting_tickets3.ticket_show_in_tree_default_desc'] = 'Якщо увімкнено, нові тікети '
    . 'з’являються в дереві ресурсів.';
$_lang['setting_tickets3.section_content_default'] = 'Вміст розділу тікетів за '
    . 'замовчуванням';
$_lang['setting_tickets3.section_content_default_desc'] = 'Вміст нового розділу тікетів. За '
    . 'замовчуванням поле порожнє.';

$_lang['setting_tickets3.enable_editor'] = 'Вбудований редактор (Tickets3Editor)';
$_lang['setting_tickets3.enable_editor_desc'] = 'Ця настройка вмикає вбудований '
    . 'vanilla-редактор на фронтенді для зручної роботи з тікетами та '
    . 'коментарями.';
$_lang['setting_tickets3.mentions'] = 'Згадки @username';
$_lang['setting_tickets3.mentions_desc'] = 'Вмикає підказки користувачів при вводі @ та лінкіфікацію @username у коментарях і тікетах.';
$_lang['setting_tickets3.editor_config.ticket'] = 'Налаштування редактора тікетів';
$_lang['setting_tickets3.editor_config.ticket_desc'] = 'JSON-масив налаштувань вбудованого '
    . 'редактора (підмножина markupSet: openWith/closeWith, multiline, blockWith, replaceWith із '
    . 'промптами [![label:!:default]!], гарячі клавіші key, onTab).';
$_lang['setting_tickets3.editor_config.comment'] = 'Налаштування редактора коментарів';
$_lang['setting_tickets3.editor_config.comment_desc'] = 'JSON-масив налаштувань вбудованого '
    . 'редактора (підмножина markupSet: openWith/closeWith, multiline, blockWith, replaceWith із '
    . 'промптами [![label:!:default]!], гарячі клавіші key, onTab).';

$_lang['setting_tickets3.disable_jevix_default'] = 'Вимикати Jevix за замовчуванням';
$_lang['setting_tickets3.disable_jevix_default_desc'] = 'Значення параметра «Вимкнути Jevix» '
    . 'для нових тікетів.';
$_lang['setting_tickets3.process_tags_default'] = 'Виконувати теги за замовчуванням';
$_lang['setting_tickets3.process_tags_default_desc'] = 'Значення параметра «Виконувати '
    . 'теги MODX» для нових тікетів.';
$_lang['setting_tickets3.private_ticket_page'] = 'Редирект із приватних тікетів';
$_lang['setting_tickets3.private_ticket_page_desc'] = 'Id ресурсу MODX, куди направити '
    . 'користувача без прав на перегляд приватного тікета.';
$_lang['setting_tickets3.unpublished_ticket_page'] = 'Сторінка неопублікованих тікетів';
$_lang['setting_tickets3.unpublished_ticket_page_desc'] = 'Id ресурсу MODX, який показується '
    . 'для неопублікованого тікета.';
$_lang['setting_tickets3.ticket_max_cut'] = 'Максимальний розмір тексту без cut';
$_lang['setting_tickets3.ticket_max_cut_desc'] = 'Максимальна кількість символів без '
    . 'тегів, яку можна зберегти без тега &lt;cut/&gt;.';

$_lang['setting_tickets3.snippet_prepare_comment'] = 'Сніпет обробки коментаря';
$_lang['setting_tickets3.snippet_prepare_comment_desc'] = 'Сніпет, який обробляє коментар '
    . 'перед виводом. Викликається з класу Tickets3 і має доступ до його '
    . 'методів і змінних.';
$_lang['setting_tickets3.comment_edit_time'] = 'Час редагування';
$_lang['setting_tickets3.comment_edit_time_desc'] = 'Скільки секунд можна редагувати '
    . 'власний коментар.';
$_lang['setting_tickets3.comment_poll_interval'] = 'Інтервал опитування коментарів';
$_lang['setting_tickets3.comment_poll_interval_desc'] = 'Інтервал у секундах, з яким сторінка '
    . 'запитує нові коментарі для авторизованого відвідувача. 0 вимикає опитування. '
    . 'Властивість pollInterval сніпета TicketComments перекриває це значення.';
$_lang['setting_tickets3.antispam_guest_honeypot'] = 'Honeypot гостьових коментарів';
$_lang['setting_tickets3.antispam_guest_honeypot_desc'] = 'Додає приховане поле в гостьову форму коментаря. '
    . 'Заповнене поле відкидає коментар без збереження.';
$_lang['setting_tickets3.antispam_guest_limit'] = 'Ліміт гостьових коментарів';
$_lang['setting_tickets3.antispam_guest_limit_desc'] = 'Скільки гостьових коментарів може зберегти одна IP '
    . 'або одна сесія за вікно. 0 вимикає ліміт.';
$_lang['setting_tickets3.antispam_guest_window'] = 'Вікно ліміту гостьових коментарів';
$_lang['setting_tickets3.antispam_guest_window_desc'] = 'Вікно ліміту в секундах. За замовчуванням 600.';
$_lang['setting_tickets3.clear_cache_on_comment_save'] = 'Очищати кеш під час коментування';
$_lang['setting_tickets3.clear_cache_on_comment_save_desc'] = 'Очищає кеш тікета під час '
    . 'створення, зміни чи видалення коментаря. Потрібно, якщо '
    . 'викликаєте TicketComments з кешем.';

$_lang['setting_tickets3.mail_from'] = 'Адреса відправника';
$_lang['setting_tickets3.mail_from_desc'] = 'Email для сповіщень. Якщо порожньо, '
    . 'береться системна настройка emailsender.';
$_lang['setting_tickets3.mail_from_name'] = 'Ім’я відправника';
$_lang['setting_tickets3.mail_from_name_desc'] =
    'Ім’я в листах. Якщо порожньо, береться системна настройка '
        . 'site_name.';
$_lang['setting_tickets3.mail_queue'] = 'Черга листів';
$_lang['setting_tickets3.mail_queue_desc'] = 'Надсилати через чергу чи одразу. Для '
    . 'черги додайте в cron файл /core/components/tickets3/cron/mail_queue.php';
$_lang['setting_tickets3.mail_bcc'] = 'Сповіщати адміністраторів';
$_lang['setting_tickets3.mail_bcc_desc'] =
    'Список id адміністраторів через кому, яким надсилати листи про '
        . 'нові тікети й коментарі.';
$_lang['setting_tickets3.mail_bcc_level'] = 'Рівень сповіщень адміністраторів';
$_lang['setting_tickets3.mail_bcc_level_desc'] = '0 — вимкнено, 1 — лише нові тікети, 2 — '
    . 'тікети й коментарі. Рекомендовано 2. За замовчуванням BCC — id 1 '
    . '(адмін).';

$_lang['setting_tickets3.count_guests'] = 'Рахувати перегляди гостями';
$_lang['setting_tickets3.count_guests_desc'] = 'Рахує перегляди всіх відвідувачів, не '
    . 'лише авторизованих. Лічильник тоді легше накрутити.';

$_lang['setting_tickets3.max_files_upload'] = 'Ліміт завантажуваних файлів';
$_lang['setting_tickets3.max_files_upload_desc'] = 'Скільки файлів користувач може '
    . 'прикріпити до тікета. 0 — без обмежень.';

$_lang['setting_tickets3.section_id_as_alias'] = 'Id розділу як псевдонім';
$_lang['setting_tickets3.section_id_as_alias_desc'] = 'Якщо увімкнено, псевдонімом нового '
    . 'розділу стає його id, а не згенероване ім’я.';
$_lang['setting_tickets3.ticket_id_as_alias'] = 'Id тікета як псевдонім';
$_lang['setting_tickets3.ticket_id_as_alias_desc'] = 'Це налаштування треба створити '
    . 'вручну. Якщо ключ існує, нові розділи переходять на старий '
    . 'шаблон адреси: %id або %alias, далі / при увімкненому '
    . 'tickets3.ticket_isfolder_force, інакше %ext.';

$_lang['setting_mgr_tree_icon_ticket'] = 'Іконка тікета';
$_lang['setting_mgr_tree_icon_ticket_desc'] = 'Іконка тікета в дереві ресурсів.';
$_lang['setting_mgr_tree_icon_tickets3section'] = 'Іконка розділу тікетів';
$_lang['setting_mgr_tree_icon_tickets3section_desc'] = 'Іконка розділу тікетів у дереві '
    . 'ресурсів.';

$_lang['setting_tickets3.source_default'] = 'Медіаджерело для тікетів';
$_lang['setting_tickets3.source_default_desc'] = 'Медіаджерело за замовчуванням для '
    . 'файлів тікетів.';

$_lang['tickets3.source_thumbnails_desc'] =
    'JSON-масив параметрів генерації мініатюри.';
$_lang['tickets3.source_maxUploadWidth_desc'] = 'Максимальна ширина зображення. Більші '
    . 'файли зменшуються до цього значення.';
$_lang['tickets3.source_maxUploadHeight_desc'] =
    'Максимальна висота зображення. Більші файли зменшуються до '
        . 'цього значення.';
$_lang['tickets3.source_maxUploadSize_desc'] = 'Максимальний розмір файлу (у байтах).';
$_lang['tickets3.source_imageNameType_desc'] = 'Як перейменовувати файл після '
    . 'завантаження. Hash — унікальне ім’я за вмістом. Friendly — за '
    . 'правилами дружніх URL (системні настройки).';

$_lang['setting_tickets3.auto_introtext'] = 'Автозаповнення анотації тікета';
$_lang['setting_tickets3.auto_introtext_desc'] = 'Якщо увімкнено, порожня анотація '
    . 'заповнюється з контенту тікета (текст до &lt;cut/&gt; або весь '
    . 'контент).';
$_lang['setting_tickets3.autocut_text_length'] = 'Довжина автообрізання анотації';
$_lang['setting_tickets3.autocut_text_length_desc'] = 'Працює разом із tickets3.auto_introtext. Якщо в '
    . 'тексті немає тега &lt;cut/&gt;, порожня анотація заповнюється '
    . 'першими N символами тексту, а тікет із фронту, довший за '
    . 'tickets3.ticket_max_cut, зберігається без вимоги cut. 0 залишає тег cut '
    . 'обовʼязковим.';

$_lang['setting_tickets3.rating_ticket_default'] = 'Бали за тікет';
$_lang['setting_tickets3.rating_ticket_default_desc'] = 'Скільки балів автор отримує за '
    . 'новий тікет. За замовчуванням 10.';
$_lang['setting_tickets3.rating_comment_default'] = 'Бали за коментар';
$_lang['setting_tickets3.rating_comment_default_desc'] = 'Бали за новий коментар. За '
    . 'замовчуванням 1.';
$_lang['setting_tickets3.rating_view_default'] = 'Бали за перегляд';
$_lang['setting_tickets3.rating_view_default_desc'] = 'Бали за перегляд тікета. За '
    . 'замовчуванням 0.1.';
$_lang['setting_tickets3.rating_vote_ticket_default'] = 'Бали за голос за тікет';
$_lang['setting_tickets3.rating_vote_ticket_default_desc'] = 'Бали автору, коли тікету '
    . 'ставлять голос. За замовчуванням 1.';
$_lang['setting_tickets3.rating_vote_comment_default'] = 'Бали за голос за коментар';
$_lang['setting_tickets3.rating_vote_comment_default_desc'] = 'Бали автору, коли коментарю '
    . 'ставлять голос. За замовчуванням 0.2.';
$_lang['setting_tickets3.rating_star_ticket_default'] = 'Бали за обраний тікет';
$_lang['setting_tickets3.rating_star_ticket_default_desc'] = 'Бали автору, коли тікет додають '
    . 'до обраного. За замовчуванням 3.';
$_lang['setting_tickets3.rating_star_comment_default'] = 'Бали за обраний коментар';
$_lang['setting_tickets3.rating_star_comment_default_desc'] = 'Бали автору, коли коментар '
    . 'додають до обраного. За замовчуванням 0.6.';

$_lang['setting_tickets3.gallery3x_sync'] = 'Синхронізація файлів із Gallery3x';
$_lang['setting_tickets3.gallery3x_sync_desc'] = 'Якщо увімкнено і встановлено Gallery3x, '
    . 'файли тікетів і коментарів з’являються в галереї тікета. '
    . 'Зображення пишуться в gallery3x_files, інші файли в gallery3x_attachments. '
    . 'Видалення файлу у формі вимикає запис Gallery3x. За '
    . 'замовчуванням вимкнено.';
