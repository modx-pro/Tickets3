<?php

/**
 * Settings German Lexicon Entries
 */

$_lang['area_tickets3.main'] = 'Allgemein';
$_lang['area_tickets3.section'] = 'Ticket-Bereiche';
$_lang['area_tickets3.ticket'] = 'Tickets3';
$_lang['area_tickets3.comment'] = 'Kommentare';
$_lang['area_tickets3.mail'] = 'E-Mail-Benachrichtigungen';
$_lang['area_tickets3.rating'] = 'Autorenbewertung';

$_lang['setting_tickets3.frontend_css'] = 'Frontend-Stile';
$_lang['setting_tickets3.frontend_css_desc'] = 'Der Pfad zur CSS-Datei. Wenn Sie eigene Stile verwenden möchten, geben '
    . 'Sie hier den Pfad dazu an oder löschen Sie den Parameter und laden Sie eigene Stile über das Seiten-Template.';
$_lang['setting_tickets3.frontend_js'] = 'Frontend-Skripte';
$_lang['setting_tickets3.frontend_js_desc'] = 'Der Pfad zu den Skripten. Wenn Sie eigene Skripte verwenden möchten, '
    . 'geben Sie hier den Pfad dazu an oder löschen Sie den Parameter und laden Sie eigene Skripte über das '
    . 'Seiten-Template.';

$_lang['setting_tickets3.date_format'] = 'Datumsformat';
$_lang['setting_tickets3.date_format_desc'] = 'Ausgabeformat des Datums bei der Erstellung von Tickets3';
$_lang['setting_tickets3.default_template'] = 'Ticket-Template';
$_lang['setting_tickets3.default_template_desc'] = 'Standard-Template für neue Tickets3. Wird im Manager und beim '
    . 'Erstellen eines Tickets3 im Frontend verwendet.';
$_lang['setting_tickets3.ticket_isfolder_force'] = 'Tickets3 sind "Container"';
$_lang['setting_tickets3.ticket_isfolder_force_desc'] = 'Voreinstellung des Parameters "Container" für Tickets3.';
$_lang['setting_tickets3.ticket_hidemenu_force'] = 'Tickets3 "Nicht in Menüs anzeigen"';
$_lang['setting_tickets3.ticket_hidemenu_force_desc'] = 'Voreinstellung des Parameters "Nicht in Menüs anzeigen" für '
    . 'Tickets3.';
$_lang['setting_tickets3.ticket_show_in_tree_default'] = 'Im Ressourcenbaum anzeigen';
$_lang['setting_tickets3.ticket_show_in_tree_default_desc'] = 'Aktivieren Sie diese Option, damit alle erstellten '
    . 'Tickets3 im Ressourcenbaum sichtbar sind.';
$_lang['setting_tickets3.section_content_default'] = 'Standard-Inhalt für neue Ticket-Bereiche';
$_lang['setting_tickets3.section_content_default_desc'] = 'Inhalt eines neuen Ticket-Bereichs. Standardmäßig leer.';

$_lang['setting_tickets3.enable_editor'] = 'Integrierter Editor (Tickets3Editor)';
$_lang['setting_tickets3.enable_editor_desc'] =
    'Diese Einstellung aktiviert den integrierten Vanilla-Editor im Frontend zur komfortablen Bearbeitung von Tickets3 '
        . 'und Kommentaren.';
$_lang['setting_tickets3.mentions'] = '@Erwaehnungen';
$_lang['setting_tickets3.mentions_desc'] = 'Aktiviert Benutzervorschlaege bei Eingabe von @ und Verlinkung von @username in Kommentaren und Tickets.';
$_lang['setting_tickets3.editor_config.ticket'] = 'Einstellungen des Ticket-Editors';
$_lang['setting_tickets3.editor_config.ticket_desc'] = 'JSON-kodiertes Array der Einstellungen für den integrierten '
    . 'Editor (markupSet-Teilmenge: openWith/closeWith, multiline, blockWith, replaceWith mit '
    . '[![label:!:default]!]-Prompts, Tastenkürzel key, onTab).';
$_lang['setting_tickets3.editor_config.comment'] = 'Einstellung des Kommentar-Editors';
$_lang['setting_tickets3.editor_config.comment_desc'] = 'JSON-kodiertes Array der Einstellungen für den integrierten '
    . 'Editor (markupSet-Teilmenge: openWith/closeWith, multiline, blockWith, replaceWith mit '
    . '[![label:!:default]!]-Prompts, Tastenkürzel key, onTab).';

