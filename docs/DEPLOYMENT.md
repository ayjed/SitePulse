# SitePulse Operator Deployment Runbook

**Status:** P05-02 Operational Runbook (Phase 05 — APPROVED & COMPLETE; [`v0.1.0`](https://github.com/ayjed/SitePulse/releases/tag/v0.1.0) published `2026-12-14`)
**Scope:** Self-hosted deployment on compatible PHP `8.3` / `8.4` environments with SQLite (WAL) or MySQL `8.0`.

> Always distinguish local/CI rehearsal evidence from verified deployment on your exact production host or provider. Do not enable scheduled monitoring, alerts, or pruning until deployment, backups, and mail configuration have been verified on the target host.

---

## 1. Predeployment Checklist

- Confirm **PHP 8.3 or 8.4** (both CLI and web SAPI) with all required extensions: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `iconv`, `json`, `libxml`, `mbstring`, `openssl`, `pcre`, `pdo`, `session`, `tokenizer`, `xml`, plus `pdo_sqlite` (default) or `pdo_mysql` (MySQL 8.0).
- Check the locked production platform requirements with `composer check-platform-reqs --no-dev --lock` when Composer is available. Pre-built bundles still depend on the same PHP extensions; confirm the CLI and web SAPI modules directly on hosts without Composer.
- Confirm **Composer 2.7+** (unless deploying a pre-built release package) and build-host **Node.js `^20.19.0 || >=22.12.0` + npm** for asset compilation.
- Confirm direct outbound HTTP/HTTPS connectivity (ports `80`, `443`, `8080`, `8443`), DNS resolution, and an up-to-date CA bundle (`curl` and PHP OpenSSL).
- Confirm **1-minute system cron** access running PHP CLI as an identity aligned with web-SAPI write permissions on `storage/`, `bootstrap/cache/`, and `database/` (for SQLite WAL).
- Deploy the web app on one host and keep its `storage/framework/session-locks/` on a private writable local filesystem where PHP workers can take exclusive `flock` locks. Use the same lock directory for every active worker. Use `SESSION_DRIVER=database` for production. File sessions are supported on a suitable local filesystem. Multi-host deployments and network filesystem locking are unsupported.
- Verify whether your host enforces OS application-control policies (see [Windows Smart App Control note](HOSTING_REQUIREMENTS.md#33-development-workstation-caveat-windows-smart-app-control)).

---

## 2. Installation & Frontend Asset Preparation

Production deployments MUST exclude development/testing packages (`pestphp/pest`, `mockery`, `faker`, `pint`, `pail`):

```bash
# On the build host / CI (PHP/Composer + Node.js required so Tailwind @source scans Laravel pagination Blade views cleanly):
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
npm ci --no-fund
npm run build

# On the target runtime host (when deploying pre-built public/build/ from the build host/CI):
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
composer check-platform-reqs --no-dev --lock
```

Deploy the matching `public/build/` directory (including `public/build/manifest.json`) generated from the same Git revision. Do **not** deploy `node_modules/` to the runtime host, and do **not** run `composer run setup` on an already-initialized production database without reviewing `.env` and `APP_KEY` first. Note: `resources/css/app.css` includes `@source` paths for `vendor/laravel/framework/.../Pagination/resources/views/*.blade.php` and `storage/framework/views/*.php`; building assets without installed Composer `vendor/` omits pagination view utility scanning (`48,499` B vs `52,168` B CSS observed), while uncleared `storage/framework/views/*.php` expands CSS output (clear previously compiled `storage/framework/views/*.php` views before rebuilding in an active checkout).

Keep the default `SESSION_LIFETIME=120` unless your operating policy requires another positive whole number of minutes. The one-minute minimum has a 30-second configured warning. Rebuild the configuration cache and drain or reload PHP web workers if OPcache is active so running processes pick up the updated config. Owners with pre-upgrade sessions must sign in again. Use the built JavaScript assets for the warning and manual renewal. [Session timing decision](decisions/ADR-0007-owner-idle-session-extension.md)

---

## 3. Web-Server Configuration Requirements

- Set the web server **DocumentRoot / root** strictly to `<app-root>/public` — never the repository root.
- Route non-static requests to `public/index.php`.
- Block direct HTTP access to dotfiles (`.env`, `.git/`), `storage/`, `database/`, `bootstrap/`, `composer.*`, and `vendor/`.
- Ensure HTTPS terminates cleanly at the web server or reverse proxy so Laravel receives HTTPS scheme context (`HTTPS=on` or trusted proxy `X-Forwarded-Proto: https`).

**Nginx FastCGI reference pattern** (adapt socket/port and TLS paths to your host):

```nginx
server {
    listen 443 ssl;
    root /var/www/sitepulse/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param HTTPS on;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }

    location ~ /\.(?!well-known).* { deny all; }
    location ~ \.php$ { return 404; }
}
```

**Apache `2.4+` reference notes:** Point `DocumentRoot` to `/var/www/sitepulse/public` with `AllowOverride All` (to honor [public/.htaccess](../public/.htaccess)) and `mod_rewrite` + `mod_ssl` enabled.

> Refer to [Section 13](#13-verified-versus-unverified-hosting-environments) before assuming compatibility with a specific commercial host, Apache configuration, or shared-hosting panel.

---

## 4. SQLite & MySQL Configuration

### SQLite (Default)
- `config/database.php` defaults to `journal_mode=wal`, `busy_timeout=5000` ms, `synchronous=normal`, `foreign_key_constraints=true`, and `transaction_mode=DEFERRED`.
- Create `database/` writable by **both** the web SAPI user and the cron CLI user so SQLite `-wal` and `-shm` sidecar files can be created and updated without `SQLITE_BUSY` errors.

### MySQL 8.0
- Create a dedicated InnoDB schema (`utf8mb4` / `utf8mb4_unicode_ci`) and a **schema-scoped** user (grant privileges only on that schema; avoid global `SUPER` / root accounts).
- Set `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT=3306`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env`.
- MariaDB uses `DB_CONNECTION=mariadb` and `pdo_mysql`. See [local compatibility evidence](HOSTING_REQUIREMENTS.md#35-database-requirements). Rehearse migration, backup and restore on a disposable instance of the intended version before rollout. Managed database services remain unverified.

---

## 5. Production Security Settings & Caching

Set mandatory production values in `.env` before generating caches:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://status.example.com
LOG_LEVEL=warning
SESSION_SECURE_COOKIE=true
```

1. **Generate `APP_KEY` once** in a fresh `.env` (via `php -r 'require "vendor/autoload.php"; exit(\App\Support\EnvironmentSetup::prepare(getcwd()));'` or `php artisan key:generate --force` before any user/monitor data exists) and store an encrypted backup copy offline. Never rotate `APP_KEY` casually on a live install — existing encrypted payloads/sessions become unreadable.
2. **Restrict permissions (POSIX hosts):**
   ```bash
   chmod 0600 .env
   chmod 0750 storage bootstrap/cache database
   chmod 0640 database/database.sqlite   # SQLite only; match group to shared web/CLI group
   ```
   On Windows hosts, configure restrictive NTFS ACLs (remove broad `Everyone` / `Users` write grants) because PHP `chmod()` does not enforce POSIX modes.
   Verify the intended PHP web identity can create and exclusively lock files in `storage/framework/session-locks/`. Apply a restrictive directory mode or equivalent ACL and keep runtime storage beyond the public document root. Do not replace or remove lock files while workers run.
3. **Build production caches** after editing `.env`:
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   php artisan event:cache
   ```
   > **Note:** Clear caches cleanly (`php artisan optimize:clear`) before rebuilding whenever `.env`, routes, or filesystem paths change.

---

## 6. Database Migration & Owner Provisioning

```bash
php artisan migrate --force --no-interaction
php artisan sitepulse:create-owner --name="Site Owner" --email="owner@example.com" --password-stdin
```

- Passwords must be 12–72 characters with uppercase, lowercase, digits, and symbols (`bcrypt`, `BCRYPT_ROUNDS=12`).
- `php artisan db:seed` intentionally seeds **zero** users.
- Verify `/up` returns HTTP `200`, sign in over `https://`, verify the session cookie has `Secure`, `HttpOnly`, and `SameSite=Lax`, create/view a test monitor or check empty dashboard, and confirm unauthenticated requests to `/dashboard` redirect to `/login`.

---

## 7. Backup & Restore

### SQLite (WAL-Safe Procedure)
Never copy `database/database.sqlite` alone while processes are running: uncheckpointed frames in `-wal` will be omitted, corrupting point-in-time state. Use one of:
- `sqlite3 database/database.sqlite ".backup '/secure/backups/sitepulse-$(date -u +%F).sqlite'"`, **or**
- PHP PDO `VACUUM INTO`:
  ```bash
  php -r '$p = new PDO("sqlite:" . realpath("database/database.sqlite")); $p->exec("VACUUM INTO " . $p->quote("/secure/backups/sitepulse.sqlite"));'
  ```

Verify every backup (`PRAGMA integrity_check;` must return `ok`) and test restoring into an independent staging path alongside the matching `APP_KEY`.

### MySQL 8.0
```bash
mysqldump --single-transaction --routines --triggers --no-tablespaces -h 127.0.0.1 -u <user> -p <schema> > sitepulse-backup.sql
```
Verify restore into a clean schema (`mysql ... < restored_schema < sitepulse-backup.sql`), confirm `php artisan migrate --force` is a no-op (`Nothing to migrate`), and check row counts (`users`, `monitors`, `check_results`, `incidents`, `incident_notifications`).

### Recovering from a Stale Config Cache
If restored files or `.env` point to a new path or database and Laravel continues targeting the old path, a stale `bootstrap/cache/config.php` is active:
```bash
php artisan config:clear
php artisan config:cache
```

During an isolated restore, discard session rows or file sessions before accepting traffic and require fresh sign-in. A full database backup may contain session rows and deserves the same confidentiality as other authentication data. Session lock files contain no durable data. Leave them out of backups and let replacement workers create a private lock directory on the target.

---

## 8. Scheduler Configuration

Install a 1-minute cron entry using the same PHP binary/INI and filesystem permissions as the application:

```cron
* * * * * /usr/bin/php /var/www/sitepulse/artisan schedule:run >> /dev/null 2>&1
```

Registered schedules ([routes/console.php](../routes/console.php)):
- `sitepulse:check-monitors`: every minute (`withoutOverlapping(10)`), gated by `SITEPULSE_SCHEDULED_CHECKS_ENABLED=true`.
- `sitepulse:dispatch-notifications`: every minute (`withoutOverlapping(10)`), gated by `SITEPULSE_ALERTS_ENABLED=true` **and** `SITEPULSE_SCHEDULED_NOTIFICATIONS_ENABLED=true`.
- `sitepulse:prune-checks`: daily (`withoutOverlapping(30)`), gated by `SITEPULSE_PRUNE_CHECKS_ENABLED=true`.

`schedule:list` shows all commands regardless of opt-in flags; `schedule:run` skips commands whose opt-in flags resolve to `false` in `config/sitepulse.php` / cached config.

---

## 9. SMTP Configuration

Alert delivery requires `MAIL_MAILER=smtp` with **implicit TLS** (`smtps`) or **mandatory STARTTLS** (`smtp` + `MAIL_REQUIRE_TLS=true`) and valid peer certificate + hostname matching (`BoundedSmtpMailManager`):

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtps              # OR: MAIL_SCHEME=smtp with MAIL_REQUIRE_TLS=true
MAIL_REQUIRE_TLS=true
MAIL_HOST=smtp.provider.example
MAIL_PORT=465                  # 465 (smtps) or 587 (starttls)
MAIL_USERNAME=provider-user
MAIL_PASSWORD=provider-secret
MAIL_TIMEOUT=5                 # Clamped cleanly to 1-5 seconds even if higher
MAIL_FROM_ADDRESS=alerts@example.com
```

- Rebuild config cache after any change (`php artisan config:cache`).
- Plaintext relays, opportunistic STARTTLS, disabled verification flags (`verify_peer=false`), conflicting `MAIL_URL` vs `MAIL_SCHEME` declarations, and global `mail.to` overrides fail closed prior to claiming outbox rows.
- Retry policy remains bounded (3 default attempts with 60s/120s backoff; 5xx permanent; 4xx/ambiguous acceptance retried — see [ADR-0004](decisions/ADR-0004-incident-state-and-alerts.md)).

---

## 10. Operational Opt-Ins

All automation defaults to disabled (`false`). Enable step by step only after verifying web, DB, cron, and SMTP:
1. `SITEPULSE_SCHEDULED_CHECKS_ENABLED=true`
2. `SITEPULSE_ALERTS_ENABLED=true` (enables manual `sitepulse:dispatch-notifications` runs)
3. `SITEPULSE_SCHEDULED_NOTIFICATIONS_ENABLED=true` (enables 1-minute scheduler dispatch)
4. `SITEPULSE_PRUNE_CHECKS_ENABLED=true` (enables daily pruning beyond `SITEPULSE_HISTORY_RETENTION_DAYS=30`)

Run `php artisan config:cache` and reload or drain active PHP web workers after each `.env` change so OPcache-resident workers observe the updated flags.

---

## 11. Upgrade & Rollback

### Safe Redeployment / Upgrade
1. Take a verified SQLite WAL-safe or MySQL backup and confirm `.env` (`APP_KEY`) backup exists.
2. Enable maintenance mode: `php artisan down` (returns HTTP `503`). Drain active PHP web workers before switching code or a storage path. Keep a common lock directory until the old workers have finished.
3. Deploy updated source, run `composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader`, and sync matching `public/build/` assets.
4. Run `php artisan migrate --force --no-interaction`.
5. Clear stale caches and rebuild production caches:
   ```bash
   php artisan optimize:clear
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   php artisan event:cache
   ```
6. Resume traffic: `php artisan up`, then run the `/up`, `/login` and authenticated `/dashboard` smoke tests. An upgrade from before the idle-deadline implementation requires every existing owner session to sign in again. Verify the effective session settings in the target configuration cache.

### Rollback
- **Application rollback:** Put site in maintenance (`php artisan down`), restore the prior release directory + matching `public/build/` + `.env` (`APP_KEY` preserved), run `php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache`, then `php artisan up`.
- **Database compatibility warning:** Laravel `down()` migrations are **not** proven downgrade-safe across versions without explicit rehearsal. If a failed upgrade applied schema or data migrations, restore the **pre-upgrade database backup** into a clean database file/schema matching the rolled-back code rather than running `migrate:rollback` blindly in production.
- Drain workers and clear copied session state on rollback before resuming service. Verify fresh owner sign-in against the rolled-back code and assets.

The P05-06 release-candidate audit is complete. Its session-specific checks and remaining evidence gaps are recorded in the [P05-06 engineering handoff](audits/P05_ENGINEERING_HANDOFF.md#p05-06-final-release-candidate-audit). Validate deployment topology and hosting constraints for each target environment; the audit does not establish compatibility with untested production hosts (see [Section 13](#13-verified-versus-unverified-hosting-environments)).

---

## 12. Troubleshooting

| Symptom | Likely Cause & Resolution |
|---|---|
| `could not find driver` (`pdo_sqlite`) on Windows | Windows Smart App Control blocked unsigned `php_pdo_sqlite.dll` (`windows.php.net`). Do **not** disable SAC; use Linux/WSL2/Docker or a code-signed PHP runtime ([HOSTING_REQUIREMENTS.md](HOSTING_REQUIREMENTS.md#33-development-workstation-caveat-windows-smart-app-control)). |
| Restored instance still reads old DB path or old SMTP config | Stale `bootstrap/cache/config.php`. Run `php artisan config:clear && php artisan config:cache`. |
| `Notification dispatch aborted after a database error.` | `dispatch-notifications` encountered a DB connection/query error (`APP_DEBUG=false` suppresses raw paths). Check `storage/logs/laravel.log` and DB connectivity/permissions. |
| `Skipped notification dispatch: valid SMTP configuration is required.` | `MAIL_MAILER` is `log`/`array`, `MAIL_REQUIRE_TLS` is missing for `smtp`, or `MAIL_URL` conflicts with `MAIL_SCHEME`. Fix `.env` and rebuild `config:cache`. |
| `schedule:run` prints `No scheduled commands are ready to run` | Expected while `SITEPULSE_*_ENABLED` flags remain `false` (or outside daily window for `prune-checks`). Check `config:cache` values via `php artisan config:show sitepulse`. |

---

## 13. Verified Versus Unverified Hosting Environments

| Environment | Current Evidence | Status |
|---|---|---|
| GitHub Actions `ubuntu-latest` — PHP `8.4` & `8.3` / SQLite WAL | Installation, full suite, Chromium E2E (`ci.yml`) + P05-02 production-style rehearsal (`deployment-rehearsal.yml`) | **CI-rehearsed** (not commercial provider parity) |
| GitHub Actions `ubuntu-latest` — PHP `8.3` / MySQL `8.0` container | Full migrations, compatibility suite (`ci.yml`) + isolated `mysqldump`/restore rehearsal (`deployment-rehearsal.yml`) | **CI-rehearsed** (container service only) |
| Local Windows `PHP 8.4.28` / SQLite (`Smart App Control`) | P05-01 smoke succeeded earlier; P05-02 staging blocked on `php_pdo_sqlite.dll` by SAC Event `3033`/`3077`/`3118` | **Blocked under current Windows SAC policy** |
| Local Windows Apache `2.4.58` HTTPS probe | Static/PHP probe reached `200 OK`; full SitePulse Laravel rehearsal blocked downstream by `pdo_sqlite` SAC block | **Not completed for SitePulse** |
| Production Nginx / Apache Linux VPS, Docker, cPanel, CloudLinux, Plesk | Documented reference guidance only | **Unverified until host rehearsal** |
| Shared hosts without 1-min cron / CLI / direct outbound TCP | Incompatible or unverified | **Unsupported / unverified** |

---

<a id="14-production-release-packaging-p05-07-target-format"></a>
## 14. Production Release Packaging (`v0.1.0`)

SitePulse `v0.1.0` is published. The official release distributes **both** GitHub-generated source archives and a pre-built production bundle alongside `SHA256SUMS`, built from tag [`v0.1.0`](https://github.com/ayjed/SitePulse/releases/tag/v0.1.0) (`ba8d11b429f4be16e829bef1d8ee07dfcf4bd924):

- **Choosing a distribution format (for operators):**
  - **`sitepulse-v0.1.0.tar.gz` (Pre-built production bundle):** Recommended for deployment hosts lacking Node.js or Composer. Includes clean application source, locked `--no-dev` Composer `vendor/` dependencies, pre-built Vite `public/build/` assets, `LICENSE`, and `THIRD_PARTY_NOTICES.md`. Target hosts still require `PHP 8.3` or `8.4`, the extensions in [Section 1](#1-predeployment-checklist), `.env` setup, migrations, and CLI owner onboarding.
  - **GitHub-generated source archives (`.tar.gz` / `.zip`):** Exports tracked repository files only; building from a source archive requires PHP, Composer `2.7+`, and Node.js `^20.19.0 || >=22.12.0` (`composer install --no-dev --optimize-autoloader`, `npm ci --no-fund`, `npm run build`).
- **Published release assets:**
  1. GitHub-generated source archives (`.tar.gz` and `.zip`), available from the [release page](https://github.com/ayjed/SitePulse/releases/tag/v0.1.0).
  2. [`sitepulse-v0.1.0.tar.gz`](https://github.com/ayjed/SitePulse/releases/download/v0.1.0/sitepulse-v0.1.0.tar.gz) — production bundle containing application source, locked `--no-dev` Composer dependencies (`vendor/`), compiled frontend assets (`public/build/`), root [`LICENSE`](../LICENSE) (MIT), [`CHANGELOG.md`](../CHANGELOG.md), and [`THIRD_PARTY_NOTICES.md`](../THIRD_PARTY_NOTICES.md). SHA-256: `2db491ebfd679fd4a41b4dfaa0e7c11b9ceb5535dfdf35eb8240937cd9b8fdef`.
  3. [`SHA256SUMS`](https://github.com/ayjed/SitePulse/releases/download/v0.1.0/SHA256SUMS) — single-entry manifest covering the production bundle (see [Section 15](#15-release-checksum--clean-extraction-verification-steps-67); SHA-256 digests provide file-integrity verification, not independent publisher authentication).

> [!IMPORTANT]
> The official `v0.1.0` release is already published; use its uploaded assets linked above. Bundles built with `--non-release` are rehearsal artifacts, not published release assets. The build and verification procedures below document reproducibility and must not be used to replace or republish the existing tag or assets.

### Mandatory Inclusions and Exclusions

The production bundle MUST include required application source, `.env.example`, runtime `--no-dev` `vendor/`, compiled `public/build/` assets, installation documentation, `LICENSE`, `CHANGELOG.md`, and `THIRD_PARTY_NOTICES.md`, and MUST exclude:
- `.env` files, credentials, `auth.json`, `storage/*.key`, `*.pem`/`*.p12`/`*.pfx` keys, and `APP_KEY` values (retain `.env.example` only)
- Development databases (`*.sqlite*`)
- Session files (`storage/framework/sessions/*`), `storage/framework/session-locks/`, Laravel maintenance files (`storage/framework/down`, `storage/framework/maintenance.php`), runtime cache/testing data, and runtime logs (`storage/logs/*.log`)
- Build-host Laravel cache files (`bootstrap/cache/*.php` and stale `storage/framework/views/*.php`)
- `node_modules/`, `public/hot`, and Composer development-only dependencies (`pestphp/*`, `phpunit/*`, `mockery/*`, `fakerphp/*`, `laravel/pint`, `laravel/pail`, `nunomaduro/collision`)
- Git internals (`.git/`), `.phpunit.cache/`, `coverage/`, browser test traces (`playwright-report/`, `test-results/`, `storage/app/private/browser-*`), hardlinks, special files, symlinks outside relative `vendor/bin/*`, duplicate normalized archive paths, and private fixture data

### Reproducible Build and Verification Procedure

Use [`scripts/package-release.sh`](../scripts/package-release.sh) to reproduce and verify a release bundle (it validates paths safely before creating directories, strips inherited host env overrides, runs `git archive` + `--no-dev` Composer + `rm -f storage/framework/views/*.php` + `npm run build` in an exclusive `0700` `mktemp -d` workspace, writes verified artifacts atomically via `O_EXCL` only on success without overwriting user files, and invokes [`scripts/verify-release-archive.sh`](../scripts/verify-release-archive.sh) for structured `python3` `tarfile` inspection and single-entry `SHA256SUMS` validation):

```bash
# Rehearsal build on preparation branch (outputs labeled *-rehearsal-nonrelease.tar.gz):
./scripts/package-release.sh --version v0.1.0 --commit HEAD --output-dir /tmp/sitepulse-rehearsal --non-release

# Final release artifact build from the approved release commit on main:
./scripts/package-release.sh --version v0.1.0 --commit "<approved-main-sha>" --output-dir /tmp/sitepulse-v0.1.0-dist
```

Equivalent manual staging inside a clean `<work-root>/sitepulse-v0.1.0/` directory exported from `git archive <commit>`:

```bash
# 1. Install locked production Composer dependencies (no dev packages):
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

# 2. Install locked npm dependencies in the build environment:
npm ci --no-fund

# 3. Clear any stale compiled Blade views before scanning Tailwind @source paths:
rm -f storage/framework/views/*.php

# 4. Build compiled Vite / @fontsource production assets into public/build/:
npm run build

# 5. Remove build-only node_modules/, clear build-host caches/logs/sessions/locks, and archive
#    using the named directory root so relative symlinks in vendor/bin/* stay valid:
rm -rf node_modules .git auth.json public/hot storage/framework/session-locks
rm -f bootstrap/cache/*.php storage/framework/views/*.php database/*.sqlite*
find storage/logs storage/framework/sessions storage/framework/cache/data storage/framework/testing storage/app/private storage/app/public -mindepth 1 ! -name '.gitignore' -delete
tar --sort=name --mtime="$(git show -s --format=%cI HEAD)" --owner=0 --group=0 --numeric-owner \
    -czf ../sitepulse-v0.1.0.tar.gz -C .. sitepulse-v0.1.0
```

---

## 15. Release Checksum & Clean Extraction Verification (Steps 6–7)

For operators installing from the published release, or when verifying a future release candidate:

```bash
# 6. Verify SHA-256 checksums across the published production archive (integrity verification, not publisher authentication) and run full archive hygiene validation:
sha256sum --strict -c SHA256SUMS
# ./scripts/verify-release-archive.sh --archive sitepulse-v0.1.0.tar.gz --checksums SHA256SUMS --expected-prefix sitepulse-v0.1.0

# 7. Extract safely into a clean deployment or verification directory and verify compatibility & setup:
mkdir -p /tmp/sitepulse-verify && tar -xzf sitepulse-v0.1.0.tar.gz -C /tmp/sitepulse-verify --strip-components=1
cd /tmp/sitepulse-verify

# Verify bundle hygiene, notices, built assets, and locked host PHP extensions:
test -f LICENSE && test -f THIRD_PARTY_NOTICES.md && test -f CHANGELOG.md && test -f public/build/manifest.json
composer check-platform-reqs --no-dev --lock   # optional if Composer 2.7+ is installed on target host

# Verify clean startup (configure production .env, APP_KEY, local session-locks, migrations, CLI onboarding, caches):
cp .env.example .env && chmod 0600 .env
touch database/database.sqlite && chmod 0600 database/database.sqlite
mkdir -p storage/framework/session-locks && chmod 0700 storage/framework/session-locks
php artisan key:generate --force
php artisan migrate --force --no-interaction
php artisan sitepulse:create-owner --name="Release Check" --email="owner@example.test" --password-stdin
php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache
```

Configure Nginx/Apache DocumentRoot to `<app-root>/public`, configure the 1-minute `schedule:run` cron and `MAIL_MAILER=smtp` TLS relay per [Sections 3–10](#3-web-server-configuration-requirements), verify `/up`, `/login`, owner authentication, and backups, and only then opt in to `SITEPULSE_*_ENABLED=true`. After verifying on a disposable test instance, remove `/tmp/sitepulse-verify` so no rehearsal artifacts linger.

Under `P05-07` (`release/v0.1.0-preparation`, source commit `62634f573fae23cf8ad920aefd82b3179bae049b` after security hardening commits `347fce4` / `4dd0da6` / `bd6fd52`), `./scripts/package-release.sh --version v0.1.0 --commit HEAD --non-release` built a fresh non-release rehearsal tarball (`sitepulse-v0.1.0-rehearsal-nonrelease.tar.gz`, `8,278` members, `10,169,742` bytes, SHA-256 `74cddd8d030e88e9a46dd618303b68318e23ff595d077661d48c6641117f075c`) into an exclusive `0700` `mktemp -d` output directory, passed strict single-entry `SHA256SUMS` & structured `tarfile` inspection, verified zero broken `vendor/bin/*` symlinks, passed `composer check-platform-reqs --no-dev --lock`, verified `APP_ENV=production`/`APP_DEBUG=false`/`SESSION_SECURE_COOKIE=true` with all four opt-in flags `false`, and passed HTTP `200` `/up`, guest `302 -> /login`, HTTP `200` `/login` with self-hosted built CSS/JS (`app-dq3h5v1A.css` / `app-O4mCXg0L.js`), and authenticated owner `/dashboard` (`200`), preserving the hosting limitations in [Section 13](#13-verified-versus-unverified-hosting-environments). Following [PR #28](https://github.com/ayjed/SitePulse/pull/28) integration at `ba8d11b429f4be16e829bef1d8ee07dfcf4bd924` (`2026-12-14`, post-merge CI [49286147803](https://github.com/ayjed/SitePulse/actions/runs/49286147803) `4/4` PASS), the published [`sitepulse-v0.1.0.tar.gz`](https://github.com/ayjed/SitePulse/releases/download/v0.1.0/sitepulse-v0.1.0.tar.gz) bundle (`8,278` members, `10,097,671` bytes, SHA-256 `2db491ebfd679fd4a41b4dfaa0e7c11b9ceb5535dfdf35eb8240937cd9b8fdef`) and [`SHA256SUMS`](https://github.com/ayjed/SitePulse/releases/download/v0.1.0/SHA256SUMS) (`90` bytes) passed public download verification, clean SQLite production setup, and authenticated owner `/dashboard` (`200`, bundled CSS `app-CS0VEqvU.css` & JS `app-O4mCXg0L.js`).
