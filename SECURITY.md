# Security Policy

## Reporting Status

SitePulse's first public release, [`v0.1.0`](https://github.com/ayjed/SitePulse/releases/tag/v0.1.0), was published on `2026-12-14`; Phase 05 is complete.

- **Private vulnerability reporting status:** As of `2026-11-28`, GitHub Private Vulnerability Reporting is **enabled** on this repository (`https://github.com/ayjed/SitePulse/security/advisories/new`).
- **How to report a security vulnerability privately:** Open a confidential advisory report via [GitHub Private Vulnerability Reporting](https://github.com/ayjed/SitePulse/security/advisories/new) (or navigate to the repository **Security** tab -> **Advisories** -> **Report a vulnerability**). No separate security contact email address or bug bounty program is published.
- **Public issue and PR prohibition:** Do **not** report security vulnerabilities through public GitHub issues, pull requests, comments, or discussions. Do **not** publish exploit payloads, SSRF bypass chains, credential-leak reproductions, private IP targets, or unpatched vulnerability details in public forums.
- **Scope boundary with Community Conduct:** Non-security community behavior or moderation concerns are **not** security advisories and remain governed separately by [CODE_OF_CONDUCT.md](CODE_OF_CONDUCT.md) via its [dedicated private reporting form](CODE_OF_CONDUCT.md#private-conduct-reporting).

Please share affected version or commit, reproduction steps, impact assessment, and any suggested remediation privately through the advisory form.

## Supported Versions

Security fixes target the active development branch (`main`). No backports or guaranteed security-update periods are promised for released versions.

| Version | Supported for Security Updates |
|---|---|
| `main` (active development) | Security fixes target this branch |
| `v0.1.0` | No guaranteed support period; backports are not promised |
| `< 0.1.0` / prior dev states | Not supported |

## Disclosure & Scope Expectations

When submitting a confidential report through GitHub Private Vulnerability Reporting, include sanitized details:
- Affected commit SHA or version and component (SSRF client, authentication/session/CSRF, alert dispatch/SMTP TLS, or CLI commands).
- Minimal non-destructive reproduction steps using RFC 6761 `.test`/loopback fixtures.
- Impact assessment and suggested remediation if available.

**Sensitive information handling:** Never share `.env` files, `APP_KEY` values, SMTP credentials, database dumps, session cookies, CSRF tokens, or real target infrastructure details.

**No SLA or bounty program:** SitePulse is independently maintained; no response/remediation timeline is promised, and no bug bounty program exists.

## Known Design Boundaries & Threat Model

For implementation security controls (`SEC-01`–`SEC-16` SSRF protections, socket IP pinning, peer IP checks, owner-only auth, authenticated SMTP enforcement, and documented synchronous OS `dns_get_record()` / ADR-0004 SMTP duplicate-acceptance boundaries), see [docs/SECURITY.md](docs/SECURITY.md).
