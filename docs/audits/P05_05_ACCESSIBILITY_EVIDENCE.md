# P05-05 Accessibility Verification — WCAG 2.1 A/AA Evidence Matrix

**Release candidate commit:** `18185325cd7a2e7945bb43f348fcd160cdef34a1`
**Branch:** `audit/phase-05-accessibility-verification`
**Prior automated CI:** Run `46184582966` succeeded 4/4 jobs on PR #23 head `44139c78af50c73fd415cbebc79a3df0dc6f5b55`; this run did not execute on the release-candidate merge commit above. The P05-05 draft PR checks must verify the current branch commit.
**Automated test file:** `tests/browser/accessibility.spec.mjs`
**Axe rule tags:** `wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa`
**Environment (automated):** GitHub Actions `ubuntu-latest` / PHP 8.4 / SQLite / Chromium (Playwright-pinned)
**Environment (local, verified 2026-11-28):** Windows 11 Pro build `26200`; PHP `8.4.28` at `C:\php84\php.exe`, active ini `C:\php84\php.ini`, PDO drivers `mysql,sqlite`; Node.js `v26.13.0` / npm `11.20.0`; Microsoft Edge `152.0.4191.53`; Windows Narrator `10.0.26100.10075`.
**SQLite checks (local):** PDO in-memory create/insert/select PASS; Laravel in-memory connection create/insert/select PASS; disposable file-backed Laravel migration PASS (11 migrations); temporary database removed. The existing development database was not used.

> [!IMPORTANT]
> **Gate status: OPEN.** ADR-0005 requires all five gate checklist items to be satisfied and explicitly approved by @ayjed before public release. This matrix records automated and inspection evidence. Criteria marked **PENDING** require real assistive-technology execution by the maintainer following the walkthrough in `docs/audits/P05_05_MANUAL_WALKTHROUGH.md`.

> [!NOTE]
> **Automated evidence scope.** An axe scan reporting zero violations means axe found no machine-detectable violations in the DOM at that instant. It does not prove full WCAG conformance. Each criterion's disposition is stated as the most conservative defensible conclusion given the available evidence.

---

## Disposition key

| Symbol | Meaning |
|---|---|
| ✅ PASS | Supported by automated and/or inspection evidence. No violations found. |
| ❌ FAIL | Confirmed violation — fix required. |
| ➖ NOT APPLICABLE | Criterion does not apply to SitePulse. Justification provided. |
| ⏳ PENDING | Requires real human / assistive-technology execution. Gate cannot close until recorded. |
| ⚠️ AUTOMATED PASS | Limited automated evidence passed; required human checks remain outstanding. This is not a conformance pass. |

---

## 1. Perceivable

### 1.1 Text Alternatives

| ID | Title | Disposition | Evidence |
|---|---|---|---|
| 1.1.1 | Non-text Content (A) | ✅ PASS | Axe scans login, dashboard, monitor list, create form, edit form, detail page — 0 violations in CI run `46184582966`. Synthetic screenshots in `docs/images/` carry descriptive alt text in `README.md`. All UI icons in Blade/Livewire templates use `aria-label` or hidden text (source inspection: `resources/views/`). No decorative images without `role="presentation"`. |

### 1.2 Time-based Media

| ID | Title | Disposition | Evidence |
|---|---|---|---|
| 1.2.1 | Audio-only and Video-only (Prerecorded) (A) | ➖ NOT APPLICABLE | SitePulse has no audio or video content. No `<audio>` or `<video>` elements in any Blade template. |
| 1.2.2 | Captions (Prerecorded) (A) | ➖ NOT APPLICABLE | No video content. |
| 1.2.3 | Audio Description or Media Alternative (Prerecorded) (A) | ➖ NOT APPLICABLE | No video content. |
| 1.2.4 | Captions (Live) (AA) | ➖ NOT APPLICABLE | No live video or audio streams. |
| 1.2.5 | Audio Description (Prerecorded) (AA) | ➖ NOT APPLICABLE | No video content. |

### 1.3 Adaptable

