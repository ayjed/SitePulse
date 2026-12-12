# Phase 05 — Packaging and Public Release

**Status** IN PROGRESS. P05-01 (PR #20 `979f00ac`), P05-02 (PR #21 `72405034`), P05-03 (PR #22 `7f9a5a9e`), and P05-04 (PR #23 `1818532`) are merged. P05-05 accessibility verification is IN PROGRESS on branch `audit/phase-05-accessibility-verification`.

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
| P05-05 — Mandatory accessibility release verification | Run the gate below on a pinned candidate and retest fixes. | Complete criterion-by-criterion evidence and required manual and assistive-technology checks. | **READY FOR MAINTAINER SIGN-OFF (Gate OPEN)** — Main baseline `18185325cd7a2e7945bb43f348fcd160cdef34a1`. Application candidate `4786c5dea01e846f18c4c6eec8d4b7d2c505b6da` on [draft PR #24](https://github.com/ayjed/SitePulse/pull/24) holds green CI [49031055829](https://github.com/ayjed/SitePulse/actions/runs/49031055829) (`4/4` PASS at `5883d85`), clean `composer audit` (`0` advisories) / `npm audit` (`0` vulnerabilities) / Pint / `478` PHP tests (`3,430` assertions), `38/38` Playwright, and standalone M9 verification. Preserved `M1`–`M8` human passes remain **`445/445`**. `M9-S1` (`Windows 25H2`, `Edge 158.0.4370.61`, `Narrator 10.0.26100.10075`), `M9-S2` (aggregate Narrator `PASSED`, kept separate from `445/445`), `M9-S3` (`G1`/`G2` `"Sign-in page only. No authenticated content exposed."`), and maintainer Decisions #1–#4 (`2.3.1` non-PEAT; Edge/Narrator/Chromium scope; alternative Narrator basis; accepted BFCache limitations without weakening `no-store`) close **`F05b`** and resolve all `50` WCAG 2.1 A/AA criteria cleanly (**`9 N/A`, `1 Satisfied by note`, `40 Ready for sign-off`, `0 Review`**, including refined `2.2.2` Essential countdown & `3.3.4` DB data-modification/deletion rationale). Zero technical blockers remain; Gate stays **OPEN** until `@ayjed` explicitly records P05-05 approval. |
| P05-06 — Final release candidate verification | Requires previous release work and gate closure. Rerun clean setup, dependency and security checks. | Identified candidate, green CI, verified installation and compatible hosting evidence, draft release notes. | Approve release scope and candidate. |
| P05-07 — Release publication | Requires verified candidate and separate publication approval. | Approved version, tag, notes and publication verified against the approved commit. | Authorize tagging and publishing. |

## Mandatory accessibility release gate

**Owner:** @ayjed
**Status:** OPEN — blocks public release approval

The [preliminary engineering audit](../audits/P05_PRE_RELEASE_ENGINEERING_AUDIT.md) preserves the original WCAG 2.1 SC 2.2.1 failure, and [ADR-0007](../decisions/ADR-0007-owner-idle-session-extension.md) covers session timing remediation. Preserved candidate-bound human functional checks (`M1`–`M3` `198/198` + `F03` on `4a37c5a`; `M4` `55/55` + `F05a` + `2.3.1` motion audit on `07a2880`; `M5`–`M7` `95/95` + `F06-01`–`F06-03` closures on `191a1a9`; `F05b` fallback `<main>` & multi-tab determinism on `1b72f69`; **`M8` `97/97` across `M8-A`–`M8-H`** on `4786c5d`) combine with standalone M9 verification, **`M9-S1`–`M9-S3`**, and maintainer scope Decisions #1–#4 on [`4786c5dea01e846f18c4c6eec8d4b7d2c505b6da`](https://github.com/ayjed/SitePulse/commit/4786c5dea01e846f18c4c6eec8d4b7d2c505b6da) (CI [49031055829](https://github.com/ayjed/SitePulse/actions/runs/49031055829) `4/4` PASS; `composer audit` & `npm audit` clean; `478` PHP tests / `3,430` assertions; `38/38` Chromium Playwright tests). Cumulative `445/445` workflow counts (plus aggregate `M9-S2` `PASSED`) are maintainer-reported outcomes, not witnessed tests or WCAG conformance, and historical limitations plus baseline [TEST_PLAN.md](../TEST_PLAN.md#phase-05-accessibility-release-verification) / [P05_05_ACCESSIBILITY_PLAN.md](../audits/P05_05_ACCESSIBILITY_PLAN.md) standards remain documented. **`F05b` is formally CLOSED** under the revised M9 Narrator basis, leaving **`9 N/A`**, **`1 Satisfied by note` (`4.1.1`)**, **`40 Ready for sign-off`**, **`0 Review`**, and zero remaining technical blockers. P05-05 is **ready for maintainer gate approval review**, with the gate remaining **OPEN** until `@ayjed` explicitly records closure sign-off ([accessibility evidence](../audits/P05_05_ACCESSIBILITY_EVIDENCE.md#m9-final-supplementary-reconciliation-revised-evidence-basis-and-gate-readiness-2026-12-12-4786c5d)).

Use the [engineering handoff](../audits/P05_ENGINEERING_HANDOFF.md) for the final session review, operator retest and formal release procedures.

[ADR-0005](../decisions/ADR-0005-phase-03-accessibility-release-gate.md) records the maintainer's amendment and its exact deferred scope. Phase 03 conditional functional acceptance took effect through PR #15. FR-7 remains a release requirement.

Close this gate only when all of the following are recorded:

- [ ] Identify the release candidate commit and review whole pages and complete flows against every applicable WCAG 2.1 A/AA criterion. Document reasons for criteria assessed as inapplicable.
- [ ] Complete the remaining independent keyboard, screen-reader, announcement, contrast, forced-colors, native zoom/reflow and text-spacing checks in the [verification procedure](../TEST_PLAN.md#phase-05-accessibility-release-verification). Record coverage and rationale for the browser and assistive-technology combinations used.
- [ ] Preserve a criterion-by-criterion evidence matrix with reproduction steps, environment versions, actual outcomes and evidence links. Capture representative observations of chart, table and dynamic-announcement behavior with real assistive technology.
- [ ] Fix verified defects. Record the fixes, retest affected criteria and adjacent flows, and rerun the automated browser and axe suite on the candidate. Missing applicable evidence or failed checks keep the gate open.
- [ ] Obtain explicit maintainer approval of the complete evidence on the release candidate and record the decision and commit in the tracker and release evidence.

Public release approval and publication require a closed gate. The existing Phase 05 exit criteria also apply.

## Exit criteria
- [ ] Installation reproduced from fresh checkout.
- [ ] Security/docs/tests reviewed.
- [ ] No exaggerated claims of compatibility or usage.
- [ ] Mandatory accessibility release gate closed on the release candidate.
- [ ] Maintainer explicitly approves public release.
