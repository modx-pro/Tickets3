# Tickets3 — Tickets for MODX Revolution 3

[![CI](https://github.com/modx-pro/Tickets3/actions/workflows/ci.yml/badge.svg)](https://github.com/modx-pro/Tickets3/actions/workflows/ci.yml)
[![Tests](https://github.com/modx-pro/Tickets3/actions/workflows/tests.yml/badge.svg)](https://github.com/modx-pro/Tickets3/actions/workflows/tests.yml)
[![Code coverage](https://img.shields.io/codecov/c/github/modx-pro/Tickets3)](https://codecov.io/github/modx-pro/Tickets3)
[![PHP versions](https://img.shields.io/badge/php-8.2%20%7C%208.3-777BB4)](https://github.com/modx-pro/Tickets3/actions/workflows/tests.yml)
[![MODX](https://img.shields.io/badge/MODX-3.2%2B-10243E)](https://modx.com/)
[![License: GPL-2.0](https://img.shields.io/badge/license-GPL%202.0-green)](LICENSE)

Tickets is a blogging system with threaded comments for [MODX Revolution](https://modx.com/) 3. It publishes user pages (tickets) in dedicated sections and adds front-end ticket forms, tree or flat comment threads, voting, favorites (stars), author subscriptions, file uploads with image descriptions, email notifications and author ratings.

This is the MODX 3 line of the extra. The MODX 2 line lives in
[modx-pro/Tickets](https://github.com/modx-pro/Tickets).

The package keeps the name `Tickets`, the namespace `tickets` and the
`modx_tickets_*` tables, so existing 1.x installations upgrade in place;
the version starts at **2.0.0-pl**. Table schemas are identical between
the lines (`_build/ci-check-schema-parity.php`), and the upgrade resolver
migrates legacy `class_key`/`class` values.

## Requirements

- **MODX Revolution 3.2+** (minimum supported 3.2.0; CI installs 3.2.4-pl, the `3.x` development branch is verified locally)
- **PHP 8.2+**
- [pdoTools3](https://github.com/modx-pro/pdoTools3) for MODX 3
- Jevix snippet (MODX 3 build) — required to save comments (fail-closed)
- Optional: a MODX 3-compatible FormIt for `&validate` support

## FormIt and Gallery3x

- **FormIt** stays optional: with a MODX 3-compatible FormIt installed,
  `&validate` works as before; without it the ticket save logs a warning
  and skips validation instead of failing.
- **ms2Gallery** has no MODX 3 release, so its file sync is removed on
  this line. **Gallery3x** is its successor for resource galleries.
  Tickets files remain in their own media source (`Tickets Files`) and
  are fully usable through the `file`, `thumb`, `url` chunk placeholders.
  Tickets does not write into Gallery3x tables: its sync API is not
  documented and its package source is not publicly available. A
  Gallery3x sync will be added once that is obtainable; legacy ms2Gallery
  galleries can be imported with Gallery3x's own CLI importer.

## Installation

1. Download `tickets-*.transport.zip` from
   [GitHub Releases](https://github.com/modx-pro/Tickets3/releases) and
   install it in the manager: **Extras → Installer**.
2. Clear the MODX cache.
3. Create a Tickets section in the tree, set up permissions, then place
   the snippets on templates/resources.

Upgrading from Tickets 1.x on MODX 2: upgrade MODX itself to 3.x first,
then install this package over the old extra.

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

## Development and tests

Unit tests need no MODX or database:

```bash
cd core/components/tickets
composer install
composer test
```

Full MODX 3 verification (build + install on MODX 3.2.4, all HTTP and
in-process smokes, cron, data-upgrade) runs in
`.github/workflows/ci.yml`; the same flow is available locally through
the Docker stand:

```bash
_build/local-ci/run.sh          # MODX 3.2.4 release zip
_build/local-ci/run-modx33.sh    # MODX 3.x branch, built from source
```

Both reuse the cached image/composer vendor and take a few minutes.
Run them before pushing: GitHub then only sees green commits.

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

## License

GPL-2.0. See [`LICENSE`](LICENSE) (also
[`core/components/tickets/docs/license.txt`](core/components/tickets/docs/license.txt)).