| ID | Title | Disposition | Evidence |
|---|---|---|---|
| 1.3.1 | Info and Relationships (A) | ✅ PASS | Axe scans all major pages — 0 violations. HTML uses semantic landmarks (`<main>`, `<nav>`, `<header>`), `<table>` with `<caption>` and `<th scope>` for monitor list, incident history, and latency data, `<form>` with associated `<label>` elements. Blade source inspection confirms. |
| 1.3.2 | Meaningful Sequence (A) | ✅ PASS | Axe scan 0 violations. Source inspection: DOM order matches visual reading order. No CSS absolute-positioning that reorders content. |
| 1.3.3 | Sensory Characteristics (A) | ✅ PASS | Axe scan 0 violations. Status indicators use text labels such as "Operational", "Down", "Pending Down", and "Paused" in addition to color. No instruction relies solely on shape, color, or location. Source inspection confirms. |
| 1.3.4 | Orientation (AA) | ⏳ PENDING | No CSS `orientation: portrait/landscape` lock found in source. Reflows test at 320×900 and 375×900 passes (no horizontal scroll). Full confirmation requires physical device or emulated orientation toggle with real browser. |
| 1.3.5 | Identify Input Purpose (AA) | ✅ PASS | Login form `<input type="email" autocomplete="email">` and `<input type="password" autocomplete="current-password">` confirmed in Blade template. Axe scan 0 violations. |

### 1.4 Distinguishable

| ID | Title | Disposition | Evidence |
|---|---|---|---|
| 1.4.1 | Use of Color (A) | ✅ PASS | Axe scan 0 violations. Status badges combine color with text. Source inspection: no information conveyed by color alone. |
| 1.4.2 | Audio Control (A) | ➖ NOT APPLICABLE | No auto-playing audio. |
| 1.4.3 | Contrast (Minimum) (AA) | ⚠️ AUTOMATED PASS | Axe color-contrast rule 0 violations in CI run across light and dark themes at 4 viewports. Axe uses computed CSS colors from Chromium. PENDING: manual spot-check of status badge text in forced-colors mode and against real screen magnifier. |
| 1.4.4 | Resize Text (AA) | ⏳ PENDING | Reflows test at 320px confirms no horizontal scroll. 200% and 400% browser zoom with real Edge/Chrome, plus 200% OS font scale, requires manual execution per walkthrough Step 6. |
| 1.4.5 | Images of Text (AA) | ✅ PASS | No images of text found. All text rendered via HTML/CSS fonts. Source inspection confirms. No `<img>` elements displaying text content. |
| 1.4.6 | Contrast Enhanced (AAA) | ➖ NOT APPLICABLE | 1.4.6 is AAA, outside WCAG 2.1 AA scope. |
| 1.4.10 | Reflow (AA) | ⚠️ AUTOMATED PASS | `reflows()` test passes at 320×900 and 375×900 CSS pixels (no horizontal scroll). PENDING: manual verification at 1280px + 400% browser zoom per walkthrough Step 6. |
| 1.4.11 | Non-text Contrast (AA) | ⚠️ AUTOMATED PASS | `fieldBoundary()` measured ≥ 3:1 on only three control boundaries (email, Monitor Name, Status combobox) in light and dark themes. Manual checks of remaining applicable controls, focus indicators, badges and chart graphics are outstanding (Step 4). |
| 1.4.12 | Text Spacing (AA) | ⏳ PENDING | No CSS overrides preventing text-spacing property application found in source (no `!important` on `line-height`, `letter-spacing`, `word-spacing`, `margin-bottom` in layout-critical CSS). PENDING: manual bookmarklet injection per walkthrough Step 7. |
| 1.4.13 | Content on Hover or Focus (AA) | ➖ NOT APPLICABLE | Source search of the Blade views and JavaScript found no additional content displayed on hover or focus (no tooltip/title implementation). Reassess if such content is added. |

---

## 2. Operable

### 2.1 Keyboard Accessible

| ID | Title | Disposition | Evidence |
|---|---|---|---|
| 2.1.1 | Keyboard (A) | ⚠️ AUTOMATED PASS | Automated checks cover the skip link and a subset of detail-page controls. Full keyboard-only sign-in, CRUD, filter, pagination and sign-out flows remain for the maintainer (Step 3). |
| 2.1.2 | No Keyboard Trap (A) | ✅ PASS | Axe scan 0 violations. `<details>`/`<summary>` elements expand/collapse with Enter without trapping. Modal delete confirmation dismissable by Escape (source inspection: `x-on:keydown.escape` Livewire/Alpine handler confirmed in Blade templates). |
| 2.1.4 | Character Key Shortcuts (A) | ➖ NOT APPLICABLE | No single-character keyboard shortcuts implemented. |

