# SitePulse

**Know when your websites go down.**

Lightweight, self-hosted HTTP/HTTPS website uptime monitoring, TLS expiry tracking, and incident alerting built with Laravel and Livewire.

[![CI](https://github.com/ayjed/SitePulse/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/ayjed/SitePulse/actions/workflows/ci.yml)
[![License: MIT](https://img.shields.io/badge/License-MIT-10b981.svg)](LICENSE)
![PHP 8.3 | 8.4](https://img.shields.io/badge/PHP-8.3%20%7C%208.4-777bb4.svg)
![SQLite WAL & MySQL 8.0](https://img.shields.io/badge/Database-SQLite%20WAL%20%7C%20MySQL%208.0-0f172a.svg)

> [!NOTE]
> **Current release:** [**SitePulse v0.1.0**](https://github.com/ayjed/SitePulse/releases/tag/v0.1.0) (`2026-12-14`) — **Phase 05 Complete** (`7/7` tasks). Verified CI targets are Ubuntu Linux with `PHP 8.3`/`8.4`, SQLite (WAL), and `MySQL 8.0`. See [accessibility evidence](docs/audits/P05_05_ACCESSIBILITY_EVIDENCE.md) (`2026-12-13`, documented M9 Edge/Narrator/Chromium scope) and [release closure evidence](docs/audits/P05_ENGINEERING_HANDOFF.md#official-v010-publication-and-p05-07-closure-2026-12-14).

![SitePulse desktop dashboard showing synthetic monitor summary cards, statuses, and latencies](docs/images/dashboard-desktop.png)

*Desktop owner dashboard rendered with synthetic test-fixture data (`*.acme.example.test`, `Demo Owner`) in an isolated environment.*

---

## Why SitePulse

Running uptime checks for your own sites and APIs should not require complex telemetry infrastructure or external SaaS subscriptions. SitePulse gives a single site owner a private monitoring workspace backed by SQLite or MySQL 8.0 and a standard one-minute cron scheduler.

## Main Features

- **Single-owner authenticated workspace:** Owner accounts are provisioned strictly via CLI (`php artisan sitepulse:create-owner`). Database seeding creates zero users, public registration is disabled, and `POST /login` enforces CSRF protection and a 5-attempt-per-minute IP rate limit.
- **Configurable HTTP/HTTPS monitoring:** Supports `1`, `5`, `10`, `15`, `30`, and `60`-minute intervals, `2–15`-second timeouts, custom expected HTTP status ranges (default `200–299`), pause/resume toggles, and persistent monitor states (`Operational`, `Degraded`, `Down`, `Down · recovering`, `Paused`, `Not checked`).
- **Observed-check uptime and latency history:** Calculates `24h`, `7d`, and `30d` observed-check uptime, renders an SVG latency trend chart paired with a collapsible HTML data table fallback, and retains `30` days of raw check rows by default (`SITEPULSE_HISTORY_RETENTION_DAYS=30`) alongside permanent incident history.
- **Consecutive-failure incident lifecycle & outage alerts:** Suppresses single-probe flapping (`Operational` -> `Degraded` -> `Operational`), opens one active incident after two consecutive failures (`Down`), resolves on two consecutive successes, and queues outage/recovery emails when `SITEPULSE_ALERTS_ENABLED=true`.
- **TLS expiry tracking and warning alerts:** Inspects remote HTTPS peer certificates during probes, displays certificate status (`Valid`, `Expiring soon`, `Expired`), expiration timestamp, and verification timestamp on monitor detail pages, and queues expiry warning alerts within the configured inclusive warning window (`SITEPULSE_TLS_EXPIRY_WARNING_DAYS=14`).
- **Responsive light & dark themes:** Server-rendered Blade + Livewire 4 + Tailwind CSS v4 adapting automatically to system light and dark preferences.

## Installing from a Release

Download [**SitePulse v0.1.0**](https://github.com/ayjed/SitePulse/releases/tag/v0.1.0) from GitHub Releases. Two download formats are provided alongside `SHA256SUMS`:

- **Production bundle (`sitepulse-v0.1.0.tar.gz`) — Recommended for deployment hosts:** Contains application source, locked `--no-dev` Composer `vendor/` dependencies, pre-built `public/build/` Vite assets (`Inter` and `Roboto Mono` bundled locally), `LICENSE`, and `THIRD_PARTY_NOTICES.md`. Composer and Node.js are **not** required on the runtime host (running `composer check-platform-reqs --no-dev --lock` requires Composer `2.7+` if checked manually), while PHP `8.3` or `8.4` and the required PHP extensions listed below remain mandatory.
- **GitHub source archives (`Source code (tar.gz)` / `.zip`):** Mirrors the repository tree without `vendor/` or `public/build/`. Requires PHP `8.3`/`8.4`, Composer `2.7+`, and Node.js `^20.19.0 || >=22.12.0` (`composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`) on the build host.

### 1. Verify `SHA256SUMS` and Extract Safely

Download the chosen archive and `SHA256SUMS` into the same directory and verify the cryptographic digest before extracting (`SHA256SUMS` provides file integrity verification, not independent publisher authentication):

```bash
# Linux (coreutils):
sha256sum --strict -c SHA256SUMS
# macOS:
shasum -a 256 -c SHA256SUMS
# Windows PowerShell:
# (Get-FileHash .\sitepulse-v0.1.0.tar.gz -Algorithm SHA256).Hash.ToLowerInvariant()
```

Extract cleanly into a target application directory outside unrelated public web directories (example: `/var/www/sitepulse`):

```bash
sudo mkdir -p /var/www/sitepulse
tar -xzf sitepulse-v0.1.0.tar.gz -C /var/www/sitepulse --strip-components=1
cd /var/www/sitepulse
composer check-platform-reqs --no-dev --lock   # optional if Composer 2.7+ is installed
```

### 2. Configure `.env`, Database, Owner Account, Cron & Alerts

1. **Create `.env` and lock directory permissions:** Copy `.env.example` to `.env`, configure `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://status.example.com`, `LOG_LEVEL=warning`, `SESSION_SECURE_COOKIE=true`, and your database driver (`DB_CONNECTION=sqlite` default or `mysql` for MySQL `8.0`). Ensure `storage/framework/session-locks/` exists on a local filesystem supporting OS `flock` (`chmod 0600 .env`, `chmod 0700 storage/framework/session-locks`).
2. **Generate `APP_KEY` once and initialize storage:** Run `php artisan key:generate --force` (keep an encrypted offline backup of `APP_KEY`), create `database/database.sqlite` if using SQLite, run `php artisan migrate --force --no-interaction`, and provision your single owner account via stdin (`12–72` characters):
   ```bash
   php artisan sitepulse:create-owner --name="Site Owner" --email="owner@example.com" --password-stdin
   ```
3. **Point web server root to `public/` and warm Laravel caches:** Configure Nginx/Apache DocumentRoot strictly to `<app-root>/public` with HTTPS termination, then run `php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache`.
4. **Configure 1-minute scheduler and authenticated SMTP alerts:** Install `* * * * * /usr/bin/php /var/www/sitepulse/artisan schedule:run >> /dev/null 2>&1` under a permissions-aligned cron user, configure `MAIL_MAILER=smtp` with `MAIL_SCHEME=smtps` (or `MAIL_SCHEME=smtp` + `MAIL_REQUIRE_TLS=true`), verify `/up`, `/login`, and backups, and explicitly set `SITEPULSE_SCHEDULED_CHECKS_ENABLED`, `SITEPULSE_ALERTS_ENABLED`, `SITEPULSE_SCHEDULED_NOTIFICATIONS_ENABLED`, and `SITEPULSE_PRUNE_CHECKS_ENABLED` to `true` before rebuilding `config:cache` and reloading OPcache workers.

See [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) and [docs/HOSTING_REQUIREMENTS.md](docs/HOSTING_REQUIREMENTS.md) for the full production hardening checklist and verified versus unverified hosting limitations (see the MariaDB compatibility evidence below). Commercial shared hosting remains unverified. Multi-host deployments and network-filesystem session locks are unsupported.

## Quick Start (Local Development)

### Prerequisites

- **PHP `8.3` or `8.4`** with `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `mbstring`, `openssl`, `pdo`, `session`, `tokenizer`, `xml` (plus `zip`), and `pdo_sqlite` (default setup and test suite) or `pdo_mysql` (MySQL setup).
- **Composer `2.7+`** (lockfile maintains Symfony `7.4` LTS compatibility for PHP `8.3`+).
- **Node.js `^20.19.0 || >=22.12.0` and npm** (required by locked Vite `7.x`).
- **Single application host.** Use database sessions by default or local file sessions. Every PHP web worker needs the same private, writable `storage/framework/session-locks/` directory on a local filesystem with exclusive `flock` support. Multi-host deployments are unsupported. Existing owners sign in again when upgrading from before the idle-deadline change. Rebuild Laravel configuration caches after changing session settings. [Hosting requirements](docs/HOSTING_REQUIREMENTS.md#39-owner-sessions-and-deployment-topology) · [Deployment and restore](docs/DEPLOYMENT.md)

> [!IMPORTANT]
> **Windows Smart App Control note:** Official `windows.php.net` PHP ZIP builds are unsigned. On Windows 11 systems enforcing Smart App Control (`VerifiedAndReputableDesktop`), unsigned DLLs such as `php_pdo_sqlite.dll`, `php_openssl.dll`, or `php_fileinfo.dll` may be blocked (`CodeIntegrity 3033`/`3077`/`3118`). Do **not** disable Windows security protections; use WSL2 Ubuntu, a Linux Docker container, or a trusted code-signed PHP runtime.

### Fresh SQLite Installation

Run in a clean shell without inherited `APP_*` or `DB_*` overrides:

```bash
git clone https://github.com/ayjed/SitePulse.git
cd SitePulse
composer run setup
```

`composer run setup` installs locked Composer dependencies, initializes `.env` and `APP_KEY` without overwriting existing keys, prepares SQLite, runs migrations, and executes `npm ci && npm run build`. Inspect any existing database configuration before re-running setup.

### Fresh MySQL 8.0 Installation

Create a dedicated empty MySQL `8.0` schema and schema-scoped user first, copy `.env.example` to `.env`, configure `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` (leaving `APP_KEY` empty on initial setup), then run:

```bash
composer run setup
```

### Owner Provisioning & Local Startup

Provision the single site owner cleanly (passwords require at least 12 characters with mixed case, numbers, and symbols):

```bash
php artisan sitepulse:create-owner
# Or provide password without CLI history exposure:
php artisan sitepulse:create-owner --name="Site Owner" --email="owner@example.com" --password-stdin
```

Start the development server and open **`http://127.0.0.1:8000/login`**:

```bash
php artisan serve --host=127.0.0.1
php artisan schedule:run
```

If you see a stale configuration cache notice, inspect your active environment and run `php artisan config:clear` before testing. Automated check execution (`SITEPULSE_SCHEDULED_CHECKS_ENABLED`), alert queueing (`SITEPULSE_ALERTS_ENABLED`), scheduled notification dispatch (`SITEPULSE_SCHEDULED_NOTIFICATIONS_ENABLED`), and retention pruning (`SITEPULSE_PRUNE_CHECKS_ENABLED`) remain **disabled (`false`) by default** in `.env.example`.

### Understanding Monitoring Results

SitePulse reports observed-check uptime based on recorded monitoring results, rather than continuous availability.

- A successful check confirms that the monitored endpoint responded successfully at the time of the probe.
- Periods without recorded checks should not be interpreted as confirmed uptime.
- Paused monitors and interruptions to the scheduler can result in gaps in monitoring coverage.

For reliable monitoring, ensure the scheduler is running and scheduled checks are enabled. Refer to the [deployment guide](docs/DEPLOYMENT.md) for configuration instructions.

## Supported Environments

| Environment / Component | Status | Notes |
|---|---|---|
| **Ubuntu Linux + PHP `8.3` / `8.4` + SQLite (WAL)** | **CI-verified** | Default storage profile with `5000 ms` busy timeout (`ci.yml` + deployment rehearsal). |
| **Ubuntu Linux + PHP `8.3` + MySQL `8.0`** | **CI-verified** | Verified across migrations, claim locks, and full test suite (`ci.yml`, `MySQL 8.0.46`). |
| **Chromium, Edge & Narrator UI** | **Gate Approved (M9 Scope)** | Playwright + `@axe-core/playwright` (`38/38`) and maintainer `M1`–`M8` (`445/445`) / `M9-S1`–`M9-S3` checks approved `2026-12-13` under documented scope and accepted limitations (Firefox/NVDA optional; not independent WCAG certification — see [P05_05_ACCESSIBILITY_EVIDENCE.md](docs/audits/P05_05_ACCESSIBILITY_EVIDENCE.md)). |
| **MariaDB** | **Local and CI tests** | See the [tested server versions and limitations](docs/HOSTING_REQUIREMENTS.md#35-database-requirements). |
| **Commercial shared hosting** | **Unverified** | Hosts must permit outbound HTTPS, one-minute cron and authenticated SMTP. |

See [docs/HOSTING_REQUIREMENTS.md](docs/HOSTING_REQUIREMENTS.md) for server extension and hosting requirements.

## Additional Screenshots

All screenshots below show genuine headless Chromium renders of synthetic fixture data (`*.acme.example.test`, `Demo Owner`) from the current SitePulse interface (**not** live monitored websites):

### Monitor Detail, Observed Uptime & Latency Trend
![Synthetic fixture Marketing Website detail view showing TLS certificate status, 95.83% observed-check uptime, latency chart, check history, and resolved incident](docs/images/monitor-detail-uptime-latency.png)

### Incident History & Failure Diagnostics
![Synthetic fixture Webhook Relay monitor showing Down badge, latency outage gaps, 504 timeout checks, and open and resolved incident history](docs/images/monitor-incidents-checks.png)

### Automatic Dark Theme & Mobile Card Layout
![Synthetic fixture desktop dashboard rendered in dark color scheme](docs/images/dashboard-dark.png)

![Synthetic fixture mobile dashboard rendered in stacked card layout at 390px](docs/images/dashboard-mobile.png)

## Architecture Summary

SitePulse executes owner management via Laravel/Livewire and background monitoring through `php artisan schedule:run`:

1. **Scheduler selection & revision fencing:** Due monitors are claimed atomically (`monitors.revision`) within bounded concurrency (`1–10`, default `5`) and a monotonic run budget (`45s` soft / `50s` hard ceiling).
2. **Hardened cURL HTTP transport & SSRF guard:** Outbound HTTP/HTTPS checks require PHP's `curl` extension (`CurlHttpTransport`), identifying via the retained client header `SitePulse/1.0 (+https://github.com/ayjed/SitePulse)` (kept independent of application release version `v0.1.0`), pinning vetted DNS answers (`CURLOPT_RESOLVE`), verifying connected peer IPs (`CURLINFO_PRIMARY_IP`), blocking private/reserved CIDRs and forbidden schemes/ports (`SEC-01`–`SEC-16`), isolating proxies (`CURLOPT_PROXY => ''`), capping redirects/response size (`512,000` bytes), and validating peer TLS certificates.
3. **Synchronous DNS resolution boundary:** `NativeDnsResolver` performs synchronous OS DNS lookups (`dns_get_record`); while a single slow DNS lookup cannot be preempted mid-call, remaining run budgets are checked between boundaries and every resolved A/AAAA record is vetted before connecting.
4. **Incident & fenced notification dispatcher:** Outage confirmation opens one unique active incident (`open_monitor_id`), and `sitepulse:dispatch-notifications` dispatches alerts via `MAIL_MAILER=smtp` with per-attempt `claim_token` / `claim_version` fencing.

See [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) and [docs/SECURITY.md](docs/SECURITY.md) for full threat-model and design details. Continuous integration enforces `PHP 8.3`/`8.4` SQLite WAL and `MySQL 8.0` test suites, Larastan level 8 static analysis, Laravel Pint, `shellcheck` on release scripts, Composer security auditing, and Chromium Playwright browser/accessibility checks ([`.github/workflows/ci.yml`](.github/workflows/ci.yml)).

## Deployment Documentation

Review the full operator runbook and hosting constraints before any deployment outside local development:

- **[docs/DEPLOYMENT.md](docs/DEPLOYMENT.md)** — Production `.env` hardening (`APP_ENV=production`, `APP_DEBUG=false`, HTTPS `APP_URL`, `SESSION_SECURE_COOKIE=true`, `LOG_LEVEL=warning`), one-minute cron scheduling, enabling opt-in runtime flags (`SITEPULSE_SCHEDULED_CHECKS_ENABLED`, `SITEPULSE_ALERTS_ENABLED`, `SITEPULSE_SCHEDULED_NOTIFICATIONS_ENABLED`, `SITEPULSE_PRUNE_CHECKS_ENABLED`), SQLite WAL / MySQL backups, and deployment caching (`composer install --no-dev --optimize-autoloader`, `config:cache`, `route:cache`, `view:cache`, `event:cache`).
- **[docs/HOSTING_REQUIREMENTS.md](docs/HOSTING_REQUIREMENTS.md)** — Required extensions, cron scheduling, email configuration, and verified vs. unverified hosting tiers.

## Security Model and Limitations

- **Private vulnerability reporting:** GitHub Private Vulnerability Reporting is enabled (`https://github.com/ayjed/SitePulse/security/advisories/new`). Follow [SECURITY.md](SECURITY.md) — never report vulnerabilities in public issues or pull requests.
- **SMTP timeout & retry semantics:** External alerts require `MAIL_MAILER=smtp` with verified implicit TLS or mandatory STARTTLS and use a bounded `1–5` second Symfony **socket inactivity timeout** (not an absolute end-to-end delivery deadline). Under bounded retries (default `3` total claims, `60s`/`120s` backoff), transient 4xx or unconfirmed disconnects retry, 5xx errors fail terminally, and a lost final acknowledgement or database write failure after SMTP acceptance can produce **duplicate external acceptance**, **terminal failure**, or **ambiguous acceptance**. Remote SMTP acceptance does **not** guarantee inbox delivery.
- **Known release boundaries:** `P05-05` accessibility gate is approved (`2026-12-13`) under the documented Edge + Windows Narrator + Chromium Playwright M9 scope with accepted evidence limitations (not independent WCAG certification; see [P05_05_ACCESSIBILITY_EVIDENCE.md](docs/audits/P05_05_ACCESSIBILITY_EVIDENCE.md)); `P05-06` and `P05-07` (`v0.1.0` published `2026-12-14`) are complete under preserved hosting limitations; the original release evidence excluded MariaDB, commercial shared hosting, live external cron and multi-host deployments; and synchronous OS DNS resolution remains bound by PHP stream lookup semantics.

## Contributing & Governance

- [CONTRIBUTING.md](CONTRIBUTING.md) — development prerequisites, Pint formatting, Pest/browser tests, and PR guidelines
- [CODE_OF_CONDUCT.md](CODE_OF_CONDUCT.md) — community participation standards and [dedicated private conduct reporting](CODE_OF_CONDUCT.md#private-conduct-reporting) (`@ayjed`)
- [SUPPORT.md](SUPPORT.md) — troubleshooting channels and sensitive data warnings
- [CHANGELOG.md](CHANGELOG.md) — release changelog and version history
- [PROJECT_RULES.md](PROJECT_RULES.md) · [SITEPULSE_PHASE_TRACKER.md](SITEPULSE_PHASE_TRACKER.md) · [docs/phases/PHASE_05_RELEASE.md](docs/phases/PHASE_05_RELEASE.md)

## Sponsorship

SitePulse is independently maintained by Ayomiposi Akinwumi (`@ayjed`). Voluntary sponsorship is available via [GitHub Sponsors](https://github.com/sponsors/ayjed) ([`.github/FUNDING.yml`](.github/FUNDING.yml)).

## License

Licensed under the [MIT License](LICENSE) (`Copyright (c) 2026 Ayomiposi Akinwumi`).