$_lang['setting_tickets3.disable_jevix_default'] = 'Jevix standardmäßig deaktivieren';
$_lang['setting_tickets3.disable_jevix_default_desc'] = 'Diese Einstellung aktiviert oder deaktiviert standardmäßig '
    . 'die Option "Jevix deaktivieren" für neue Tickets3.';
$_lang['setting_tickets3.process_tags_default'] = 'Tags standardmäßig ausführen';
$_lang['setting_tickets3.process_tags_default_desc'] =
    'Diese Einstellung aktiviert oder deaktiviert standardmäßig die Option "MODX-Tags ausführen" für neue Tickets3.';
$_lang['setting_tickets3.private_ticket_page'] = 'Redirect zu Ressource bei privaten Tickets3';
$_lang['setting_tickets3.private_ticket_page_desc'] = 'ID einer vorhandenen MODX-Ressource, an die der Benutzer '
    . 'weitergeleitet wird, wenn er nicht über ausreichende Rechte zum Anzeigen des privaten Tickets3 verfügt.';
$_lang['setting_tickets3.unpublished_ticket_page'] = 'Ressource bei unveröffentlichten Tickets3';
$_lang['setting_tickets3.unpublished_ticket_page_desc'] =
    'ID einer vorhandenen MODX-Ressource, die angezeigt wird, '
    . 'wenn ein nicht veröffentlichtes Ticket angefordert wird.';
$_lang['setting_tickets3.ticket_max_cut'] = 'Maximale ungekürzte Textlänge';
$_lang['setting_tickets3.ticket_max_cut_desc'] = 'Die maximale Anzahl von Zeichen ohne Tags, die ohne Kürzung '
    . 'gespeichert werden kann.';


$_lang['setting_tickets3.snippet_prepare_comment'] = 'Snippet für Kommentarverarbeitung';
$_lang['setting_tickets3.snippet_prepare_comment_desc'] = 'Ein spezielles Snippet, das Kommentare verarbeitet. Es '
    . 'überschreibt die Standardverarbeitung und wird direkt in der Klasse "Tickets3" aufgerufen, dementsprechend sind '
    . 'alle Methoden und Variablen dieser Klasse verwendbar.';
$_lang['setting_tickets3.comment_edit_time'] = 'Bearbeitungszeit';
$_lang['setting_tickets3.comment_edit_time_desc'] = 'Zeit in Sekunden, in welcher Kommentare noch bearbeitet werden '
    . 'können.';
$_lang['setting_tickets3.comment_poll_interval'] = 'Intervall der Kommentar-Abfrage';
$_lang['setting_tickets3.comment_poll_interval_desc'] = 'Sekunden zwischen Abfragen neuer Kommentare für angemeldete '
    . 'Besucher. 0 schaltet die Abfrage aus. Die Eigenschaft pollInterval von TicketComments überschreibt diesen Wert.';
$_lang['setting_tickets3.antispam_guest_honeypot'] = 'Honeypot für Gastkommentare';
$_lang['setting_tickets3.antispam_guest_honeypot_desc'] = 'Fügt dem Gastformular ein verstecktes Feld hinzu. '
    . 'Ein ausgefülltes Feld verwirft den Kommentar, ohne ihn zu speichern.';
$_lang['setting_tickets3.antispam_guest_limit'] = 'Limit für Gastkommentare';
$_lang['setting_tickets3.antispam_guest_limit_desc'] = 'Wie viele Gastkommentare eine IP oder Sitzung '
    . 'im Zeitfenster speichern darf. 0 schaltet das Limit aus.';
$_lang['setting_tickets3.antispam_guest_window'] = 'Zeitfenster für Gastkommentare';
$_lang['setting_tickets3.antispam_guest_window_desc'] = 'Zeitfenster des Limits in Sekunden. Standard 600.';
$_lang['setting_tickets3.clear_cache_on_comment_save'] = 'Cache leeren beim Kommentieren';
$_lang['setting_tickets3.clear_cache_on_comment_save_desc'] = 'Mit dieser Einstellung können Sie den Ticket-Cache '
    . 'löschen, wenn Sie mit Kommentaren arbeiten (Erstellen/Bearbeiten/Löschen). Das ist nur notwendig, wenn Sie '
    . 'das Snippet "TicketComments" ungecached aufrufen.';

