# Tickets3

[![CI](https://github.com/modx-pro/Tickets3/actions/workflows/ci.yml/badge.svg)](https://github.com/modx-pro/Tickets3/actions/workflows/ci.yml)
[![Tests](https://github.com/modx-pro/Tickets3/actions/workflows/tests.yml/badge.svg)](https://github.com/modx-pro/Tickets3/actions/workflows/tests.yml)
[![Code coverage](https://img.shields.io/codecov/c/github/modx-pro/Tickets3)](https://codecov.io/github/modx-pro/Tickets3)
[![PHP](https://img.shields.io/badge/php-8.2%20%7C%208.3-777BB4)](https://github.com/modx-pro/Tickets3/actions/workflows/tests.yml)
[![MODX](https://img.shields.io/badge/MODX-3.2%2B-10243E)](https://modx.com/)
[![License: GPL-2.0](https://img.shields.io/badge/license-GPL%202.0-green)](LICENSE)

**Tickets3** is the MODX Revolution 3 line of the Tickets extra: a blogging,
helpdesk and community system built on top of MODX resources. It turns any
MODX 3 site into a ticket board with front-end publishing, threaded comments,
voting, favorites, subscriptions, file uploads and email notifications.

The MODX 2 line lives in [modx-pro/Tickets](https://github.com/modx-pro/Tickets).

> The package keeps the name `Tickets`, the namespace `tickets` and the
> `modx_tickets_*` tables, so existing 1.x installations upgrade in place.
> The version starts at **2.0.0-pl**, the schema is identical between the
> lines, and the upgrade resolver migrates legacy `class_key`/`class` values.

## Why Tickets3

- **Native MODX 3 architecture** — namespaced model `tickets\Model`, PSR-4
  processors under `Tickets\Processors`, MODX 3 media sources and events.
- **Blog or helpdesk in one extra** — sections and tickets are resource
  classes with their own manager UI, forms and permissions.
- **Conversations that scale** — tree or flat comments, many threads per
  page, guest comments where enabled, moderation tools and email digests.
- **Engagement built in** — voting, stars, author ratings and subscriptions.
- **pdoTools3 / Fenom ready** — listings render through the Fenom-first
  pipeline while legacy MODX tags keep working.
- **Upgrade path from 1.x** — same tables and namespace; verified against a
  real MODX 2 dump.

## Features

- Ticket sections and tickets as resource classes with a manager UI:
  custom forms, tabs, comment counters, trash cleanup.
- Front-end ticket create/edit via `TicketForm`, with permissions,
  preview and JS events `tickets_before_ticket_*`.
- Comments via `TicketComments`: threaded tree or flat list
  (`&tree=0` with `limit`/`offset` pagination), several threads on one
  page, guest comments where enabled.
- Comment text is sanitized through Jevix; without it the save is refused
  (fail-closed). The original text is stored in `raw`.
- Voting and stars (favorites), author subscriptions
  (`subscribeAuthor`), author rating with configurable weights.
- File and image uploads on tickets and comments, image descriptions,
  delete/sort permissions enforced on the front-end.
- Email notifications to authors, reply targets and subscribers, BCC for
  administrators, optional mail queue with cron.
- Cache-friendly listings through pdoTools3; optimized `TicketLatest`
  feed, batched views and new-comment counters.
- Lexicons: en, ru, uk, de.

## Requirements

| Component | Minimum | Tested |
|---|---|---|
| MODX Revolution | 3.2.0 | 3.2.4-pl (CI), 3.x branch (local stand) |
| PHP | 8.2 | 8.2, 8.3 |
| pdoTools | pdoTools3 | latest `main` |
| Jevix | MODX 3 build | `modx-pro/modx-jevix` `fix/modx3-support` |

Jevix is required to save comments (fail-closed). FormIt is optional: with a
MODX 3-compatible FormIt installed, `&validate` works; without it the save
logs a warning and skips validation.

## Installation

1. Download `tickets-*.transport.zip` from
   [GitHub Releases](https://github.com/modx-pro/Tickets3/releases) and
   install it in the manager: **Extras → Installer**.
2. Clear the MODX cache.
3. Create a Tickets section in the tree, set up permissions, then place
   the snippets on templates/resources.

### Upgrading from Tickets 1.x (MODX 2)

Upgrade the site to MODX 3 first, then install this package over the old
extra. Tables and namespace are unchanged; the resolver migrates legacy
class values and keeps the existing content, comments, votes and files.

## Quick start

```text
[[!getTicketsSections? &tpl=`tpl.Tickets.sections.row`]]
[[!getTickets? &parents=`5` &tpl=`tpl.Tickets.ticket.list.row`]]
[[!TicketComments? &allowGuest=`1`]]
```

`TicketForm` creates and edits tickets on the front-end, `TicketLatest`
renders the newest tickets or comments, `TicketMeta` outputs the meta block
(files, stars, counters), `getComments` and `getStars` power archive and
favorite pages, and `subscribeAuthor` renders the author subscription
control.

## Snippets

| Snippet | Purpose |
|---|---|
| `TicketForm` | Create/edit a ticket on the front-end |
| `TicketComments` | Threaded or flat comments for a ticket/resource |
| `TicketLatest` | Latest tickets or comments feed |
| `TicketMeta` | Ticket meta block (files, stars, counters) |
| `getTickets` | Ticket list, usually via `pdoPage` |
| `getTicketsSections` | Ticket sections list |
| `getComments` | Comments list |
| `getStars` | Favorite (starred) tickets |
| `subscribeAuthor` | Subscribe/unsubscribe to an author |

## FormIt and Gallery3x

- **FormIt** stays optional (see Requirements).
- **ms2Gallery** has no MODX 3 release, so its file sync is removed on this
  line. **Gallery3x** is its successor for resource galleries. Tickets files
  remain in their own media source (`Tickets Files`) and are usable through
  the `file`, `thumb`, `url` chunk placeholders. Optional sync is controlled
  by `tickets.gallery3x_sync` (off by default). When the setting is on and
  Gallery3x tables exist, ticket and comment files are written into the
  ticket gallery: images to `gallery3x_files`, other files to
  `gallery3x_attachments`, with `source_id` pointing at the Tickets source.
  Deleting a file in the form sets the Gallery3x row `active=0`; restoring
  it sets `active=1`. Without Gallery3x the setting is ignored. Legacy
  ms2Gallery galleries can be imported with Gallery3x's own CLI importer.

## Development and tests

Unit tests need no MODX or database:

```bash
cd core/components/tickets
composer install
composer test
```

Static analysis (PHPStan, baseline mode):

```bash
cd core/components/tickets
composer phpstan
```

If a change touches a file listed in `phpstan-baseline.neon`, drop the baseline entries that the change closes. See [CONTRIBUTING.md](CONTRIBUTING.md).

To refresh the baseline after intentional fixes or after adding a path in `phpstan.neon` (for example `processors`), regenerate it and review the diff:

```bash
cd core/components/tickets
rm -f phpstan-baseline.neon && printf "parameters:\n    ignoreErrors: []\n" > phpstan-baseline.neon
vendor/bin/phpstan analyse -c phpstan.neon --memory-limit=512M --generate-baseline=phpstan-baseline.neon
```

Full MODX 3 verification (build + install on MODX 3.2.4, HTTP/in-process
smokes, cron, data-upgrade) runs in `.github/workflows/ci.yml`. The same flow
is available locally through the Docker stand:

```bash
_build/local-ci/run.sh          # MODX 3.2.4 release zip
_build/local-ci/run-modx33.sh    # MODX 3.x branch, built from source
```

Both reuse the cached image/composer vendor and take a few minutes. Run them
before pushing: GitHub then only sees green commits.

## Repository structure

```text
_build/                          transport build scripts, properties, resolvers, fixtures
assets/components/tickets/       web and manager JS/CSS
core/components/tickets/
  controllers/                   manager controllers
  cron/                          mail queue, rating rebuild, vote cleanup
  elements/                      chunks, plugin, snippets, templates
  lexicon/                       en, ru, uk, de
  model/                         xPDO classes and schema (tickets\Model)
  processors/                    mgr and web processors (Tickets\Processors\*)
  tests/                         PHPUnit unit tests
```

## Links

- Repository: https://github.com/modx-pro/Tickets3
- MODX 2 line: https://github.com/modx-pro/Tickets
- Documentation: https://docs.modx.pro/components/tickets/
- Issues: https://github.com/modx-pro/Tickets3/issues
- Changelog: [`core/components/tickets/docs/changelog.txt`](core/components/tickets/docs/changelog.txt)
- Port notes: [`SPIKE-MODX3.md`](SPIKE-MODX3.md)

## Credits

Tickets was created by [Vasiliy Naumkin](https://github.com/bezumkin) and is
maintained for MODX 3 by [Ivan Bochkarev](https://github.com/ibochkarev).
Thanks to the community contributors who shaped it over the years:
tolanych, AgelxNash, Vitaly Kireev, Pavel Gvozd, Ilya Utkin and
[everyone else](https://github.com/modx-pro/Tickets3/graphs/contributors).

## License

GPL-2.0. See [`LICENSE`](LICENSE) (also
[`core/components/tickets/docs/license.txt`](core/components/tickets/docs/license.txt)).
