# Contributing to SitePulse

Thank you for your interest in contributing to SitePulse. Contributions are accepted under the terms of the [MIT License](LICENSE). Before starting substantial changes, read [PROJECT_RULES.md](PROJECT_RULES.md) and [SITEPULSE_PHASE_TRACKER.md](SITEPULSE_PHASE_TRACKER.md).

> **Security issues:** Never report vulnerabilities via public issues, pull requests, or comments. See [SECURITY.md](SECURITY.md).

---

## 1. Project Scope

SitePulse is a self-hosted website uptime, HTTP response-time, and TLS certificate monitoring application built on Laravel 13 (`PHP 8.3`–`8.4`). Key v1 design boundaries:
- Single-owner authenticated dashboard (`sitepulse:create-owner`; public registration is intentionally absent).
- Strictly bounded SSRF-hardened `SafeHttpClient` (`SEC-01`–`SEC-16`).
- Authenticated SMTP alerting with disabled-by-default operational opt-ins.
- Explicit non-goals (multi-tenancy, public status pages, webhooks/Slack/SMS, synthetic browser checks) remain out of scope for v1 ([docs/REQUIREMENTS.md](docs/REQUIREMENTS.md)).

---

## 2. Development Prerequisites

- **PHP `8.3` or `8.4`** with extensions: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `iconv`, `json`, `libxml`, `mbstring`, `openssl`, `pcre`, `pdo`, `pdo_sqlite` (required by the default local setup and test suite), `pdo_mysql` (optional locally; exercised against MySQL 8.0 in CI), `session`, `tokenizer`, `xml`, and `zip`.
- **Locked development tooling:** Also verify `date`, `phar`, `reflection`, `simplexml`, and
`xmlwriter` (run `composer check-platform-reqs --lock` against the actual CLI runtime).
- **Composer `2.7+`** (maintaining lockfile compatibility on Symfony `7.4` LTS for PHP `8.3`+).
- **Node.js `^20.19.0 || >=22.12.0` and npm** (`npm ci` and `npm run build`).
- **Playwright Chromium** (`npm exec -- playwright install chromium`) for browser and accessibility regression tests.

> **Windows Smart App Control troubleshooting note:** Official `windows.php.net` PHP ZIP distributions are unsigned (`NotSigned`). On Windows 11 systems enforcing Smart App Control (`VerifiedAndReputableDesktop`), unsigned DLLs such as `php_pdo_sqlite.dll`, `php_openssl.dll`, or `php_fileinfo.dll` may be blocked (`CodeIntegrity 3033`/`3077`/`3118`). Do **not** disable Windows security features to work around this. Use **WSL2 Ubuntu**, a **Linux Docker container** (`php:8.3-cli` / `php:8.4-cli`), a code-signed PHP runtime, or **GitHub Actions** CI.

---

## 3. Fork, Setup & Initialization

1. **Fork and clone** the repository, then configure upstream:
   ```bash
   git clone https://github.com/<your-username>/SitePulse.git
   cd SitePulse
   git remote add upstream https://github.com/ayjed/SitePulse.git
   ```
2. **Install locked dependencies and initialize the SQLite database** in a clean shell without inherited `APP_*` / `DB_*` overrides:
   ```bash
   composer run setup
   ```
3. **Provision the local owner account** (database seeding creates zero users):
   ```bash
   php artisan sitepulse:create-owner --name="Dev Owner" --email="owner@example.test" --password-stdin
   ```
4. **Verify baseline build and tests:**
   ```bash
   php artisan config:clear
   php artisan test
   php vendor/bin/pint --test
   ```

---

## 4. Branching, Commits & Coding Standards

- **Branch naming:** Create non-tracking branches from `origin/main` using descriptive prefixes (`feat/...`, `fix/...`, `docs/...`).
- **Focused commits:** Keep commits small, single-purpose, and free of generated secrets, `.env` files, database files, or unrequested lockfile churn.
- **Coding conventions:**
  - Follow Laravel 13 conventions and **Laravel Pint** style (`php vendor/bin/pint --test` must pass cleanly).
  - Never disable CSRF, owner-gate checks (`MonitorPolicy`, `can:access-dashboard`), `SafeHttpClient` SSRF guards, socket IP pinning (`CURLOPT_RESOLVE`), `CURLINFO_PRIMARY_IP` verification, or mandatory TLS checks on SMTP (`BoundedSmtpMailManager`).
  - Never embed real provider credentials, private keys, or internal host URLs in tests or fixtures — use RFC 6761 `.test` hostnames and isolated loopback fixtures.

---

## 5. Testing & Security Regressions

Run applicable suites before pushing:
- **PHP formatting, static analysis, shell linting & Composer checks:**
  ```bash
  composer validate --strict
  composer check-platform-reqs --lock
  composer audit --locked
  php vendor/bin/pint --test
  php vendor/bin/phpstan analyse --memory-limit=1G --no-progress
  bash -n scripts/*.sh && shellcheck -S warning scripts/*.sh
  ```
- **Complete PHP suite (`Unit`, `Feature`, `Security`, `Integration`):**
  ```bash
  php artisan config:clear
  php artisan test
  ```
- **Security regressions (`SEC-01`–`SEC-16`):** Any change touching URL parsing, DNS, HTTP transport, redirects, auth, monitor CRUD, or alert delivery must preserve and expand `tests/Security` and transport/SMTP contract coverage.
- **Browser & accessibility regressions:**
  ```bash
  npm ci
  npm run build
  npm run test:browser
  ```
  Note: Automated Chromium and `axe-core` checks must stay green. The P05-05 accessibility release gate is closed under the maintainer-approved M9 assessment scope and documented limitations; this does not represent independent WCAG certification or broader conformance. See [the gate record](docs/phases/PHASE_05_RELEASE.md#mandatory-accessibility-release-gate).

---

## 6. Documentation & Pull Request Process

- Update relevant documentation ([README.md](README.md), [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md), [docs/HOSTING_REQUIREMENTS.md](docs/HOSTING_REQUIREMENTS.md), [docs/TEST_PLAN.md](docs/TEST_PLAN.md), [CHANGELOG.md](CHANGELOG.md), and phase/tracker docs) alongside behavior or configuration changes.
- Run `git diff --check` before opening a PR.
- Open a **Pull Request** targeting `main` using [the PR template](.github/PULL_REQUEST_TEMPLATE.md). Record exact commands executed and honest outcomes (never fabricate test or hosting results).
- All four required CI checks (`PHP 8.3 / SQLite`, `PHP 8.4 / SQLite`, `PHP 8.3 / MySQL 8.0 Compatibility`, and `Chromium / Browser and Accessibility`) plus maintainer review (`@ayjed`) are required before merging to `main`.
