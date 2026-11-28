# P05-04 Product Presentation, Screenshots & Sponsorship Audit

- **Date:** `2026-11-28`
- **Status:** In review (Draft PR #23 updated with targeted presentation corrections). Phase 05 remains **IN PROGRESS**.
- **Branch:** `docs/phase-05-product-presentation`
- **Verified Baseline (`main`):** `7f9a5a9ee350016bc4c707b266a8edd2f15d668b` (PR #22 squash-merge)

---

## 1. P05-03 Closeout Verification

PR #22 was revalidated at exact head `e04ce1518ca6dba651c3c0851736313be5f1697a` (`base: 7240503498e56790ebcad63c565fba953f5f0d73`, `mergeable: true`, `CI` run [`46180158219`](https://github.com/ayjed/SitePulse/actions/runs/46180158219) 4/4 checks passing, active ruleset `#28256290`), verified across [`LICENSE`](../../LICENSE) (`Copyright (c) 2026 Ayomiposi Akinwumi`), [`CODE_OF_CONDUCT.md`](../../CODE_OF_CONDUCT.md) (`Contributor Covenant, version 2.1`), and [`SECURITY.md`](../../SECURITY.md), marked ready, and squash-merged into `main` at `7f9a5a9ee350016bc4c707b266a8edd2f15d668b` (matching expected parent `7240503498e56790ebcad63c565fba953f5f0d73` and tree `06453ca401393094004eca9bea9cf78e446bffe0`).

---

## 2. Security Reporting Activation & Consistency

- **GitHub Private Vulnerability Reporting:** Enabled via GitHub API (`PUT /repos/ayjed/SitePulse/private-vulnerability-reporting` -> `204`), read back via `GET` confirming `{'enabled': True}`, and checked public advisory link `https://github.com/ayjed/SitePulse/security/advisories/new` (HTTP `200`).
- **Policy documentation:** Updated [`SECURITY.md`](../../SECURITY.md) to reflect active GitHub Private Vulnerability Reporting without conditional pre-activation wording, ban public exploit/vulnerability disclosure, publish no unverified contact emails or bug bounty programs, and preserve clean separation from [`CODE_OF_CONDUCT.md`](../../CODE_OF_CONDUCT.md) (explicitly noting that any dedicated private community conduct reporting mechanism remains an outstanding maintainer decision). Confirmed [`SUPPORT.md`](../../SUPPORT.md) accurately routes security reports to [`SECURITY.md`](../../SECURITY.md).

---

## 3. Sponsorship Readiness Verification

- **GitHub Sponsors listing check:** GraphQL `user(login: "ayjed")` confirmed `hasSponsorsListing: true` (`Ayomiposi Akinwumi`), and `GET https://github.com/sponsors/ayjed` returned HTTP `200` (`Become a sponsor to Ayomiposi Akinwumi`, active sponsor action verified).
- **Funding configuration:** Preserved [`.github/FUNDING.yml`](../../.github/FUNDING.yml) (`github: ayjed`) and a concise, neutral sponsorship section in [`README.md`](../../README.md) without invented sponsors, financial goals, or additional funding methods.

---

## 4. Branding, Logo & Social Preview Assessment

Documented in [`docs/BRANDING_AND_SOCIAL_PREVIEW.md`](../BRANDING_AND_SOCIAL_PREVIEW.md):

- **UI visual consistency:** Inspected `resources/css/app.css`, `resources/views/layouts/app.blade.php`, `resources/views/partials/owner-header.blade.php`, `resources/views/components/monitor-status-badge.blade.php`, `resources/views/components/monitor-latency-chart.blade.php`, `resources/views/livewire/monitor-overview.blade.php`, `resources/views/livewire/monitor-detail.blade.php`, `app/Enums/MonitorStatus.php`, and `public/favicon.ico` (`0` bytes placeholder). No production UI templates, colors, or icons were modified.
- **UI scope note:** Verified that `monitor-detail.blade.php` renders target configuration, `24h`/`7d`/`30d` observed-check uptime, `Recent latency` SVG sparkline + tabular fallback, paginated `Check history`, and filterable `Incident history`. Remote HTTPS TLS expiry inspection and expiry warning alerts are implemented in the probe/notification backend, while certificate expiry fields are not currently displayed on the monitor detail UI page (noted factually rather than treated as a mandatory release blocker).
- **Proposals for maintainer sign-off:** Minimal geometric pulse waveform motif, aligned palette (`#10B981` Pulse Green, `#0F172A` Midnight Slate, `#FAFAF9` Stone), tagline (*"Know when your websites go down."*), and a Figma-ready `1280 x 640` GitHub social preview specification with `56 px` safe crop margins (no unapproved social preview uploaded).

---

## 5. Synthetic Chromium Screenshot Inventory

Because Windows Smart App Control blocks unsigned `C:\php84\ext\php_pdo_sqlite.dll` locally (`CodeIntegrity 3033`/`3077`/`3118`), all screenshots were captured in genuine headless Chromium on GitHub Actions `ubuntu-latest` (`PHP 8.4`, isolated `$RUNNER_TEMP` SQLite DB, `APP_ENV=testing`, outbound sockets/DNS disabled via `disable_functions`, synthetic `*.acme.example.test` monitor fixtures; workflow run [`46183162635`](https://github.com/ayjed/SitePulse/actions/runs/46183162635)). The temporary capture workflow and demo helper were cleanly removed prior to PR commits.

| Artifact | Viewport / Mode | Dimensions | Size | Verified Visual Content |
|---|---|---|---|---|
| [`docs/images/dashboard-desktop.png`](../images/dashboard-desktop.png) | `1440x900` Light | `1440 x 900` | `77.8 KB` | `Operational`, `Degraded`, `Down`, `Paused` synthetic monitors, latencies, controls. |
| [`docs/images/dashboard-dark.png`](../images/dashboard-dark.png) | `1440x900` Dark | `1440 x 900` | `77.4 KB` | Automatic dark theme surfaces (`stone-950`/`stone-900`) and badge contrast. |
| [`docs/images/monitor-detail-uptime-latency.png`](../images/monitor-detail-uptime-latency.png) | `1440x900` Full Page | `1440 x 2693` | `267.5 KB` | Config, `95.83%` uptime cards, `38–138 ms` SVG latency waveform, 24 check rows, resolved incident. |
| [`docs/images/monitor-incidents-checks.png`](../images/monitor-incidents-checks.png) | `1440x900` Full Page | `1440 x 2283` | `229.1 KB` | `Webhook Relay` (`Down`), timeout checks (`504`), `Open` + `Resolved` incident history. |
| [`docs/images/dashboard-mobile.png`](../images/dashboard-mobile.png) | `390x844` `@2x` Mobile | `780 x 2874` | `203.2 KB` | Stacked mobile card layout without horizontal overflow. |

All five PNGs use synthetic `*.acme.example.test` / `Demo Owner` fixture data (accurate captions and alt text distinguish synthetic demo data from live websites) and were directly inspected.

---

## 6. Applied GitHub Repository Metadata (Authorized & Read Back)

Verified baseline (`description: null`, `homepage: null`, `topics: []`), then applied the maintainer-authorized metadata via GitHub API (`PATCH /repos/ayjed/SitePulse` + `PUT /repos/ayjed/SitePulse/topics`) and verified via `GET /repos/ayjed/SitePulse` readback:

- **Description:**
  `Lightweight, self-hosted website uptime monitoring, TLS expiry tracking and incident alerts built with Laravel and Livewire.`
- **Homepage:** Unset (`null`)
- **Topics (`15`, GitHub canonical sorted order):**
  `health-check`, `incident-management`, `laravel`, `livewire`, `monitoring`, `mysql`, `open-source`, `php`, `self-hosted`, `sqlite`, `ssl-monitoring`, `status-dashboard`, `uptime`, `uptime-monitoring`, `website-monitoring`
- **Unrelated settings:** Untouched (`private: false`, `default_branch: main`, `has_issues: true`, `has_projects: true`, `has_wiki: true`).

---

## 7. Targeted README Accuracy Corrections Applied

- Restored exact locked Vite `7.3.8` Node.js support range: `Node.js ^20.19.0 || >=22.12.0`.
- Restored the verified `composer run setup` path, SQLite and MySQL 8.0 installation steps, owner provisioning (`php artisan sitepulse:create-owner` & `--password-stdin`), and local sign-in URL (`http://127.0.0.1:8000/login`).
- Clarified that `1–5` second SMTP timeouts are Symfony socket **inactivity timeouts** (not end-to-end delivery deadlines), that bounded retries can yield duplicate external acceptance, terminal failure, or ambiguous acceptance, and that inbox delivery is not guaranteed.
- Removed inaccurate fallback wording suggesting HTTP probes operate without `curl`: stated cleanly that `curl` (`CurlHttpTransport`) is required while `NativeDnsResolver` uses synchronous OS DNS lookups (`dns_get_record`).
- Clarified TLS expiry tracking and warning alerts operate without rendering certificate expiry fields in dashboard UI views, without treating that unrequested UI enhancement as a release blocker.
- Preserved pre-release status, open accessibility release gate, accurate synthetic-fixture alt text/captions, and direct links to [docs/DEPLOYMENT.md](../DEPLOYMENT.md), [docs/HOSTING_REQUIREMENTS.md](../HOSTING_REQUIREMENTS.md), [docs/SECURITY.md](../SECURITY.md), and [SECURITY.md](../../SECURITY.md).

---

## 8. P05-05 Manual Accessibility Verification Plan Prepared (Not Executed)

Prepared the pre-execution P05-05 manual and assistive-technology verification plan in [`docs/audits/P05_05_ACCESSIBILITY_PLAN.md`](P05_05_ACCESSIBILITY_PLAN.md) covering the zero-cost hybrid WSL2/Docker Linux loopback backend + Windows 11 NVDA/Firefox, Narrator/Edge, and Contrast Themes environment, the Linux CI vs. human/AT coverage boundary, all interactive keyboard/CRUD/detail/chart/zoom/reflow/text-spacing/forced-colors scenarios, and all 50 WCAG 2.1 Level A & AA criteria. The mandatory accessibility release gate remains **OPEN**.
