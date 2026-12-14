# SitePulse v0.1.0 — Technical Release Notes

> These are the final technical release notes for the official `v0.1.0` release, published on `2026-12-14`. The legacy `_DRAFT` filename is retained to preserve existing release-note and historical audit links.

SitePulse `v0.1.0` is a lightweight, self-hosted, single-owner HTTP and HTTPS website monitoring application built with Laravel 13, Livewire 4, and Tailwind CSS v4. It runs on compatible PHP infrastructure with SQLite (WAL) or MySQL 8.0 and a standard one-minute system cron scheduler.

## Highlights

- **Self-hosted HTTP & HTTPS website monitoring:** Create, edit, pause, and resume monitors with configurable `1`, `5`, `10`, `15`, `30`, and `60`-minute intervals, `2–15`-second timeouts (default `10s`), custom expected HTTP status ranges (default `200–299`), and explicit probe identification (`SitePulse/1.0 (+https://github.com/ayjed/SitePulse)` — protocol identifier kept separate from application release `v0.1.0`).
- **Observed uptime & latency history:** Tracks `24h`, `7d`, and `30d` observed-check uptime, renders an accessible SVG latency sparkline alongside a collapsible HTML data table fallback, displays bounded cursor-paginated check history, and retains raw check records for `30` days by default (`SITEPULSE_HISTORY_RETENTION_DAYS=30`) while preserving incident history.
- **Incident tracking & recovery:** Uses consecutive failure/recovery confirmation ($N=2$ failed probes to confirm `Down` and open an incident; $M=2$ healthy probes to confirm `Operational` and resolve with measured duration) alongside `Degraded`, `Down · recovering`, `Paused`, and `Not checked` states and monotonic `monitors.revision` stale-result protection.
- **TLS certificate expiry monitoring:** Validates HTTPS peer certificate chains and hostnames on every HTTPS hop, records leaf certificate expiration and verification timestamps on monitor detail views, and queues expiry warning notifications within the configurable default `14`-day UTC window (`SITEPULSE_TLS_EXPIRY_WARNING_DAYS=14`).
- **Authenticated SMTP notifications:** Asynchronous notification dispatcher (`sitepulse:dispatch-notifications`) requiring `MAIL_MAILER=smtp` with verified implicit TLS (`smtps`) or mandatory STARTTLS (`MAIL_REQUIRE_TLS=true`), `1–5s` socket inactivity timeouts, bounded retry backoff, and cryptographic outbox claim fencing (`claim_token` / `claim_version`).
- **Responsive light & dark interfaces:** Automatic system light/dark semantic color palette (`--sp-*` tokens), high-contrast / `forced-colors` boundary compatibility, self-hosted `Inter` and `Roboto Mono` fonts (zero external font/CDN fetches), and keyboard-operable idle-session warning/renewal (`120`-minute default) that preserves unsaved form drafts.

## Requirements & Tested Environments

- **PHP:** `8.3` or `8.4` (CLI + web SAPI) with extensions `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `mbstring`, `openssl`, `pdo`, `session`, `tokenizer`, `xml`, `zip`, plus `pdo_sqlite` (default) or `pdo_mysql`.
- **Supported & CI-tested databases:** SQLite `3.35.0+` with Write-Ahead Logging (`WAL`, `busy_timeout=5000 ms`, `foreign_keys=ON`) and MySQL `8.0` InnoDB (`utf8mb4` / `utf8mb4_unicode_ci`) with a schema-scoped user.
- **Tooling:** Pre-built production releases (`sitepulse-v0.1.0.tar.gz`) bundle locked `--no-dev` `vendor/` packages and compiled `public/build/` assets so Composer and Node.js are optional on the target runtime host (`composer check-platform-reqs --no-dev --lock` requires Composer `2.7+` if run). Source-archive builds require Composer `2.7+` and Node.js `^20.19.0 || >=22.12.0` (`npm ci && npm run build`).
- **Topology & Cron:** Single application host using database sessions (default) or local file sessions, a shared private writable `storage/framework/session-locks/` directory with local OS `flock` support across all PHP workers, and 1-minute cron (`php artisan schedule:run`) running under aligned file permissions. See [HOSTING_REQUIREMENTS.md](HOSTING_REQUIREMENTS.md) and [DEPLOYMENT.md](DEPLOYMENT.md).

## Distribution, Installation & Upgrade Guidance

- **Published distribution assets:**
  1. [`sitepulse-v0.1.0.tar.gz`](https://github.com/ayjed/SitePulse/releases/download/v0.1.0/sitepulse-v0.1.0.tar.gz) — production bundle containing clean source, `--no-dev` Composer dependencies, compiled Vite assets (`public/build/`), `LICENSE`, `CHANGELOG.md`, and `THIRD_PARTY_NOTICES.md`.
  2. GitHub-generated source archives (`Source code (tar.gz)` and `.zip`), available from the [v0.1.0 release page](https://github.com/ayjed/SitePulse/releases/tag/v0.1.0).
  3. [`SHA256SUMS`](https://github.com/ayjed/SitePulse/releases/download/v0.1.0/SHA256SUMS) — single-entry cryptographic SHA-256 digest file for the production bundle (`sha256sum --strict -c SHA256SUMS`; SHA-256 checksums verify download integrity rather than independent publisher authentication).
- **Quick install & verification:** Verify `SHA256SUMS`, extract cleanly, copy `.env.example` to `.env` with `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`, `SESSION_SECURE_COOKIE=true`, generate `APP_KEY` once, run `php artisan migrate --force`, provision the owner account with `php artisan sitepulse:create-owner --password-stdin` (minimum 12-character password; database seeding creates zero users), cache config/routes/views/events, and explicitly enable `SITEPULSE_SCHEDULED_CHECKS_ENABLED`, `SITEPULSE_ALERTS_ENABLED`, `SITEPULSE_SCHEDULED_NOTIFICATIONS_ENABLED`, and `SITEPULSE_PRUNE_CHECKS_ENABLED` only after verifying database, backups, cron, and SMTP TLS. Full steps: [README.md](../README.md#installing-from-a-release) and [DEPLOYMENT.md](DEPLOYMENT.md#14-production-release-packaging-p05-07-target-format).
- **Upgrade notes:** `v0.1.0` is the first tagged version. Operators upgrading from an earlier pre-release checkout prior to idle-session timing ([ADR-0007](decisions/ADR-0007-owner-idle-session-extension.md)) must run `php artisan migrate --force`, rebuild configuration caches (`php artisan optimize:clear` then `config:cache`/`route:cache`/`view:cache`/`event:cache`), reload or drain OPcache-active PHP workers, and require existing owner sessions to sign in again.

## Security & Privacy Considerations

- **SSRF & egress defenses (`SEC-01`–`SEC-16`):** `SafeHttpClient` enforces canonical lowercase `http://`/`https://` URLs without embedded credentials, rejects ambiguous IP notations (octal/hex/dword/leading zeros), blocks loopback/private/link-local/cloud-metadata CIDRs (`127.0.0.0/8`, `169.254.0.0/16`, `10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16`, `::1`, `fc00::/7`, `fe80::/10`, etc.), disables host proxies (`CURLOPT_PROXY=''`), pins vetted DNS answers (`CURLOPT_RESOLVE`), validates post-connect `CURLINFO_PRIMARY_IP`, re-validates manual redirects up to 3 hops, and caps response reads at `500 KB`.
- **Single-owner access & transport hardening:** Public registration is disabled, login enforces `5`/minute IP rate limiting, authenticated responses send `Cache-Control: no-store`, owner writes enforce page-bound CSRF tokens, and failure logs/alerts omit credentials, `.env` secrets, and userinfo/query data from alert URLs.
- **Vulnerability reporting:** Never open public issues for security vulnerabilities. Use GitHub Private Vulnerability Reporting as documented in [SECURITY.md](../SECURITY.md).

