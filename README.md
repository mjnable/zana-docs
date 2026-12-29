# Zana documentation

> **These pages document Zana 2.46, the latest release.** Each minor
> version has its own branch, e.g. [`2.45`](https://github.com/mjnable/zana-docs/tree/2.45).

Zana is a modular PHP framework for business applications. You build an
application from **modules**: self-contained features with their own
domain, use cases, persistence and presentations. Zana gives them:

- **A strict container:** it validates the whole application at startup.
- **One scope per unit of work:** a container scope for every HTTP request,
  console command and queue job.
- **Standard interfaces:** PSR-3, 7, 11, 14, 15, 16 and 17.
- **Tools that keep modules apart:** contracts between modules, and
  architecture tests that enforce the boundaries.

Zana 2 requires PHP 8.5 or later. **Status:** `2.46.0`, released on
2026-12-29: SMS through a provider your application chooses, and `.env` values that stay in their own application on WAMP. See the [release notes](release-notes.md).

## Start here

- **[Getting started](getting-started.md):** build a small application with
  one module, HTTP, a console command and a test, in about ten minutes. For a
  website, `composer create-project mj-zana/skeleton-web` (2.3); for a JSON
  API, `composer create-project mj-zana/skeleton-api` (2.9).
- **[The module cookbook](cookbook/modules.md):** grow it into a real
  application, with layers, persistence, events, contracts between modules
  and testing by layer.
- **[A company website](cookbook/website.md):** pages in two languages, a
  contact form, security headers and deployment checks (2.1).
- **[A back office](cookbook/back-office.md):** staff edit the content in
  every language, with sign-in, previews, history and images (2.2).
- **[Recipes for content sites](cookbook/recipes.md):** a sitemap, a feed
  and translated content (2.2).
- **[Deployment](deployment.md):** a VPS or shared hosting, with or without
  SSH, `release:build` (2.3, in the console package since 2.5), and the
  configuration cache (2.4).
- **[Working with AI coding agents](ai-agents.md):** `AGENTS.md`, and the
  `inspect` and `check` commands, so agents follow the application's rules
  (2.7), and a walkthrough that builds an API with the generators (2.8).
  Agents read [`llms.txt`](llms.txt), the index of these pages.
- **[The UI/UX standard](standards/ui-ux.md):** one design standard for
  every Zana application, its design tokens, and a checklist that people and
  AI agents follow before they ship a screen (2.42).
- **[The guides](guides/README.md):** one per package, each with a tested
  example.
- **[Upgrading from 1.x](upgrading.md)** and the
  **[release notes](release-notes.md).**
- **[Contributing](contributing.md).**

## The packages

| Area | Packages |
|---|---|
| Foundation | [container](guides/container.md), [core](guides/core.md), [configuration](guides/configuration.md), [logging](guides/logging.md), [events](guides/events.md) |
| Delivery | [http](guides/http.md), [routing](guides/routing.md), [console](guides/console.md), [security](guides/security.md), [view, view-twig and view-markdown](guides/view.md), [translation](guides/translation.md), [session](guides/session.md) |
| Business logic | [ddd](guides/ddd.md), [mediator](guides/mediator.md), [validation](guides/validation.md), [serialization](guides/serialization.md) |
| Infrastructure | [database](guides/database.md), [cache](guides/cache.md), [filesystem](guides/filesystem.md), [queue](guides/queue.md), [outbox](guides/outbox.md), [idempotency](guides/idempotency.md), [communication](guides/communication.md), [media](guides/media.md), [scheduler](guides/scheduler.md), [audit](guides/audit.md) |
| Tooling | [testing](guides/testing.md), [maker](guides/maker.md) |

Each is installed as `mj-zana/<name>`; the source is on GitHub as
`mjnable/zana-<name>`.

## Tested documentation

Every code sample on these pages comes from a runnable file in
[`examples/`](examples). The test suite installs the released packages from
Packagist and checks that:

- every embedded block matches its file;
- every example prints the output the page shows;
- the example applications pass their own tests.

```
composer install
composer test
```
