--------------------
Tickets3
--------------------
Author: Vasiliy Naumkin <bezumkin@yandex.ru>
MODX 3 port and maintenance: Ivan Bochkarev <ivanx86@gmail.com>
Maintainer: modx-pro
Contributors: see https://github.com/modx-pro/Tickets3/graphs/contributors
--------------------

Blogging and comments system for MODX Revolution 3: ticket sections,
front-end ticket forms, threaded or flat comments, voting, favorites,
author subscriptions, file uploads and author ratings.

Several TicketForm or TicketComments calls on one page keep unique form ids.
The first call keeps ticket-editor and comment-editor. Later calls add -2, -3,
or the &instance suffix. Site scripts bound to those legacy ids still match
the first form. Update customized form chunks to pass {$id_suffix} into ids.
Upload wrappers use data-upload-* inside the form and no longer expose ticket-files-* ids.
MODX copies one snippet result into every identical tag, so a second call on
the same page must differ by at least one property, for example &instance=`2`.
Pending uploads stay with the form that uploaded them.
File lists sort by TicketFile.rank so MySQL 8 does not drop the query on the reserved word RANK.
After a draft save the first form reopens with tid. A later form uses tid-2, or tid plus the instance suffix.
TicketComments can poll for new comments. Empty &pollInterval= uses tickets3.comment_poll_interval. Both default to 0.
Guest comments can use a honeypot and a rate limit. Both stay off until tickets3.antispam_guest_honeypot or tickets3.antispam_guest_limit is enabled.

Documentation: https://docs.modx.pro/components/tickets3/
Package:       https://modstore.pro/packages/users/tickets3
Repository:    https://github.com/modx-pro/Tickets3
Issues:        https://github.com/modx-pro/Tickets3/issues

Requires MODX Revolution 3.2+, PHP 8.2+, pdoTools3 and the Jevix snippet.
Licensed under GPL-2.0. See license.txt in this directory.
