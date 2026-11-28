# P05-01 fresh installation and hosting verification

- **Date** 2026-11-28
- **Status** In review. Phase 05 remains IN PROGRESS.
- **Branch** `codex/phase-05-installation-verification`
- **Baseline** `105f94f04a58592af97bd6203b2aad12432c130a`
- **Decision** @ayjed accepted the Phase 04 evidence and documented limitations, conditional on the exact reviewed merge. PR #19 was squash-merged at the baseline above. Its parent is `9c2dadeb4c7bbe1d9e6b5f60e29ddb4e5a89fe1d` and its tree matches the authorized head `6555c1e14a7d17aea9583cb946eeb878a67d6315`. Local main was fast-forwarded to the verified remote. [Phase 04 approval](PHASE_04_FINAL_ACCEPTANCE.md#10-maintainer-approval) · [Source CI](https://github.com/ayjed/SitePulse/actions/runs/46171537838)

## Fresh Windows SQLite installation

Verified Windows PHP CLI 8.4.28 NTS, Composer 2.11.2, Node 26.13.0, npm 11.20.0, SQLite 3.54.1 and Chromium 159.0.8154.6. PHP reported the SQLite and MySQL PDO drivers, OpenSSL, cURL and the application and Composer platform extensions. The working development checkout's database, key, dependencies, environment and generated configuration were outside the installation.

1. Run `git clone --no-local --single-branch --branch main -- <verified-local-repository> <disposable-path>` and check `git rev-parse HEAD` against the baseline. The clone contained no `.env`, vendor, node_modules, SQLite database, config cache or build. Clear inherited app, database, mail, cache, session, queue and scheduler variables in the disposable shell.
2. Run `composer run setup`. It installed 127 locked PHP packages, created an environment and SQLite file, generated a key, ran all 11 migrations, performed the locked npm install, and built 61 Vite modules. npm reported zero vulnerabilities and retained the existing esbuild postinstall policy notice.
3. Pipe a generated synthetic password into `php artisan sitepulse:create-owner --name="Fresh install owner" --email="owner@example.test" --password-stdin`. The new owner was created in the clean database. Password and key values were excluded from the evidence.
4. Start PHP on an ephemeral loopback port. The smoke used `php -S 127.0.0.1:<port> <absolute-path-to-vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php>` from `public/` and scoped Chromium requests to that origin. Verify `/up`, log in, render the dashboard, create a synthetic monitor, open its detail and sign out. A later protected-page request redirected to login.
5. Stop the server, run `php artisan config:cache`, and start a new loopback process. Log in and open the same monitor from the dashboard, then sign out. The application key was unchanged. Clear the cache with `php artisan config:clear` before running tests.

The smoke did not execute a monitoring check. The database held one owner, one monitor, zero checks and zero incidents after the restart. The PostgreSQL and MariaDB families are outside the P05-01 verification matrix.

## SQLite results

| Check | Result |
|---|---|
| Migration and persistence | 11 migrations applied to a new file. Owner and monitor were usable after the server restarted with cached config. |
| Laravel connection | `journal_mode=wal`, `busy_timeout=5000` ms, `foreign_keys=1`. |
| NTFS and writes | The SQLite file, database directory, storage and bootstrap cache inherited four ACL rules each, with no broadly writable allow rule among Everyone, Authenticated Users and BUILTIN Users. The local PHP identity could migrate, persist data, write session state and create the config cache. This is specific to the disposable Windows location. |
| Operational defaults | Retention 30 days. Scheduled checks, alerts, scheduled notifications and pruning all resolved to false. |

The 68.92 MiB workload-specific Phase 02 SQLite WAL variance remains accepted. This installation establishes neither shared-volume behavior nor production load or concurrency. [Phase 02 acceptance](PHASE_02_FINAL_ACCEPTANCE.md)

## MySQL and hosting compatibility

