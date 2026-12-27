<p align="center">
  <img src="docs/images/readme-banner.svg" width="1280" alt="Tickets3 — blogging, helpdesk and community system for MODX 3">
</p>

<p align="center">
  <a href="https://github.com/modx-pro/Tickets3/actions/workflows/ci.yml"><img src="https://github.com/modx-pro/Tickets3/actions/workflows/ci.yml/badge.svg" alt="CI"></a>
  <a href="https://github.com/modx-pro/Tickets3/actions/workflows/tests.yml"><img src="https://github.com/modx-pro/Tickets3/actions/workflows/tests.yml/badge.svg" alt="Tests"></a>
  <a href="https://codecov.io/github/modx-pro/Tickets3"><img src="https://img.shields.io/codecov/c/github/modx-pro/Tickets3" alt="Code coverage"></a>
  <a href="https://www.php.net/"><img src="https://img.shields.io/badge/PHP-8.2%20%7C%208.3-777BB4" alt="PHP 8.2 | 8.3"></a>
  <a href="https://modx.com/"><img src="https://img.shields.io/badge/MODX-3.2%2B-10243E" alt="MODX 3.2+"></a>
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-GPL--2.0-green" alt="License: GPL-2.0"></a>
</p>

<p align="center">
  <b>English</b> | <a href="README.ru.md">Русский</a>
</p>

<p align="center">
  <a href="https://docs.modx.pro/components/tickets3/">Documentation</a> ·
  <a href="https://github.com/modx-pro/Tickets3/issues">Issues</a> ·
  <a href="core/components/tickets3/docs/changelog.txt">Changelog</a> ·
  <a href="https://github.com/modx-pro/Tickets3/releases">Releases</a>
</p>

Tickets3 is the MODX Revolution 3 line of the Tickets extra: a blogging,
helpdesk and community system built on MODX resources. Turn any MODX 3 site
into a ticket board with front-end publishing, threaded comments, voting,
favorites, subscriptions, file uploads and email notifications.

> The package keeps the `Tickets3` name, the `tickets3` namespace and the
> `modx_tickets3_*` tables, so existing 1.x installations upgrade in place.
> The version starts at **2.0.0-pl**, the schema is identical between the
> lines, and the upgrade resolver migrates legacy `class_key`/`class` values.

## Features

- **Native MODX 3 architecture** — namespaced model `tickets3\Model`, PSR-4
  processors under `Tickets3\Processors`, MODX 3 media sources and events.
- **Blog or helpdesk in one extra** — sections and tickets are resource
  classes with their own manager UI, forms and permissions.
- **Conversations that scale** — tree or flat comments, many threads per
  page, guest comments where enabled, moderation tools and email digests.
- **Engagement built in** — voting, stars (favorites), author ratings and
  subscriptions.
- **pdoTools3 / Fenom ready** — listings render through the Fenom-first
  pipeline while legacy MODX tags keep working.
- **Upgrade path from 1.x** — same tables and namespace; verified against a
  real MODX 2 dump.

## Quick start

```text
[[!getTickets3Sections? &tpl=`tpl.Tickets3.sections.row`]]
[[!getTickets3? &parents=`5` &tpl=`tpl.Tickets3.ticket.list.row`]]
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
| `getTickets3` | Ticket list, usually via `pdoPage` |
| `getTickets3Sections` | Ticket sections list |
| `getComments` | Comments list |
| `getStars` | Favorite (starred) tickets |
| `subscribeAuthor` | Subscribe/unsubscribe to an author |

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

1. Download `tickets3-*.transport.zip` from
   [GitHub Releases](https://github.com/modx-pro/Tickets3/releases) and
   install it in the manager: **Extras → Installer**.
2. Clear the MODX cache.
3. Create a Tickets3 section in the tree, set up permissions, then place
   the snippets on templates/resources.

### Upgrading from Tickets3 1.x (MODX 2)

Upgrade the site to MODX 3 first, then install this package over the old
extra. Tables and namespace are unchanged; the resolver migrates legacy
class values and keeps the existing content, comments, votes and files.

## FormIt and Gallery3x

- **FormIt** stays optional (see Requirements).
- **ms2Gallery** has no MODX 3 release, so its file sync is removed on this
  line. **Gallery3x** is its successor for resource galleries. Tickets3 files
  remain in their own media source (`Tickets3 Files`) and are usable through
  the `file`, `thumb`, `url` chunk placeholders. Optional sync is controlled
  by `tickets3.gallery3x_sync` (off by default). When the setting is on and
  Gallery3x tables exist, ticket and comment files are written into the
  ticket gallery: images to `gallery3x_files`, other files to
  `gallery3x_attachments`, with `source_id` pointing at the Tickets3 source.
  Deleting a file in the form sets the Gallery3x row `active=0`; restoring
  it sets `active=1`. Without Gallery3x the setting is ignored. Legacy
  ms2Gallery galleries can be imported with Gallery3x's own CLI importer.

## Development and tests

Unit tests need no MODX or database:

```bash
cd core/components/tickets3
composer install
composer test
```

Static analysis (PHPStan, baseline mode):

```bash
cd core/components/tickets3
composer phpstan
```

Full MODX 3 verification (build + install on MODX 3.2.4, HTTP/in-process
smokes, cron, data-upgrade) runs in `.github/workflows/ci.yml`. The same
flow is available locally through the Docker stand:

```bash
_build/local-ci/run.sh          # MODX 3.2.4 release zip
_build/local-ci/run-modx33.sh    # MODX 3.x branch, built from source
```

## Repository structure

```text
_build/                          transport build scripts, properties, resolvers, fixtures
assets/components/tickets3/       web and manager JS/CSS
core/components/tickets3/
  controllers/                   manager controllers
  cron/                          mail queue, rating rebuild, vote cleanup
  elements/                      chunks, plugin, snippets, templates
  lexicon/                       en, ru, uk, de
  model/                         xPDO classes and schema (tickets3\Model)
  processors/                    mgr and web processors (Tickets3\Processors\*)
  tests/                         PHPUnit unit tests
```

## Links

- Repository: https://github.com/modx-pro/Tickets3
- Documentation: https://docs.modx.pro/components/tickets3/
- Issues: https://github.com/modx-pro/Tickets3/issues
- Changelog: [`core/components/tickets3/docs/changelog.txt`](core/components/tickets3/docs/changelog.txt)

## Credits

Tickets3 was created by [Vasiliy Naumkin](https://github.com/bezumkin) and is
maintained for MODX 3 by [Ivan Bochkarev](https://github.com/ibochkarev).
Thanks to the community contributors who shaped it over the years.

## License

GPL-2.0. See [`LICENSE`](LICENSE) (also
[`core/components/tickets3/docs/license.txt`](core/components/tickets3/docs/license.txt)).
