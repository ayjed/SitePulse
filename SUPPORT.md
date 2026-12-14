# Support & Troubleshooting Guide

SitePulse is an independently maintained open-source project. Its first public release, [`v0.1.0`](https://github.com/ayjed/SitePulse/releases/tag/v0.1.0), was published on `2026-12-14`, and Phase 05 is complete. Support is provided on a best-effort basis without commercial SLA guarantees.

## Before Opening an Issue

Review the existing project documentation first:
- **Local setup & owner provisioning:** [README.md](README.md)
- **Production deployment, caching, backups, scheduler & SMTP runbook:** [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md)
- **Server, extension, cron & hosting constraints:** [docs/HOSTING_REQUIREMENTS.md](docs/HOSTING_REQUIREMENTS.md)

## Information to Include in a Support Request

To help maintainers reproduce and diagnose an issue, include the following information where applicable:

- SitePulse release version or Git commit SHA.
- Operating system, PHP version, and database engine.
- Installation method: production release bundle or source installation.
- Steps to reproduce the problem.
- Expected behaviour and actual behaviour.
- Relevant error messages or redacted log excerpts.
- Whether the issue persists after reviewing the documented configuration.

For monitoring or notification issues, also indicate whether scheduled checks and notification dispatch are enabled and whether the scheduler is running.

Use synthetic example URLs when possible. Never include credentials, private endpoint URLs, authentication tokens, or unredacted environment files in public support requests.

## Where to Direct Requests

| Topic | Channel / Action |
|---|---|
| **Installation or deployment issues** | Open an **Installation or deployment issue** using the [installation template](.github/ISSUE_TEMPLATE/installation_deployment.md). |
| **Reproducible application bugs** | Open a **Bug report** using the [bug report template](.github/ISSUE_TEMPLATE/bug_report.md). |
| **Feature or workflow proposals** | Open a **Feature request** using the [feature request template](.github/ISSUE_TEMPLATE/feature_request.md). |
| **Configuration or usage questions** | Check [README.md](README.md) and [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) first; if unclear, open an installation/configuration issue with redacted environment context. |
| **Security vulnerabilities** | **Never open a public issue or PR.** See [SECURITY.md](SECURITY.md). |

## Support Scope & Sensitive Data Warning

- **Host compatibility:** Passing CI verification on Ubuntu Linux (`PHP 8.3`/`8.4`, SQLite WAL, `MySQL 8.0`) does not guarantee compatibility on your specific VPS, container platform, or shared host (see [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md#13-verified-versus-unverified-hosting-environments)).
- **Windows workstation policy:** Unsigned `windows.php.net` DLLs such as `php_pdo_sqlite.dll` may be blocked by Windows Smart App Control (`CodeIntegrity 3033`/`3077`/`3118`). Do not disable Windows security protections; use Linux, WSL2 Ubuntu, Docker Linux, or a code-signed PHP runtime.
- **No secrets:** Always strip `APP_KEY`, `.env` files, passwords, database DSNs, session cookies, tokens, and database dumps from issues and logs.