## Accessibility Evidence Scope (`P05-05` Approved `2026-12-13`)

- The mandatory `P05-05` accessibility gate closed on `2026-12-13` for the redesigned `v0.1.0` candidate under the maintainer-approved `M9` scope covering **Microsoft Edge + Windows Narrator + Chromium Playwright / `@axe-core/playwright`** (Firefox/NVDA remains optional extra coverage).
- Preserved accepted evidence limitations: zero verbatim Narrator speech transcripts were recorded (`M9-S2` aggregate `PASSED` + structured/automated/functional evidence used), Edge BFCache restoration remains unverified while preserving strict `Cache-Control: no-store`, criterion `2.3.1` used non-PEAT CSS/JS/human visual evaluation, and no independent third-party WCAG certification or blanket conformance claim is made. See [P05_05_ACCESSIBILITY_EVIDENCE.md](audits/P05_05_ACCESSIBILITY_EVIDENCE.md).

## Known Limitations

- **Hosting & database parity:** Verified automated CI environments are Ubuntu Linux (`PHP 8.3`/`8.4` + SQLite WAL + `nginx+php-cgi` + Docker `MySQL 8.0.46`). Commercial VPS/shared hosts (cPanel, CloudLinux, Plesk), production Apache setups, live 1-minute OS cron behavior, and MariaDB have not been tested against live providers.
- **Windows Smart App Control:** Unsigned `windows.php.net` DLL builds (`php_pdo_sqlite.dll`, `php_openssl.dll`, `php_fileinfo.dll`) can be blocked on Windows 11 systems enforcing Smart App Control (`CodeIntegrity 3033`/`3077`/`3118`). Do not disable Windows security protections; use Linux, WSL2 Ubuntu, Docker Linux containers, or a signed PHP runtime.
- **Deployment topology:** Multi-host deployments and network filesystems lacking working local `flock` are unsupported (`storage/framework/session-locks/` must live on one host's local filesystem).
- **Disabled-by-default operational flags:** Scheduled checks, alerts, unattended dispatch, and check pruning all start disabled (`false`) to prevent unexpected traffic or email side effects prior to production verification.
- **Storage, DNS & SMTP bounds:** Default `30`-day raw check retention measured `68.92 MiB` SQLite WAL growth in Phase 02's 10-monitor `1`-minute audit (`<= 50 MB` variance explicitly accepted by the maintainer); synchronous OS `dns_get_record()` calls cannot be interrupted mid-call by PHP monotonic run deadlines; SMTP uses `1–5s` socket inactivity timeouts and bounded retries where an ambiguous provider response after acceptance can cause duplicate provider acceptance or terminal failure; no email/webhook/Slack/multi-tenant channels are included in `v0.1.0`.

## License, Third-Party Notices & Contributing

- **License:** [MIT License](../LICENSE) (`Copyright (c) 2026 Ayomiposi Akinwumi`).
- **Third-Party Notices:** [THIRD_PARTY_NOTICES.md](../THIRD_PARTY_NOTICES.md) (`SIL OFL-1.1` font licenses for bundled `@fontsource/inter` and `@fontsource/roboto-mono`, plus MIT/BSD/Apache PHP dependencies).
- **Contributing, Support & Conduct:** See [CONTRIBUTING.md](../CONTRIBUTING.md), [SUPPORT.md](../SUPPORT.md), [CHANGELOG.md](../CHANGELOG.md), and [CODE_OF_CONDUCT.md](../CODE_OF_CONDUCT.md) (including private conduct reporting via [CODE_OF_CONDUCT.md#private-conduct-reporting](../CODE_OF_CONDUCT.md#private-conduct-reporting)).
