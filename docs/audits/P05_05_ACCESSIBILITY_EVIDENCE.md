# P05-05 WCAG 2.1 A/AA evidence matrix

**Status** Gate OPEN. Human-reported M8 retests from 2026-12-04 are recorded below; the results are not independently reproduced and do not complete the M8 criteria or the release gate.
**Source baseline** `18185325cd7a2e7945bb43f348fcd160cdef34a1` on main.
**Prior draft** `f732fae51d4a5c492c5de605b78073eb11848a27`, CI [46195265387](https://github.com/ayjed/SitePulse/actions/runs/46195265387).
**Technical corrections** Review the exact head of [draft PR #24](https://github.com/ayjed/SitePulse/pull/24). Pin the candidate again after fixes and review prior to manual sign-off.

The original review recorded 28 PASS, 12 N/A, 6 automated-only and 4 pending at its baseline. The preliminary audit then found one implementation blocker, SC 2.2.1. This matrix records what remains. **Review** identifies an applicable or potentially applicable criterion with source or automated evidence and human cross-check still due. **N/A** is a current applicability judgment to reconfirm in M9. **Satisfied by note** uses the normative WCAG 2.1 HTML/XML parsing note. The letters M1–M9 refer to the [manual walkthrough](P05_05_MANUAL_WALKTHROUGH.md).

| Criterion (level) | Disposition | Technical evidence and remaining check |
|---|---|---|
| 1.1.1 Non-text Content (A) | Review | Landing SVG decorations are hidden and dashboard latency data has a figure summary and equivalent table. Review pictures, names and equivalence under M1 and M3. |
| 1.2.1 Audio-only and Video-only (Prerecorded) (A) | N/A | No embedded prerecorded audio or video. External tutorial links are separate sites. M9. |
| 1.2.2 Captions (Prerecorded) (A) | N/A | No synchronized prerecorded media in the application. M9. |
| 1.2.3 Audio Description or Media Alternative (Prerecorded) (A) | N/A | No synchronized prerecorded media. M9. |
| 1.2.4 Captions (Live) (AA) | N/A | No live synchronized media. M9. |
| 1.2.5 Audio Description (Prerecorded) (AA) | N/A | No prerecorded synchronized media. M9. |
| 1.3.1 Info and Relationships (A) | Review | Native table captions, scoped headers, labeled inputs, associated errors, headings and named landmarks. Monitor action names now include their row identity. M1–M3. |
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
| 2.4.1 Bypass Blocks (A) | Review | Repeated owner chrome has a skip link and focusable heading target. Landing navigation is a separate short header. Verify through login, dashboard, list and all forms. M1/M2. |
| 2.4.2 Page Titled (A) | Review | Layout, landing and owner templates supply titles. A December 4 general pass was reported for sampled page-title checks, but exact titles and per-page observations were not supplied. Check browser and AT announcement after actions and expired/error responses. M1/M8. |
| 2.4.3 Focus Order (A) | Review | Tests exercise skip, validation focus, owner flows and focus after history updates. Complete forward/reverse sequence and failure recovery. M2/M3. |
| 2.4.4 Link Purpose (In Context) (A) | Review | Monitor list action names now identify their monitor. Verify AT link lists, visible labels and external resource context. M1/M3. |
| 2.4.5 Multiple Ways (AA) | Review | Dashboard and monitor list offer separate paths to monitor detail. Assess all sitemap targets and step-in-process exceptions. M1/M9. |
| 2.4.6 Headings and Labels (AA) | Review | H1 and visible form names inspected. Review landmarks, hierarchy and meaning during full AT walkthrough. M1–M3. |
| 2.4.7 Focus Visible (AA) | Review | Browser checks outline presence on selected keyboard paths. Manually verify all controls, errors and modes. M2/M4. |
| 2.5.1 Pointer Gestures (A) | Review | Native buttons, selects and links. Confirm single-point alternatives to any observed path gesture, particularly around the chart and scroll regions. M3/M9. |
| 2.5.2 Pointer Cancellation (A) | Review | Actions use native activation and deletion requires a second explicit submit. Check press-drag-release and cancellation. M3/M9. |
| 2.5.3 Label in Name (A) | Review | Action label prefixes match visible text, including View/Edit/Pause/Resume. Password action tracks its visible Show/Hide state. Verify speech input naming where available. M2/M3. |
| 2.5.4 Motion Actuation (A) | N/A | No device-motion or user-motion controls found. M9. |
| 3.1.1 Language of Page (A) | Review | Layout/public page derive language from locale, with English default. HTML mail declares English. A December 4 general pass was reported, but the exact rendered language tag was not supplied. Check rendered language and error pages. M1/M8. |
| 3.1.2 Language of Parts (AA) | Review | Authored UI is English. Review any foreign-language passages; proper names, technical terms and undetermined user-entered text require their criterion-specific treatment. M1/M9. |
| 3.2.1 On Focus (A) | Review | Focus styles and validation focus do not themselves submit forms. Confirm across controls. M2. |
| 3.2.2 On Input (A) | Review | Incident select automatically updates its results; it stays on the same page with the same focus and preserves the selected value after Livewire update. Verify actual AT and browser context. M3. |
| 3.2.3 Consistent Navigation (AA) | Review | Shared authenticated header orders dashboard, monitors and sign-out consistently. Compare routes and page modes. M1/M2. |
| 3.2.4 Consistent Identification (AA) | Review | Text actions and statuses share a consistent vocabulary. Verify all analogous controls, errors and states. M1–M3. |
| 3.3.1 Error Identification (A) | Review | Error summary receives focus and invalid controls reference messages. A December 4 general pass was reported for validation-error and successful monitor-update tests, but individual results and spoken announcements were not supplied. Test login, create/edit and expired session handling. M2/M8. |
| 3.3.2 Labels or Instructions (A) | Review | Visible labels, mandatory fields, ranges and target URL hints. Verify clarity and pronunciation at reduced viewport. M2/M5. |
| 3.3.3 Error Suggestion (AA) | Review | Known constraints provide corrections; sign-in uses generic failure to avoid exposing account state. Verify useful messages for correctable input. M2. |
| 3.3.4 Error Prevention (Legal, Financial, Data) (AA) | Review | Destructive action discloses the monitor/history affected and requires confirmation. Create/edit are reviewable before submit and editable afterwards. Test cancellation and confirmation. M3. |
| 4.1.1 Parsing (A) | Satisfied by note | WCAG 2.1 considers HTML/XML content always satisfied for this criterion. Semantic consequences of markup defects remain covered by other criteria. This is independent of axe or manual tests. [W3C](https://www.w3.org/WAI/WCAG21/Understanding/parsing.html) |
| 4.1.2 Name, Role, Value (A) | Review | Native semantics, corrected password command and contextual actions. Verify disclosed/expanded, selected and disabled states using actual AT. M2/M3. |
| 4.1.3 Status Messages (AA) | Review | Loading and completion update persistent live regions; server-side error alerts and redirect flash remain separate cases. A December 4 general pass was reported for validation-error and successful monitor-update announcements, but individual outcomes and exact speech were not supplied; extension and offline-recovery announcements remain incompletely evidenced. Conflicting countdown-interruption reports remain unresolved. Test speech and focus under M1–M3/M8. |

There are 50 A/AA criteria. Criterion 1.4.6 is **Contrast (Enhanced)** at AAA and outside this matrix. Counts are 39 Review, 10 N/A and 1 Satisfied by note. Full human and AT verification remains open. [WCAG 2.1](https://www.w3.org/TR/WCAG21/) · [Timing Adjustable](https://www.w3.org/WAI/WCAG21/Understanding/timing-adjustable.html)

Record the final candidate, results, deficiencies, retests and applicable scope before asking @ayjed to approve closure. [ADR-0005](../decisions/ADR-0005-phase-03-accessibility-release-gate.md)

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
