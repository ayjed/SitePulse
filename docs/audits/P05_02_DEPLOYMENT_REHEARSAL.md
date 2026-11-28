# P05-02 Deployment Rehearsal & Production Configuration

- **Date:** 2026-11-28
- **Status:** In review. Phase 05 remains **IN PROGRESS**.
- **Branch:** `codex/phase-05-deployment-rehearsal`
- **Verified Baseline (`main`):** `979f00acdf49e7c856e69750fa2f75a5eed4933e`
- **Rehearsal Evidence Run:** [`46177849505`](https://github.com/ayjed/SitePulse/actions/runs/46177849505) on `89a57ed077dda402f309bea88e768a775593cb53` (`Staging Rehearsal / PHP 8.4 / SQLite` & `Staging Recovery / PHP 8.3 / MySQL 8.0` both passed)

---

## 1. Baseline & Staging Reauthorization

PR #20 was revalidated at authorized head `dee36aa83132a58ebd2582c398e886946484964a` (`base: 105f94f04a58592af97bd6203b2aad12432c130a`, CI run `46173107169` passing all four checks required by ruleset `28256290`), marked ready, and squash-merged into `main` at `979f00acdf49e7c856e69750fa2f75a5eed4933e`. The fetched merge parent matched `105f94f04a58592af97bd6203b2aad12432c130a`, its tree matched `e0a7d0ea0fd7d4410dcf048829e81eb798eee989`, and post-merge `main` CI run [`46174976532`](https://github.com/ayjed/SitePulse/actions/runs/46174976532) passed.

### Original Windows Staging Blocker (Preserved Evidence)

Rehearsal initially started on `SitePulse Local Staging — Windows PHP 8.4 / SQLite`. In the disposable checkout, `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build` (`61 modules`), and `EnvironmentSetup::prepare()` succeeded, and an isolated Apache `2.4.58 (Win64)` + `mod_ssl` + `C:\php84\php-cgi.exe` probe served loopback HTTPS (`200 OK:on`). However, `php artisan migrate --force --no-interaction` halted immediately:

```text
PHP Warning: PHP Startup: Unable to load dynamic library 'pdo_sqlite'
(tried: C:\php84\ext\pdo_sqlite (The specified module could not be found),
C:\php84\ext\php_pdo_sqlite.dll (An Application Control policy has blocked this file))
```

Windows Code Integrity (`Microsoft-Windows-CodeIntegrity/Operational`, Event IDs `3033`, `3077`, `3118`, Policy ID `{0283ac0f-fff1-49ae-ada1-8a933130cad6}`) blocked unsigned `C:\php84\ext\php_pdo_sqlite.dll` (`Authenticode Status: NotSigned`) under Windows Smart App Control. `PDO::getAvailableDrivers()` reported only `['mysql']`, `ext-sqlite3` and `sqlite3.exe` were absent, and `php artisan test tests/Feature/MonitorCrudTest.php` failed (`exit=2`). WSL and Docker were not installed, XAMPP PHP (`8.2.12`) violated `composer.json` (`^8.3`), and local MariaDB `10.4.32` is disallowed as MySQL 8.0 evidence. Windows security policy was left intact.

### Authorized Replacement Target & Workflow Isolation

Maintainer `@ayjed` authorized replacing the blocked local target with **`SitePulse CI Staging — GitHub Actions Ubuntu / PHP 8.4 / SQLite`** and a secondary isolated **MySQL 8.0** service on standard public-repo GitHub-hosted `ubuntu-latest` runners (`ayjed/SitePulse`, `private: false`).

Workflow [`.github/workflows/deployment-rehearsal.yml`](../../.github/workflows/deployment-rehearsal.yml) enforces:
- `permissions: contents: read`, `timeout-minutes: 15`, SHA-pinned actions matching `ci.yml`.
- Zero `pull_request_target`, zero external deployment, zero production secrets, loopback `127.0.0.1` binding only, and automatic cleanup of temp workspaces and containers.
- Retained workflow artifacts contain only sanitized metric JSON (`sqlite-rehearsal.json` and `mysql-rehearsal.json`) — zero keys, credentials, `.env` files, or SQLite/MySQL dumps.
- Does not alter `.github/workflows/ci.yml` or the four required checks under ruleset `28256290`.

---

## 2. Actual Runner Environments

| Component | SQLite Staging Job (`46177849505` / `141080499714`) | MySQL 8.0 Recovery Job (`46177849505` / `141080499864`) |
|---|---|---|
| Runner OS | `Linux 7.0.0-1020-azure x86_64` (`ubuntu-latest`) | `ubuntu-latest` + disposable `mysql:8.0` Docker container |
| PHP & Drivers | `8.4.28` (`pdo`: `dblib,firebird,mysql,odbc,pgsql,sqlite,sqlsrv`) | `8.3` CLI (`pdo_mysql`) |
| Database Engine | SQLite `3.46.1` (`wal`, `busy_timeout=5000`, `foreign_keys=1`) | MySQL `8.0.46` Community Server (`127.0.0.1:33306`) |
| Web Server / TLS | `/usr/sbin/nginx` + `/usr/bin/php-cgi` + OpenSSL `3.5.5` (loopback HTTPS) | PHP built-in loopback HTTP server on `sitepulse_restored` |
| Frontend Build | Node `v22.23.5`, npm `10.9.9`, Vite build (`manifest.json` 2 entries) | Node `v22`, npm build (`public/build/`) |

---

## 3. Production Deployment & Security Controls

| Control / Step | Verified Staging Outcome |
|---|---|
| Source export & clean host | Clean `git archive HEAD` staging directory (zero `.git`, `.env`, `node_modules/`). |
| Locked PHP `--no-dev` install | `composer install --no-dev --prefer-dist --optimize-autoloader` installed `79` locked packages; `vendor/pestphp` absent; `check-platform-reqs --no-dev --lock` exited `0`. |
| Production environment | `.env` (`0o600`), runtime dirs (`0o750`), `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://127.0.0.1:<port>`, `SESSION_SECURE_COOKIE=true`, `LOG_LEVEL=warning`. |
| Stable `APP_KEY` | `App\Support\EnvironmentSetup::prepare()` generated valid key once and preserved identical key on retry. |
| Schema & owner provisioning | `migrate --force` created SQLite WAL database (`0` seeded users); `sitepulse:create-owner --password-stdin` created single owner cleanly. |
| Application caching | `config:cache`, `route:cache` (`INFO  Routes cached successfully.`), `view:cache`, and `event:cache` all exited `0`. |
| Nginx HTTPS & auth smoke | `/up` (`200`), unauth `/dashboard` (`302 -> /login`), `/login` (`200`), `2` Vite assets (`200`), forged CSRF (`419`), `sitepulse-session` cookie (`Secure`, `HttpOnly`, `samesite=lax`), `/dashboard` (`200`), security headers (`DENY`, `nosniff`, `no-store`, strict CSP), SSRF `http://127.0.0.1/` rejected (`302`), synthetic monitor created & detail viewed (`200`), logout (`302`), post-logout `/dashboard` (`302 -> /login`). |
| Sensitive file HTTP isolation | `/.env` (`403`), `/.env.example` (`403`), `/.git/HEAD` (`403`), `/storage/logs/laravel.log` (`404`), `/database/database.sqlite` (`404`), `/bootstrap/cache/config.php` (`404`), `/composer.json` (`404`), `/composer.lock` (`404`), `/vendor/autoload.php` (`404`). |
| Error safety | `/nonexistent-probe` returned `404` with zero stack trace or path disclosure; `dispatch-notifications` failure (`MAIL_MAILER=log` or bad DB path) exited `1` without path/secret disclosure. |
| Disabled defaults | Scheduled checks, alerts, scheduled notifications, and pruning all remained `false` outside the temporary operational test step and were restored to `false` afterwards. |

---

## 4. Operational Lifecycle, Scheduler & SMTP Verification

- **Scheduler registration & default opt-outs:** `php artisan schedule:list` listed `sitepulse:check-monitors` (`* * * * *`), `sitepulse:dispatch-notifications` (`* * * * *`), and `sitepulse:prune-checks` (`0 0 * * *`). Running `schedule:run` under default disabled settings printed `INFO  No scheduled commands are ready to run.`.
- **Execution & overlap protection:** Direct `php artisan sitepulse:check-monitors --limit=1` exited `0` (`elapsed_ms=64`). Holding `Cache::lock('sitepulse:check-monitors:execution')` caused `sitepulse:check-monitors` to skip cleanly (`Skipped monitor check pass: execution overlap lock is currently held.`, `exit=0`).
- **Lifecycle, opt-in execution & pruning:** Two controlled failing check batches via `CheckBatchPersister` transitioned monitor status to `down`, opening `1` incident and `1` notification. Temporarily enabling all four `SITEPULSE_*_ENABLED=true` flags in isolated staging config cache caused `schedule:run` to invoke `sitepulse:check-monitors`. Running `sitepulse:prune-checks --days=30` deleted `1` >30-day row (`aged_remaining=0`), retaining `4` recent checks, `1` incident, and `1` notification before restoring all four flags to `false`.
- **Loopback SMTP + TLS verification (`smtp-fixture-worker.php` with disposable CA):**
  - **Implicit TLS (`smtps`):** `sent=1`, `failed=0`, `status=sent`, `has_retry=false`.
  - **Mandatory STARTTLS (`smtp` + `require_tls=true`):** `sent=1`, `failed=0`, `status=sent`, `has_retry=false`.
  - **Untrusted CA:** Rejected prior to envelope (`sent=0`, `failed=1`, `status=failed`, `attempts=1`, `has_retry=true`).
  - **Missing STARTTLS:** Rejected prior to envelope (`sent=0`, `failed=1`, `status=failed`, `attempts=1`, `has_retry=true`).
  - **Permanent `550` reply:** Terminal failure (`sent=0`, `failed=1`, `status=failed`, `has_retry=false`).
  - **Transient `451` reply:** Retryable failure (`sent=0`, `failed=1`, `status=failed`, `has_retry=true`).
  - **Config cache & fail-closed checks:** `MAIL_TIMEOUT=60` clamped to `5` under `config:cache`; conflicting `MAIL_URL` (`smtp://`) vs `MAIL_SCHEME` (`smtps`) rejected pre-claim (`exit=255`); disabled alerts exited with `Skipped notification dispatch: SITEPULSE_ALERTS_ENABLED is disabled.`.

---

## 5. Backup, Recovery, Redeployment & Rollback Evidence

### SQLite WAL Backup & Restore
1. Wrote live record while SQLite WAL was active (`wal_exists=true`, `wal_size=16512`, `checks=5`).
2. Executed `VACUUM INTO` snapshot (`integrity=ok`, `checks=5`).
3. Restored snapshot into an independent directory (`restore/`) with preserved `APP_KEY`. Copying stale `bootstrap/cache/config.php` initially pointed Laravel to the old `stage/` database path; running `php artisan config:clear && php artisan config:cache` recovered the restored database path cleanly.
4. Verified `PRAGMA integrity_check` = `ok`, exact record counts (`users=1`, `monitors=1`, `checks=5`, `incidents=1`, `notifications=1`), and full Nginx HTTPS login, `/dashboard`, `/monitors/1`, and `/logout` smoke checks.

### MySQL 8.0.46 Backup & Restore
1. Provisioned `sitepulse_stage` with schema-scoped user `sitepulse_ci`, ran `migrate --force` and `create-owner`, and recorded `1` user, `1` monitor, `2` checks, `1` incident, `1` notification.
2. Dumped via `mysqldump --single-transaction --routines --triggers --no-tablespaces` (`18,537` bytes) and restored into empty schema `sitepulse_restored`.
3. Rebuilt `config:cache`, verified `migrate --force` reported `INFO  Nothing to migrate.`, confirmed identical counts (`1, 1, 2, 1, 1`) on `sitepulse_restored`, and verified authenticated `/login` -> `/dashboard` rendering (`MySQL Fixture`).

### Same-Version Redeployment & Rollback Limitations
On the restored SQLite deployment: `php artisan down` returned HTTP `503`, locked `--no-dev` Composer reinstall and fresh `public/build/` replacement completed, `migrate --force` was idempotent (`Nothing to migrate.`), `optimize:clear` + cache rebuild (`config:cache`, `view:cache`) + `php artisan up` preserved the exact `APP_KEY` and all rows (`1, 1, 5, 1, 1`), and authenticated Nginx HTTPS smoke passed. Cross-version `migrate:rollback` / `down()` downgrades are **not** verified safe without dedicated schema tests; rollback requires restoring the pre-upgrade database backup alongside prior source/assets.

---

## 6. Hosting Compatibility Matrix & Unverified Prerequisites

| Target Environment | P05-02 Evidence Scope | Unverified / Remaining Prerequisites |
|---|---|---|
| GitHub Actions Ubuntu `24`/Azure Linux, PHP `8.4.28`, `nginx+php-cgi`, SQLite `3.46.1` | Loopback HTTPS, `--no-dev`, caches, Nginx `public/` isolation, WAL `VACUUM INTO` restore, overlap lock, pruning, loopback SMTP TLS, same-version redeploy | Real external OS `cron` tick, public DNS/ACME TLS, real external SMTP relay & inbox delivery, production traffic concurrency |
| GitHub Actions Linux `php:8.3`, Docker `mysql:8.0.46` | Isolated schema install, `mysqldump --single-transaction`, isolated restore, `migrate --force`, loopback HTTP auth/dashboard | Managed hosted MySQL TLS CA (`MYSQL_ATTR_SSL_CA`), persistent host volume backup policies |
| Local Windows `11` PHP `8.4.28` + unsigned `php_pdo_sqlite.dll` | Blocked at migration by Windows Smart App Control (`3033`/`3077`/`3118`) | Requires code-signed PHP or Linux/WSL2/Docker runtime on host |
| Commercial Linux VPS, Apache/mod_php/FPM, cPanel, CloudLinux, Plesk | Documented in [DEPLOYMENT.md](../DEPLOYMENT.md) and [HOSTING_REQUIREMENTS.md](../HOSTING_REQUIREMENTS.md) | No commercial host deployed; host cron cadence, egress firewall, PHP web/CLI parity, and permissions remain host-specific prerequisites |

---

## 7. Documentation Changes & P05-03 Readiness

- Added [`.github/workflows/deployment-rehearsal.yml`](../../.github/workflows/deployment-rehearsal.yml) (manual `workflow_dispatch` plus guarded P05-02 branch push trigger).
- Created [docs/DEPLOYMENT.md](../DEPLOYMENT.md) covering predeployment, `--no-dev` & asset packaging, web server roots, SQLite/MySQL setup, owner provisioning, caching (`config`, `route`, `view`, `event`), backups/restore, cron, SMTP, opt-ins, upgrade/rollback, troubleshooting, and hosting caveats.
- Updated [README.md](../../README.md), [HOSTING_REQUIREMENTS.md](../HOSTING_REQUIREMENTS.md), [TEST_PLAN.md](../TEST_PLAN.md), [PHASE_05_RELEASE.md](../phases/PHASE_05_RELEASE.md), and [SITEPULSE_PHASE_TRACKER.md](../../SITEPULSE_PHASE_TRACKER.md).
- **Readiness for P05-03:** Deployment rehearsal and operator runbook foundations are complete pending maintainer review and merge of the P05-02 draft PR. The [mandatory accessibility release gate](../phases/PHASE_05_RELEASE.md#mandatory-accessibility-release-gate) remains **OPEN** and Phase 05 remains **IN PROGRESS**.
