# Changelog

All notable changes to `larascope/agent` are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/) and this package adheres to
[Semantic Versioning](https://semver.org/).

## [Unreleased]

## [1.0.0]

### Added
- Token-secured, read-only monitoring endpoints under `/larascope/*`:
  `capabilities`, `health`, `pulse`, `stats`, `connections`, `logs`, `security`.
- Capability detection via Composer (Pulse, Telescope, Horizon, Filament,
  Sanctum, Fortify, Scout, Nightwatch, spatie/laravel-health, Sentry, Livewire,
  Inertia) — works without a database.
- Live Laravel Pulse reading (top exceptions / slow queries / slow requests)
  when Pulse is installed; log-based fallback otherwise.
- Configurable entity stats and per-channel log monitoring (`logs?file=`).
- Per-IP / connection monitoring from an access or security log.
- Security audit (APP_DEBUG, APP_KEY, exposed `.env`, HTTPS, secure cookies,
  writable storage, failed-login spikes) with a score.
- Secret redaction at the source (passwords, tokens, Bearer/Basic, API keys,
  JWT, Stripe/GitHub/Slack/Google keys, AWS keys, app key).
- Rate limiting, optional HTTPS enforcement, optional IP allowlist.
- `larascope:token` artisan command.
