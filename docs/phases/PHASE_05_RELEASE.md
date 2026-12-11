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
| P05-05 — Mandatory accessibility release verification | Run the gate below on a pinned candidate and retest fixes. | Complete criterion-by-criterion evidence and required manual and assistive-technology checks. | **IN PROGRESS** — Main baseline `18185325cd7a2e7945bb43f348fcd160cdef34a1`. Updated candidate `4786c5dea01e846f18c4c6eec8d4b7d2c505b6da` on [draft PR #24](https://github.com/ayjed/SitePulse/pull/24) completes the minimal Composer security batch (`laravel/framework v13.46.0`, `guzzlehttp/guzzle 8.6.4`, `guzzlehttp/psr7 3.6.1`, `league/commonmark 2.10.9`, preserving `nesbot/carbon 3.15.2`; **`composer audit` `0` advisories**, **`npm audit` `0` vulnerabilities**) atop `1b72f69` (`F05b` fallback `<main>` landmarks + `Check your session \| SitePulse` title restoration, deterministic multi-tab session extension tests; `478` PHP tests, `38/38` unfiltered Playwright tests, `6/6` x3 repeats, `11/11` UI renewals, `36/36` M8 `200%`/WCAG/landmark checks). Preserved `M5`–`M7` (`95/95`: formally **closing `F06-01`–`F06-03`** on `191a1a9`), `M4`/`F05a` (`55/55` on `07a2880`), and `M1`–`M3`/`F03` (`198/198` on `4a37c5a`) total **`348/348`** reported human checks without requiring a full manual M1–M7 restart. **`F05b`** stays **OPEN** for human M8 confirmation (`39 Review`, `10 N/A`, `1 Satisfied by note`; **Gate OPEN**). |
| P05-06 — Final release candidate verification | Requires previous release work and gate closure. Rerun clean setup, dependency and security checks. | Identified candidate, green CI, verified installation and compatible hosting evidence, draft release notes. | Approve release scope and candidate. |
| P05-07 — Release publication | Requires verified candidate and separate publication approval. | Approved version, tag, notes and publication verified against the approved commit. | Authorize tagging and publishing. |

## Mandatory accessibility release gate

**Owner:** @ayjed
**Status:** OPEN — blocks public release approval

The [preliminary engineering audit](../audits/P05_PRE_RELEASE_ENGINEERING_AUDIT.md) preserves the original WCAG 2.1 SC 2.2.1 failure, and [ADR-0007](../decisions/ADR-0007-owner-idle-session-extension.md) covers session timing remediation. Candidate `4a37c5afde39fe135ee4e06f950481de3be3c722` holds reconciled `M1` (`67/67`), `M2` (`60/60`), and `M3` (`71/71`, closing `F03` functionally); candidate `07a288010b78e8af9cf8ef843f18d0a84172419d` holds reconciled human `M4` (`55/55`, formally **closing `F05a`**) and quantitative `2.3.1` motion inspection; candidate `191a1a9f7a91b2841a688deafda5f1ac32742da1` holds SC `1.4.4` regression tests, `131/131` M5–M7 checks, and reconciled `M5`–`M7` human confirmation (`95/95`: formally **closing `F06-01`, `F06-02`, and `F06-03`**; **`348/348`** cumulative reported functional passes, `0` failures); candidate `1b72f6943a47b9154afa84b43f963333b54f79c0` adds `nesbot/carbon 3.15.2`, `F05b` fallback `<main>` landmarks + `Check your session | SitePulse` title restoration, and deterministic multi-tab session extension tests; and updated candidate `4786c5dea01e846f18c4c6eec8d4b7d2c505b6da` adds the controlled `composer.lock` remediation (`laravel/framework v13.46.0`, `guzzlehttp/guzzle 8.6.4`, `guzzlehttp/psr7 3.6.1`, `league/commonmark 2.10.9`) with `composer audit` & `npm audit` clean, `478` PHP tests (`3,430` assertions), `38/38` unfiltered Playwright tests, `6/6` x3 repeats, and `36/36` M8 `200%`/landmark/CDP BFCache checks passing. Checklist totals are workflow counts, not witnessed tests or WCAG conformance percentages; **`F05b`**, verbatim Narrator transcripts, manual scroll offsets, the missing M2 disposable monitor discrepancy, and human M8–M9 verification remain open. The [manual walkthrough](../audits/P05_05_MANUAL_WALKTHROUGH.md) is not complete.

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
