# Preliminary SitePulse release engineering audit

**Status** Preliminary. P05-05 is IN PROGRESS, the accessibility gate is OPEN and formal P05-06 acceptance remains pending.

**Recommendation** GO for technical review and manual verification preparation. NO-GO for closing the gate, approving the candidate or publishing v0.1.0.

## Baseline

Main was `18185325cd7a2e7945bb43f348fcd160cdef34a1`. The clean audit branch started at `f732fae51d4a5c492c5de605b78073eb11848a27` in draft PR #24. Verified four successful checks on that head under ruleset `28256290`. Application PHP, bootstrap, routes, configuration, migrations and lockfiles were unchanged from the accepted Phase 04 merge. Copilot's restored SQLite validation and the maintainer's successful fixture login remain setup evidence. [Original CI](https://github.com/ayjed/SitePulse/actions/runs/46195265387) · [Draft PR #24](https://github.com/ayjed/SitePulse/pull/24)

## Accessibility findings

Reviewed the public landing page, login, shared owner navigation, list, create/edit, dashboard, detail and both alert mail templates, along with components, CSS and JavaScript. The [criterion matrix](P05_05_ACCESSIBILITY_EVIDENCE.md) distinguishes evidence and remaining work for all 50 A/AA criteria.

| Finding | Reproduction and impact | Correction and retest |
|---|---|---|
| 1.4.3 light landing links and startup fade | At 320 CSS px, axe flagged the three light resource links. In dark mode, axe flagged text during the startup fade. The previous sweep omitted the public route. | Darkened resource links in built and fallback CSS, removed the enclosing fade, and kept the layout and illustrations. Selected axe checks in both schemes and reflow now pass. Confirm native contrast, motion and actual reading order manually. |
| 1.3.1, 2.4.4 and 2.5.3 table relationships and action names | The monitor name was a data cell, and repeated View/Edit/Pause/Resume controls had identical names outside the visual row context. | Use a scoped row heading and include the monitor name after the visible label. Chromium checks these relationships. Verify real table navigation and AT control lists. |
| 4.1.2 password command | Revealing the password changed the button name while exposing a pressed state. | Keep Show/Hide as an ordinary command with an explicit target and retained focus. Chromium checks both keyboard directions. Verify actual speech. [W3C button pattern](https://www.w3.org/WAI/ARIA/apg/patterns/button/) |
| 4.1.3 Livewire status | Delayed loading content carried the status role only when visible. Overview and history lacked completion text. | Keep polite status nodes mounted and update their text during and after requests. Query alerts and single-flight behavior remain. Chromium verifies status updates and retained focus. Verify actual announcements, including error cases. |
| **2.2.1 default idle-session expiry** | At the original audited head, a browser test aged isolated session files beyond 120 minutes. Saving an open edit redirected to sign-in and left the row unchanged. The unsaved draft was lost. | The replacement adds a timed warning and explicit renewal, preserving the existing authentication and session controls. Automated tests exercise keyboard renewal, usable response time, retained drafts and expiry. Manual keyboard and real AT evidence remains due. [Original reproduction at af468be](https://github.com/ayjed/SitePulse/blob/af468bed951f43f18f0f180eda921d05b8c6d3dd/tests/browser/accessibility.spec.mjs#L94) · [ADR-0007](../decisions/ADR-0007-owner-idle-session-extension.md) |

4.1.1 uses the WCAG 2.1 note that treats HTML/XML parsing as satisfied. Observable semantic defects still fall under their applicable criteria. 1.4.6 is Contrast (Enhanced), AAA. The sign-in identifier uses username autocomplete, the incident filter updates in place on change, and delete confirmation is an inline disclosure. These correct the earlier descriptions. [W3C Parsing](https://www.w3.org/WAI/WCAG21/Understanding/parsing.html)

New automation covers the public route, contextual row names, password action, keyboard-only sign-in/create/edit/sign-out, fixture session expiry and history at 320×640/640×320 with forced colors and WCAG spacing overrides. The chart test checks zero, missing and high sample values. Existing pause/resume, deletion confirmation and cancellation, filter, refresh and pagination regressions remain. Native browser zoom, OS contrast themes, actual AT and the complete human keyboard flow remain open. [Manual walkthrough](P05_05_MANUAL_WALKTHROUGH.md)

## Security review

| Boundary | Technical evidence |
|---|---|
| SSRF and TLS | Canonical URLs, address restrictions, DNS and cURL pinning, redirect revalidation, connected peer, proxy isolation, TLS trust and hostname verification, response limits and bounded concurrency. Focused security and cURL regressions passed. [Phase 02 evidence](PHASE_02_FINAL_ACCEPTANCE.md) |
| Monitoring and notifications | Revision fencing, incident thresholds, transactional outbox, state uniqueness, stale-warning checks, resolved owner, bounded retries and authenticated SMTP with sanitized provider and database diagnostics. [Phase 04 evidence](PHASE_04_FINAL_ACCEPTANCE.md) |
| Web, data and configuration | Owner gate/policy, rate limits, session rotation, CSRF, Livewire locked state and reauthorization, signed cursor scope, no-store responses, destructive confirmation, safe defaults, migrations and cached configuration. [Phase 03 evidence](PHASE_03_FINAL_ACCEPTANCE.md) · [Deployment rehearsal](P05_02_DEPLOYMENT_REHEARSAL.md) |
| Test isolation | Removed the public page's automatic third-party font fetch, and protected external links from opener/referrer exposure. PHP fixture binds loopback, has no dev environment or DB, disables outbound functions, uses array mail and explicitly disables scheduled checks, alerts, scheduled dispatch and pruning. Playwright also filters browser egress. |

No additional blocking production defect was established in the reviewed boundaries. Preserve synchronous DNS and SMTP inactivity limits, uncertain provider acknowledgement and duplicate acceptance risk, the 30-day default and the accepted 68.92 MiB SQLite variance. A production host still needs HTTPS, a public-only root, stable key, private logs and data, validated backups and a compatible authenticated relay.

## Dependency, licensing and release scope

- Root license is MIT. The lock contains 79 PHP runtime packages (71 MIT, five BSD-3-Clause, one Apache-2.0 and two with a BSD-3-Clause option), 48 PHP dev packages and 169 npm entries across platforms. npm metadata includes MIT, MPL-2.0, Apache-2.0, 0BSD, ISC, Blue Oak and BSD-3-Clause. Inventory the actual shipped vendor and bundled assets, and retain applicable notices and upstream terms. [Original license inventory](P05_03_OPEN_SOURCE_READINESS.md)
- README, installation paths, hosting requirements, deployment and backup/restore/rollback guidance, contribution/support docs, Code of Conduct, issue and PR templates, changelog, repository description and 15 topics, five synthetic screenshots and Sponsors configuration were reviewed. GitHub returned private vulnerability reporting enabled. The maintainer still needs a separate private conduct channel. [Security policy](../../SECURITY.md) · [Code of Conduct](../../CODE_OF_CONDUCT.md)
- No existing tags were returned. CI and deployment rehearsal workflows are present. v0.1.0 remains proposed. Decide whether the legacy `SitePulse/1.0` HTTP user agent denotes a protocol identifier or should track release version. Finish landing copy and social preview separately, verify the screenshots on the final candidate and avoid unverified commercial hosting or MariaDB claims. [Branding](../BRANDING_AND_SOCIAL_PREVIEW.md) · [Draft release notes](../RELEASE_NOTES_v0.1.0_DRAFT.md)

## Verification and handoff

Exact-head CI is recorded on the draft PR. Results below preserve the preliminary audit baseline at `af468be`. The session timing replacement is recorded separately. Human and screen-reader execution remains open.

- Strict Composer validation, locked platform check, locked Composer audit and Pint passed. Composer reported no known advisories. Locked npm install and production build passed, with the existing esbuild postinstall notice. Explicit npm audit reported zero vulnerabilities. The initial local advisory queries encountered DNS failures and succeeded on retry.
- Focused PHP security, authentication, authorization, history and alert checks passed 355 tests with 2,046 assertions. The full PHP suite passed 448 tests with 2,927 assertions.
- The standalone walkthrough launcher started on loopback with 19 synthetic records despite inherited DB and mail overrides, returned a successful login page, and cleaned up. The original targeted Chromium reproduction failed all three new checks for landing contrast, row semantics and password role/state. A first retest also caught a test locator mismatch and the actual Laravel expired-session response (302 to login). Corrected the test expectations and ran the complete Chromium suite. All 23 passed in 2.6 minutes on Windows with two workers. Git whitespace and local documentation link paths passed.

### Session timing replacement

- On Windows PHP 8.4.28 with SQLite, the full suite passed 455 tests and 3,079 assertions. The focused session, authentication, and Livewire suites passed 73 tests and 704 assertions. A nonpositive lifetime was rejected during Laravel startup with exit 1.
- The focused Chromium suite passed all five timing tests in 57.7 seconds against cached one-minute file sessions. The first run caught an incorrect focus assertion for the recovery heading. The corrected test verifies focus on the named recovery panel. The complete Windows Chromium suite passed 27 tests in 4.6 minutes with one worker.
- Strict Composer validation, locked platform checks, Pint, `npm ci`, and the Vite build passed. Composer reported no advisories and npm reported zero vulnerabilities. The existing esbuild postinstall notice remained. Exact-head CI is linked from [draft PR #24](https://github.com/ayjed/SitePulse/pull/24).
- Initial replacement CI passed the three PHP jobs with 455 tests and 3,085 assertions each. Chromium recorded 26 passes and one failure: a stale-tab test tried using Refresh after cross-tab sign-out had already removed it. The corrected regression verifies removal of the owner UI, rejection of the captured pre-logout Livewire request with its stale CSRF token, and a sign-in redirect when the request uses valid guest CSRF. All three Windows repetitions passed. [Initial replacement run](https://github.com/ayjed/SitePulse/actions/runs/46202862181)

## Formal P05-06 procedure after the gate closes

1. Obtain authorization and pin the candidate. Require signed-off criterion evidence, a resolved 2.2.1 finding and retests. Review SHA, complete diff, four active required checks, and absence of secrets and unintended artifacts.
2. From a clean locked install run `git diff --check`, `composer validate --strict`, `composer check-platform-reqs --lock`, `composer audit --locked`, Pint, the complete PHP suite, `npm ci`, `npm audit`, `npm run build` and the complete Chromium suite. Check actual counts and advisories, including PHP 8.3/8.4 and SQLite/MySQL.
3. Rehearse a no-dev deployment on isolated approved staging. Verify key/cache, public root and HTTPS, secure cookies, scheduled opt-ins, authenticated SMTP, consistent DB backup and restore, and rollback. Carry forward only evidence applicable to unchanged components and environments. [Runbook](../DEPLOYMENT.md)
4. Inspect the release archive for matching built assets and applicable third-party notices. Exclude credentials, environment and database files, private artifacts and Git metadata. Install from the archive and record its digest. Confirm private security/conduct routing and refresh sanitized screenshots and notes against the candidate.
5. Obtain explicit P05-06 candidate approval and separate P05-07 authorization before version tagging and publication.

The maintainer or another reviewer can run the walkthrough, record real evidence and retests, finish presentation work, configure the approved conduct channel, and run the later verification checklist. Review the [session decision](../decisions/ADR-0007-owner-idle-session-extension.md) and run M8 on the pinned candidate before any gate decision.
