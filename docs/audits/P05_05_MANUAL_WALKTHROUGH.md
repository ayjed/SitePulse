# P05-05 manual accessibility walkthrough

**Status** Gate OPEN. Current application candidate [`4786c5dea01e846f18c4c6eec8d4b7d2c505b6da`](https://github.com/ayjed/SitePulse/commit/4786c5dea01e846f18c4c6eec8d4b7d2c505b6da) on Draft PR #24 (`CI 48814444296` `4/4` PASS; `2026-12-12` `composer audit` `0` advisories, `npm audit` `0` vulnerabilities, `478/478` PHP, `38/38` Playwright, standalone M9 checks complete). Reconciled human functional checks total **`445/445`** (`M1`–`M3` `198/198` on `4a37c5a`; `M4` `55/55` on `07a2880`; `M5`–`M7` `95/95` on `191a1a9`; **`M8` `97/97`** on `4786c5d`). **`F05b` stays OPEN** strictly for missing verbatim AT landmark/announcement speech; `M8-A` placeholders and `M8-G` BFCache `Document` vs `Fetch` ambiguity keep **`18` criteria in `Review`** (`10 N/A`, `1 Satisfied by note`, `21 Ready for sign-off`). Execute only the compact final supplementary checklist below before requesting maintainer gate approval.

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

Automated M3 checks and maintainer Edge + Narrator testing on candidate `4a37c5afde39fe135ee4e06f950481de3be3c722` passed **71/71** functional checks (`M3-A` `13/13`, `M3-B` `20/20`, `M3-C` `14/14`, `M3-D` `18/18` using a newly created and permanently deleted replacement `M3 Deletion Test` monitor after confirming the earlier M2 disposable monitor was unexpectedly missing from port `36843`, and `M3-E` `6/6` `F03` with `Clear` understandability; combined M1–M3 total: **198/198**). `F03` is closed functionally; `F05a` stays **OPEN** because maintainer `Aligned` reports contradict measured timestamp offsets (`511 px` desktop, `92 px` at `390 px`, `57 px` at `320 px` for split `H:i:s` / `UTC` vs centered dot). Verbatim Narrator speech was not captured (see the [criterion matrix](P05_05_ACCESSIBILITY_EVIDENCE.md#m3-human-reconciliation-and-f03--f05a-findings-2026-12-07-4a37c5a)).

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

### M5 reconciled update (2026-12-10, `191a1a9`)

Automated M5 sweeps (`32/32` on `191a1a9`) and maintainer Edge DevTools human testing reported **`21/21` passed, `0` failures** across portrait (`320×640`, `390×844`) and landscape (`640×320`, `844×390`) layouts (additional observations: none recorded). All `F06` orientation/overflow checks stayed clean.

## M6 — Native resize and reflow

**Criteria** 1.4.4 and 1.4.10.

Use Edge's Zoom menu to test 200% on every route, completing input and detail workflows. Then start from a 1280 CSS-pixel viewport at 100% and test 400%, or record an equivalent 320 CSS-pixel layout. Expect readable text and usable controls without page-level two-dimensional scrolling. Data tables that require two dimensions may scroll within their own region. Record actual viewport dimensions and any loss of content. Test OS text scaling where relevant. Reset zoom with Ctrl+0 and restore OS settings.

### M6 reconciled update & formal F06 closure (2026-12-10, `191a1a9`)

On corrected candidate [`191a1a9f7a91b2841a688deafda5f1ac32742da1`](https://github.com/ayjed/SitePulse/commit/191a1a9f7a91b2841a688deafda5f1ac32742da1), automated M6 sweeps (`63/63` + `2/2` empty + permanent SC `1.4.4` Playwright tests) reconciled with maintainer human Edge verification:
- **`M6-A` (Native Edge browser zoom): `19/19` passed.** Recorded `window.innerWidth`: `1280 px` at `100%`, `640 px` at `200%`, `320 px` at `400%`; original zoom restored; additional observations: none recorded.
- **`M6-B` (Text-only resizing, `200%` root font-size override): `22/22` passed.** Tested `1280×720`, `768×900`, and `320×640` in Light & Dark themes; confirmed `F06-01`, `F06-02`, and `F06-03`; original settings restored; additional observations: none recorded.
- **`F06-01`, `F06-02`, and `F06-03` are formally CLOSED on `191a1a9`** (combined M6 human passes: `41/41`; see the [criterion matrix](P05_05_ACCESSIBILITY_EVIDENCE.md#m5-m7-human-reconciliation-formal-f06-closure-and-m8m9-readiness-2026-12-10-191a1a9)).

## M7 — Text spacing

**Criterion** 1.4.12.

On each route, including error and expanded disclosure states, paste this test-only style into Edge DevTools Console in the fixture. Read it first. Repeat after navigation, and reload to reset.

```js
const sitepulseSpacing = document.createElement('style');
sitepulseSpacing.textContent = '* { line-height:1.5 !important; letter-spacing:.12em !important; word-spacing:.16em !important } p { margin-bottom:2em !important }';
document.head.appendChild(sitepulseSpacing);
```

Check overlap, clipping, reading order and operability at normal and narrow layout. Record the affected element and viewport if any function or text is lost.

### M7 reconciled update (2026-12-10, `191a1a9`)

Automated M7 WCAG `1.4.12` checks (`32/32` + `2/2` empty) and maintainer human Edge testing reported **`33/33` passed, `0` failures** at Desktop `1365×900` and Mobile `390×844` in Light & Dark themes (no loss of essential content or functionality; original browser appearance restored; additional observations: none recorded). Combined M5–M7 human passes: **`95/95`**, bringing cumulative `M1`–`M7` passes to **`348/348`** (`0` failures).

## M8 — Idle session and recovery

**Criteria** 2.2.1, 2.4.2, 3.1.1, 3.3.1, 4.1.3 (plus `F05b` landmark checks touching 1.3.1, 2.4.1, 4.1.2, and visual checks touching 1.4.3, 1.4.4, 1.4.10, 1.4.11, 2.1.1, 2.4.7).

**Automated baseline & short-session fixture (`4786c5d` over `1b72f69`):** [OwnerSessionTimingTest](../../tests/Feature/OwnerSessionTimingTest.php), [OwnerAuthenticationTest](../../tests/Feature/OwnerAuthenticationTest.php), [session-timing.spec.mjs](../../tests/browser/session-timing.spec.mjs) (`478/478` PHP suite `3,430` assertions, `38/38` unfiltered Playwright suite, plus `6/6` across `3/3` consecutive repeats with deterministic multi-tab sequential + concurrent checks), and dedicated `4786c5d` M8 checks (`11/11` UI renewals, `8/8` state checks across normal/warning/unconfirmed/recovered/expired, `36/36` `100%`/`200%` `axe-core` WCAG + landmark rules & reduced motion, `forcedColors` computed contrast, CDP BFCache diagnostics with `persisted: false`) passed. Under **`F05b`** (kept **OPEN** for human confirmation), concealing or clearing `#owner-session-content` exposes a single `<main>` fallback landmark (`Check your session` with title `Check your session | SitePulse` restored upon recovery, or `Sign in again` with title `Sign in again | SitePulse`), keeping `Skip to main content` valid whenever `#owner-session-content` is shown and hidden/removed otherwise. Distinguish (1) ordinary history navigation, (2) fresh network response, (3) actual BFCache restoration, and (4) simulated `pageshow` unit coverage cleanly without assuming `no-store` prevents BFCache in every Edge configuration; manual Edge checks below run against the isolated `sessionLifetime: 1, cacheConfig: true` fixture (`30 s` warning window, opt-ins disabled, array mail, PHP outbound functions disabled).

### Fixture command (WSL2 / PowerShell, when starting manually)

```js
import { startSite } from './tests/browser/fixture.mjs';
const site = await startSite(false, { sessionLifetime: 1, cacheConfig: true });
console.log('Open ' + site.url + '/login');
console.log('Account: owner@example.test');
console.log('One-run password: ' + site.password);
process.once('SIGINT', async () => { await site.stop(); });
```

### Compact M8 human groups (Groups A–H)

Record **Edge version**, **Windows build**, **Windows Narrator version** (`Narrator.exe` details / Win+Ctrl+Enter), **actual warning duration (seconds)**, **extension count**, **focus targets**, and **verbatim Narrator speech** wherever spoken output is tested. Never copy historical 2026-12-04 estimates or passwords into evidence.

- **Group A — Session warning & Narrator announcement:**
  1. Start Narrator (`Win+Ctrl+Enter`), open the printed loopback `/login` URL, sign in as `owner@example.test`, and open `/monitors/2/edit` (`Empty monitor`).
  2. Leave focus in **Monitor Name** (`#name`) and keep the tab active (`~30 s`). Start a stopwatch as soon as **Your session is about to expire** appears (`expect >= 20 s` remaining, configured `30 s`). Wait at least `5 s` listening to Narrator before acting so any countdown repetition (`2026-12-04` conflicting note) can be confirmed cleanly.
  3. Record actual stopwatch time (if expired during wait, sign back in and reopen `/monitors/2/edit`), whether focus entered the dialog (`tabindex="-1"`), exact spoken dialog title/description, and whether countdown updates interrupted speech.
- **Group B — At least 10 successive manual session extensions:**
  1. On `/monitors/2/edit` (`Timing draft` typed in `#name`, left **unsaved**), wait `~30 s` for each warning across **at least `10` consecutive warning cycles** (`~5 min` total at `1 min` lifetime), pressing `Tab` -> `Stay signed in` (`Space` or `Enter`) each time.
  2. Record exact count completed (`>= 10`), confirm every cycle returns `Timing draft` intact with focus back on `#name` and does **not** save early, then verify all M1–M3 monitor names remain unchanged until explicit **Update Monitor**.
- **Group C — Unsaved draft & keyboard focus preservation:**
  1. Immediately verify/repeat one full cycle on `/monitors/2/edit` (`Timing draft` in `#name`, focus stays in `#name`), activate **Stay signed in** with `Space`, and record verbatim Narrator speech for the extension live announcement (`Session extended. You can continue working.`).
  2. Type another character right away without clicking or pressing `Tab` to verify keyboard focus restored directly to `#name`. Then press `Tab` / **Update Monitor** (`Enter`) and confirm **Empty monitor** saves cleanly as **Timing draft**.
- **Group D — Session expiry, concealed content & accessible Sign in again state (`F05b`):**
  1. Reopen `/monitors/2/edit`, type **Expired draft** in `#name`, and stay idle through the warning (`~60 s` total) until expiry.
  2. Confirm the edit form is **removed** from view, document title becomes **Sign in again | SitePulse**, and listen to Narrator (`Your session ended. Sign in again to continue.` + `Sign in again` `<h1>`). Test Narrator **landmark/heading navigation** (`D` / `H` in scan mode) to confirm **`F05b`**: record whether navigating landmarks reaches the single **`main` landmark** (`Sign in again`) clearly with zero ghost content or skip links exposed.
  3. Activate **Go to sign in** (`Enter`), sign back in, and confirm `/monitors` still shows **Timing draft** (not `Expired draft`).
- **Group E — Multi-tab synchronization & sign-out:**
  1. Open `/monitors/2/edit` in **Tab 1** (`Draft tab 1`) and **Tab 2** (`Draft tab 2`). Wait `~30 s` until warning appears. In **Tab 1**, extend using **Stay signed in** (`Enter`); switch immediately to **Tab 2** -> confirm warning dismissed cleanly via cross-tab sync and `Draft tab 2` stays intact.
  2. In **Tab 1**, activate **Sign out** -> switch back to **Tab 2** -> confirm Tab 2 detects session termination, removes the editing form, displays **Sign in again**, and announces session end (`record speech`).
  3. Optional sleep/background check (separate from active stopwatch timing): sign in again in one tab, switch away or minimize Edge `> 65 s`, refocus tab -> verify warning never blocks concealed expiry handling and **Sign in again** renders cleanly.
- **Group F — Offline verification failure & recovery (`F05b`):**
  1. Sign in, open `/monitors/2/edit`, type `Offline draft`, wait `10 s` (still valid), then open Edge DevTools (**F12**) -> **Network** -> set throttling to **Offline**. Switch focus briefly out of the page (e.g. click DevTools toolbar / Alt+Tab) and click back into the document.
  2. Confirm `#owner-session-content` immediately hides (**concealed**), **Check your session** (`<h1>`) appears inside a single exposed **`main` landmark**, and the tab title updates to **Check your session | SitePulse** (`F05b` check: verify Narrator landmark/heading navigation finds the **`Check your session`** `<main>` cleanly and capture exact speech `Your session could not be verified.`). Activating **Check session again** while still offline keeps content safely concealed.
  3. Before the `60 s` server deadline elapses, set **No throttling**, activate **Check session again** by keyboard -> confirm `Offline draft`, **`Edit Monitor | SitePulse`** title, `Skip to main content` target, and `#name` focus all restore cleanly only after server confirmation. *(Repeat with offline past `65 s` cleanly if time permits: confirm recovery transitions directly to **Sign in again**.)*
- **Group G — Browser history, BFCache eligibility & `F05b`:**
  1. Open Edge DevTools **Console** (enable **Preserve log**) and **Network** (enable **Preserve log**). Note owner routes send `Cache-Control: no-store`. Before navigating, paste this listener in Console on `/monitors/2/edit`:
     `window.__bfLog ??= true; window.addEventListener('pageshow', e => console.log('M8_PAGESHOW', { persisted: e.persisted, path: location.pathname, contentHidden: document.getElementById('owner-session-content')?.hidden ?? null }));`
  2. Perform three real **Back (`Alt+Left`)** tests and record **`M8_PAGESHOW.persisted`**, **Network document response** (fresh network `200` / redirect vs actual `bfcache` memory restore), any DOM exposure, and Narrator output — keeping ordinary history navigation, fresh network responses, actual BFCache restoration (`persisted === true`), and synthetic `pageshow` checks strictly separated:
     - **G1 (Authenticated):** `/monitors/2/edit` -> click `Monitors` -> press **Back**.
     - **G2 (Signed out):** `/monitors/2/edit` -> click **Sign out** -> on `/login`, press **Back** (confirm redirect/login screen without exposing edit form).
     - **G3 (Expired):** Wait for **Sign in again** on `/monitors/2/edit` -> click **Go to sign in** -> on `/login`, press **Back** (confirm clean redirect/`F05b` state and no form restoration).
- **Group H — Targeted visual accessibility at native zoom & Windows Contrast Themes:**
  1. View **Your session is about to expire**, **Check your session** (brief DevTools **Offline** -> refocus), and **Sign in again** in **Light** and **Dark** themes at **200%** and **400%** native Edge zoom (`from ~1280 px`, check `Ctrl+0` afterward), verifying legible text, wrapping, focus outlines, and zero whole-page horizontal overflow.
  2. Repeat a quick visual/Tab check of Warning & Expired states under Windows **Settings → Accessibility → Contrast themes** (**Night sky** dark and **Desert** light), verifying button borders and focus highlights remain distinct, then **restore original Windows appearance** and close the fixture when authorized (`Ctrl+C`).

### M8 reconciled update (2026-12-12, `4786c5d`)

Maintainer Edge + Windows Narrator M8 execution on `4786c5d` reported **`97/97` functional passes (`0` failures)**: `M8-A` `9/9` (`30 s` stopwatch duration), `M8-B` `10/10` consecutive manual extensions with `Timing draft` and `#name` focus retained, `M8-C` `7/7` immediate typing & keyboard save, `M8-D` `11/11` expired fallback `<main>`, heading, title & concealment, `M8-E` `12/12` multi-tab sync & sign-out, `M8-F` `15/15` offline `<main>`, title, skip-link & draft recovery, `M8-G` `12/12` Back navigation (zero unauthorized exposure), and `M8-H` `21/21` native `200%`/`400%` Light/Dark zoom + Windows **Night sky** & **Desert** Contrast Themes (settings restored). Cumulative `M1`–`M8` passes: **`445/445`**. **Preserved evidence limitations:** zero verbatim Narrator transcripts captured; `M8-A` speech, versions & additional observations contained invalid placeholders; `M8-G` reported `pageshow.persisted=true` and `Fresh request` for all three routes without distinguishing `Document` `GET` from `POST /session/status` (`Fetch`); and **`F05b` stays OPEN** solely for missing verbatim Narrator landmark/announcement transcripts.

## M9 — Applicability and final evidence

Standalone M9 verification on `4786c5d` completed all **10 N/A** checks, `4.1.1`, and `21` visual/keyboard/input-purpose/navigation-consistency criteria (leaving **`18` Review** items — see the [50-criterion synthesis](P05_05_ACCESSIBILITY_EVIDENCE.md#m9-50-criterion-synthesis-and-compact-final-supplementary-checklist-4786c5d)). **Do not repeat completed `M1`–`M8` suites.** Run only this **compact final supplementary checklist (~10 minutes)** on the live isolated `1-minute` fixture (`4786c5d`), recording exact **Edge version**, **Windows 11 build**, and **Narrator.exe version**:

1. **Dashboard, History, Validation & Deletion transcripts (`1.1.1`, `1.3.1`, `1.3.2`, `2.4.4`, `2.4.6`, `3.1.2`, `3.2.2`, `3.3.1`–`3.3.4`, `4.1.3`):** With Narrator on, capture verbatim spoken output for:
   - `/dashboard`: keyboard `Refresh` live completion (`Monitor request finished.`).
   - `/monitors/1`: chart `<figcaption>` summary (`#latency-summary`), opening `Latency data table` (1 header/cell sample + `UTC`), `Check history` table name/column header, and changing `#incident-filter` (`All incidents` -> `Open`).
   - `/monitors/create`: submitting empty/invalid URL (`ftp://bad.test/health`) and reading focused error summary + `url` hint/error, then `/monitors/1` `Delete Monitor` disclosure scope warning (`Cancel deletion` afterward).
2. **M8 Warning, Extension & `F05b` fallback landmark/title transcripts (`2.2.1`, `2.4.1`, `2.4.2`, `3.1.1`, `4.1.2`, `4.1.3`, `F05b`):** With Narrator on at `/monitors/2/edit`:
   - Wait for **Your session is about to expire**, stay silent `5 s` to confirm zero countdown interruption, transcribe initial warning speech, press `Space` on `Stay signed in`, and transcribe extension announcement (`Session extended...`).
   - Trigger DevTools **Offline** -> refocus -> test Narrator landmark/heading navigation (`D`/`H`) onto **`Check your session` `<main>`** and transcribe title + live notice (`Your session could not be verified.`), then restore **No throttling** -> `Check session again` and transcribe recovered title.
   - Let session expire cleanly (~60 s) -> test Narrator **`D`/`H`** onto **`Sign in again` `<main>`** (`0` ghost controls) and transcribe title + live end message (`Your session ended...`).
3. **`M8-G` BFCache Network-type disambiguation (`2.2.1`):** In Edge DevTools **Network** filtered strictly to **`Doc`** (`Preserve log` enabled on both **Network** and **Console**), perform **Back (`Alt+Left`)** on **G1** (`/monitors/2/edit` -> `Monitors` -> Back) and **G2** (`Sign out` -> Back), recording exact `M8_PAGESHOW` alongside **whether a `Doc` network request fired (URL/method/status)** separately from `Fetch/XHR` (`POST /session/status`).
4. **Maintainer M9 scope sign-off:** Record explicit acceptance/disposition for `2.3.1` (non-PEAT static+subjective basis) and whether Edge + Narrator + Chromium Playwright covers supported workflows without an optional Firefox + NVDA spot check ([Mandatory release gate](../phases/PHASE_05_RELEASE.md#mandatory-accessibility-release-gate)).

| Deferred review | Walkthrough |
| --- | --- |
| Complete keyboard paths and focus | M1–M8 (passed `445/445`), awaiting M9 sign-off |
| Real screen reader and chart and table navigation | Final checklist item 1 (`1.1.1`, `1.3.1`, `1.3.2`, `2.4.4`, `3.1.2`) |
| Dynamic status and validation announcements | Final checklist items 1 & 2 (`2.2.1`, `3.2.2`, `3.3.1`–`3.3.4`, `4.1.2`, `4.1.3`, `F05b`) |
| Required non-text contrast and forced colors | M4 & M8-H (passed), awaiting M9 sign-off |
| Browser zoom, reflow, orientation and text spacing | M5–M7 & M8-H (passed), awaiting M9 sign-off |
| BFCache & remaining M9 scope decisions | Final checklist items 3 & 4 (`2.2.1`, `2.3.1`, browser/AT combination) |
