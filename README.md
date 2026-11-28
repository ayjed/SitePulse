# SitePulse

**Know when your websites go down.**

Lightweight, self-hosted HTTP and HTTPS website uptime, latency, and incident alerting for independent sites and small engineering teams — built on Laravel, Livewire, and SQLite or MySQL without multi-tenant SaaS bloat.

[![CI](https://github.com/ayjed/SitePulse/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/ayjed/SitePulse/actions/workflows/ci.yml)
[![License: MIT](https://img.shields.io/badge/License-MIT-10b981.svg)](LICENSE)
![PHP 8.3 | 8.4](https://img.shields.io/badge/PHP-8.3%20%7C%208.4-777bb4.svg)
![SQLite WAL & MySQL 8.0](https://img.shields.io/badge/Database-SQLite%20WAL%20%7C%20MySQL%208.0-0f172a.svg)

> [!NOTE]
> **Pre-release development:** SitePulse is currently in **Phase 05 — IN PROGRESS** (`v0.1.0` has not yet been tagged or released). Verified runtime targets are Ubuntu Linux (`PHP 8.3`/`8.4`, SQLite WAL, `MySQL 8.0`); review [Known Limitations](#security-model-and-limitations) before deploying.

![SitePulse desktop dashboard showing synthetic monitor statuses and response times](docs/images/dashboard-desktop.png)

*Desktop dashboard rendered with synthetic demo data (`*.acme.example.test`).*

---

## Why SitePulse

Running uptime checks for a handful of production services should not require third-party telemetry pipelines, Kubernetes clusters, or per-seat SaaS subscriptions. SitePulse gives a single site owner a private monitoring dashboard on a standard PHP 8.3+ server with a one-minute scheduler cron.

## Main Features

- **Single-owner access model:** Private owner-authenticated workspace provisioned via CLI (`php artisan sitepulse:create-owner`) with fail-closed database constraints and no public self-registration.
- **Configurable HTTP/HTTPS monitoring:** Supports `1`, `5`, `10`, `15`, `30`, and `60`-minute intervals, `2–15`-second timeouts, custom expected HTTP status ranges (default `200–299`), pause/resume toggles, and persistent monitor states (`Operational`, `Degraded`, `Down`, `Down · recovering`, `Paused`, `Not checked`).
- **Observed-check uptime and latency trends:** Calculates `24h`, `7d`, and `30d` observed-check uptime and renders recent latency sparklines alongside an accessible tabular breakdown and paginated check history (`30`-day default retention).
- **Consecutive-failure confirmation and incident lifecycle:** Prevents transient single-probe noise from paging immediately, records outage `Open` / `Resolved` timestamps, and dispatches outage/recovery alerts over configured SMTP (`1–5s` bounded timeout).
- **HTTPS certificate inspection:** Evaluates remote TLS certificate expiration windows during HTTP/HTTPS checks and queues certificate warning alerts before expiry (expiration dates are tracked internally and surfaced via warning alerts rather than monitor detail UI fields).
- **Responsive light & dark themes:** Built with Tailwind CSS 4 (`Instrument Sans` and semantic status palettes) adapting automatically to system light or dark color schemes.

## Quick Start (Local Development)

Verify you have PHP `8.3` or `8.4` (with `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `mbstring`, `openssl`, `pdo_sqlite` or `pdo_mysql`, `session`, `tokenizer`, `xml`, and `zip`), Composer `2.x`, Node.js `22+`, and npm.

> [!IMPORTANT]
> **Windows workstation note:** Unsigned DLLs from `windows.php.net` (such as `php_pdo_sqlite.dll`) may be blocked by Windows Smart App Control (`CodeIntegrity 3033`/`3077`/`3118`). Do **not** disable Windows security controls — develop inside WSL2 Ubuntu, Linux, Docker Linux, or a code-signed PHP binary.

```bash
git clone https://github.com/ayjed/SitePulse.git
cd SitePulse

composer install --no-interaction
php -r "require 'vendor/autoload.php'; exit(\App\Support\EnvironmentSetup::prepare(getcwd() ?: '.'));"

npm ci --no-fund
npm run build

php artisan migrate
php artisan sitepulse:create-owner
```

Start the local web UI and test a single scheduler tick:

```bash
php artisan serve
php artisan schedule:run
```

Automated check execution (`SITEPULSE_SCHEDULED_CHECKS_ENABLED`), alert queueing/dispatch (`SITEPULSE_ALERTS_ENABLED`, `SITEPULSE_SCHEDULED_NOTIFICATIONS_ENABLED`), and automated retention pruning (`SITEPULSE_PRUNE_CHECKS_ENABLED`) are **disabled by default** in `.env.example` so fresh installs do not send outbound probes until you configure and enable them explicitly.

## Supported Environments

| Environment / Component | Status | Notes |
|---|---|---|
| **Ubuntu Linux + PHP `8.3` / `8.4` + SQLite (WAL)** | **CI-verified** | Default lightweight single-server storage profile (`ci.yml` + deployment rehearsal). |
| **Ubuntu Linux + PHP `8.3` + MySQL `8.0`** | **CI-verified** | Verified across migrations, concurrency locks, and full test suite (`ci.yml`, MySQL `8.0.46`). |
| **Chromium Desktop & Mobile UI** | **Verified** | Playwright smoke tests + partial axe-core checks (`FR-7` full audit scheduled in `P05-05`). |
| **MariaDB & Commercial Shared Hosting** | **Not verified** | Untested; hosts must permit outbound HTTP/HTTPS, one-minute cron execution, and SMTP. |

See [docs/HOSTING_REQUIREMENTS.md](docs/HOSTING_REQUIREMENTS.md) for resource sizing and extension constraints.

## Additional Screenshots

### Monitor Detail, Observed Uptime & Latency Trend
![SitePulse monitor detail page showing uptime cards, latency chart, and check history](docs/images/monitor-detail-uptime-latency.png)

### Incident History & Failure Diagnostics
![SitePulse webhook relay monitor showing Down badge, open incident, and check failures](docs/images/monitor-incidents-checks.png)

### Automatic Dark Theme & Mobile Layout
![SitePulse desktop dashboard in dark color scheme](docs/images/dashboard-dark.png)

![SitePulse mobile dashboard responsive card view](docs/images/dashboard-mobile.png)

*All screenshots above depict genuine Chromium captures against synthetic `*.acme.example.test` demo records generated cleanly in an isolated test environment.*

## Architecture Summary

SitePulse runs a standard Laravel HTTP application backed by Livewire owner views and a one-minute Laravel scheduler pipeline (`php artisan schedule:run`):

1. **Due-monitor selection & revision fencing:** Due monitors are claimed cleanly so overlapping ticks or configuration edits do not corrupt failure counters or transition states.
2. **Hardened HTTP probe & SSRF guard:** Outbound probes enforce scheme restrictions (`http`/`https`), private/reserved IP blocking, redirect re-validation, bounded read size, and strict timeouts before recording `CheckResult` rows.
3. **Incident & notification dispatcher:** Consecutive failures open a single active `Incident` row per monitor using unique locking constraints and dispatch email alerts via fenced per-attempt claim tokens.

Read [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) for design decisions and concurrency boundaries.

## Deployment Documentation

Before running SitePulse outside local development, read the complete runbook in [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md):

- Production `.env` hardening (`APP_ENV=production`, `APP_DEBUG=false`, HTTPS `APP_URL`, `SESSION_SECURE_COOKIE=true`, `LOG_LEVEL=warning`)
- Configuring `SITEPULSE_SCHEDULED_CHECKS_ENABLED=true`, `SITEPULSE_ALERTS_ENABLED=true`, `SITEPULSE_SCHEDULED_NOTIFICATIONS_ENABLED=true`, `SITEPULSE_PRUNE_CHECKS_ENABLED=true`, and one-minute cron scheduling
- SQLite WAL permissions and online backup commands (`sqlite3 ... ".backup ..."`) or `mysqldump --single-transaction`
- Mailer configuration (`MAIL_MAILER=smtp`) and retention verification

## Security Model and Limitations

- **Private vulnerability reporting:** GitHub Private Vulnerability Reporting is enabled on this repository. **Do not open public issues or PRs for security bugs** — follow [SECURITY.md](SECURITY.md) (`https://github.com/ayjed/SitePulse/security/advisories/new`).
- **SSRF defenses & known boundaries:** SitePulse enforces public-IP validation, bounded redirects, and DNS pinning guards documented in [docs/SECURITY.md](docs/SECURITY.md), while noting synchronous PHP stream/socket resolution trade-offs when `cURL` is unavailable.
- **Email delivery semantics:** Outbound SMTP dispatches within a bounded `1–5s` timeout; ambiguous remote mail server acceptances can yield duplicate notifications rather than silent alert drops.
- **Open pre-release gates:** Full WCAG 2.1 AA accessibility verification (`P05-05`), TLS certificate expiry fields in monitor UI views, and commercial shared-hosting validation remain open pre-release items.

## Contributing

Contributions focused on correctness, security hardening, test coverage, and documentation accuracy are welcome:

- [CONTRIBUTING.md](CONTRIBUTING.md) — development setup, Pint formatting, tests, and PR guidelines
- [CODE_OF_CONDUCT.md](CODE_OF_CONDUCT.md) — community participation standards (`@ayjed` moderation scope)
- [SUPPORT.md](SUPPORT.md) — troubleshooting routing and issue disclosure rules
- [CHANGELOG.md](CHANGELOG.md) — pre-release change history

## Sponsorship

SitePulse is independently maintained by Ayomiposi Akinwumi (`@ayjed`). If you find it useful and want to support ongoing maintenance, GitHub Sponsors is active at [github.com/sponsors/ayjed](https://github.com/sponsors/ayjed) (see [`.github/FUNDING.yml`](.github/FUNDING.yml)).

## License

Licensed under the [MIT License](LICENSE) (`Copyright (c) 2026 Ayomiposi Akinwumi`).
