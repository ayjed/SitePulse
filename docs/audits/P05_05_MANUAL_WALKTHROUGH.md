# P05-05 manual accessibility walkthrough

**Status** Gate OPEN. Corrected application candidate `07a288010b78e8af9cf8ef843f18d0a84172419d` fixes `F05a` zero-time-span latency chart alignment (`478` PHP tests / `3,430` assertions and `35` Playwright tests passed, `0 px` timestamp displacement across `1365`/`390`/`320 px`). Earlier reconciled M1 (`67/67`), M2 (`60/60`), M3 (`71/71`; **198 combined human passes, 0 failures**; `F03` closed functionally) and pre-fix M4 contrast automation belong to prior candidate `4a37c5afde39fe135ee4e06f950481de3be3c722` and are preserved distinctly in the [criterion matrix](P05_05_ACCESSIBILITY_EVIDENCE.md). `F05a` remains **OPEN** pending brief visual confirmation in `M4-A`. Verbatim Narrator speech and manual scroll offsets remain uncaptured, and human M4–M9 verification remains due. Record the exact candidate commit before any manual testing.

## Start the isolated fixture

Run from PowerShell in the repository root. Keep Windows security settings enabled. If SQLite is unavailable, use an approved runtime with PDO SQLite.

```powershell
php --ri pdo_sqlite
composer install --no-interaction
npm.cmd ci
npm.cmd run build

@'
import { startSite } from './tests/browser/fixture.mjs';
const site = await startSite(false);
console.log('Open ' + site.url + '/login');
console.log('Account: owner@example.test');
console.log('One-run password: ' + site.password);
console.log('Keep this terminal open. Press Ctrl+C when finished.');
process.once('SIGINT', async () => { await site.stop(); });
process.once('SIGTERM', async () => { await site.stop(); });
'@ | node --input-type=module
```

Open only the printed loopback URL in Edge. The fixture uses synthetic targets, its own temporary SQLite database, session files, runtime caches and storage. PHP network functions are disabled, mail uses array transport, and all operational opt-ins are off. Playwright blocks cross-origin requests. In a manual browser, leave external resource links unopened. Keep the password out of notes, screenshots and recordings. Ctrl+C stops the fixture and removes its temp data. Start again for a reset, or use `startSite(true)` for the empty dashboard.

## Evidence for each step

Write down the step ID, WCAG criterion, commit, browser and AT versions, theme, zoom and viewport. Record the actual focus, visible message or spoken words. Use **Not run**, **Pass**, **Fail** or **N/A with reason**. For a failure, write exact actions, expected and actual behavior and a sanitized screenshot or speech transcript where useful. Link the defect to the matrix and rerun the affected criterion and adjoining flows after remediation. A visible message and an audible announcement are separate observations.

## M1 — Page and screen-reader overview

**Criteria** 1.1.1, 1.3.1–1.3.3, 1.4.5, 2.4.1–2.4.6, 3.1.1–3.1.2, 3.2.3–3.2.4, 4.1.2–4.1.3.

1. Start Narrator with **Win+Ctrl+Enter** and enable scan mode with Narrator key + Space if needed. Visit the public page, login, dashboard, monitor list, create and edit forms, detail, and empty states.
2. Listen to the page title and use heading, landmark and link navigation. Expect a meaningful H1 and reading order, names for controls, the configured page language and quiet decorative art. Observe whether navigation stays consistent.
3. Tab from the start of each authenticated page. Activate the skip link. Expect focus to enter main content. In the monitor table, use AT table commands rather than Tab alone. Verify the caption, column and row headers and that View/Edit/Pause/Resume speak the monitor name.
4. Save a monitor. Record page title, heading, discovery of the confirmation and the actual spoken result. Compare this navigation with the in-place statuses in M3.

### M1 evidence update (2026-12-04)

The maintainer reported 35/35 checks passed across the five checklist groups: page titles/headings (5), landmarks/links/skip navigation (8), tables (7), monitor-save/status announcements (6), and public/guest/empty states (9). This is a reported workflow checklist count, not a WCAG criterion pass count. The coding agent separately recorded automated Playwright observations for 12 populated and empty route/state samples; exact titles, `lang="en"` observations, visible heading hierarchy, landmarks, skip-link focus, action names, table structures and status semantics are in the [criterion matrix](P05_05_ACCESSIBILITY_EVIDENCE.md).