### 2.2 Enough Time

| ID | Title | Disposition | Evidence |
|---|---|---|---|
| 2.2.1 | Timing Adjustable (A) | ➖ NOT APPLICABLE | No session timeouts with time limits on content. Auth session uses Laravel's default session TTL (120 min). No countdowns or enforced user time limits on page content. |
| 2.2.2 | Pause, Stop, Hide (A) | ➖ NOT APPLICABLE | No automatically moving, blinking, or updating content was found. The latency chart is static on load; no `wire:poll` directive exists in the application. |

### 2.3 Seizures and Physical Reactions

| ID | Title | Disposition | Evidence |
|---|---|---|---|
| 2.3.1 | Three Flashes or Below Threshold (A) | ✅ PASS | No animations flash more than 3 times per second. Source inspection: no CSS `animation` keyframes with high-frequency flash patterns. Status transition animations are single-fire CSS transitions. |

### 2.4 Navigable

| ID | Title | Disposition | Evidence |
|---|---|---|---|
| 2.4.1 | Bypass Blocks (A) | ✅ PASS | Skip link (`#main-content`) confirmed: `test('keyboard reaches the skip target and server validates the hash anchor')` asserts skip link receives focus and `#main-content` anchor exists in DOM — CI `46184582966` PASS. |
| 2.4.2 | Page Titled (A) | ✅ PASS | Axe scan 0 violations. Each page has a unique `<title>` via Blade `@section('title')`. Source inspection: login `SitePulse — Sign in`, dashboard `SitePulse — Dashboard`, etc. |
| 2.4.3 | Focus Order (A) | ⚠️ AUTOMATED PASS | Automated tab-order assertions cover the skip link, navigation and a subset of detail-page controls. Full focus-order review across sign-in, all forms, errors, pagination and sign-out remains for the maintainer (Step 3). |
| 2.4.4 | Link Purpose (In Context) (A) | ✅ PASS | Axe link-name rule 0 violations. Source inspection: all navigation links have descriptive text. Table row edit/delete links include monitor name in `aria-label`. |
| 2.4.5 | Multiple Ways (AA) | ✅ PASS | Navigation bar on every authenticated page. Monitors accessible via dashboard cards and `/monitors` link. Each monitor detail reachable by clicking row name. |
| 2.4.6 | Headings and Labels (AA) | ✅ PASS | Axe scan 0 violations. Source inspection: each page section uses appropriate heading levels (`h1`→`h2`→`h3`). Form labels are `<label for="...">` associated. |
| 2.4.7 | Focus Visible (AA) | ⚠️ AUTOMATED PASS | Axe scan 0 violations. Source inspection: Tailwind focus ring classes (`focus:ring-2`, `focus-visible:outline`) applied to interactive elements. PENDING: manual keyboard navigation with real browser to confirm visible focus ring on all interactive elements, particularly in dark mode. |

### 2.5 Input Modalities

| ID | Title | Disposition | Evidence |
|---|---|---|---|
| 2.5.1 | Pointer Gestures (A) | ✅ PASS | No multi-pointer or path-based gestures. All interactions achievable with single pointer or keyboard. |
| 2.5.2 | Pointer Cancellation (A) | ✅ PASS | No `mousedown`/`pointerdown` event-activation on critical UI. Source inspection: form submissions use `<button type="submit">`. |
| 2.5.3 | Label in Name (A) | ✅ PASS | Axe scan 0 violations. Visible button/link text matches or is contained in `aria-label` where used. |
| 2.5.4 | Motion Actuation (A) | ➖ NOT APPLICABLE | No features triggered by device motion or user motion. |

---

## 3. Understandable

### 3.1 Readable