$_lang['setting_tickets3.mail_from'] = 'Ausgehende Mailadresse';
$_lang['setting_tickets3.mail_from_desc'] = 'Die Adresse zum Senden von E-Mail-Benachrichtigungen. Wenn diese '
    . 'Einstellung nicht ausgefüllt ist, wird die Systemeinstellung "emailsender" verwendet.';
$_lang['setting_tickets3.mail_from_name'] = 'Name des Senders';
$_lang['setting_tickets3.mail_from_name_desc'] = 'Name des Senders aller Benachrichtigungen. Wenn diese Einstellung '
    . 'nicht ausgefüllt ist, wird die Systemeinstellung "site_name" verwendet.';
$_lang['setting_tickets3.mail_queue'] = 'Warteschlange für Benachrichtigungen';
$_lang['setting_tickets3.mail_queue_desc'] = 'Warteschlange für Benachrichtigungen verwenden, oder alle E-Mails '
    . 'gleichzeitig senden? Wenn Sie diese Option aktivieren, muß eine Cron-Datei hinzugefügt werden – "/core/'
    . 'components/tickets3/cron/mail_queue.php"';
$_lang['setting_tickets3.mail_bcc'] = 'Benachrichtigungen für Administratoren';
$_lang['setting_tickets3.mail_bcc_desc'] = 'Geben Sie eine kommaseparierte Liste von Administratoren an (<b>ID</b>), '
    . 'die Benachrichtigungen über neue Tickets3 und Kommentare erhalten sollen.';
$_lang['setting_tickets3.mail_bcc_level'] = 'Level der Benachrichtigung für Administratoren';
$_lang['setting_tickets3.mail_bcc_level_desc'] = 'Es gibt 3 Levels der Administratorenbenachrichtigung: 0 - deaktiviert,'
    . ' 1 - sendet nur Benachrichtigungen über neue Tickets3, 2 - Tickets3 + Kommentare. Empfohlenes Level ist 2. '
    . 'Standard-BCC ist Benutzer-ID 1 (Admin).';

$_lang['setting_tickets3.count_guests'] = 'Seitenansichten von Gästen zählen';
$_lang['setting_tickets3.count_guests_desc'] = 'Wenn diese Option aktiviert ist, werden Seitenaufrufe von allen '
    . 'Website-Besuchern berücksichtigt, nicht nur von autorisierten Benutzern. Beachten Sie, dass die Anzahl der '
    . 'Aufrufe bei dieser Einstellung relativ einfach zu fälschen ist.';

$_lang['setting_tickets3.section_id_as_alias'] = 'ID des Bereichs als Alias verwenden';
$_lang['setting_tickets3.section_id_as_alias_desc'] = 'Wenn aktiv, erhält ein neuer Bereich seine ID als Alias statt '
    . 'eines generierten Namens.';
$_lang['setting_tickets3.ticket_id_as_alias'] = 'ID des Tickets3 als Alias verwenden';
$_lang['setting_tickets3.ticket_id_as_alias_desc'] = 'Diese Einstellung muss manuell angelegt werden. Existiert der '
    . 'Schlüssel, nutzen neue Bereiche die alte URI-Vorlage: %id oder %alias, danach / wenn '
    . 'tickets3.ticket_isfolder_force aktiv ist, sonst %ext.';

$_lang['setting_mgr_tree_icon_ticket'] = 'Icon für Tickets3';
$_lang['setting_mgr_tree_icon_ticket_desc'] = 'Icon für Tickets3 im Ressourcenbaum';
$_lang['setting_mgr_tree_icon_tickets3section'] = 'Icon für Ticket-Bereiche';
$_lang['setting_mgr_tree_icon_tickets3section_desc'] = 'Icon für Ticket-Bereiche im Ressourcenbaum';

$_lang['setting_tickets3.source_default'] = 'Medienquelle für Tickets3';
$_lang['setting_tickets3.source_default_desc'] = 'Medienquelle festlegen, welche bei Tickets3 für den Upload von '
    . 'Dateien verwendet wird.';

$_lang['tickets3.source_thumbnails_desc'] = 'JSON-codiertes Array von Optionen für die Erstellung von Vorschaubildern';
$_lang['tickets3.source_maxUploadWidth_desc'] = 'Maximale Breite von Bildern für den Upload. Alle Bilder die größer '
    . 'sind, werden passend skaliert.';
$_lang['tickets3.source_maxUploadHeight_desc'] = 'Maximale Höhe von Bildern für den Upload. Alle Bilder die größer '
    . 'sind, werden passend skaliert.';
