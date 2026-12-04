# P05-05 WCAG 2.1 A/AA evidence matrix

**Status** Gate OPEN. Automated M1 observations and human-reported M1/M8 evidence from 2026-12-04 are recorded below. Human reports are not independently reproduced, do not satisfy criteria by checklist count, and do not close the release gate.
**Source baseline** `18185325cd7a2e7945bb43f348fcd160cdef34a1` on main.
**Prior draft** `f732fae51d4a5c492c5de605b78073eb11848a27`, CI [46195265387](https://github.com/ayjed/SitePulse/actions/runs/46195265387).
**Technical corrections** Review the exact head of [draft PR #24](https://github.com/ayjed/SitePulse/pull/24). Pin the candidate again after fixes and review prior to manual sign-off.

The original review recorded 28 PASS, 12 N/A, 6 automated-only and 4 pending at its baseline. The preliminary audit then found one implementation blocker, SC 2.2.1. This matrix records what remains. **Review** identifies an applicable or potentially applicable criterion with source or automated evidence and human cross-check still due. **N/A** is a current applicability judgment to reconfirm in M9. **Satisfied by note** uses the normative WCAG 2.1 HTML/XML parsing note. The letters M1–M9 refer to the [manual walkthrough](P05_05_MANUAL_WALKTHROUGH.md).

| Criterion (level) | Disposition | Technical evidence and remaining check |
|---|---|---|
| 1.1.1 Non-text Content (A) | Review | Landing SVG decorations are hidden and dashboard latency data has a figure summary and equivalent table. M1 automation found five public-page SVGs marked `aria-hidden="true"`; the maintainer reported decorative graphics were not distracting. Review pictures, names and equivalence under M1 and M3. |
| 1.2.1 Audio-only and Video-only (Prerecorded) (A) | N/A | No embedded prerecorded audio or video. External tutorial links are separate sites. M9. |
| 1.2.2 Captions (Prerecorded) (A) | N/A | No synchronized prerecorded media in the application. M9. |
| 1.2.3 Audio Description or Media Alternative (Prerecorded) (A) | N/A | No synchronized prerecorded media. M9. |
| 1.2.4 Captions (Live) (AA) | N/A | No live synchronized media. M9. |
| 1.2.5 Audio Description (Prerecorded) (AA) | N/A | No prerecorded synchronized media. M9. |
| 1.3.1 Info and Relationships (A) | Review | Native table captions, scoped headers, labeled inputs, associated errors, headings and named landmarks. M1 automation found the monitor, latency and incident tables named, but the check-history table has no accessible table name in the snapshot; the maintainer reported that table understandable. Monitor action names now include their row identity. Assess table context with Narrator under M1–M3. |
| 1.3.2 Meaningful Sequence (A) | Review | Landing layout has decorative artwork in a visually reordered block. Verify the substantive reading order on all pages and Livewire states. M1 and M3. |
| 1.3.3 Sensory Characteristics (A) | Review | Status names, scope labels and buttons convey the same operation in text. Check that instructions and chart data do not require positional or visual cues. M1–M3. |
| 1.3.4 Orientation (AA) | Review | No orientation lock found. Chromium exercises two viewport orientations with spacing and forced colors. Check native orientation for all routes. M5. |
| 1.3.5 Identify Input Purpose (AA) | Review | Sign-in email is the account identifier with `autocomplete=username`; password uses `current-password`. Monitor labels describe monitored resources rather than personal information. M2. |
| 1.4.1 Use of Color (A) | Review | State labels, errors and table text supplement color. Check light/dark and Windows contrast themes. M4. |
| 1.4.2 Audio Control (A) | N/A | No automatic audio. M9. |
| 1.4.3 Contrast (Minimum) (AA) | Review | Fixed low-contrast light landing links and an entrance fade that affected contrast evidence. Selected axe scans cover both themes. Inspect every relevant state and backgrounds axe cannot compute. M4. |
| 1.4.4 Resize Text (AA) | Review | Chromium root font-size simulation is supplemental. Verify native 200% text enlargement across routes. M6. |
| 1.4.5 Images of Text (AA) | Review | Operational text uses HTML. Landing decoration and logo artwork require inspection for any essential text or applicable exception. M1/M4. |
| 1.4.10 Reflow (AA) | Review | Chromium checks 320 CSS px, including localized scrolling for data tables. Verify whole-page reflow at the native 400% equivalent. M5/M6. |
| 1.4.11 Non-text Contrast (AA) | Review | Automated field-boundary samples cover email, monitor name and incident select. Check remaining controls, focus states and meaningful chart marks against adjacent colors. M4. |
| 1.4.12 Text Spacing (AA) | Review | Automated scoped spacing overrides cover history. Repeat on all pages and inspect overlap, clipping and lost functions. M7. |
| 1.4.13 Content on Hover or Focus (AA) | N/A | No authored popup tooltip or hover/focus disclosure found. Check all interactive surfaces and browser-native features separately. Reassess if authored extra content appears. M4/M9. |
| 2.1.1 Keyboard (A) | Review | Automated sign-in, create/edit, sign-out, disclosure, pagination, filters and local scrolling exercises. Repeat all paths with keyboard and AT. M2/M3. |
| 2.1.2 No Keyboard Trap (A) | Review | Native details/summary disclosure and scrollable regions. Delete confirmation is an inline disclosure with a keyboard-operated cancel summary. Verify forward and reverse exit. M2/M3. |
| 2.1.4 Character Key Shortcuts (A) | N/A | No authored single-character shortcuts found. M9. |
| 2.2.1 Timing Adjustable (A) | **Review** | The approved extension mechanism addresses the original default-timeout failure. Server-side and browser regressions cover a 300-second configured default warning, 30 seconds at the supported minimum, 11 renewals, preserved draft and focus, idle expiration and failed session recovery. The December 4 manual report includes a stopwatch-measured 30-second warning-to-expiration window with Narrator disabled, meeting the 20-second minimum for that configuration, and confirms expired-form removal. Countdown speech reports conflict; the exact Narrator version and speech are unavailable. Keep independently verifying the response and AT behavior in M8. [ADR-0007](../decisions/ADR-0007-owner-idle-session-extension.md) |
| 2.2.2 Pause, Stop, Hide (A) | N/A | Refresh is explicit. No polling, continuous animation or auto-updating monitored content found in the covered views. M9. |
| 2.3.1 Three Flashes or Below Threshold (A) | Review | CSS and Livewire interactions inspected for repeated flashing. Check actual transitions, loading and error states. M4/M9. |
| 2.4.1 Bypass Blocks (A) | Review | Repeated owner chrome has a skip link and focusable heading target. M1 automation confirmed keyboard skip-link focus across populated and empty owner routes, and the maintainer reported all five owner-page skip-link checks passed. Landing navigation is a separate short header. Verify complete flows under M1/M2. |
| 2.4.2 Page Titled (A) | Review | M1 automation recorded exact rendered titles for 12 route/state samples; the maintainer reported 5/5 sampled title/heading checks passed, but exact per-page manual titles and spoken announcements were not supplied. The supplementary M8 general page-title pass also lacks exact titles and per-page observations. Check title and AT announcement after actions and expired/error responses. M1/M8. |
| 2.4.3 Focus Order (A) | Review | Tests exercise skip, validation focus, owner flows and focus after history updates. Complete forward/reverse sequence and failure recovery. M2/M3. |
| 2.4.4 Link Purpose (In Context) (A) | Review | Monitor list action names now identify their monitor. The maintainer reported meaningful link names and 8/8 landmarks, links and skip-navigation checks passed; exact speech was not recorded. Verify AT link lists, visible labels and external resource context. M1/M3. |
| 2.4.5 Multiple Ways (AA) | Review | Dashboard and monitor list offer separate paths to monitor detail. Assess all sitemap targets and step-in-process exceptions. M1/M9. |
| 2.4.6 Headings and Labels (AA) | Review | M1 automation found a visible H1-first hierarchy on owner pages and labeled form controls; the maintainer reported 5/5 title/heading checks passed. The public H1 remains the generic `Let's get started` above framework onboarding content; the maintainer found the purpose understandable, but criterion-specific assessment remains due. Review landmarks, hierarchy and meaning during the full AT walkthrough. |
| 2.4.7 Focus Visible (AA) | Review | Browser checks outline presence on selected keyboard paths. Manually verify all controls, errors and modes. M2/M4. |
| 2.5.1 Pointer Gestures (A) | Review | Native buttons, selects and links. Confirm single-point alternatives to any observed path gesture, particularly around the chart and scroll regions. M3/M9. |
| 2.5.2 Pointer Cancellation (A) | Review | Actions use native activation and deletion requires a second explicit submit. Check press-drag-release and cancellation. M3/M9. |
| 2.5.3 Label in Name (A) | Review | Action label prefixes match visible text, including View/Edit/Pause/Resume. Password action tracks its visible Show/Hide state. Verify speech input naming where available. M2/M3. |
| 2.5.4 Motion Actuation (A) | N/A | No device-motion or user-motion controls found. M9. |
| 3.1.1 Language of Page (A) | Review | M1 automation observed `lang="en"` on all 12 sampled route/states. The M1 manual report did not supply a language observation or exact browser/AT versions. A separate supplementary M8 general language pass was reported, but its exact rendered tag was not supplied. Check language on error and other states and bind future observations to the exact candidate. M1/M8. |
| 3.1.2 Language of Parts (AA) | Review | Authored UI is English. Review any foreign-language passages; proper names, technical terms and undetermined user-entered text require their criterion-specific treatment. M1/M9. |
| 3.2.1 On Focus (A) | Review | Focus styles and validation focus do not themselves submit forms. Confirm across controls. M2. |
| 3.2.2 On Input (A) | Review | Incident select automatically updates its results; it stays on the same page with the same focus and preserves the selected value after Livewire update. Verify actual AT and browser context. M3. |
| 3.2.3 Consistent Navigation (AA) | Review | Shared authenticated header orders dashboard, monitors and sign-out consistently. The maintainer reported consistent navigation in the M1 8/8 landmarks, links and skip-navigation group. Compare all routes and page modes. |
| 3.2.4 Consistent Identification (AA) | Review | Text actions and statuses share a consistent vocabulary. M1 manual checks reported meaningful link names and monitor-specific actions; exact announcements were not transcribed. Verify all analogous controls, errors and states. M1–M3. |
| 3.3.1 Error Identification (A) | Review | Error summary receives focus and invalid controls reference messages. A December 4 general pass was reported for validation-error and successful monitor-update tests, but individual results and spoken announcements were not supplied. Test login, create/edit and expired session handling. M2/M8. |
| 3.3.2 Labels or Instructions (A) | Review | Visible labels, mandatory fields, ranges and target URL hints. Verify clarity and pronunciation at reduced viewport. M2/M5. |
| 3.3.3 Error Suggestion (AA) | Review | Known constraints provide corrections; sign-in uses generic failure to avoid exposing account state. Verify useful messages for correctable input. M2. |
| 3.3.4 Error Prevention (Legal, Financial, Data) (AA) | Review | Destructive action discloses the monitor/history affected and requires confirmation. Create/edit are reviewable before submit and editable afterwards. Test cancellation and confirmation. M3. |
| 4.1.1 Parsing (A) | Satisfied by note | WCAG 2.1 considers HTML/XML content always satisfied for this criterion. Semantic consequences of markup defects remain covered by other criteria. This is independent of axe or manual tests. [W3C](https://www.w3.org/WAI/WCAG21/Understanding/parsing.html) |
| 4.1.2 Name, Role, Value (A) | Review | Native semantics, corrected password command and contextual actions. M1 automation observed labeled login/form controls and contextual monitor actions; the maintainer reported 7/7 table checks and 9/9 public, guest and empty-state checks passed. Verify disclosed/expanded, selected and disabled states using actual AT. M1–M3. |
| 4.1.3 Status Messages (AA) | Review | Loading and completion update persistent live regions; server-side error alerts and redirect flash remain separate cases. M1 automation observed `role="status"` for `Monitor created.` and `Monitor request finished.`; the maintainer reported 6/6 monitor-save/status checks passed, but exact speech was not recorded. December 4 M8 error/status, extension and offline-recovery announcement gaps and conflicting countdown-interruption reports remain unresolved. Test speech and focus under M1–M3/M8. |

There are 50 A/AA criteria. Criterion 1.4.6 is **Contrast (Enhanced)** at AAA and outside this matrix. Counts are 39 Review, 10 N/A and 1 Satisfied by note. Full human and AT verification remains open. [WCAG 2.1](https://www.w3.org/TR/WCAG21/) · [Timing Adjustable](https://www.w3.org/WAI/WCAG21/Understanding/timing-adjustable.html)

Record the final candidate, results, deficiencies, retests and applicable scope before asking @ayjed to approve closure. [ADR-0005](../decisions/ADR-0005-phase-03-accessibility-release-gate.md)

## M1 automated and maintainer-reported evidence (2026-12-04)

**Evidence status:** The route inspection below is automated Playwright/DOM evidence from the candidate verified for this task: `05469555ba4232d27576c48267500736ff891b43`, branch `audit/phase-05-accessibility-verification`. The maintainer separately reported the manual results below using Windows Edge and Narrator with the isolated Ubuntu synthetic fixture. Those reports were not independently reproduced. The manual report does not include per-test candidate captures, exact per-page rendered titles, exact browser/AT versions, viewport, theme, zoom, exact spoken transcripts, or language-of-parts observations. Do not infer those details from the automated environment or from prior M8 sessions.

### Automated route and state inspection

The custom Playwright inspection used Ubuntu 24.04.5 LTS, PHP 8.3.6 NTS, Node.js v22.23.5, npm 10.9.9, Playwright 1.65.1 and headless Chromium 159.0.8154.6 at 1365×900. It was not a full-suite rerun. Twelve route/state samples returned HTTP 200 and rendered `lang="en"`:

| Route/state | Exact rendered title | Recorded observations |
|---|---|---|
| Public `/` | `SitePulse` | Visible H1 was `Let's get started`; header, one unnamed navigation landmark and main were present. Links were Log in, Documentation, Laracasts, Deploy now and View changelog. Five SVGs had `aria-hidden="true"`. |
| Guest `/login` | `Owner Sign In \| SitePulse` | H1 `Owner Sign In`; header, main and footer. Email/password fields had associated names; Show password and Sign In controls had accessible names. |
| Populated `/dashboard` | `Dashboard \| SitePulse` | H1 `Dashboard`, H2 `Monitor status`; named Primary navigation, monitor-status region, refresh control and monitor links with names. |
| Populated `/monitors` | `Monitors \| SitePulse` | H1 `Monitors`; named monitor table with caption `Configured HTTP and HTTPS monitors`, five scoped column headers, 18 rows and row headers. Row action names included the monitor name. |
| Populated `/monitors/create` | `Add Monitor \| SitePulse` | H1 `Add Monitor`; seven labeled controls for name, URL, interval, timeout, status range and active state; Save and Cancel named. |
| `/monitors/1/edit` | `Edit Monitor \| SitePulse` | H1 `Edit Monitor: Payments …`; same labeled configuration controls; Update and Cancel named. |
| Populated `/monitors/1` | `Payments longnamelongnamelongnamelongnamelongnamelongnamelongnamelongnamelongnamelongnamelongname \| Monitors \| SitePulse` | H1 monitor name and H2 uptime, latency, check history and incident history; named regions and Edit/Pause/Refresh history actions were present. The latency visual was hidden inside an `aria-hidden` wrapper, with a figure summary and data table available. The latency table had a name and two scoped headers; incident history had a name and five scoped headers. The check-history table had four scoped headers but no table name in the accessibility snapshot. |
| Empty-history `/monitors/2` | `Empty monitor \| Monitors \| SitePulse` | H1 monitor name and the same four H2 sections; visible messages `No recorded checks yet.` and `No incidents match this filter.` No data tables rendered. |
| Successful save `/monitors/20` | `M1 synthetic monitor \| Monitors \| SitePulse` | H1 `M1 synthetic monitor`; `Monitor created.` exposed as `role="status"`. The test monitor was saved paused. The status had no explicit `aria-live`/`aria-atomic`; `role="status"` supplies implicit live-region semantics. |
| Empty-fixture `/dashboard` | `Dashboard \| SitePulse` | H1 Dashboard, H2 Monitor status; empty message `No monitors configured yet`, guidance and Add Monitor link. |
| Empty-fixture `/monitors` | `Monitors \| SitePulse` | H1 Monitors, H2 `No monitors configured yet`; Add Monitor and Create Monitor links. |
| Empty-fixture `/monitors/create` | `Add Monitor \| SitePulse` | Same labeled form and heading as the populated create route. |

Across populated and empty owner states, the visible heading hierarchy began with H1 and used H2 for sections. Hidden session-dialog headings were excluded because they were not visible or in the accessibility tree at rest. The Primary navigation remained consistent and exposed `aria-current="page"` for the active route. Tab then Enter on `Skip to main content` focused the main H1 on the populated dashboard/list/create/edit/detail routes, empty-history detail, and empty dashboard/list/create states.

The monitor list accessibility tree exposed monitor-specific View/Edit/Pause/Resume names. The latency table was named `Latency samples in chronological order` with scoped Check (UTC)/Latency headers; the incident table was named `Incident history` with five scoped headers. The unnamed check-history table remains a maintainer review item despite the reported manual pass.

Dashboard refresh stayed on `/dashboard` and updated `role="status"` to `Monitor request finished.` with `aria-atomic="true"` and no explicit `aria-live`. Neither this nor the creation status proves that a screen reader actually announced the message. Empty dashboard/list/detail states and the populated and empty create forms were inspected.

The fixture used synthetic data, disabled scheduled checks, alerts, scheduled notifications and pruning, and blocked browser requests outside the loopback origin. No external monitoring target was contacted. Two temporary fixture directories were removed; no fixture directories remain. The temporary Playwright browser and extracted runtime libraries were removed. The working tree remained clean; no tracked evidence artifact was generated by the inline inspection.

### Maintainer-reported manual checklist

Test date: 2026-12-04. The maintainer reported using Windows Edge and Narrator with the isolated Ubuntu synthetic fixture. **35/35 checks passed as reported**; this is a workflow checklist total, not a count of satisfied WCAG criteria.

| Manual group | Reported checks | Reported result |
|---|---:|---|
| Page titles and headings | 5/5 | Dashboard, Monitors, Add Monitor, Edit Monitor and monitor details. |
| Landmarks, links and skip navigation | 8/8 | Landmarks announced; link names meaningful; navigation consistent; skip links for dashboard, monitors, add, edit and detail passed. |
| Table accessibility | 7/7 | Monitor caption, column headers, row headers and monitor-specific action names; latency, check-history and incident tables reported understandable. |
| Monitor-save and status announcements | 6/6 | Monitor saved; new heading and creation confirmation announced; refresh completed and was announced; dashboard remained on the same page. |
| Public, guest and empty states | 9/9 | Public heading, purpose and links understandable; graphics not distracting; sign-in fields/button announced; empty dashboard/list understandable; Add Monitor accessible. |

Exact Narrator announcements were not recorded in any group. The public-page pass does not resolve the presentation concern that `/` still shows a generic `Let's get started` heading and framework onboarding content; assess the relevant criteria before any disposition. The manual report that the check-history table was understandable does not establish an explicit table name or resolve the automated snapshot observation. No language-of-parts result was supplied. No manual-session browser/AT version, viewport, theme or zoom was supplied; do not copy the M8 environment or the separate Playwright versions into those fields.

The M1 evidence is therefore useful but incomplete for criterion-level sign-off. Preserve all criterion dispositions: **39 Review, 10 N/A and 1 Satisfied by note**. M1 does not close the accessibility gate or approve Phase 05. Recommended next verification: a focused M1 follow-up on the pinned candidate to assess the public landing page and check-history table against their exact criteria, capture browser/AT versions and page-level candidate evidence, and record the actual relevant Narrator speech; then continue M8 and M2–M7/M9.

## M8 human-reported retests (2026-12-04)

**Evidence status:** Human-reported observations, not independently reproduced by the coding agent. They are supplemental evidence for M8, not a completed walkthrough or a change to the matrix dispositions.

**Reported environment**

- Windows 11 Pro 25H2, OS build 26200.10075; WSL2 Ubuntu 24.04.5 LTS; native Ubuntu repository filesystem.
- PHP 8.3.6 NTS; Node.js v22.23.5; Microsoft Edge 158.0.4370.45, 64-bit. Windows Narrator was enabled where specified; its standalone version was not recorded.
- Environment evidence timestamp: `2026-12-04T15:08:07+01:00`.
- Temporary isolated browser fixture; one-minute session lifetime; configuration caching enabled. The testing server was stopped after testing, and a clean working tree was confirmed after testing.
- The maintainer reports verifying the candidate before and after the testing session: HEAD `4653ae6cece294a2665c3351331f7345829ed610`, branch `audit/phase-05-accessibility-verification`, working tree clean. No separate SHA capture was recorded for every individual test, and there was no continuous independent monitoring of the repository during testing.

**Reported checks: 52 successful, zero new reported failures**

- **Session extension, Narrator disabled (5):** Warning appeared; session extended; unsaved draft preserved; keyboard focus restored; reported response window was 30 seconds.
- **Session extension, Narrator enabled (6):** Warning appeared; Narrator announced its title and description; no repeated countdown speech interruptions; session extended; unsaved draft preserved; focus restored, demonstrated by typing without clicking or pressing Tab. The reported response window was 30 seconds.
- **Draft persistence and expiration (8):** Extension did not save the draft; explicit monitor update saved `Timing draft`; session expired without extension; sign-in-again dialog appeared; expired editing form disappeared; Narrator announced expiration; Go to sign in worked by keyboard; saved monitor name remained `Timing draft`.
- **Multiple-tab synchronization (8):** Both tabs opened; extension succeeded in Tab B; Tab A recognized the extended session; both unsaved drafts were preserved; sign-out succeeded in Tab B; Tab A detected the ended session and removed authenticated editing content.
- **Sleep and offline recovery (10):** Laptop resumed after sleep; expiry was detected and the editing form removed; offline verification failure was detected and authenticated content concealed; Check your session appeared and Check session again was keyboard accessible; connectivity restoration before expiry recovered the session, unsaved draft and focus. Offline testing used Microsoft Edge DevTools network simulation, not a physical network interruption.
- **Browser Back navigation (6):** Sign-out completed; Back did not expose authenticated content and showed an appropriate sign-in or expiration screen; a second scenario expired successfully and Back did not expose authenticated content; Narrator announced the resulting screen appropriately.
- **Theme, zoom and contrast (9):** Light and dark theme warnings were readable and functional; warning was accessible at 200% and 400% browser zoom with no clipped or overlapping warning text; buttons and text were usable/readable with a Windows contrast theme; keyboard focus indicators were clearly visible; Narrator announced the warning appropriately.

**M8 criterion coverage and remaining evidence**

| Criterion | What these reports support | What remains open |
|---|---|---|
| 2.2.1 Timing Adjustable (A) | The warning and keyboard extension were reported successful; a 30-second response window was reported; an unsaved draft remained unsaved until explicit update; expiry and sign-in recovery were exercised. | Timing was manually reported, not instrumented. The candidate was verified before and after the session, but not separately captured for every test. Keep the criterion in Review pending complete candidate-specific evidence. |
| 2.4.2 Page Titled (A) | Narrator reportedly announced the warning title and description and announced resulting screens appropriately. | Exact speech was not transcribed, and the report does not confirm the browser document title for each relevant state. |
| 3.1.1 Language of Page (A) | No direct M8 observation of the rendered page language was supplied. | Verify the page language for the owner, warning, expiry and sign-in states; the report does not support this criterion. |
| 3.3.1 Error Identification (A) | The expiry flow reportedly removed the expired form and presented sign-in again. | No specific invalid-field/error-summary identification was reported. The expiry outcome alone does not establish this criterion. |
| 4.1.3 Status Messages (AA) | Narrator reportedly announced the warning title/description and expiration; countdown speech did not repeatedly interrupt. | Exact announcements were not transcribed. Announcement of extension success and offline retry/recovery status was not specifically reported. |

Other explicit limitations: actual browser back-forward cache restoration was not confirmed; the contrast-theme readability observation does not establish numerical contrast compliance; and the reported 200%/400% browser zoom checks concern the warning, not full-page native text enlargement or whole-site reflow. An earlier unsuccessful focus-restoration observation remains part of the history; it was not reproduced during the successful December 4 retests, and no confirmed root cause is attributed to it. The full automated suite was not reported as rerun in native Ubuntu. No passwords or other credentials are included here.

### Supplementary manual observations (2026-12-04)

The maintainer confirmed the expected candidate, `d2f6293da10baa174bea1a383f435db4f0f2dfbc`, and a clean working tree before this supplementary testing. These human-reported observations are additional to, and do not increase, the earlier total of 52 successful functional checks.

- **M8-A — Narrator version:** The exact Narrator executable version was not recorded.
- **M8-B — Timing:** With Narrator disabled, the maintainer manually measured a 30-second warning-to-expiration window, meeting the required 20-second minimum for the tested configuration. The expired editing form was removed. This is stopwatch evidence, not instrumented measurement.
- **M8-C — Narrator announcements:** One supplementary test reported repeated countdown interruptions. A focused idle retest reported that Narrator announced the warning once and then remained quiet. A subsequent general pass was reported, but the countdown-interruption option was again selected as Yes. Preserve these conflicting observations: the potential interruption is neither resolved nor a confirmed reproducible defect. Exact warning, extension and expiration announcements were not recorded.
- **M8-D — Page titles:** A general pass was reported for sampled page-title checks. Exact titles and individual page observations were not supplied.
- **M8-E — Page language:** A general pass was reported, but the exact rendered language tag was not supplied.
- **M8-F — Error and status announcements:** A general pass was reported for validation-error and successful monitor-update tests. Individual results and exact spoken announcements were not supplied. Session-extension and offline-recovery announcements remain incompletely evidenced.
- **M8-G — Browser history and BFCache:** The maintainer selected successful BFCache restoration. An initial selected response indicated authenticated content exposure after sign-out; the maintainer explicitly clarified that authenticated content was hidden. Actual BFCache restoration specifically after sign-out was not established. Preserve the discrepancy; it is not a confirmed security defect or comprehensive BFCache verification.

These observations do not close M8, change any matrix criterion classification, close the accessibility release gate, or approve Phase 05. Current classification totals remain 39 Review, 10 N/A and 1 Satisfied by note. The next practical manual task is M1 on the pinned candidate: follow the M1 route and screen-reader walkthrough, record exact page titles and rendered language tags, and capture actual Narrator announcements and keyboard/table observations for each sampled page. Then complete unresolved M8 evidence and M2–M7/M9, retest any confirmed issue, and obtain separate maintainer approval.
