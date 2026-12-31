# SitePulse Hosting Feasibility & Environment Specification

**Status:** PROPOSED (Phase 00 Final Technical Corrections)  
**Date:** 2026-11-23  
**Deciders:** Lead Architect, Maintainer (@ayjed)

---

## 1. Hosting Feasibility Overview

SitePulse is designed to be lightweight, autonomous, and self-hosted on standard PHP infrastructure. However, **SitePulse does not claim universal compatibility with all shared hosting providers**. 

The application requires specific operational primitives that budget or legacy shared hosts frequently lack or restrict:
- A regular system cron capable of running every 1 minute.
- PHP CLI (Command Line Interface) access with sufficient execution time budget.
- Unrestricted outbound HTTP/HTTPS sockets to arbitrary public internet destinations.
- Write permissions for SQLite sidecar files (`-wal` and `-shm`) or an external MySQL database.

Shared hosting compatibility is an **engineering target** that requires empirical deployment testing on real target hosts before public release claims.

---

## 2. Supported Hosting Tiers

| Tier | Environment Type | Compatibility Status | Operational Notes |
|---|---|---|---|
| **Tier 1 (Preferred target)** | Linux VPS or container | **Deployment verification pending** | Check PHP CLI and web SAPI, cron, memory limits, persistent storage, and outbound network traffic on each intended host. |
| **Tier 2 (Supported with Prerequisites)** | Modern shared hosting (cPanel / CloudLinux with SSH/shell access) | **Target: Supported with Caveats** | Requires user crontab access (1-minute interval), PHP 8.3+ CLI binary, unblocked outbound cURL, and SQLite WAL write permissions. Concurrency is bounded to 5 workers. Must be verified via deployment tests. |
| **Tier 3 (Unsupported / Incompatible)** | Zero-CLI shared hosts, website builders, serverless platforms without persistent disk | **Incompatible** | Hosts restricting cron to hourly/daily intervals, blocking outgoing HTTP/HTTPS, or lacking CLI terminal access cannot run SitePulse v1. |

---

## 3. Detailed Technical Requirements

### 3.1 PHP Version & Core Extensions
- **Verified PHP targets** PHP 8.3 and 8.4 in CI, with fresh local installation verified separately. [P05-01 evidence](audits/P05_01_INSTALLATION_VERIFICATION.md)
- **Required Extensions:**
  - `ext-curl`: Required for outbound HTTP/HTTPS health checks, asynchronous connection pooling (`curl_multi`), and socket IP pinning (`CURLOPT_RESOLVE`).
  - `ext-pdo_sqlite`: Required for the default zero-configuration database.
  - `ext-pdo_mysql`: Required if connecting to an external MySQL or MariaDB instance.
  - `ext-openssl`: Required for HTTPS requests, TLS handshake inspection, and certificate expiration date parsing.
  - `ext-mbstring`: Required for multibyte string operations and UTF-8 handling.
  - `ext-xml` & `ext-dom`: Required by Laravel 13 framework core.
  - `ext-bcmath`: Required for high-precision latency and uptime percentage math.
  - `ext-filter`: Required for IP address validation, CIDR parsing, and sanitization.
  - `ext-ctype`, `ext-tokenizer`, `ext-session`: Standard PHP runtime requirements.
  - `ext-hash`, `ext-iconv`, `ext-json`, `ext-libxml`, `ext-pcre`, `ext-fileinfo`, `ext-zip`: Required by the locked Composer dependencies (verify with `composer check-platform-reqs --no-dev --lock` when Composer is available; otherwise verify CLI and web SAPI modules directly).

### 3.2 Composer, Frontend Build & Package Dependencies
- **Composer Version:** Composer 2.7+ on the host (or deployment via the pre-packaged `sitepulse-v0.1.0.tar.gz` production bundle containing locked `--no-dev` `vendor/`, compiled `public/build/`, `LICENSE`, and `THIRD_PARTY_NOTICES.md`).
- **Dependency Baseline:**
  - `laravel/framework`: `^13.0` (locked and verified at `v13.46.0`)
  - `pestphp/pest`: `^4.0` with `phpunit/phpunit: ^12.5` (verified at `v4.7.8` / `12.5.33`)
  - `livewire/livewire`: `^4.2` (verified at `v4.4.10`)
  - **PHP 8.3+ Compatibility Guard:** `composer.json` excludes `symfony/* >= 8.0` via `"conflict"` declarations (since Symfony 8.0+ requires PHP `>= 8.4.0`), keeping `composer.lock` on Laravel 13's supported **Symfony 7.4 LTS** branch. Using `config.platform.php` instead of `"conflict"` was evaluated and rejected because `config.platform.php` masks real host PHP `< 8.3` checks during `composer install` (verified empirically on PHP `8.2.12`). Real PHP `8.3` and `8.4` execution is scheduled in GitHub Actions CI.
