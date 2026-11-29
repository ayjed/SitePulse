# P05-05 WCAG 2.1 A/AA evidence matrix

**Status** Gate OPEN. No human or assistive-technology run has been recorded.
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
| 2.2.1 Timing Adjustable (A) | **Review** | The approved extension mechanism addresses the original default-timeout failure. Server-side and browser regressions cover a 300-second configured default warning, 30 seconds at the supported minimum, 11 renewals, preserved draft and focus, idle expiration and failed session recovery. Independently verify the real keyboard response opportunity, warning and result with AT and reauthentication in M8. [ADR-0007](../decisions/ADR-0007-owner-idle-session-extension.md) |
| 2.2.2 Pause, Stop, Hide (A) | N/A | Refresh is explicit. No polling, continuous animation or auto-updating monitored content found in the covered views. M9. |
| 2.3.1 Three Flashes or Below Threshold (A) | Review | CSS and Livewire interactions inspected for repeated flashing. Check actual transitions, loading and error states. M4/M9. |
| 2.4.1 Bypass Blocks (A) | Review | Repeated owner chrome has a skip link and focusable heading target. Landing navigation is a separate short header. Verify through login, dashboard, list and all forms. M1/M2. |
| 2.4.2 Page Titled (A) | Review | Layout, landing and owner templates supply titles. Check browser and AT announcement after actions and expired/error responses. M1/M8. |
| 2.4.3 Focus Order (A) | Review | Tests exercise skip, validation focus, owner flows and focus after history updates. Complete forward/reverse sequence and failure recovery. M2/M3. |
| 2.4.4 Link Purpose (In Context) (A) | Review | Monitor list action names now identify their monitor. Verify AT link lists, visible labels and external resource context. M1/M3. |
| 2.4.5 Multiple Ways (AA) | Review | Dashboard and monitor list offer separate paths to monitor detail. Assess all sitemap targets and step-in-process exceptions. M1/M9. |
| 2.4.6 Headings and Labels (AA) | Review | H1 and visible form names inspected. Review landmarks, hierarchy and meaning during full AT walkthrough. M1–M3. |
| 2.4.7 Focus Visible (AA) | Review | Browser checks outline presence on selected keyboard paths. Manually verify all controls, errors and modes. M2/M4. |
| 2.5.1 Pointer Gestures (A) | Review | Native buttons, selects and links. Confirm single-point alternatives to any observed path gesture, particularly around the chart and scroll regions. M3/M9. |
| 2.5.2 Pointer Cancellation (A) | Review | Actions use native activation and deletion requires a second explicit submit. Check press-drag-release and cancellation. M3/M9. |
| 2.5.3 Label in Name (A) | Review | Action label prefixes match visible text, including View/Edit/Pause/Resume. Password action tracks its visible Show/Hide state. Verify speech input naming where available. M2/M3. |
| 2.5.4 Motion Actuation (A) | N/A | No device-motion or user-motion controls found. M9. |
| 3.1.1 Language of Page (A) | Review | Layout/public page derive language from locale, with English default. HTML mail declares English. Check rendered language and error pages. M1/M8. |
| 3.1.2 Language of Parts (AA) | Review | Authored UI is English. Review any foreign-language passages; proper names, technical terms and undetermined user-entered text require their criterion-specific treatment. M1/M9. |
| 3.2.1 On Focus (A) | Review | Focus styles and validation focus do not themselves submit forms. Confirm across controls. M2. |
| 3.2.2 On Input (A) | Review | Incident select automatically updates its results; it stays on the same page with the same focus and preserves the selected value after Livewire update. Verify actual AT and browser context. M3. |
| 3.2.3 Consistent Navigation (AA) | Review | Shared authenticated header orders dashboard, monitors and sign-out consistently. Compare routes and page modes. M1/M2. |
| 3.2.4 Consistent Identification (AA) | Review | Text actions and statuses share a consistent vocabulary. Verify all analogous controls, errors and states. M1–M3. |
| 3.3.1 Error Identification (A) | Review | Error summary receives focus and invalid controls reference messages. Test login, create/edit and expired session handling. M2/M8. |
| 3.3.2 Labels or Instructions (A) | Review | Visible labels, mandatory fields, ranges and target URL hints. Verify clarity and pronunciation at reduced viewport. M2/M5. |
| 3.3.3 Error Suggestion (AA) | Review | Known constraints provide corrections; sign-in uses generic failure to avoid exposing account state. Verify useful messages for correctable input. M2. |
| 3.3.4 Error Prevention (Legal, Financial, Data) (AA) | Review | Destructive action discloses the monitor/history affected and requires confirmation. Create/edit are reviewable before submit and editable afterwards. Test cancellation and confirmation. M3. |
| 4.1.1 Parsing (A) | Satisfied by note | WCAG 2.1 considers HTML/XML content always satisfied for this criterion. Semantic consequences of markup defects remain covered by other criteria. This is independent of axe or manual tests. [W3C](https://www.w3.org/WAI/WCAG21/Understanding/parsing.html) |
| 4.1.2 Name, Role, Value (A) | Review | Native semantics, corrected password command and contextual actions. Verify disclosed/expanded, selected and disabled states using actual AT. M2/M3. |
| 4.1.3 Status Messages (AA) | Review | Loading and completion update persistent live regions; server-side error alerts and redirect flash remain separate cases. Test speech and focus under M1–M3/M8. |

There are 50 A/AA criteria. Criterion 1.4.6 is **Contrast (Enhanced)** at AAA and outside this matrix. Counts are 39 Review, 10 N/A and 1 Satisfied by note. Full human and AT verification remains open. [WCAG 2.1](https://www.w3.org/TR/WCAG21/) · [Timing Adjustable](https://www.w3.org/WAI/WCAG21/Understanding/timing-adjustable.html)

Record the final candidate, results, deficiencies, retests and applicable scope before asking @ayjed to approve closure. [ADR-0005](../decisions/ADR-0005-phase-03-accessibility-release-gate.md)
