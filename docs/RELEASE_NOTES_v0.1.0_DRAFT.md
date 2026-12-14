# SitePulse v0.1.0 release notes draft

**Status** Proposed first release. `P05-05` accessibility gate approved `2026-12-13` under documented M9 scope & accepted limitations; `P05-06` release candidate verification formally **APPROVED** (`2026-12-14` by `@ayjed` on candidate branch PR #27 awaiting merge into `main`); `P05-07` (`v0.1.0` publication) has `NOT STARTED`.

SitePulse is a self-hosted, single-owner dashboard for tracking HTTP and HTTPS availability, latency, incidents and certificate expiry, with optional cron scheduling and authenticated SMTP alerts.

- CLI owner provisioning and authenticated monitor management.
- Bounded availability and latency history, incident tracking and durable alert events.
- Destination-validated HTTP probes using the retained `SitePulse/1.0 (+https://github.com/ayjed/SitePulse)` User-Agent (protocol identifier kept separate from application release `v0.1.0`), verified HTTPS origin certificate attribution and authenticated SMTP transport.
- Responsive dashboards with latency summaries and equivalent data tables (`P05-05` accessibility gate approved under documented Edge + Windows Narrator + Chromium Playwright M9 scope and accepted evidence limitations; see [P05_05_ACCESSIBILITY_EVIDENCE.md](audits/P05_05_ACCESSIBILITY_EVIDENCE.md)).
- An owner idle-session warning with keyboard-operable renewal that preserves in-progress edits (`M8`/`M9` verified under the documented assessment scope and accepted BFCache/transcript limitations).

Install from the eventual approved `sitepulse-v0.1.0.tar.gz` production bundle (bundled `--no-dev` `vendor/`, compiled `public/build/` assets, `LICENSE`, and `THIRD_PARTY_NOTICES.md`) or from GitHub-generated source archives, verifying downloads against `SHA256SUMS` (`sha256sum -c SHA256SUMS`) and running `composer check-platform-reqs --no-dev --lock` on target `PHP 8.3`/`8.4`. Commercial hosting and MariaDB remain unverified. Scheduled checks, alerts, scheduled dispatch and pruning start disabled. Preserve the app key and verify backups. [Installation](../README.md) · [Deployment & verification](DEPLOYMENT.md#14-production-release-packaging-p05-07-target-format)

Use one application host with database or local file sessions and a private shared local session-lock directory. Multi-host deployment is unsupported. Existing owners sign in again after upgrading from before idle deadlines. Rebuild configuration caches after session settings change, and require fresh authentication on restored environments. [Session ADR](decisions/ADR-0007-owner-idle-session-extension.md)

Synchronous DNS can block past a scheduling boundary. Ambiguous SMTP acknowledgements can result in duplicate provider acceptance. Report vulnerabilities through the private security channel. [Changelog](../CHANGELOG.md) · [Security policy](../SECURITY.md)

**Before publication (`P05-07`)** Merge PR #27 (`P05-06`) into `main`, pin the final release commit, assemble `sitepulse-v0.1.0.tar.gz` + `SHA256SUMS` from that commit, confirm public `og:image` / Settings social preview and license/third-party notices (dedicated private conduct routing in [CODE_OF_CONDUCT.md](../CODE_OF_CONDUCT.md#private-conduct-reporting) and retained `SitePulse/1.0 (+https://github.com/ayjed/SitePulse)` HTTP User-Agent confirmed under `P05-06`).
