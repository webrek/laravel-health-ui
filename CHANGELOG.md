# Changelog

All notable changes to `webrek/laravel-health-ui` are documented here. The
format follows [Keep a Changelog](https://keepachangelog.com/en/1.0.0/), and the
project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Security and upgrade requirements
- Public HTML and JSON expose only overall status. Request `?details=1` and authorize the configured `viewHealthDetails` Gate to obtain individual checks, messages and metadata. The CLI and `HealthReport::toArray()` keep the detailed format.
- Default report cache TTL is now five seconds; published configurations retain their explicit setting. See [the upgrade guide](docs/upgrading-public-health.md).

## [1.2.0] - 2026-06-16

### Added

- Laravel 13 support. The package now installs on Laravel 12 and 13 (PHP 8.2+).

## [1.1.0] - 2026-06-07

### Added

- Four new built-in checks: `queue_failed_jobs` (failed-jobs backlog),
  `schedule` (scheduler heartbeat freshness), `migrations` (pending migrations)
  and `certificates` (TLS certificate expiry per host).

## [1.0.0] - 2026-06-07

### Added

- `HealthChecker` that runs registered checks, times them, catches failures and
  aggregates an overall status, with optional result caching.
- Built-in checks: database, cache, disk space, debug mode and HTTP endpoints.
- `Check` contract, `Result` and `HealthReport` value objects, and a `Status`
  enum (operational / degraded / down).
- A health route serving JSON (200 / 503) for uptime monitors and an HTML status
  page.
- `health:check` artisan command with a non-zero exit on failure.
- Publishable config and views.