Keep the evidence sources distinct. The manual report supplies no exact Narrator transcripts, per-test candidate captures, browser/AT versions, viewport, theme, zoom, or language-of-parts observations. The automated accessibility snapshot did not expose a name for the check-history table, while the maintainer reported it understandable. The public page's generic `Let's get started` heading and framework onboarding content remain a product-presentation and criterion-specific review item despite the reported understandable-purpose pass. Neither observation is a confirmed WCAG failure or resolution.

### M1 reconciled update (2026-12-06, `4a37c5a`)

On integrated candidate `4a37c5afde39fe135ee4e06f950481de3be3c722`, automated Playwright inspection (`1365×900` desktop, `390×844` mobile, and `startSite(true)` empty states) confirmed `M1-01` (`SitePulse — Self-hosted website monitoring`, H1 `Know when your websites go down.`, four topical H2s, `29/29` hidden SVGs) and `M1-02` (named `Latency samples in chronological order`, `Check history`, and `Incident history` tables in the accessibility tree), with `0` `axe-core` violations across 12 route/state samples. Using Microsoft Edge `158.0.4370.45` and Windows Narrator `10.0.26100.10075` (Windows build `26200.10075`), the maintainer reported **67/67 checks passed** (`63/63` across `M1-A` through `M1-E` on 2026-12-06 plus `4/4` empty Dashboard/Monitors follow-up on `startSite(true)` on 2026-12-07). Because verbatim Narrator speech was not captured, all applicable criteria remain in `Review`. Representative spoken announcements for Dashboard refresh and Check history table entry are carried into M3 human verification without repeating the 67 completed M1 checks.

## M2 — Keyboard, sign-in and field errors

**Criteria** 1.3.5, 2.1.1–2.1.2, 2.4.1, 2.4.3, 2.4.7, 2.5.3, 3.2.1, 3.3.1–3.3.3, 4.1.2.

Use Tab, Shift+Tab, Enter, Space and arrow keys without a mouse. Sign in, test Show/Hide password, create a monitor, edit it and sign out. Expect visible focus in both themes, useful field labels and a consistent return path. Tab past and reverse out of each region. Try empty sign-in fields, one wrong password, then submit `ftp://example.test/` in the monitor form to reach server validation. Test only constraints supported by the form and record which are enforced by the browser versus the server. Expect the error summary to receive focus, the invalid field to identify its error and a usable path back to that field. Record actual focus, visible messages and exact speech separately. Check username and current-password purpose in a password manager or browser inspector. Never capture a revealed password.

### M2 evidence update (2026-12-04)

The maintainer reported **55/55 functional checklist checks passed**, with zero reported failures. This is a workflow checklist count, not a WCAG criterion pass count. The maintainer confirmed candidate `3e2b54cc8dbb15828b01b43b466a5a8509e7cc13`, a clean working tree, isolated fixture, Edge login page and Narrator readiness before testing. Exact Windows, Edge and Narrator versions were not recorded for this report; do not copy M1/M8 environment details into the M2 record.

| Manual group | Reported result |
| --- | --- |
| M2.1 — Sign-in (12/12) | Forward and reverse Tab order correct; focus visible; no unintended activation on focus; empty email, empty password and incorrect-credential errors announced; error summary focused; Show password worked with Space; Hide password worked with Enter; toggle retained focus; keyboard-only sign-in succeeded. |
| M2.2 — Authenticated keyboard navigation (16/16) | Dashboard skip link worked; monitor-list navigation and forward/reverse navigation worked; Add/Edit focus order correct; interval worked with arrows; active checkbox with Space; Cancel by keyboard; delete disclosure opened with Enter and closed with Space; confirmation reachable by Tab; focus remained on disclosure after closing; no traps; focus visible in light/dark; no unintended activation on focus. |
| M2.3 — Validation (15/15) | Missing name/URL identified; FTP rejected; summary focused and server error announced; valid name preserved; timeout 1/16, status 99/600 and maximum below minimum rejected; guidance understandable; invalid fields keyboard reachable; corrected form saved and creation confirmation announced. |
| M2.4 — Detail, scrolling and sign-out (12/12) | 320 px viewport configured; check-results table overflowed horizontally; region reachable by Tab; Right/Left Arrow scrolled with Narrator off; Tab exited and Shift+Tab returned; horizontal scrolling worked with Narrator on and Narrator identified the region; monitor updated using the keyboard, update confirmation was announced, and sign-out completed using the keyboard. |