The available local server executable identified itself as MariaDB 10.4.32. Docker was unavailable and WSL was not installed. A new MySQL 8.0 daemon, account and browser installation could not be verified locally. No existing database was used. The verified CI job bootstraps an isolated MySQL 8.0 container, uses a disposable schema-scoped account, runs fresh migrations and exercises authentication, monitor and incident persistence in the full PHP suite. Provisioning, frontend compilation and the browser smoke were verified on local SQLite. [CI workflow](../../.github/workflows/ci.yml)

| Environment | Evidence |
|---|---|
| Windows PHP 8.4.28 with file-backed SQLite | Fresh install and browser flow verified. |
| GitHub Actions Linux PHP 8.3 and 8.4 with SQLite | CI verification. This does not establish compatibility with a shared host or a specific web server. |
| GitHub Actions Linux PHP 8.3 with MySQL 8.0 | Isolated schema, migrations and compatibility tests. Named-host installation and browser verification remain open. |
| VPS, container hosting, cPanel, Plesk or other shared hosting | Deployment prerequisites documented. Actual host, provider egress, CLI/web-SAPI parity and restorable backups require P05-02 evidence. |

## Production prerequisites and documentation corrections

Verify PHP CLI and web extensions, Composer lock compatibility and a supported Node build host. Package the matching Vite manifest and assets for targets that deploy prebuilt frontend files. Serve `public/` exclusively and route application requests to `public/index.php`. Scope write access to the database/runtime paths, keep secrets and logs private and preserve the application key. Establish database backups and verify recovery before enabling scheduled operations. Verify cron at one-minute cadence, direct outbound traffic and DNS, CA trust and process and memory limits on the intended host. [Hosting requirements](../HOSTING_REQUIREMENTS.md) · [Laravel deployment guidance](https://laravel.com/docs/13.x/deployment)

Use `APP_ENV=production`, `APP_DEBUG=false`, an HTTPS `APP_URL`, secure session cookies and a dedicated database account. Apply configuration changes before rebuilding the cache. Alert opt-in requires authenticated implicit TLS or mandatory STARTTLS, with a trusted matching certificate. Configuring and contacting a staging provider is P05-02 work.

A separate production configuration probe used an isolated `APP_CONFIG_CACHE` and a synthetic relay name. Laravel resolved production mode, debug off, HTTPS URL, Secure/HttpOnly/SameSite Lax cookies and all four opt-ins disabled. The resolved SMTP transport required TLS and clamped the synthetic 60-second DSN override to five seconds. This was a construction check. The separate cache was cleared afterwards.

The README now separates fresh SQLite and MySQL setup paths, puts owner provisioning before sign-in, removes stale dashboard placeholder wording, and documents cache and build recovery. Hosting guidance distinguishes verified local and CI evidence from deployment targets and documents permissions, web roots, direct egress and backup prerequisites.

## Verification and next gate

| Check | Result |
|---|---|
| Composer strict validation and locked platform check | Passed. |
| Composer locked audit | Passed, zero known advisories. |
| Locked npm install and Vite production build | Passed. npm reported zero vulnerabilities and the build transformed 61 modules. The esbuild install-script notice remained. |
| Pint | Passed in the disposable checkout. |
| Fresh installation browser smoke | Two successful flows, including a restart with cached configuration. |
| Full PHP suite | `php artisan test --compact --no-ansi --do-not-cache-result` passed 448 tests with 2,927 assertions, including the setup, cache and authentication regressions. |
| Complete browser suite | `npm run test:browser -- --workers=2` passed 17 tests in 2.6 minutes. |

See the draft PR for the four exact-head CI outcomes. P05-02 requires acceptance of this evidence, explicit authorization and a named isolated staging target. Verify clean MySQL installation on the intended target if required, and rehearse backup and restore, web and CLI parity, cron and authenticated mail with controlled data. Phase 05 remains in progress. Public release requires all release gates and explicit maintainer authorization. [Phase 05 sequence and open accessibility gate](../phases/PHASE_05_RELEASE.md)
