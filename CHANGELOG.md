# Changelog

All notable changes to `php-client` will be documented in this file.

## v1.1.0 - 2026-12-01

### Added

- **Bot filtering:** `trackVisitor()` no longer sends visitors whose user agent belongs to a bot, crawler, headless browser or HTTP library (e.g. curl), and returns an empty array for them. It uses `matomo/device-detector` with the same rules as the SimpleStats backend and fails open: a missing user agent or a failing detection still sends the visitor.
- **File cache for the detector rules:** the parsed rules are kept as small PHP files in a private per-user directory of the system temp dir, so they are not parsed again in every request (OPcache keeps them in memory). The new `bot_detection_cache` option replaces it with your own `DeviceDetector\Cache\CacheInterface`.
- **Shared tracking rules** in `SimpleStatsIo\PhpClient\Rules` (visitor hash, host, page path, page view rules, tracking codes, subscription interval, bot detection), used by the SimpleStats backend and the Laravel client as well.

### Fixed

- Hosts are lowercased with `mb_strtolower`, so non-ASCII hosts compare correctly.
- An array value in the query string (e.g. `?utm_source[]=x`) no longer throws.

### Upgrade notes

- New dependency: `matomo/device-detector ^6.5`.

### What's Changed

* Bump actions/checkout from 6 to 7 by @dependabot[bot] in https://github.com/simplestats-io/php-client/pull/5

**Full Changelog**: https://github.com/simplestats-io/php-client/compare/v1.0.2...v1.1.0

## v1.0.2 - 2026-06-02

### What's Changed

* fixed own domain referer bug
* Bump dependabot/fetch-metadata from 3.0.0 to 3.1.0 by @dependabot[bot] in https://github.com/simplestats-io/php-client/pull/4

**Full Changelog**: https://github.com/simplestats-io/php-client/compare/v1.0.1...v1.0.2

## v1.0.1 - 2026-04-12

### What's Changed

* payload naming fix
* Bump dependabot/fetch-metadata from 2.5.0 to 3.0.0 by @dependabot in https://github.com/simplestats-io/php-client/pull/3
* Bump ramsey/composer-install from 3 to 4 by @dependabot in https://github.com/simplestats-io/php-client/pull/2

**Full Changelog**: https://github.com/simplestats-io/php-client/compare/v.1.0.0...v1.0.1

## v1.0.0 - 2026-03-10

### Initial Release

* SimpleStats PHP client package
