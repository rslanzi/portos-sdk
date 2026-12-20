# Changelog

Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [Unreleased]

## [0.1.0] - 2026-12-19

### Added

- Support widget: new requests with attachments, list with search and state filter, conversation, replies, reopening, unread counter.
- Server-side client for the Portos API v1, with retries and idempotent submissions.
- Resolvers for applications with and without tenants.
- The floating button can be turned off; the host opens the drawer with the `support-open` event and reads unread answers from `support-unread`.
- Redesigned drawer: tabs, state badges, clearer fields and messages.
- Dates can be shown in a configured timezone (`SUPPORT_TIMEZONE`).
- Italian and English texts, validation messages included; the widget follows the application's language unless `support.widget.locale` is set.
- Attachments removed as unsafe are reported as such.

### Changed

- **BREAKING** The package is now `rslanzi/portos-sdk` with namespace `Rslanzi\PortosSdk` (before: `rslanzi/saas-support-sdk`, `Rslanzi\SaasSupportSdk`). Applications that installed it from a folder must require the new name and update their resolvers and `config/support.php`.
- License: MIT.
