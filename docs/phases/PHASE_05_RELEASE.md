# Phase 05 — Packaging and Public Release

**Status** IN PROGRESS (`5/7` tasks approved: `P05-01`–`P05-05` approved; `P05-06` next pending). P05-01 (PR #20 `979f00ac`), P05-02 (PR #21 `72405034`), P05-03 (PR #22 `7f9a5a9e`), and P05-04 (PR #23 `1818532`) are merged. P05-05 and the Mandatory Accessibility Release Gate are formally **APPROVED** (`2026-12-13` by `@ayjed`) on Draft PR #24 (`audit/phase-05-accessibility-verification`, candidate `4786c5d`), which remains Draft and unmerged awaiting explicit merge authorization prior to `P05-06`.

[P05-01 installation verification](../audits/P05_01_INSTALLATION_VERIFICATION.md) · [P05-02 deployment rehearsal](../audits/P05_02_DEPLOYMENT_REHEARSAL.md) · [P05-03 open-source readiness](../audits/P05_03_OPEN_SOURCE_READINESS.md) · [P05-04 product presentation](../audits/P05_04_PRODUCT_PRESENTATION.md) · [P05-05 accessibility evidence](../audits/P05_05_ACCESSIBILITY_EVIDENCE.md) · [P05-05 manual walkthrough](../audits/P05_05_MANUAL_WALKTHROUGH.md) · [Operator deployment runbook](../DEPLOYMENT.md)

## Scope
- [ ] Verify install on specified PHP hosting environment(s).
- [ ] Publish accurate requirements and installation guide.
- [ ] Add chosen open-source license after review.
- [ ] Create screenshots/demo, contributing guide, issue templates.
- [ ] Configure `.github/FUNDING.yml` only if appropriate.
- [ ] Tag first version and publish release notes.

## Prepared release sequence

Phase 04 approval is effective. P05-01 is authorized. The maintainer reviews each subsequent task before it begins.

| Task | Scope and dependencies | Evidence and acceptance | Maintainer decision |
|---|---|---|---|
| P05-01 — Fresh installation and hosting verification | Begin from approved Phase 04 main. Install locked dependencies and verify application startup, SQLite, and available MySQL evidence. | Reproducible installation, working owner flow, restart persistence, checks and a scoped hosting matrix. | **Accepted** — PR #20 squash-merged at `979f00acdf49e7c856e69750fa2f75a5eed4933e` (CI `46173107169`, `46174976532`). |
| P05-02 — Deployment rehearsal and production configuration | Requires P05-01 review and a named isolated staging target. Rehearse deploy, TLS, scheduler, SMTP, logging and backups. | Record web and CLI parity, restore results and secure opt-in behavior on the target host. | **Accepted** — PR #21 squash-merged at `7240503498e56790ebcad63c565fba953f5f0d73` (`CI` `46178226368`, Rehearsal `46178220115`). |
| P05-03 — Documentation, licensing and contribution readiness | Use P05-02 evidence for accurate operator docs, troubleshooting and security reporting. | Reproduce documentation commands and review license, contribution and reporting materials. | **Accepted** — PR #22 squash-merged at `7f9a5a9ee350016bc4c707b266a8edd2f15d668b` (`CI` `46180158219` 4/4 PASS). |
| P05-04 — Demo, screenshots, repository presentation and sponsorship readiness | Use a stable UI and synthetic data following documentation review. | Review safe demo assets, accurate repository claims and any funding configuration. | **Accepted** — PR #23 squash-merged at `18185325cd7a2e7945bb43f348fcd160cdef34a1` (`CI` `46184582966` 4/4 PASS). |
| P05-05 — Mandatory accessibility release verification | Run the gate below on a pinned candidate and retest fixes. | Complete criterion-by-criterion evidence and required manual and assistive-technology checks. | **Approved by @ayjed (2026-12-13)** — Under documented M9 scope and accepted limitations (`5/7` Phase 05 tasks approved). Application candidate `4786c5dea01e846f18c4c6eec8d4b7d2c505b6da`, reviewed docs `ee6f726b5de9bada1fc0c5d4f6240d4abade49c1`, `main` unchanged at `18185325cd7a2e7945bb43f348fcd160cdef34a1`, verified CI [49035663183](https://github.com/ayjed/SitePulse/actions/runs/49035663183) (`4/4` PASS). Accepted: `445/445` `M1`–`M8` functional passes (+ aggregate `M9-S2` `PASSED`, `M9-S1`, `M9-S3`), `478/478` PHP tests (`3,430` assertions), `38/38` browser tests, clean Composer/npm audits, `F05b` closed, and 50 WCAG 2.1 A/AA criteria (`40` accepted under M9 scope, `9 N/A`, `1 Satisfied by note`, `0` unresolved). [Draft PR #24](https://github.com/ayjed/SitePulse/pull/24) stays open/unmerged pending merge authorization before `P05-06`. |
| P05-06 — Final release candidate verification | Requires previous release work and gate closure. Rerun clean setup, dependency and security checks. | Identified candidate, green CI, verified installation and compatible hosting evidence, draft release notes. | **Next pending task** (`P05-05` gate approved; awaiting PR #24 merge authorization and explicit `P05-06` kickoff approval). |
| P05-07 — Release publication | Requires verified candidate and separate publication approval. | Approved version, tag, notes and publication verified against the approved commit. | Authorize tagging and publishing. |

## Mandatory accessibility release gate

**Owner:** @ayjed
**Status:** **APPROVED (`2026-12-13`)** under documented M9 assessment scope and accepted evidence limitations (`5/7` Phase 05 tasks approved; next pending: `P05-06`; full Phase 05 approval, PR #24 merge, and `v0.1.0` publication remain separate decisions)

The [preliminary engineering audit](../audits/P05_PRE_RELEASE_ENGINEERING_AUDIT.md) preserves the original WCAG 2.1 SC 2.2.1 failure, and [ADR-0007](../decisions/ADR-0007-owner-idle-session-extension.md) covers session timing remediation. Preserved candidate-bound human functional checks (`M1`–`M3` `198/198` + `F03` on `4a37c5a`; `M4` `55/55` + `F05a` + `2.3.1` motion audit on `07a2880`; `M5`–`M7` `95/95` + `F06-01`–`F06-03` closures on `191a1a9`; `F05b` fallback `<main>` & multi-tab determinism on `1b72f69`; **`M8` `97/97` across `M8-A`–`M8-H`** on `4786c5d`) combine with standalone M9 verification, **`M9-S1`–`M9-S3`**, maintainer scope Decisions #1–#4, `478/478` PHP tests (`3,430` assertions), `38/38` Chromium Playwright tests, and clean Composer/npm audits on application candidate [`4786c5dea01e846f18c4c6eec8d4b7d2c505b6da`](https://github.com/ayjed/SitePulse/commit/4786c5dea01e846f18c4c6eec8d4b7d2c505b6da) and reviewed documentation `ee6f726b5de9bada1fc0c5d4f6240d4abade49c1` (CI [49035663183](https://github.com/ayjed/SitePulse/actions/runs/49035663183) `4/4` PASS). **`F05b` is formally CLOSED** under the approved M9 Narrator basis, and all 50 WCAG 2.1 A/AA criteria are resolved (**`40` accepted under M9 scope / `9 N/A` / `1 Satisfied by note` / `0` unresolved**). On `2026-12-13`, `@ayjed` formally approved `P05-05` and closed this gate under the documented M9 scope and accepted limitations — without claiming independent WCAG certification or broader conformance than the recorded evidence supports, while keeping [accessibility evidence](../audits/P05_05_ACCESSIBILITY_EVIDENCE.md#formal-maintainer-p05-05-gate-approval-2026-12-13-ayjed) and historical baseline expectations ([TEST_PLAN.md](../TEST_PLAN.md#phase-05-accessibility-release-verification), [P05_05_ACCESSIBILITY_PLAN.md](../audits/P05_05_ACCESSIBILITY_PLAN.md)) preserved.

Use the [engineering handoff](../audits/P05_ENGINEERING_HANDOFF.md) for the final session review, operator retest and formal release procedures (`P05-06` next pending task after PR #24 merge authorization).

[ADR-0005](../decisions/ADR-0005-phase-03-accessibility-release-gate.md) records the maintainer's amendment and its exact deferred scope. Phase 03 conditional functional acceptance took effect through PR #15. FR-7 remains a release requirement.

Gate closure checklist (satisfied under approved M9 scope and accepted limitations, `2026-12-13`):

- [x] Identify the release candidate commit and review whole pages and complete flows against every applicable WCAG 2.1 A/AA criterion. Document reasons for criteria assessed as inapplicable.
- [x] Complete the remaining independent keyboard, screen-reader, announcement, contrast, forced-colors, native zoom/reflow and text-spacing checks in the [verification procedure](../TEST_PLAN.md#phase-05-accessibility-release-verification) under the maintainer-approved M9 assessment scope and accepted evidence limitations. Record coverage and rationale for the browser and assistive-technology combinations used (`Edge + Windows Narrator + Chromium Playwright`; `Firefox/NVDA` optional).
- [x] Preserve a criterion-by-criterion evidence matrix with reproduction steps, environment versions, actual outcomes and evidence links (preserving omitted verbatim AT transcripts, aggregate `M9-S2`, `M9-S3` BFCache limits, and non-PEAT `2.3.1` as documented accepted limitations).
- [x] Fix verified defects. Record the fixes, retest affected criteria and adjacent flows, and rerun the automated browser and axe suite on the candidate.
- [x] Obtain explicit maintainer approval (`@ayjed`, `2026-12-13`) of the complete evidence on the release candidate and record the decision and commit in the tracker and release evidence.

Public release approval and publication remain contingent on `P05-06`, `P05-07`, and the remaining Phase 05 exit criteria below.

## Exit criteria
- [ ] Installation reproduced from fresh checkout (`P05-06` pending).
- [ ] Security/docs/tests reviewed (`P05-06` pending).
- [ ] No exaggerated claims of compatibility or usage.
- [x] Mandatory accessibility release gate closed on the release candidate (`P05-05` approved `2026-12-13` on candidate `4786c5d`, Draft PR #24).
- [ ] Maintainer explicitly approves public release.