$_lang['tickets3.source_maxUploadSize_desc'] = 'Maximale Dateigöße für den Upload (in Bytes)';
$_lang['tickets3.source_imageNameType_desc'] = 'Dieser Parameter gibt an, wie eine Datei nach dem Upload umbenannt '
    . 'wird. Hash – Erzeugung eines eindeutigen Namens abhängig vom Inhalt der Datei. Friendly - Erzeugung des '
    . 'Namens durch den Algorithmus der friendly URLs der Webseite (wird von Systemeinstellungen gesteuert).';


$_lang['setting_tickets3.max_files_upload'] = 'Maximale Datei-Uploads';
$_lang['setting_tickets3.max_files_upload_desc'] = 'Maximale Anzahl von Dateien, die der aktuelle Benutzer hochladen '
    . 'darf. 0 - unbegrenzt.';
$_lang['setting_tickets3.auto_introtext'] = 'Introtext des Tickets3 automatisch füllen';
$_lang['setting_tickets3.auto_introtext_desc'] = 'Falls aktiv, wird ein leerer Introtext aus dem Ticket-Inhalt erzeugt '
    . '(Text vor &lt;cut/&gt; oder der gesamte Inhalt).';
$_lang['setting_tickets3.autocut_text_length'] = 'Automatische Kürzungslänge für Introtext';
$_lang['setting_tickets3.autocut_text_length_desc'] = 'Wirkt zusammen mit tickets3.auto_introtext. Enthält der Inhalt '
    . 'kein &lt;cut/&gt;-Tag, wird ein leerer Introtext mit den ersten N Zeichen gefüllt, und ein Frontend-Ticket '
    . 'länger als tickets3.ticket_max_cut wird ohne cut gespeichert. 0 lässt das cut-Tag verpflichtend.';

$_lang['setting_tickets3.rating_ticket_default'] = 'Punkte für ein Ticket';
$_lang['setting_tickets3.rating_ticket_default_desc'] = 'Autorenpunkte für ein neues Ticket. Standard ist 10.';
$_lang['setting_tickets3.rating_comment_default'] = 'Punkte für einen Kommentar';
$_lang['setting_tickets3.rating_comment_default_desc'] = 'Autorenpunkte für einen neuen Kommentar. Standard ist 1.';
$_lang['setting_tickets3.rating_view_default'] = 'Punkte für einen Aufruf';
$_lang['setting_tickets3.rating_view_default_desc'] = 'Autorenpunkte für einen Ticket-Aufruf. Standard ist 0.1.';
$_lang['setting_tickets3.rating_vote_ticket_default'] = 'Punkte für eine Ticket-Stimme';
$_lang['setting_tickets3.rating_vote_ticket_default_desc'] = 'Autorenpunkte, wenn für das Ticket gestimmt wird. '
    . 'Standard ist 1.';
$_lang['setting_tickets3.rating_vote_comment_default'] = 'Punkte für eine Kommentar-Stimme';
$_lang['setting_tickets3.rating_vote_comment_default_desc'] = 'Autorenpunkte, wenn für den Kommentar gestimmt wird. '
    . 'Standard ist 0.2.';
$_lang['setting_tickets3.rating_star_ticket_default'] = 'Punkte für ein Favoriten-Ticket';
$_lang['setting_tickets3.rating_star_ticket_default_desc'] = 'Autorenpunkte, wenn das Ticket zu den Favoriten '
    . 'hinzugefügt wird. Standard ist 3.';
$_lang['setting_tickets3.rating_star_comment_default'] = 'Punkte für einen Favoriten-Kommentar';
$_lang['setting_tickets3.rating_star_comment_default_desc'] = 'Autorenpunkte, wenn der Kommentar zu den Favoriten '
    . 'hinzugefügt wird. Standard ist 0.6.';

$_lang['setting_tickets3.gallery3x_sync'] = 'Dateien mit Gallery3x synchronisieren';
$_lang['setting_tickets3.gallery3x_sync_desc'] = 'Wenn aktiviert und Gallery3x installiert ist, erscheinen Ticket- und '
    . 'Kommentar-Dateien in der Ticket-Galerie. Bilder gehen nach gallery3x_files, andere Dateien nach '
    . 'gallery3x_attachments. Löschen in der Formularansicht deaktiviert den Gallery3x-Eintrag. Standardmäßig aus.';