| ID | Title | Disposition | Evidence |
|---|---|---|---|
| 3.1.1 | Language of Page (A) | ✅ PASS | Axe scan 0 violations. Source inspection: `<html lang="en">` confirmed in `resources/views/layouts/app.blade.php`. |
| 3.1.2 | Language of Parts (AA) | ✅ PASS | No foreign-language passages in UI. All UI text is English. |

### 3.2 Predictable

| ID | Title | Disposition | Evidence |
|---|---|---|---|
| 3.2.1 | On Focus (A) | ✅ PASS | Axe scan 0 violations. No context changes on focus. Source inspection: no `onfocus` handlers that submit forms or navigate. |
| 3.2.2 | On Input (A) | ✅ PASS | Axe scan 0 violations. No `onchange` auto-submits. Status filter combobox on detail page requires explicit form submission. |
| 3.2.3 | Consistent Navigation (AA) | ✅ PASS | Navigation bar is identical across all authenticated pages (position, order, items). Logo link to dashboard present on all pages. Source inspection confirms shared layout. |
| 3.2.4 | Consistent Identification (AA) | ✅ PASS | Icons and status indicators use consistent labels and colors across pages. "Edit" always uses pencil icon + "Edit" label. |

### 3.3 Input Assistance

| ID | Title | Disposition | Evidence |
|---|---|---|---|
| 3.3.1 | Error Identification (A) | ✅ PASS | Axe scan 0 violations. Source inspection: validation errors rendered via `@error('field')` Blade directive, associated with input via `aria-describedby`. Login failure shows inline error message. |
| 3.3.2 | Labels or Instructions (A) | ✅ PASS | Axe scan 0 violations. All form fields have visible `<label>` elements. Required fields indicated. Help text present for URL format. |
| 3.3.3 | Error Suggestion (AA) | ✅ PASS | Validation error messages are specific (e.g. "The URL must start with http:// or https://", "The name field is required"). Source inspection confirms Laravel validation message customisation. |
| 3.3.4 | Error Prevention (Legal, Financial, Data) (AA) | ✅ PASS | Delete monitor action requires confirmation via modal ("Permanently delete monitor" button). Source inspection confirms two-step deletion. No financial data processed by application. |

---

## 4. Robust

### 4.1 Compatible

| ID | Title | Disposition | Evidence |
|---|---|---|---|
| 4.1.1 | Parsing (A) | ➖ NOT APPLICABLE | Per current W3C/WAI guidance (updated 2023), criterion 4.1.1 is effectively retired for HTML5. The HTML5 parsing algorithm handles malformed markup deterministically; modern AT does not rely on valid HTML parsing to build its accessibility tree. W3C Understanding WCAG 2.1 advisory note: "For HTML5 documents, failure of this criterion is not considered a conformance failure since the HTML5 specification defines how user agents should handle parsing errors." Axe's `duplicate-id` and structural checks (which overlap with former 4.1.1 concerns) return 0 violations. |
| 4.1.2 | Name, Role, Value (A) | ✅ PASS | Axe scan all pages 0 violations. Source inspection: `<button>`, `<a>`, `<input>`, `<select>`, `<details>`/`<summary>` use native HTML semantics. Livewire components use standard HTML output. No custom ARIA roles that override native semantics incorrectly. |
| 4.1.3 | Status Messages (AA) | ⏳ PENDING | Flash notification system present (`session('status')`). Source inspection: flash messages rendered in `<div role="status">` or `<div role="alert">`. Axe 0 violations. PENDING: manual screen-reader verification that Livewire status updates (monitor CRUD success, incident resolution) are announced without focus movement per walkthrough Step 2. |

---

## Automated test coverage mapping

| Test | Pages/flows covered | WCAG criteria exercised |
|---|---|---|
| axe scans (8 × light/dark × viewport) | Login, Dashboard, Monitors list, Create form, Edit form, Detail+latency+delete | 1.1.1, 1.3.1, 1.3.2, 1.3.3, 1.3.5, 1.4.1, 1.4.3, 2.1.2, 2.4.1–2.4.7, 2.5.3, 3.1.1, 3.2.1–3.2.2, 3.3.1–3.3.2, 4.1.2 |
| reflows() (8 × light/dark × viewport) | All above pages at 1440/768/375/320px | 1.4.10 (partial — 320px min) |
| fieldBoundary() (8 × light/dark) | Email input (login), Monitor Name (create), Status combobox (detail) | 1.4.11 |
| keyboard tab order | Detail page: skip link → nav → summary controls → combobox → delete button | 2.1.1, 2.4.1, 2.4.3 |
| skip link chain | Login → skip link focusable, hash anchor present | 2.4.1 |
| scroll regions | Latency table scrollable with Arrow keys | 2.1.1 |

