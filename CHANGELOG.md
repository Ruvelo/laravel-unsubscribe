# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

## [1.1.0] - 2026-12-28

### Added

- The pages can sit inside your own layout, in your colours, with no views to publish: `UNSUBSCRIBE_LAYOUT` and `UNSUBSCRIBE_SECTION` (or the shared `RUVELO_LAYOUT` and `RUVELO_SECTION`) name your layout and its section, and the `--ruvelo-*` CSS variables carry your colours, font and radius. A layout that fails to render falls back to the pages' own, so an unsubscribe link always works. Without them nothing changes.
- The inline `<style>` carries your CSP nonce (`Vite::useCspNonce()`).

### Changed

- The pages' `<body>` class is `ruvelo-unsubscribe` (was `unsub-page`). Every other class already starts with `unsub-`. Views you published keep working: they carry their own copy of the styles.

## [1.0.1] - 2026-12-26

### Fixed

- The mail listener kept every notification it saw in a static list until the notification was sent or failed. A channel stopped by another listener, or one that threw, never removed its entry, so a long-running queue worker could grow without bound. An entry now also goes as soon as its message is handled, and the list never holds more than 100.

### Added

- CI runs the suite on MySQL 8.4, MariaDB 11 and PostgreSQL 17 as well as SQLite.

## [1.0.0] - 2026-12-04

First release.

### Added

- The `Unsubscribable` trait for Mailables and Notifications, and the `Contracts\Unsubscribable` interface for Notifications: emails on a topic get `List-Unsubscribe` (a signed https link, plus an optional `mailto:`) and `List-Unsubscribe-Post: List-Unsubscribe=One-Click`, as RFC 8058 describes and Gmail and Yahoo require of bulk senders.
- Emails are skipped for anyone who unsubscribed from their topic or from all: Notifications before the mail channel runs (by notifiable model and address), Mailables as they're sent (by address, dropping only the unsubscribed recipients).
- A one-click endpoint that unsubscribes on POST with no session, cookies or CSRF token and answers without a redirect; GET only asks for confirmation, so link scanners unsubscribe nobody.
- An email preferences page behind a signed link: a switch per topic, required topics locked on, "Unsubscribe from all" and "Subscribe again".
- Topics in config (`label`, `description`, `required`) or `Unsubscribe::topics()`; required topics get no headers and are never skipped. `classes` gives a topic to classes you can't edit.
- `<x-unsubscribe::footer />`, `unsubscribe_url()` and `unsubscribe_preferences_url()` for email templates: links are made for the recipient as the email is sent.
- Recipients by notifiable model and/or SHA-256 hash of the address; plain addresses are never stored or put in links.
- `Unsubscribed` and `Resubscribed` events; `unsubscribe:list` and `unsubscribe:import` commands; an optional global "all marketing" switch read from a model attribute.
- Links signed over path and query, upgraded to https (`force_https`), carrying the email's locale. Pages in English, French, Spanish and German, light and dark, with no JavaScript.
- The PHP API (`Unsubscribe::isUnsubscribed()`, `unsubscribe()`, `resubscribe()`, `update()`, `preferences()`, `url()`, `preferencesUrl()`, `headers()`, …), `UnknownTopic`, `RequiredTopic` and `InvalidTopic` exceptions, and `Suppression::factory()` for tests in host apps.
- Laravel Boost guidelines in `resources/boost/guidelines/core.blade.php`.

[Unreleased]: https://github.com/Ruvelo/laravel-unsubscribe/compare/v1.1.0...HEAD
[1.1.0]: https://github.com/Ruvelo/laravel-unsubscribe/compare/v1.0.1...v1.1.0
[1.0.1]: https://github.com/Ruvelo/laravel-unsubscribe/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/Ruvelo/laravel-unsubscribe/releases/tag/v1.0.0
