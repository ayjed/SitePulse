# P05-04 Product Presentation, Screenshots & Sponsorship Audit

- **Date:** `2026-11-28`
- **Status:** In review. Phase 05 remains **IN PROGRESS**.
- **Branch:** `docs/phase-05-product-presentation`
- **Verified Baseline (`main`):** `7f9a5a9ee350016bc4c707b266a8edd2f15d668b` (PR #22 squash-merge)

---

## 1. P05-03 Closeout Verification

PR #22 was revalidated at exact head `e04ce1518ca6dba651c3c0851736313be5f1697a` (`base: 7240503498e56790ebcad63c565fba953f5f0d73`, `mergeable: true`, `CI` run [`46180158219`](https://github.com/ayjed/SitePulse/actions/runs/46180158219) 4/4 checks passing, active ruleset `#28256290`), verified across [`LICENSE`](../../LICENSE) (`Copyright (c) 2026 Ayomiposi Akinwumi`), [`CODE_OF_CONDUCT.md`](../../CODE_OF_CONDUCT.md) (`Contributor Covenant, version 2.1`), and [`SECURITY.md`](../../SECURITY.md), marked ready, and squash-merged into `main` at `7f9a5a9ee350016bc4c707b266a8edd2f15d668b` (matching expected parent `7240503498e56790ebcad63c565fba953f5f0d73` and tree `06453ca401393094004eca9bea9cf78e446bffe0`).

---

## 2. Security Reporting Activation

- **GitHub Private Vulnerability Reporting:** Enabled via GitHub API (`PUT /repos/ayjed/SitePulse/private-vulnerability-reporting` -> `204`), read back via `GET` confirming `{'enabled': True}`, and checked public advisory link `https://github.com/ayjed/SitePulse/security/advisories/new` (HTTP `200`).
- **Policy documentation:** Updated [`SECURITY.md`](../../SECURITY.md) to reflect active GitHub Private Vulnerability Reporting, ban public exploit/vulnerability disclosure, publish no unverified security emails or bug bounty programs, and preserve clean separation from [`CODE_OF_CONDUCT.md`](../../CODE_OF_CONDUCT.md). Confirmed [`SUPPORT.md`](../../SUPPORT.md) accurately routes security reports to [`SECURITY.md`](../../SECURITY.md).

---

## 3. Sponsorship Readiness Verification

- **GitHub Sponsors listing check:** GraphQL `user(login: "ayjed")` confirmed `hasSponsorsListing: true` (`Ayomiposi Akinwumi`), and `GET https://github.com/sponsors/ayjed` returned HTTP `200` (`Become a sponsor to Ayomiposi Akinwumi`, active sponsor action verified).
- **Funding configuration:** Added [`.github/FUNDING.yml`](../../.github/FUNDING.yml) (`github: ayjed`) and a concise, neutral sponsorship section in [`README.md`](../../README.md) without invented tiers, funding goals, or external sponsors.

---

## 4. Branding, Logo & Social Preview Assessment

Documented in [`docs/BRANDING_AND_SOCIAL_PREVIEW.md`](../BRANDING_AND_SOCIAL_PREVIEW.md):

- **UI visual consistency:** Inspected `resources/css/app.css`, `resources/views/layouts/app.blade.php`, `resources/views/partials/owner-header.blade.php`, `resources/views/components/monitor-status-badge.blade.php`, `resources/views/components/monitor-latency-chart.blade.php`, `resources/views/livewire/monitor-overview.blade.php`, `resources/views/livewire/monitor-detail.blade.php`, `app/Enums/MonitorStatus.php`, and `public/favicon.ico` (`0` bytes placeholder). No production UI files or icons were modified.
- **UI scope note:** Verified that `monitor-detail.blade.php` renders target configuration, `24h`/`7d`/`30d` observed-check uptime, `Recent latency` SVG sparkline + tabular fallback, paginated `Check history`, and filterable `Incident history`, and **does not** display TLS certificate expiry fields in the web UI (TLS monitoring runs during HTTPS probes and dispatches certificate warnings via email).
- **Proposals for maintainer sign-off:** Minimal geometric pulse waveform mark (`16x16` to `512x512`), aligned palette (`#10B981` Pulse Green, `#0F172A` Midnight Slate, `#FAFAF9` Stone canvas), tagline (*"Know when your websites go down."*), and a Figma-ready `1280 x 640` GitHub social preview specification with `56 px` safe crop margins.

---

## 5. Synthetic Chromium Screenshot Inventory

Because Windows Smart App Control blocks unsigned `C:\php84\ext\php_pdo_sqlite.dll` locally (`CodeIntegrity 3033`/`3077`/`3118`), all screenshots were captured in genuine headless Chromium on GitHub Actions `ubuntu-latest` (`PHP 8.4`, isolated `$RUNNER_TEMP` SQLite DB, `APP_ENV=testing`, outbound sockets/DNS disabled via `disable_functions`, synthetic `*.acme.example.test` monitor fixtures; workflow run [`46183162635`](https://github.com/ayjed/SitePulse/actions/runs/46183162635)). The temporary capture workflow and demo helper were cleanly removed prior to committing PR changes.

| Artifact | Viewport / Mode | Dimensions | Size | Verified Visual Content |
|---|---|---|---|---|
| [`docs/images/dashboard-desktop.png`](../images/dashboard-desktop.png) | `1440x900` Light | `1440 x 900` | `77.8 KB` | `Operational`, `Degraded`, `Down`, `Paused` synthetic monitors, latencies, controls. |
| [`docs/images/dashboard-dark.png`](../images/dashboard-dark.png) | `1440x900` Dark | `1440 x 900` | `77.4 KB` | Automatic dark theme surfaces (`stone-950`/`stone-900`) and badge contrast. |
| [`docs/images/monitor-detail-uptime-latency.png`](../images/monitor-detail-uptime-latency.png) | `1440x900` Full Page | `1440 x 2693` | `267.5 KB` | Config, `95.83%` uptime cards, `38–138 ms` SVG latency waveform, 24 check rows, resolved incident. |
| [`docs/images/monitor-incidents-checks.png`](../images/monitor-incidents-checks.png) | `1440x900` Full Page | `1440 x 2283` | `229.1 KB` | `Webhook Relay` (`Down`), timeout checks (`504`), `Open` + `Resolved` incident history. |
| [`docs/images/dashboard-mobile.png`](../images/dashboard-mobile.png) | `390x844` `@2x` Mobile | `780 x 2874` | `203.2 KB` | Stacked mobile card layout without horizontal overflow. |

All five PNGs were directly inspected and confirmed free of exposed credentials, local paths, real customer domains, or clipping/contrast regressions.

---

## 6. Recommended GitHub Repository Metadata (Maintainer Review)

Checked `GET /repos/ayjed/SitePulse`: current `description` is `null`, `homepage` is `null`, and `topics` is `[]`. No unapproved repository settings were applied. Recommended metadata for maintainer configuration:

- **Description (`123` chars):**
  `Lightweight, self-hosted HTTP/HTTPS website uptime, latency, and outage alerting dashboard built with Laravel and Livewire.`
- **Topics (`15`):**
  `uptime-monitoring`, `website-monitoring`, `status-monitoring`, `self-hosted`, `laravel`, `livewire`, `php`, `tailwindcss`, `sqlite`, `mysql`, `incident-management`, `http-monitoring`, `alerting`, `open-source`, `mit-license`

---

## 7. Remaining Limitations & P05-05 Gate

- **Pre-release status:** No tagged release (`v0.1.0`) or release publication has occurred (`P05-06` / `P05-07` remain pending).
- **Mandatory Accessibility Gate (`OPEN`):** Full WCAG 2.1 AA audit and remediation (`P05-05`) must complete before release sign-off.
- **Unchanged product constraints:** Approved UI views, `public/favicon.ico`, TLS UI absence, bounded SMTP ambiguity semantics, and unverified shared hosting / MariaDB compatibility remain unchanged and explicitly documented in [`README.md`](../../README.md).