- **Node.js & Frontend Assets:**
  - Building assets from source (`npm ci && npm run build`) requires **Node.js `^20.19.0 || >=22.12.0`** (CI targets Node `22` LTS; verified locally with Node `v26.13.0` and npm `11.20.0`).
  - Target hosts without Node.js/npm can deploy pre-built `public/build/` assets generated during CI/packaging or install from `sitepulse-v0.1.0.tar.gz`, provided the target runtime still satisfies PHP `8.3`/`8.4` and the required extensions above (`composer check-platform-reqs --no-dev --lock`).

### 3.3 Development Workstation Caveat (Windows Smart App Control)
- Official `windows.php.net` PHP ZIP distributions are unsigned (`Authenticode Status: NotSigned`). On Windows 11 machines enforcing **Smart App Control** (`VerifiedAndReputableDesktop`), loading unsigned extension DLLs (such as `php_openssl.dll` and `php_fileinfo.dll`) can be blocked (`0xc0e90002`) in restricted or offline sandboxes where cloud reputation is unavailable.
- Do **not** disable Windows Smart App Control to work around this. Use **WSL2 Ubuntu**, **Docker Linux containers** (`php:8.3-cli` / `php:8.4-cli`), code-signed runtimes, or **GitHub Actions `ubuntu-latest`** CI runners.

### CLI and web server prerequisites
- **Terminal Access:** SSH shell access (or cPanel Terminal) is required for initial setup:
  - Running database migrations: `php artisan migrate --force`.
  - Provisioning initial site owner: `php artisan sitepulse:create-owner`.
  - Diagnostic and status checks.
- Set the server document root to `public/` and rewrite non-static application requests to `public/index.php`. Allow the web and CLI identities to write to `storage/` and `bootstrap/cache/`, plus the SQLite directory when applicable. Keep `.env`, log files, backups and the database outside the served root. Keep file permissions scoped to deployment identities.
- Use locked dependencies and compatible build tooling. Release packaging may supply `public/build/` (including its manifest) from a matching build. Node.js is needed on the build host.

### 3.4 Cron & Task Scheduling Requirements
- **Deployment Safety Opt-In (`SITEPULSE_SCHEDULED_CHECKS_ENABLED`, `SITEPULSE_ALERTS_ENABLED`, `SITEPULSE_SCHEDULED_NOTIFICATIONS_ENABLED`, `SITEPULSE_PRUNE_CHECKS_ENABLED`):** Scheduled monitor checks (`sitepulse:check-monitors`), outbound alert dispatch (`NotificationDispatcher`), unattended notification scheduling (`sitepulse:dispatch-notifications`), and daily history pruning (`sitepulse:prune-checks`) all default to **disabled** (`false` in `config/sitepulse.php`). Existing `artisan schedule:run` cron jobs skip unattended network checks, scheduled alert email delivery, and automatic database pruning until each setting is explicitly enabled (`=true`, plus `php artisan config:cache` if config caching is used). `schedule:list` and manual Artisan CLI invocations remain available (`sitepulse:dispatch-notifications` still enforces `SITEPULSE_ALERTS_ENABLED=true`).
- **Frequency:** Once authorized and enabled, system scheduler should trigger **every 1 minute**:
  ```bash
  * * * * * php /path/to/sitepulse/artisan schedule:run >> /dev/null 2>&1
  ```
- **Execution Budget:** The internal check engine enforces a whole-run monotonic deadline target of 45s (50s hard handle-cancellation ceiling; subject to non-preemptible synchronous DB and OS stub-resolver DNS boundaries) to clear cleanly before the next cron tick.
- **Locking:** `withoutOverlapping(10)` enforces a 10-minute cache lock TTL alongside `MonitorCheckRunner`'s execution lock to prevent deadlocks after abrupt worker termination.

