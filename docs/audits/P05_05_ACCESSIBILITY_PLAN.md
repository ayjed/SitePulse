# P05-05 Mandatory Accessibility Release Verification Plan (Pre-Execution)

- **Status:** **PLANNED ONLY — NOT EXECUTED.** The [Mandatory Accessibility Release Gate](../phases/PHASE_05_RELEASE.md#mandatory-accessibility-release-gate) remains **OPEN** (`Owner: @ayjed`).
- **Governance Basis:** [ADR-0005](../decisions/ADR-0005-phase-03-accessibility-release-gate.md) · [Phase 05 Release Gate](../phases/PHASE_05_RELEASE.md#mandatory-accessibility-release-gate) · [TEST_PLAN.md Procedure](../TEST_PLAN.md#phase-05-accessibility-release-verification) · [P03-04 Browser Evidence](P03_04_ACCESSIBILITY.md)
- **Non-Conformance Boundary:** Passing Linux CI (`PHP` + `Chromium / Browser and Accessibility` running Playwright and `@axe-core/playwright`) checks DOM regressions only and **does not establish full WCAG 2.1 Level A / AA conformance**. Executing this plan against a pinned release candidate and reviewing every criterion is mandatory before release approval.

---

## 1. Proposed Zero-Cost Manual Testing Environment

Because local Windows PHP builds from `windows.php.net` trigger Smart App Control blocks on unsigned `php_pdo_sqlite.dll` (`CodeIntegrity 3033`/`3077`/`3118`), P05-05 execution **must not** disable Windows Smart App Control or require paid hosting/domains:

1. **Isolated Synthetic Backend Host (Zero Cost, SAC-Safe):**
   - Run the SitePulse release-candidate checkout inside **WSL2 Ubuntu** (built-in Windows feature) or a free **Linux container (`php:8.4-cli` with `pdo_sqlite`, `curl`, `openssl`)** using an isolated disposable SQLite fixture DB (`SITEPULSE_SCHEDULED_CHECKS_ENABLED=false`, `SITEPULSE_ALERTS_ENABLED=false`, `APP_ENV=testing`, synthetic `*.example.test` monitors covering all 6 states, empty monitor list, 25+ check pagination rows, and open + resolved incidents).
   - Serve strictly on loopback `http://127.0.0.1:8000` so native Windows browsers and screen readers interact with live server HTML, Livewire responses, and real Vite production assets (`npm run build`) with zero Windows DLL conflicts and zero public network egress.
2. **Free Browsers, Assistive Technologies & OS Modes (Windows 11 Host):**
   - **Screen Reader + Browser Pair 1 (Primary):** **NVDA** (free, open-source) with **Mozilla Firefox** (latest stable desktop release).
   - **Screen Reader + Browser Pair 2 (Secondary Cross-Check):** **Windows Narrator** (built-in Windows 11 tool) with **Microsoft Edge** (or Google Chrome with native accessibility tree inspection).
   - **Forced-Colors Verification:** Windows 11 **Settings -> Accessibility -> Contrast themes** (`Aquatic` and `Desert`) testing CSS `forced-colors: active` rendering in Edge and Firefox.
   - **Text Spacing & Zoom Tooling:** Native browser zoom (`Ctrl`+`+` to `200%` and `400%` at `1280px` viewport width) plus a standard non-mutating **WCAG 1.4.12 Text Spacing CSS override** (`line-height: 1.5 !important; letter-spacing: 0.12em !important; word-spacing: 0.16em !important;`, paragraph `margin-bottom: 2em !important;`).
   - **Automated Contrast / DOM Companion:** GitHub Actions `ubuntu-latest` CI running `npm run test:browser` (`Chromium` + `@axe-core/playwright`), Firefox DevTools / Edge Accessibility Inspector for measured color & non-text contrast spot checks.

Before running any check, record the pinned **release candidate commit SHA**, host OS build, WSL2/PHP version, exact browser & screen-reader versions, viewport widths, themes, tester identity, and execution date.

---

## 2. Responsibility Split: Linux CI Automation vs. Human / Assistive Technology

| Scope Area | Automated Linux CI (`tests/browser/accessibility.spec.mjs`) | Requires Genuine Human / Assistive-Technology Execution |
|---|---|---|
| **Rule-based DOM audit** | `@axe-core/playwright` (`wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa`) on `/login`, `/dashboard`, `/monitors`, `/monitors/create`, `/monitors/1/edit`, `/monitors/1`, and validation error states across light/dark at `1440`, `768`, `375`, `320` px. | Whole-page semantic judgment: meaningful labels/alt text, logical reading/tab order, accurate table/landmark hierarchy, complete error guidance, and rules axe cannot evaluate automatically. |
| **Keyboard navigation** | Programmatic `Tab`/`Shift+Tab`/`Enter`/`Space`/`ArrowRight` sequence on skip link, validation summary, monitor delete disclosure, and `/monitors/1` header + table scroll regions. | Unscripted full-journey keyboard traversal across every control, page, CRUD dialog, pagination state, sign-out flow, hover/focus persistence (`1.4.13`), and confirming focus never hides behind sticky containers or loses visible indicator. |
| **Screen reader & live announcements** | Not covered (Playwright inspects DOM attributes/focus only, no real speech engine). | Actual **NVDA + Firefox** and **Narrator + Edge** spoken announcements for status updates (`Refresh`, `Refresh history`), pending `aria-disabled` buttons, validation `role="alert"` summaries, incident filter switches, deletion confirmation disclosures, chart summaries, and data table cell/header navigation. |
| **Zoom, reflow & text spacing** | Programmatic `scrollWidth <= clientWidth` check + `html { font-size: 200% }` CSS simulation at `320px` checking table cell clipping. | **Native browser zoom** (`200%` text scaling, `400%` from `1280px` = `320 CSS px` equivalent) and **WCAG 1.4.12 Text Spacing overrides** checking visual overlap, clipped labels, and horizontal scrolling behavior across all pages. |
| **Contrast & forced colors** | `@axe-core` automated text contrast + programmatic `3:1` top-border luminance check on 3 fields (`#email`, `Monitor Name`, `#incident-filter`). | Comprehensive **non-text contrast (`>= 3:1`)** across all buttons, focus rings (`#2563eb`), status badges, SVG chart lines/axes, and custom scroll indicators in both light and dark modes, plus **OS Contrast Themes (`forced-colors: active`)**. |

---

## 3. Manual End-to-End Flow Verification Checklist

Every scenario below must be executed against the pinned release candidate and logged with exact steps, expected vs. actual output, and screenshot/transcript links:

- [ ] **Flow 1 — Authentication & Guest Boundaries (`/login`, `Sign Out`):** Independent keyboard entry via Skip Link -> `<h1>` focus; invalid email/password server validation error announcement (`role="alert"` focus & field association); successful sign-in -> `/dashboard`; clean `Sign Out` -> return to `/login`.
- [ ] **Flow 2 — Dashboard Navigation (`/dashboard`):** Keyboard traversal across primary header nav (`SitePulse`, `Monitors`), `Manage Monitors`, `Add Monitor`, and monitor status links (`Operational`, `Degraded`, `Down`, `Down · recovering`, `Paused`, `Not checked`); verify manual `Refresh` pending (`aria-disabled`) speech announcement and post-refresh focus retention.
- [ ] **Flow 3 — Monitor CRUD & Form Errors (`/monitors`, `/monitors/create`, `/monitors/{id}/edit`):** Create/edit forms keyboard navigation; submit empty/malformed values (e.g., invalid name, `ftp://` URL, out-of-range interval/timeout/status range) verifying error summary focus, field-level `aria-invalid`/`aria-describedby` spoken errors, and successful save feedback; exercise `Pause Monitor` and `Resume Monitor`.
- [ ] **Flow 4 — Destructive-Action Confirmation (`/monitors/{id}`):** Expand `Delete Monitor` `<details>` disclosure via keyboard (`Enter`/`Space`), read destructive warning announcement, activate `Cancel deletion` verifying focus returns cleanly to disclosure `<summary>`, re-open and confirm deletion verifying redirect to `/monitors` and confirmed removal.
- [ ] **Flow 5 — Detail History, Filtering & Pagination (`/monitors/{id}`):** Exercise `Refresh history`, `<select id="incident-filter">` (`All incidents` / `Open` / `Resolved`) live announcement and overlap synchronization, `Check history` cursor pagination (`Previous check page` / `Next check page` including disabled boundary focus safety), and `ArrowLeft`/`ArrowRight` keyboard scrolling inside named horizontal scroll regions.
- [ ] **Flow 6 — Chart & Table Alternatives (`/monitors/{id}`):** Verify screen reader announcement of the SVG latency chart region/summary, toggle the `Latency data table` `<details>` disclosure by keyboard, confirm exact numeric coherence between SVG tooltip/labels and HTML table rows, and verify table `<th>` header association (`Ctrl+Alt+Arrow` in NVDA).
- [ ] **Flow 7 — Zoom, Reflow & WCAG Text Spacing (All Pages):** Test **200% native browser zoom** and **400% native zoom at `1280px` width** (`320 CSS px` equivalent) on `/login`, `/dashboard`, `/monitors`, `/monitors/create`, `/monitors/{id}/edit`, and `/monitors/{id}` (with latency table & delete confirmation expanded); apply **WCAG 1.4.12 text spacing override** verifying zero text clipping, overlapping buttons, or broken controls.
- [ ] **Flow 8 — Light, Dark, Non-Text Contrast & Forced-Colors Mode:** Measure text contrast (`>= 4.5:1` normal / `>= 3:1` large) and non-text UI contrast (`>= 3:1` inputs, buttons, badges, focus rings, SVG latency chart strokes/axes) in both Light and Dark themes; inspect every page under Windows High Contrast (`Aquatic` and `Desert` themes, `forced-colors: active`) confirming visible focus rings, status differentiation, button borders, and readable charts.

---

## 4. Complete WCAG 2.1 Level A & Level AA Success Criteria Matrix

All **50** WCAG 2.1 Level A (`30`) and Level AA (`20`) criteria must receive a formal disposition (`PASS`, `FAIL`, or justified `NOT APPLICABLE`) during P05-05 before gate closure:

| Principle / Guideline | Criterion | Level | Planned Verification Method & SitePulse Scope | Status |
|---|---|---|---|---|
| **Perceivable** | `1.1.1` Non-text Content | A | Manual + NVDA/Narrator review of SVG latency chart `aria-label`, badge glyphs, icons, decorative markers | **OPEN** |
| | `1.2.1` Audio-only and Video-only (Prerecorded) | A | Assess absence of audio/video media across app views (candidate N/A verification) | **OPEN** |
| | `1.2.2` Captions (Prerecorded) | A | Assess absence of synchronized video/audio media (candidate N/A verification) | **OPEN** |
| | `1.2.3` Audio Description or Media Alternative (Prerecorded) | A | Assess absence of prerecorded video media (candidate N/A verification) | **OPEN** |
| | `1.2.4` Captions (Live) | AA | Assess absence of live synchronized media (candidate N/A verification) | **OPEN** |
| | `1.2.5` Audio Description (Prerecorded) | AA | Assess absence of prerecorded video media (candidate N/A verification) | **OPEN** |
| | `1.3.1` Info and Relationships | A | CI axe assist + NVDA/Narrator heading hierarchy, landmarks, form labels, `th` headers | **OPEN** |
| | `1.3.2` Meaningful Sequence | A | Linear DOM reading order check in NVDA/Narrator across desktop & mobile cards | **OPEN** |
| | `1.3.3` Sensory Characteristics | A | Verify status/instructions use explicit text labels alongside color, position, or glyphs | **OPEN** |
| | `1.3.4` Orientation | AA | Test portrait (`390x844`, `320x900`) & landscape viewports for unrestricted orientation | **OPEN** |
| | `1.3.5` Identify Input Purpose | AA | Inspect `/login` (`email`, `current-password`) and monitor form `autocomplete` tokens | **OPEN** |
| | `1.4.1` Use of Color | A | Verify status badges, check outcomes, links, and error messages pair text/icons/underline | **OPEN** |
| | `1.4.2` Audio Control | A | Verify no auto-playing audio exists across app (candidate N/A verification) | **OPEN** |
| | `1.4.3` Contrast (Minimum) | AA | CI axe assist + manual DevTools verification of Light & Dark text/links (`>= 4.5:1`) | **OPEN** |
| | `1.4.4` Resize Text | AA | **Native browser 200% zoom** verification without loss of content or functionality | **OPEN** |
| | `1.4.5` Images of Text | AA | Verify text styling uses CSS typography (`Instrument Sans`), zero text images in app UI | **OPEN** |
| | `1.4.10` Reflow | AA | CI `320px` assist + **native 400% zoom (`1280px`)** checking intentional local table scrolling | **OPEN** |
| | `1.4.11` Non-text Contrast | AA | Inspect UI field borders, buttons, badges, focus rings, SVG chart lines (`>= 3:1`) in Light & Dark | **OPEN** |
| | `1.4.12` Text Spacing | AA | Manual CSS bookmarklet override (`1.5`, `2em`, `0.12em`, `0.16em`) on every view | **OPEN** |
| | `1.4.13` Content on Hover or Focus | AA | Check any tooltips, hover cards, or chart hover behaviors remain dismissible/persistent | **OPEN** |
| **Operable** | `2.1.1` Keyboard | A | Full unscripted keyboard walkthrough of login, dashboard, CRUD, detail, history, sign-out | **OPEN** |
| | `2.1.2` No Keyboard Trap | A | Confirm `Tab`/`Shift+Tab`/`Esc` cleanly exits disclosures, scroll regions, filters, forms | **OPEN** |
| | `2.1.4` Character Key Shortcuts | A | Verify no single-key shortcuts collide with screen-reader quick navigation keys | **OPEN** |
| | `2.2.1` Timing Adjustable | A | Evaluate Laravel session lifetime behavior & active Livewire interactions | **OPEN** |
| | `2.2.2` Pause, Stop, Hide | A | Assess absence of auto-updating carousels/animations (verify any `wire:poll` if present) | **OPEN** |
| | `2.3.1` Three Flashes or Below Threshold | A | Confirm zero flashing UI elements (`<= 3` flashes/sec) | **OPEN** |
| | `2.4.1` Bypass Blocks | A | Manual Tab verification of `Skip to content` -> `<h1>` focus on all authenticated/guest pages | **OPEN** |
| | `2.4.2` Page Titled | A | Verify distinct descriptive `<title>` per route (`/login`, `/dashboard`, `/monitors`, detail) | **OPEN** |
| | `2.4.3` Focus Order | A | Full tab order audit including validation errors, Livewire refresh, pagination, delete cancel | **OPEN** |
| | `2.4.4` Link Purpose (In Context) | A | Inspect monitor links, nav items, `Edit`, and `All monitors` in screen-reader links list | **OPEN** |
| | `2.4.5` Multiple Ways | AA | Assess navigation paths (`header`, breadcrumbs/back links, URLs) for multi-page owner app | **OPEN** |
| | `2.4.6` Headings and Labels | AA | Audit descriptive headings (`H1`/`H2`) and form labels/hints across all templates | **OPEN** |
| | `2.4.7` Focus Visible | AA | Visual verification of focus outline across every interactive control, Dark Mode & Forced Colors | **OPEN** |
| | `2.5.1` Pointer Gestures | A | Verify no multipoint/path-based gestures required (candidate N/A verification) | **OPEN** |
| | `2.5.2` Pointer Cancellation | A | Verify click activation triggers on up-event for buttons, links, checkboxes, selects | **OPEN** |
| | `2.5.3` Label in Name | A | Compare visible button/link text (`Sign In`, `Refresh`, `Pause Monitor`) vs AT accessible name | **OPEN** |
| | `2.5.4` Motion Actuation | A | Verify no device-motion-triggered UI behavior exists (candidate N/A verification) | **OPEN** |
| **Understandable** | `3.1.1` Language of Page | A | Verify `<html lang="...">` matches rendered page copy (`en`) | **OPEN** |
| | `3.1.2` Language of Parts | AA | Check if any non-English phrases appear in templates or synthetic content | **OPEN** |
| | `3.2.1` On Focus | A | Verify focusing any input/select/disclosure never triggers unexpected context changes | **OPEN** |
| | `3.2.2` On Input | A | Check `#incident-filter` selection behavior (`wire:change`) matches announced expectations | **OPEN** |
| | `3.2.3` Consistent Navigation | AA | Verify primary navigation header (`SitePulse`, `Monitors`, owner identity, `Sign Out`) stays consistent | **OPEN** |
| | `3.2.4` Consistent Identification | AA | Verify repeated controls (`Edit`, `Refresh`, status badges, pagination) keep consistent names | **OPEN** |
| | `3.3.1` Error Identification | A | Test `/login` and `/monitors` create/edit validation summaries and text descriptions | **OPEN** |
| | `3.3.2` Labels or Instructions | A | Verify visible labels, format hints (intervals, URL scheme, password rules), and required cues | **OPEN** |
| | `3.3.3` Error Suggestion | AA | Verify actionable validation corrections are presented when input format/range fails | **OPEN** |
| | `3.3.4` Error Prevention (Legal, Financial, Data) | AA | Verify destructive deletion gating (`Delete Monitor` disclosure + confirmation) | **OPEN** |
| **Robust** | `4.1.1` Parsing | A | Check HTML validity (unique IDs, clean Livewire markup; note WCAG 2.1 Parsing alignment) | **OPEN** |
| | `4.1.2` Name, Role, Value | A | CI axe assist + manual inspection of custom disclosure, `aria-disabled` controls, selects, links | **OPEN** |
| | `4.1.3` Status Messages | AA | NVDA/Narrator verification of Livewire `Refresh`, filter updates, alerts, and empty states | **OPEN** |

---

## 5. Gate Closure Protocol

1. Fix any verified defect found during manual or AT execution in a dedicated P05-05 PR (no silent workarounds).
2. Re-test failed and adjacent flows with human/AT tools AND rerun `npm run test:browser` + full 4-job GitHub Actions CI on the final candidate SHA.
3. Publish complete evidence in `docs/audits/P05_05_ACCESSIBILITY_EVIDENCE.md` and record explicit `@ayjed` closure sign-off in [PHASE_05_RELEASE.md](../phases/PHASE_05_RELEASE.md#mandatory-accessibility-release-gate) and [SITEPULSE_PHASE_TRACKER.md](../../SITEPULSE_PHASE_TRACKER.md).
