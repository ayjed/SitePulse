# SitePulse

> A lightweight, self-hosted website uptime and response-time monitoring application built on Laravel 13.

**Status** Phase 05 — IN PROGRESS. Phase 04 has maintainer approval. The Phase 05 accessibility release gate remains open. [Phase tracker](SITEPULSE_PHASE_TRACKER.md)

## Intended outcomes
- Monitor website availability and HTTP response time with strict SSRF defenses.
- Record uptime and downtime history (30-day default raw retention, permanent incident logs).
- Provide a usable, accessible status dashboard (Blade + Livewire 4 + Tailwind CSS).
- Check TLS certificate expiry and alert by email on state transitions.
- Offer a documented, tested installation path for compatible PHP hosting with cron support.

## Approved technology stack
- **PHP:** PHP 8.3+ (8.3 and 8.4 target runtimes; lockfile stays on Symfony 7.4 LTS for PHP 8.3+ compatibility)
- **Framework:** Laravel 13 (`^13.0`)
- **UI:** Server-rendered Blade + Tailwind CSS v4 (`@tailwindcss/vite`) + Livewire 4 (`^4.2`)
- **Database:** SQLite default (WAL mode and 5000 ms busy timeout configured in `config/database.php`); MySQL 8.0 compatibility verified in CI (MariaDB and managed hosted databases remain outside verified CI evidence)
- **Testing & Linting:** Pest 4 (`^4.0`) with PHPUnit 12 (`^12.5`) and Laravel Pint
- **Frontend Build Toolchain:** Vite 7 (`^7.0.7`, requires Node.js `^20.19.0 || >=22.12.0` and npm)

## Local development setup

### Prerequisites
- PHP 8.3 or 8.4 with `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `mbstring`, `openssl`, `pdo`, `session`, `tokenizer`, and `xml`. Enable `pdo_sqlite` for SQLite or `pdo_mysql` for MySQL. The development test suite also needs SQLite. Check the full dependency platform requirements with Composer.
- Composer 2.7+
- Node.js `^20.19.0 || >=22.12.0` and npm

> **Windows note:** Official `windows.php.net` PHP ZIP builds are unsigned. On Windows 11 systems enforcing Smart App Control (`VerifiedAndReputableDesktop`), loading unsigned extension DLLs (such as `php_openssl.dll` and `php_fileinfo.dll`) may be blocked in restricted or offline sandboxes. Do not disable Windows security protections; use WSL2 Ubuntu, a Linux Docker container, or a trusted code-signed runtime.

### Fresh SQLite installation
```bash
git clone https://github.com/ayjed/SitePulse.git
cd SitePulse
composer run setup
```

`composer run setup` installs locked PHP dependencies, initializes `.env` and its application key, creates the SQLite file, migrates the configured database, then runs `npm ci` and `npm run build`. Run it in a fresh checkout without inherited database or application-key overrides. Inspect your database target before rerunning setup in an existing checkout.

### Fresh MySQL 8.0 installation

Create a dedicated empty schema and a schema-scoped account first. Copy `.env.example` to `.env` (`cp` on Unix-like shells or `Copy-Item` in PowerShell), set `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD`, then run `composer run setup`. Leave `APP_KEY` empty on first setup so the installer generates it. Keep database credentials local and preserve the generated key across upgrades.

### Local startup

Provision the owner as shown below, then start the development server and open `http://127.0.0.1:8000/login`.

```bash
php artisan serve --host=127.0.0.1
```

If setup detects a stale configuration cache, check the active environment and cache path before running `php artisan config:clear`. Rebuild assets with `npm ci && npm run build` if the Vite manifest is missing. Clear configuration before local test runs. Rebuild it after production configuration changes.

```bash
php artisan test
php vendor/bin/pint --test
composer audit
```

### Provisioning the single site owner
Database seeding (`php artisan db:seed`) intentionally creates **zero** default or predictable user accounts. Provision the initial administrator strictly from the CLI:
```bash
php artisan sitepulse:create-owner
```
Or supply the password via standard input without passing credentials in CLI arguments or process lists:
```bash
php artisan sitepulse:create-owner --name="Site Owner" --email="owner@example.com" --password-stdin
```

Authentication details:
- Public self-registration is disabled. The provisioned owner can sign in, manage monitors in the dashboard and sign out through the authenticated UI.
- Passwords require at least 12 characters with mixed case, numbers, and symbols (<= 72 bytes when using `bcrypt`, `BCRYPT_ROUNDS=12`).
- `POST /login` enforces CSRF protection and a 5-attempt-per-minute IP rate limit (including malformed payloads), regenerates the session ID upon sign-in, and invalidates sessions / rotates CSRF tokens on sign-out.

### Production configuration notes
Before deploying to production, configure `.env` with:
- `APP_ENV=production` and `APP_DEBUG=false`
- `APP_URL=https://your-domain.example` over TLS/HTTPS
- `SESSION_SECURE_COOKIE=true`
- Point the web server at `public/`, route application requests through `public/index.php`, and limit write access to application runtime paths. Keep monitoring, alert dispatch, scheduled notifications and pruning opt-ins off until the deployment rehearsal has verified each feature.
- External alerts require `MAIL_MAILER=smtp`, verified implicit TLS or mandatory STARTTLS, and a valid `MAIL_FROM_ADDRESS`. The effective socket inactivity timeout is 1–5 seconds, including with `MAIL_URL`. [Production mail configuration](docs/HOSTING_REQUIREMENTS.md#37-email-delivery-requirements)

See [DEPLOYMENT.md](docs/DEPLOYMENT.md) (operator runbook), [HOSTING_REQUIREMENTS.md](docs/HOSTING_REQUIREMENTS.md), and [docs/SECURITY.md](docs/SECURITY.md) for architecture and security details. Production deployments should use `composer install --no-dev --optimize-autoloader`, deploy matching `public/build/` assets, and run `php artisan config:cache`, `route:cache`, `view:cache`, and `event:cache` after configuring `.env`.

## Community, Licensing & Support
- **License:** [MIT License](LICENSE) (`Copyright (c) 2026 Ayomiposi Akinwumi`; third-party packages carry their own upstream licenses).
- **Contributing:** See [CONTRIBUTING.md](CONTRIBUTING.md) and [CODE_OF_CONDUCT.md](CODE_OF_CONDUCT.md).
- **Security Reporting:** See [SECURITY.md](SECURITY.md) (do not report vulnerabilities publicly).
- **Support & Troubleshooting:** See [SUPPORT.md](SUPPORT.md).
- **Changelog:** See [CHANGELOG.md](CHANGELOG.md).

## Planning & governance documents
1. [PROJECT_RULES.md](PROJECT_RULES.md)
2. [SITEPULSE_PHASE_TRACKER.md](SITEPULSE_PHASE_TRACKER.md)
3. [Phase 05 Release](docs/phases/PHASE_05_RELEASE.md) (open accessibility release gate)
4. [AGENTS.md](AGENTS.md)