### 3.5 Database Requirements
- **SQLite (Default):** SQLite 3.35.0+ with WAL mode (`PRAGMA journal_mode = WAL;`). Filesystem write permissions required in `database/` for `-wal` and `-shm` temporary files.
- **MySQL** MySQL 8.0 is exercised in CI. Use InnoDB, a dedicated schema and a schema-scoped application account. Plan migration privileges and restrict routine application access to that schema. Hosted configurations require separate evidence.
- **MariaDB (SP-01)** Local tests on Ubuntu 24.04 under WSL with PHP 8.3.6, `pdo_mysql`, Laravel's `mariadb` driver and InnoDB exercised 10.11.20, 11.4.14, 11.8.10 and 12.3.4 using isolated Unix sockets. Each passed installation, migration, rollback and reinstallation, empty seeding, database-session persistence and removal, unique constraints, and two-process races for pending and expired claims. A separate local run at `6f9b4a5` on MariaDB 10.11.14 passed the three compatibility cases (53 assertions) and matched SQLite on the full suite (596 tests, 3,995 assertions per database). See [DB-03](TEST_PLAN.md#db-03-mariadb-compatibility) for reproduction.
- The [upstream maintenance series](https://mariadb.org/mariadb-server-12-3-11-8-11-4-and-10-11-q4-2026-maintenance-releases/) define the [verified CI matrix](https://github.com/ayjed/SitePulse/actions/runs/52656707477) for 10.11, 11.4, 11.8 and 12.3. CI tracks patch updates within each series and prints the actual server version. Local results cover only the listed versions. Hosted infrastructure, database TLS, replication and production capacity require separate testing. SQLite remains the default. The 30-day retention default and single-host session locking requirements are unchanged.

### 3.6 Outbound Network Traffic (Egress)
- Permit DNS resolution and direct TCP access to the public destinations and ports permitted by SitePulse (80, 443, 8080 and 8443 as needed). Mandatory outbound proxies are incompatible with the probe transport. Verify the host's CA store for HTTPS and authenticated SMTP.

### 3.7 Email Delivery Requirements
- SitePulse alerts use outbound SMTP with the provider's supported submission port, commonly 587 or 465. [ADR-0004](decisions/ADR-0004-incident-state-and-alerts.md)
- **Production mail configuration.** Before opting in to alerts, configure `MAIL_MAILER=smtp`, provider authentication and `MAIL_FROM_ADDRESS`. Use an `smtps://` URL for implicit TLS or an `smtp://` URL with `require_tls=true` for mandatory STARTTLS. With separate variables, choose `MAIL_SCHEME=smtps` or `MAIL_SCHEME=smtp` with `MAIL_REQUIRE_TLS=true`, and set the provider host and port. If both a URL and `MAIL_SCHEME` are present, the scheme declarations must agree. Set an explicit provider port and keep PHP's CA trust store current.
- **Dispatch fails closed.** Plaintext-only relays, opportunistic STARTTLS, disabled verification and conflicting TLS settings cannot claim alert events. An SMTP relay that offers an invalid certificate or fails required STARTTLS cannot receive the envelope. The socket inactivity cap remains 1–5 seconds after DSN resolution. Rebuild the configuration cache after changing settings. The log and array mailers leave events queued.

### 3.8 Production Environment Hardening & SQLite Overrides
- **SQLite Defaults vs Environment Overrides:** `config/database.php` supplies the default SQLite settings (`journal_mode => env('DB_JOURNAL_MODE', 'wal')`, `busy_timeout => env('DB_BUSY_TIMEOUT', 5000)`, `synchronous => env('DB_SYNCHRONOUS', 'normal')`, and `transaction_mode => 'DEFERRED'`). `.env.example` sets only `DB_CONNECTION=sqlite` and leaves those tuning flags unset unless explicitly overridden in `.env`. `phpunit.xml` overrides `DB_DATABASE=:memory:` for isolated test execution (where SQLite WAL is inactive because `:memory:` databases do not persist WAL files).
- **Mandatory Production Environment Variables:**
  - `APP_ENV=production` and `APP_DEBUG=false` (`.env.example` enables `APP_DEBUG=true` for local debugging only).
  - `APP_URL=https://...` served exclusively over HTTPS.
  - `SESSION_SECURE_COOKIE=true`. The example uses `false` for local HTTP only.
  - Install production dependencies with `composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader` and deploy matching `public/build/` assets cleanly ([Deployment runbook](DEPLOYMENT.md)).
  - Use `php artisan config:cache`, `route:cache`, `view:cache`, and `event:cache` after configuration updates cleanly (`optimize:clear` before rebuilding when restoring/moving paths).
  - Generate the application key once, store it securely and preserve it across deployments. Protect database credentials, configuration cache and logs. Rebuild the config cache after changes.
  - Plan and test restore of the database, application key and required configuration. Use a SQLite WAL-safe backup (`sqlite3 ... ".backup ..."` or `VACUUM INTO`) rather than copying an active database file alone. For MySQL 8.0, rehearse `mysqldump --single-transaction` and restore into an isolated schema. Keep backups access-controlled.

---

### 3.9 Owner sessions and deployment topology

- Deploy one application host with `SESSION_DRIVER=database` (default) or `file` on a supported local filesystem. The `array` driver belongs to isolated in-process tests. Multi-host deployments are unsupported, even with a shared database. Exclusive local `flock` must work across the host's PHP web workers.
- Share the same private, writable `storage/framework/session-locks/` directory among active workers. On POSIX, grant directory access only to the intended web identity or group. On Windows, verify equivalent NTFS ACLs. Preserve the directory while workers are active and drain workers before replacing or relocating storage.
- `SESSION_LIFETIME` defaults to 120 minutes and accepts positive whole minutes. Rebuild configuration caches after changing driver, lifetime or filesystem paths. Sessions from before the idle-deadline implementation require a new sign-in. Treat session rows and files as sensitive data and discard them on restore before opening restored service to traffic. [Deployment runbook](DEPLOYMENT.md) · [Session ADR](decisions/ADR-0007-owner-idle-session-extension.md)

## 4. Known Hosting Limitations & Measurable Targets

1. **Process and memory limits.** Verify PHP CLI execution, memory, process limits and availability of the PHP subprocess used by setup. Measure on the intended host before advertising support.
2. **Synchronous calls.** The monotonic deadline bounds scheduling and cURL work. DNS and database calls can remain blocked inside the call. SMTP has a per-operation inactivity timeout.
3. **Database concurrency.** SQLite WAL reduces file contention. The accepted Phase 02 measurements remain workload-specific. [Phase 02 evidence](audits/PHASE_02_FINAL_ACCEPTANCE.md)