#### M2-01 horizontal-scroll discrepancy

The automated investigation measured a 368 px scroll width and 271 px client width for the check-results region at 320×900. Simulated ArrowRight initially left `scrollLeft` at zero; an alternative keyboard invocation scrolled, and Tab/Shift+Tab exited and returned. Existing Chromium CI passed. The maintainer later reported that physical keyboard scrolling and region entry/exit worked in Edge with Narrator both off and on; the earlier discrepancy was not reproduced. This does not identify a root cause or establish a confirmed defect.

The exact Narrator announcements were not transcribed. Manual scroll offsets, scan-mode state, and per-test focus/speech/environment captures remain incomplete. Automated DOM/accessibility-tree observations are not equivalent to actual screen-reader speech. The manual results support the listed functional observations only; they do not reclassify criteria or close the gate.

### M2 reconciled update (2026-12-07, `4a37c5a`)

Automated M2 Playwright checks and maintainer-reported Edge `158.0.4370.45` + Narrator `10.0.26100.10075` results on candidate `4a37c5afde39fe135ee4e06f950481de3be3c722` passed **60/60** functional checks (`M2-A` `14/14`, `M2-B` `16/16` with inactive `https://speech-check.example.test/health`, `M2-C` `15/15`, `M2-D` `15/15`, bringing combined M1 + M2 passes to **127/127**). Historical `M2-01` narrow-width horizontal scrolling at `320×900` was confirmed both in `4a37c5a` Playwright (`Scrollable check results` `368 px / 286 px`, `Scrollable incident history` `608 px / 286 px`) and human `M2-D`. Verbatim Narrator speech and exact manual scroll offsets were not recorded, and actual permanent deletion was deferred from `M2-C` to M3 safeguard testing (see the [criterion matrix](P05_05_ACCESSIBILITY_EVIDENCE.md#m2-reconciled-evidence-on-integrated-candidate-2026-12-07-4a37c5a)).

## M3 — History, chart and destructive actions

**Criteria** 1.1.1, 1.3.1–1.3.3, 2.1.1–2.1.2, 2.4.3–2.4.4, 2.5.1–2.5.3, 3.2.2, 3.3.4, 4.1.2–4.1.3.

1. Open Payments. Refresh and use Next/Previous on the overview and detail. At boundaries inspect unavailable state and retained focus. Press Enter/Space rapidly while an update runs. Expect one operation. Record actual loading, completion and error speech. Try the detail URL with `?fixture-error=1`, then Refresh history. Expect a readable error and a recovery path.
2. Use arrows and Enter on the incident Status filter. Expect in-place updates, understandable selected state and useful focus. Compare the filter, rows and displayed UTC cutoff. Include an empty result.
3. Open **Latency data table** with Enter. Use real screen-reader table navigation. Compare the summary and table, including zero, missing and high latency values. At narrow width, focus each scrollable table, use arrows, then Tab and Shift+Tab out.
4. Pause and resume an expendable synthetic monitor. Open Delete Monitor, read the warning and choose **Cancel deletion**. Confirm it still exists. Repeat and explicitly confirm deletion. A single press should commit one operation. With a pointer, try press, drag away and release before confirming.

### M3 reconciled update (2026-12-07, `4a37c5a`)

Automated M3 checks and maintainer Edge + Narrator testing on candidate `4a37c5afde39fe135ee4e06f950481de3be3c722` passed **71/71** functional checks (`M3-A` `13/13`, `M3-B` `20/20`, `M3-C` `14/14`, `M3-D` `18/18` using a newly created and permanently deleted replacement `M3 Deletion Test` monitor after confirming the earlier M2 disposable monitor was unexpectedly missing from port `36843`, and `M3-E` `6/6` `F03` with `Clear` understandability; combined M1–M3 total: **198/198**). `F03` is closed functionally; `F05a` stays **OPEN** because maintainer `Aligned` reports contradict measured timestamp offsets (`511 px` desktop, `92 px` at `390 px`, `57 px` at `320 px` for split `H:i:s` / `UTC` vs centered dot). Verbatim Narrator speech was not captured (see the [criterion matrix](P05_05_ACCESSIBILITY_EVIDENCE.md#m3-human-reconciliation-and-f03-f05a-findings-2026-12-07-4a37c5a)).

## M4 — Contrast, focus and forced colors

**Criteria** 1.4.1, 1.4.3, 1.4.5, 1.4.11, 1.4.13, 2.3.1, 2.4.7.

Inspect every route and the empty, error and disabled states in light and dark. Measure foreground against actual background, including overlays. Record color pairs and ratios. Use 4.5:1 for normal text, 3:1 for qualifying large text and 3:1 for required visual boundaries, focus and meaningful chart marks. Check focus by keyboard. In Windows **Settings → Accessibility → Contrast themes**, try one dark and one light palette and recheck links, states, outlines, controls and charts. Restore the original setting. Hover and focus each control type and record any extra content, how it persists and how to dismiss it. Observe any flash or motion during interactions.

### M4 preparation note (2026-12-07, `07a2880` / `4a37c5a`)

Automated M4 Light, Dark and Forced-Colors verification ran on `4a37c5afde39fe135ee4e06f950481de3be3c722`, and post-fix automated regression suites passed on corrected candidate `07a288010b78e8af9cf8ef843f18d0a84172419d` (`478` PHP tests, `35` Playwright tests including `accessibility.spec.mjs` `23 passed` with `F05a` Light/Dark `0 px` displacement checks; see the [criterion matrix](P05_05_ACCESSIBILITY_EVIDENCE.md#targeted-f05a-remediation-and-change-impact-assessment-2026-12-07-07a2880)). Compact human M4 groups focus strictly on:
- **`M4-A`:** Light/dark visual clarity, focus visibility, status indicators, chart legibility, and a brief targeted visual confirmation of the `F05a` single-sample timestamp centering fix on `07a2880`.
- **`M4-B`:** Windows Dark and Light **Contrast Themes** (`forced-colors`).
- **`M4-C`:** Hover/focus extra content (`1.4.13`) and flashing/motion (`2.3.1`).

Human M4 verification completed on prior candidate `07a2880`; **`F06-01`–`F06-03` code remediation landed on [`191a1a9f7a91b2841a688deafda5f1ac32742da1`](https://github.com/ayjed/SitePulse/commit/191a1a9f7a91b2841a688deafda5f1ac32742da1)** with **131/131** automated M5–M7 checks and **38/38** Playwright tests passing, and **human M5–M7 + targeted `F06` confirmation** await maintainer authorization on the current isolated fixture.

### M4 reconciled update (2026-12-07, `07a2880`)

On corrected candidate `07a288010b78e8af9cf8ef843f18d0a84172419d`, the maintainer reported **55/55** Edge and Windows Contrast Themes checks passing with zero recorded failures: **`M4-A` `22/22`** (Light/Dark contrast, focus visibility, status badges and **`F05a` centered single-sample UTC timestamp alignment** confirmed visually at desktop, `390 px` and `320 px`), **`M4-B` `21/21`** (actual Windows **Night sky** and **Desert** Contrast Themes with original Windows appearance restored), and **`M4-C` `12/12`** (no unexpected hover/focus content, visibly unsafe motion or rapid flashing observed). Cumulative reconciled human functional passes across `4a37c5a` (`M1` `67/67`, `M2` `60/60`, `M3` `71/71`) and `07a2880` (`M4` `55/55`): **`253/253`**. **`F05a` is formally CLOSED on `07a2880`**. Quantitative CSS/JS motion inspection supplements `M4-C` without replacing PEAT/hardware luminance testing (see the [criterion matrix](P05_05_ACCESSIBILITY_EVIDENCE.md#m4-human-reconciliation-and-f05a-closure-2026-12-07-07a2880)).

## M5 — Orientation

**Criteria** 1.3.4, 1.4.10, 3.3.2.

In Edge DevTools use the device toolbar and rotate a narrow viewport from portrait to landscape. Visit each principal route, operate forms and history, and expand deletion confirmation. Expect the feature set to stay usable and the page to fit. Record both CSS sizes, the affected route and any local scrollbar. A physical-device test, if needed, uses a loopback fixture on that device.

### M5 automated baseline and compact human group (2026-12-07, `191a1a9`)

Automated M5 sweeps passed **`32/32`** checks on corrected candidate `191a1a9` (`320×640`, `390×844`, `640×320`, `844×390`: `0` `@media (orientation)` locks, `0 px` whole-page overflow, `0` clipped controls, `0` overlaps, `0.0 px` `F05a` delta, usable `[role="region"]` table scrollboxes). Complete the compact Edge DevTools orientation check in **4 steps**:
1. Open `/` and `/login` (trigger `#login-error` once with invalid credentials). Toggle `390×844` Portrait ↔ `844×390` Landscape (and `320×640` ↔ `640×320` on `/`), open/close **Menu** at `< 768 px` vs verify wrapped/horizontal header links (`Tab` focus visibility spot check on changed header) at `844×390`, confirm no whole-page horizontal scrollbar or clipped actions.
2. Sign in and inspect `/dashboard` in both `390×844` and `844×390`: confirm summary cards, status badges (`Down · recovering`), Refresh, and pagination stay readable and operable without whole-page horizontal overflow.
3. Open `/monitors` (+ expanded inline `Delete` confirmation), `/monitors/create` (+ trigger validation error), and `/monitors/1/edit` in `320×640`, `640×320`, and `844×390`: confirm inputs, labels, hints, and inline delete warnings remain reachable via vertical scrolling without clipping.
4. Open `/monitors/1` and `/monitors/19` (`F05a`) in `640×320` and `844×390`: expand **Latency data table** and **Delete Monitor**, confirm zero whole-page horizontal scroll while **Check history** / **Incident history** scroll locally within their card boxes (`640×320`), and verify `F05a` UTC label stays centered below the plotted dot on `/monitors/19`.

## M6 — Native resize and reflow

**Criteria** 1.4.4 and 1.4.10.

Use Edge's Zoom menu to test 200% on every route, completing input and detail workflows. Then start from a 1280 CSS-pixel viewport at 100% and test 400%, or record an equivalent 320 CSS-pixel layout. Expect readable text and usable controls without page-level two-dimensional scrolling. Data tables that require two dimensions may scroll within their own region. Record actual viewport dimensions and any loss of content. Test OS text scaling where relevant. Reset zoom with Ctrl+0 and restore OS settings.

### M6 automated baseline and compact human group (2026-12-07, `191a1a9`)

On corrected candidate `191a1a9`, automated M6 sweeps passed **`63/63`** checks (`1280×720`, `768×900`, `640×360`, `320×640` at `100%` text size + `1280×720`, `768×900`, `320×640` at `200%` root text size, `0` issues; plus `2/2` empty `320 px` checks) alongside `3/3` permanent `F06` regression suites in [accessibility.spec.mjs](../../tests/browser/accessibility.spec.mjs). Viewport resizing (`visualViewport.scale = 1`) does **not** replace actual Edge browser zoom or human visual/keyboard checks; **`F06-01`, `F06-02`, and `F06-03` stay OPEN** until targeted human checks below are reconciled:
1. **Native Edge 200% & 400% zoom (`window.innerWidth` tracking):** Maximize or size Edge to roughly **`1280` CSS px** at **100%** zoom and record `window.innerWidth` in Console. Press **Ctrl+`+`** to **200%**, record `window.innerWidth` (`~640`), and walk `/`, `/login` (`#login-error`), `/dashboard`, `/monitors`, `/monitors/create` error, `/monitors/1` (badges, chart labels, expanded **Delete Monitor**, Check/Incident tables), and `/monitors/19`. Then zoom to **400%**, record `window.innerWidth` (`~320`), spot-check the same routes without whole-page horizontal scrolling (localized table scrollbars allowed), and reset with **Ctrl+`0`**.
2. **REQUIRED Supplementary SC 1.4.4 `200%` text-only resizing (`1280 px`, `768 px`, and `320 px` targeted `F06-01`–`F06-03` confirmation):**
   - Size Edge at **`1280` CSS px** (`100%` zoom), open DevTools Console, and inject (reversible on reload or `.remove()`):
     `window.__spText200 ??= Object.assign(document.createElement('style'), { textContent: 'html { font-size: 200% !important; }' }); document.head.appendChild(window.__spText200);` *(or use Edge Settings → Appearance → Customize fonts / Minimum font size = `200%` / double default size and restore afterward).*
   - **`F06-01` check on `/`:** Confirm top nav (`Features`, `Self-hosted`, `Documentation`, `GitHub`, `Owner sign in`) wraps cleanly without overlapping, all `#features` headings/cards adapt with crisp non-overlapping line-heights, and `"Open source and self-hosted"` never overlaps its body paragraph; also tab through wrapped header links to verify visible focus indicators.
   - **`F06-03` check on `/dashboard`:** Confirm all 6 status badges (`Down · recovering` on `pendingRecovery`) and `Last check (UTC)` timestamps switch cleanly into non-overlapping cards with `0` horizontal scroll and legible focus/borders.
   - **`F06-02` check on `/monitors/1` (plus `768 px` DevTools check):** Resize to **`768×900`** (then spot-check **`320×640`**), reapply `window.__spText200`, expand **Delete Monitor**, confirm the long monitor `<h1>` stays wide and readable (no 1-character vertical column), `Permanently delete monitor` stays inside its confirmation border box, `Tab`/`Cancel deletion` remain keyboard-focusable without page-level horizontal overflow while history tables still scroll locally, then remove `window.__spText200?.remove()` (or restore Edge font settings).

## M7 — Text spacing

**Criterion** 1.4.12.

On each route, including error and expanded disclosure states, paste this test-only style into Edge DevTools Console in the fixture. Read it first. Repeat after navigation, and reload to reset.

```js
const sitepulseSpacing = document.createElement('style');
sitepulseSpacing.textContent = '* { line-height:1.5 !important; letter-spacing:.12em !important; word-spacing:.16em !important } p { margin-bottom:2em !important }';
document.head.appendChild(sitepulseSpacing);
```

Check overlap, clipping, reading order and operability at normal and narrow layout. Record the affected element and viewport if any function or text is lost.

### M7 automated baseline and reversible human procedure (2026-12-07, `191a1a9`)

Automated M7 verification on corrected candidate `191a1a9` passed **`32/32`** Desktop (`1365×900`) and Mobile (`390×844`) Light & Dark sweeps + `2/2` empty Mobile Dark checks (`0 px` whole-page overflow, `0` functional clips/overlaps). Complete human spot-checks at **desktop (~`1365 px`)** and **narrow mobile (`390 px`)** in **Light and Dark**:
1. Navigate to the target route and prepare any stateful view first (`/` w/ mobile Menu open, `/login` `#login-error`, `/dashboard`, `/monitors` w/ inline `Delete` expanded, `/monitors/create` validation error, `/monitors/1/edit`, `/monitors/1` w/ **Latency data table** and **Delete Monitor** expanded).
2. In Edge DevTools Console, apply (test-only, non-persistent) spacing overrides:
   `window.__spSpacing ??= Object.assign(document.createElement('style'), { textContent: '* { line-height:1.5 !important; letter-spacing:.12em !important; word-spacing:.16em !important } p { margin-bottom:2em !important }' }); document.head.appendChild(window.__spSpacing);`
3. Inspect headings, wrapped nav links, status badges, buttons, validation banners, chart summaries, history tables, and delete confirmations for clipped labels, overlapping controls, or hidden text. Ignore decorative hero card ellipsis truncation inside `/` (`aria-hidden="true"` mockup) unless operational UI clips.
4. **Revert cleanly:** Run `window.__spSpacing?.remove()` in Console or press **F5 / Ctrl+R** to reload the page before navigating or ending the session.

## M8 — Idle session and recovery

**Criteria** 2.2.1, 2.4.2, 3.1.1, 3.3.1 and 4.1.3.

1. Use the same PowerShell launcher at the top of this guide. In the launcher code replace `startSite(false)` with `startSite(false, { sessionLifetime: 1, cacheConfig: true })`. This changes only the disposable fixture. Open the printed loopback URL. Keep the terminal and its one-run password out of evidence.
2. Start Narrator with **Win+Ctrl+Enter**. Sign in, open **Monitors**, then **Edit Empty monitor** using Tab and Enter. Replace the Monitor Name with **Timing draft**. Leave focus in the name field and keep the tab visible. The warning should appear after about 30 seconds. Use a stopwatch to record the visible response window. Expect at least 20 seconds in the active, connected fixture. Listen for the dialog title and description. Confirm that the visible countdown does not repeatedly interrupt speech.
3. Press Tab to **Stay signed in**, then Space. Expect to hear the successful extension, return to the focused name field and find **Timing draft** intact. Record focus and actual speech. Confirm the edit has not been saved by the extension. Now use **Update Monitor** in the edit form and verify the renamed monitor appears.
4. Edit the same monitor again, type **Expired draft**, and leave the tab visible without extending. Expect the warning, then **Sign in again** at expiry. The expired form is removed and its draft was not saved. Record the title, focus and spoken result. Use Tab and Enter on **Go to sign in**, sign in again, and confirm the saved name is **Timing draft**. An expired draft is discarded on purpose.
5. With the fixture still running, open the same edit in two tabs. Extend with the keyboard in one tab and return to the other. Expect the second tab to reflect the newer deadline without losing its draft. Then sign out in the first tab and return to the second. Expect the stale owner view to be removed. Try switching away or sleeping the device past expiry and check the response on return. Record this separately from the visible warning timing.
6. With an unsaved draft and time still remaining, switch away, set Edge DevTools Network to **Offline**, then return to the owner tab. Check that the owner view stays concealed and **Check your session** offers a keyboard-operable retry. Restore the network and activate **Check session again** if needed. Expect the draft and useful focus to return only after the server confirms the session. Repeat with browser Back where the browser restores a saved page. If it loads a fresh page, record that browser behavior. Test an expired session separately and expect a fresh sign-in instead of the draft.
7. Repeat the warning in both themes, at native zoom and with a Windows contrast theme. Record browser and Narrator versions, candidate SHA, actual warning time, focus, speech, outcome and any sanitized evidence. If the warning, announcements, keyboard action, restored focus or expiry differ from expectations, record a failure and link it to the matrix. Stop the fixture with Ctrl+C and restore the original OS settings.

## M9 — Applicability and final evidence

Walk all 50 criteria against the pinned candidate. Recheck absent media, automatic updates, keyboard shortcuts, motion, gestures, hover/focus content and foreign-language passages. Verify each N/A reason and each open manual observation. Record the browsers and AT combinations and why they cover the intended scope. If Edge with Narrator leaves applicable behavior unverified, select and record another relevant browser/AT combination or keep that item open. Map the deferred requirements to the checklist below, retest failures, then request explicit maintainer approval on that commit. [Mandatory release gate](../phases/PHASE_05_RELEASE.md#mandatory-accessibility-release-gate)

| Deferred review | Walkthrough |
| --- | --- |
| Complete keyboard paths and focus | M1, M2, M3, M8 |
| Real screen reader and chart and table navigation | M1, M3 |
| Dynamic status and validation announcements | M1, M2, M3, M8 |
| Required non-text contrast and forced colors | M4, M8 |
| Browser zoom, reflow, orientation and text spacing | M5, M6, M7, M8 |
| Remaining applicable criteria and browser/AT combinations | M9 and the criterion matrix |