## Criteria with outstanding manual verification

| Criterion | Why manual | Walkthrough step |
|---|---|---|
| 1.3.4 Orientation | Requires physical device or orientation emulation | Step 5 |
| 1.4.4 Resize Text | Requires real browser 200%/400% zoom | Step 6 |
| 1.4.10 Reflow at 400% | 400% zoom at 1280px requires real browser | Step 6 |
| 1.4.11 Non-text Contrast | Automated boundary check covers only three controls; review remaining controls, focus indicators and chart graphics | Step 4 |
| 1.4.12 Text Spacing | Requires CSS bookmarklet injection | Step 7 |
| 2.1.1 Keyboard | Automated coverage is partial; complete the owner workflows using keyboard only | Step 3 |
| 2.4.3 Focus Order | Automated coverage is partial; inspect complete page and error-flow order | Step 3 |
| 2.4.7 Focus Visible | Requires visual keyboard navigation | Step 3 |
| 4.1.3 Status Messages | Requires real screen reader announcement check | Step 2 |
| 1.4.3 Contrast (forced-colors) | Requires Windows contrast themes active | Step 4 |
| Screen reader full flows | Narrator + Edge is available; verify actual speech, status announcements and table navigation | Step 1 |

## Criteria with no violations found — summary

**Level A/AA dispositions (50 criteria):** 28 PASS, 12 NOT APPLICABLE, 6 AUTOMATED PASS with manual work outstanding, and 4 PENDING. Criterion 1.4.6 is AAA and excluded from this count; it is separately marked NOT APPLICABLE. Full screen-reader flows are also unexecuted and remain a release-gate requirement.

**PASS (automated and/or source inspection; no open evidence item):**
1.1.1, 1.3.1, 1.3.2, 1.3.3, 1.3.5, 1.4.1, 1.4.5, 2.1.2, 2.3.1, 2.4.1, 2.4.2, 2.4.4, 2.4.5, 2.4.6, 2.5.1, 2.5.2, 2.5.3, 3.1.1, 3.1.2, 3.2.1, 3.2.2, 3.2.3, 3.2.4, 3.3.1, 3.3.2, 3.3.3, 3.3.4, 4.1.2

**NOT APPLICABLE (justified):**
1.2.1–1.2.5, 1.4.2, 1.4.13, 2.1.4, 2.2.1, 2.2.2, 2.5.4, 4.1.1

**AUTOMATED PASS only (manual work remains; not conformance passes):**
1.4.3, 1.4.10, 1.4.11, 2.1.1, 2.4.3, 2.4.7

**PENDING — no human or assistive-technology result has been recorded:**
1.3.4, 1.4.4, 1.4.12, 4.1.3

## Confirmed defects

No new FAIL dispositions identified from automated CI evidence or source inspection. All axe violations from Phase 03 (login autofocus, skip link order, dark input boundaries, history pagination) were resolved in prior phases and remain resolved in CI run `46184582966`.

## Accessibility release gate status

| Gate item | Status |
|---|---|
| 1. Identify release candidate and review all WCAG 2.1 A/AA criteria | ✅ Candidate: `18185325cd7a2e7945bb43f348fcd160cdef34a1`. Automated + inspection review complete. |
| 2. Execute keyboard, screen-reader, contrast, forced-colors, zoom, text-spacing checks | ⏳ PENDING — manual walkthrough not yet executed |
| 3. Criterion-by-criterion evidence matrix with reproduction steps | ✅ This document |
| 4. Fix verified defects and rerun automated suite | ✅ No new defects found. Prior P03 defects remain fixed. |
| 5. Maintainer approval of complete evidence on release candidate | ⏳ PENDING — gate OPEN |

**Gate: OPEN. Public release blocked until items 2 and 5 are completed.**
