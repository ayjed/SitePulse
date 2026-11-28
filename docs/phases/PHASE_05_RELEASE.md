# Phase 05 — Packaging and Public Release

**Status:** NOT STARTED

## Scope
- [ ] Verify install on specified PHP hosting environment(s).
- [ ] Publish accurate requirements and installation guide.
- [ ] Add chosen open-source license after review.
- [ ] Create screenshots/demo, contributing guide, issue templates.
- [ ] Configure `.github/FUNDING.yml` only if appropriate.
- [ ] Tag first version and publish release notes.

## Prepared release sequence

Start after the maintainer approves Phase 04 and authorizes Phase 05. This sequence prepares tasks for the release candidate.

| Order | Work and dependency | Ordinary tools and review |
|---|---|---|
| 1. Fresh installation | From a fresh checkout, verify PHP extensions, Composer, locked frontend build, application setup and owner provisioning on each hosting environment advertised. Exercise SQLite WAL and supported MySQL 8.0, writable storage, external HTTPS and backups. | Composer, npm, PHP CLI, CI and disposable hosting instances. Review differences before claiming compatibility. |
| 2. Deployment rehearsal | After setup, verify production debug and cookie settings, secrets and cached config, document-root isolation, health check access, TLS mail and independent cron opt-ins. Exercise safe scheduling, notifications and pruning using a controlled staging account. | Hosting console, Artisan, database and mail logs, and TLS certificate diagnostics. Confirm recovery steps under failure. |
| 3. Contributor and operator documentation | Use the rehearsal evidence to finish installation, troubleshooting, reporting and security support instructions. Obtain the maintainer's license choice, then add the license, contribution guidance and issue templates. | Markdown checks, GitHub templates and standard license tooling. Maintainer reviews license and disclosure policy. |
| 4. Demo and repository presentation | Capture screenshots and a demo with synthetic monitoring data. Update GitHub project descriptions and assess sponsorship readiness and funding links only if appropriate. | Browser, screenshot tools and GitHub repository settings with maintainer approval. |
| 5. Accessibility release gate | On a pinned candidate, execute and record the complete manual and assistive-technology verification below. Fix defects and repeat affected flows and automated checks. This work needs independent manual evidence and explicit maintainer sign-off. | Real browsers and screen readers, keyboard testing, contrast and reflow tools, and Chromium/axe regressions. |
| 6. Release candidate and publication decision | After the preceding work, rerun clean setup, full CI, dependency audits, portability and release checks on the final candidate. Prepare a version and release notes verified against that commit. Obtain explicit publication authorization before tagging or publishing. | Git, GitHub Actions, package audits and release tooling. Maintainer confirms release scope and gate closure. |

## Mandatory accessibility release gate

**Owner:** @ayjed
**Status:** OPEN — blocks public release approval

[ADR-0005](../decisions/ADR-0005-phase-03-accessibility-release-gate.md) records the maintainer's amendment and its exact deferred scope. Phase 03 conditional functional acceptance took effect through PR #15. FR-7 remains a release requirement.

Close this gate only when all of the following are recorded:

- [ ] Identify the release candidate commit and review whole pages and complete flows against every applicable WCAG 2.1 A/AA criterion. Document reasons for criteria assessed as inapplicable.
- [ ] Execute the independent keyboard, screen-reader, announcement, contrast, forced-colors, native zoom/reflow and text-spacing checks in the [verification procedure](../TEST_PLAN.md#phase-05-accessibility-release-verification). Record coverage and rationale for the browser and assistive-technology combinations used.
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
