# P05-03 Open-Source Readiness, Licensing & Community Health Audit

- **Date:** 2026-11-28
- **Status:** In review. Phase 05 remains **IN PROGRESS**.
- **Branch:** `docs/phase-05-open-source-readiness`
- **Verified Baseline (`main`):** `7240503498e56790ebcad63c565fba953f5f0d73` (PR #21 squash-merge)

---

## 1. Baseline & P05-02 Closeout Verification

PR #21 was revalidated at exact head `a1bffde62ece94c95384ddf8c58b7ea57ed2a4bf` (`base: 979f00acdf49e7c856e69750fa2f75a5eed4933e`, `CI` run [`46178226368`](https://github.com/ayjed/SitePulse/actions/runs/46178226368) 4/4 checks, `Deployment Rehearsal` run [`46178220115`](https://github.com/ayjed/SitePulse/actions/runs/46178220115) 2/2 jobs, active ruleset `#28256290`), marked ready, and squash-merged into `main` at `7240503498e56790ebcad63c565fba953f5f0d73`. The resulting parent (`979f00acdf49e7c856e69750fa2f75a5eed4933e`) and tree (`de1aae550ce3082051d27f40e91506b8b5e65091`) matched cleanly.

P05-02 workflow isolation audit notes:
- **Network/SMTP isolation:** Rehearsal monitoring checks targeted `https://staging-fixture.example.test` (RFC 6761 unresolvable `.test` TLD; `DNS_FAILURE` aborted before opening any external HTTP socket) and `MAIL_MAILER=log` blocked SMTP pre-claim during `schedule:run`, while Stage F SMTP checks bound exclusively to `127.0.0.1` (`smtp-fixture-worker.php`).
- **Workflow cleanup:** Removed the temporary `push: branches: ['codex/phase-05-deployment-rehearsal']` trigger from [`.github/workflows/deployment-rehearsal.yml`](../../.github/workflows/deployment-rehearsal.yml) now that `workflow_dispatch` is registered on `main`.

---

## 2. Licensing Decision & Dependency Inventory

- **Project license:** Added standard **MIT License** in [`LICENSE`](../../LICENSE) (`Copyright (c) 2026 Ayomiposi Akinwumi`), matching `composer.json` (`"license": "MIT"`). No custom restrictions were added, and third-party packages retain their own upstream licenses. This inventory records package metadata and does not constitute formal legal advice or comprehensive legal certification.
- **Locked PHP dependencies (`composer.lock`, `127` total packages):**
  - Production (`79` packages): `71` `MIT`, `5` `BSD-3-Clause`, `1` `Apache-2.0`, and `2` dual/multi-licensed packages (`nette/schema`, `nette/utils` under `['BSD-3-Clause', 'GPL-2.0-only', 'GPL-3.0-only']`, providing a permissive `BSD-3-Clause` election). Zero GPL-only runtime dependencies.
  - Development (`48` packages): `24` `MIT`, `24` `BSD-3-Clause`.
- **Locked Node dev/build dependencies (`package-lock.json`, `171` entries after Batch 1 additions; `169` in initial P05-03 audit, none shipped as runtime PHP code):**
  - `141` `MIT`, `14` `MPL-2.0` (`axe-core`, `@axe-core/playwright`, `lightningcss` & platform packages), `5` `Apache-2.0`, `5` `ISC`, `2` `0BSD`, `2` `OFL-1.1` (`@fontsource/inter@5.3.0`, Copyright 2016 The Inter Project Authors; `@fontsource/roboto-mono@5.3.0`, Copyright 2015 The Roboto Mono Project Authors), `1` `BlueOak-1.0.0`, `1` `BSD-3-Clause`. Zero `GPL`/`AGPL` JavaScript packages.
  - Full SIL OFL-1.1 copyright and license notices for bundled fonts are preserved in [`THIRD_PARTY_NOTICES.md`](../../THIRD_PARTY_NOTICES.md).

---

## 3. Documentation & Community Health Inventory

| File | Status | Purpose & Key Alignment |
|---|---|---|
| [`LICENSE`](../../LICENSE) | Created | Standard MIT License (`Copyright (c) 2026 Ayomiposi Akinwumi`). |
| [`CONTRIBUTING.md`](../../CONTRIBUTING.md) | Updated | Scope, prerequisites, Windows SAC `pdo_sqlite` note & Linux alternatives, setup, branching, Pint, tests, security & PR workflow. |
| [`SECURITY.md`](../../SECURITY.md) | Created | Public disclosure status (GitHub Private Vulnerability Reporting verified `enabled: false`), no fake emails/SLAs/bounties, public exploit ban, link to [`docs/SECURITY.md`](../SECURITY.md). |
| [`CODE_OF_CONDUCT.md`](../../CODE_OF_CONDUCT.md) | Created | Concise Contributor Covenant v2.1 policy with maintainer (`@ayjed`) scope without invented teams/emails. |
| [`SUPPORT.md`](../../SUPPORT.md) | Created | Routing for setup/config troubleshooting, bugs, features, and security warnings with realistic best-effort solo-maintainer expectations. |
| [`CHANGELOG.md`](../../CHANGELOG.md) | Created | `## [Unreleased]` summary of verified Phases 01–05 progress, proposed `v0.1.0` target, and explicit known limitations. |
| [`.github/ISSUE_TEMPLATE/bug_report.md`](../../.github/ISSUE_TEMPLATE/bug_report.md) | Updated | Requests commit/version, PHP, DB, OS, host, steps, expected/actual, redacted logs, with secret & security warnings. |
| [`.github/ISSUE_TEMPLATE/installation_deployment.md`](../../.github/ISSUE_TEMPLATE/installation_deployment.md) | Created | Structured setup/deployment/cron/SMTP template with secret & security warnings. |
| [`.github/ISSUE_TEMPLATE/feature_request.md`](../../.github/ISSUE_TEMPLATE/feature_request.md) | Updated | Captures scope, security/operational fit, and v1 non-goals. |
| [`.github/ISSUE_TEMPLATE/config.yml`](../../.github/ISSUE_TEMPLATE/config.yml) | Created | Enables standard issue creation cleanly alongside template choices. |
| [`.github/PULL_REQUEST_TEMPLATE.md`](../../.github/PULL_REQUEST_TEMPLATE.md) | Created | Change summary, task/issue link, testing, DB, security, accessibility, docs, breaking changes. |
| [`README.md`](../../README.md) & [`docs/SECURITY.md`](../SECURITY.md) | Updated | Reconciled DB compatibility claims (no unverified MariaDB claim), added community/licensing links, cross-linked root `SECURITY.md`. |
| [`.github/workflows/deployment-rehearsal.yml`](../../.github/workflows/deployment-rehearsal.yml) | Updated | Removed temporary branch `push:` trigger, leaving `workflow_dispatch:` only. |

---

## 4. Security Reporting & Consistency Verification

- **GitHub Private Vulnerability Reporting check:** `GET /repos/ayjed/SitePulse/private-vulnerability-reporting` returned `{'enabled': False}` (`2026-11-28`). Repository settings were **not** modified without authorization; [`SECURITY.md`](../../SECURITY.md) states this status transparently and prohibits public vulnerability issues.
- **Cross-document consistency:** Verified `PHP 8.3`/`8.4`, SQLite WAL & CI MySQL `8.0.46` evidence (without claiming MariaDB verification), authenticated SMTP + bounded `1–5s` timeout + ambiguous-acceptance duplicate possibility, `30`-day default retention, disabled operational opt-ins, synchronous DNS limits, unverified commercial shared hosting caveats, and the open WCAG 2.1 AA release gate across documentation.

---

## 5. Verification, Remaining Limitations & P05-04 Prerequisites

- **Local verification environment caveat:** `C:\php84\ext\php_pdo_sqlite.dll` remains blocked locally by Windows Smart App Control (`CodeIntegrity 3033`/`3077`/`3118`); local PHPUnit/Playwright execution was neither run nor fabricated, and all required PHP (`8.3`/`8.4` SQLite, `8.3` MySQL `8.0`) and Chromium verification ran via GitHub Actions on the draft PR head.
- **Remaining limitations prior to public release:**
  - Enable GitHub Private Vulnerability Reporting (or an authorized maintainer security & conduct contact) before public release (`P05-06` / `P05-07`).
  - Complete P05-04 (visual presentation, synthetic screenshots/demo, funding evaluation) and close the [mandatory FR-7 accessibility release gate](../phases/PHASE_05_RELEASE.md#mandatory-accessibility-release-gate) (`P05-05`).
- **P05-04 prerequisites:** Maintainer review and merge of the P05-03 draft PR, followed by explicit authorization for P05-04.
