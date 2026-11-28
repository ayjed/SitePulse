# P05-05 Accessibility Verification — Manual Testing Walkthrough

**For:** @ayjed (maintainer)
**Release candidate:** `18185325cd7a2e7945bb43f348fcd160cdef34a1`
**Purpose:** Satisfies accessibility release gate items 2 and 5 (ADR-0005 / `docs/phases/PHASE_05_RELEASE.md`)
**Evidence matrix:** `docs/audits/P05_05_ACCESSIBILITY_EVIDENCE.md`

> [!IMPORTANT]
> This walkthrough requires you (the maintainer) to execute these steps personally. The automated agent cannot substitute human or screen-reader observations. Record your actual outcomes — do not guess or assume PASS.

> [!NOTE]
> **Environment verified (2026-11-28):** Windows 11 Pro build `26200`; PHP `8.4.28` at `C:\php84\php.exe` with `C:\php84\php.ini` and PDO `sqlite` driver; Edge `152.0.4191.53`; Narrator `10.0.26100.10075`. The local synthetic fixture runs without WSL2 or Docker.

---

## Part A — Environment setup

### A1. Start the isolated synthetic fixture (Windows)

The existing Playwright fixture creates a disposable SQLite database under the Windows temporary directory, applies migrations, seeds synthetic records, generates a random one-run owner password, and binds PHP's built-in server to loopback. It uses an isolated testing environment; scheduled checks, alerts and pruning are disabled by their defaults. It does not read or modify the development database or `.env`.

Open PowerShell in the repository root and run:

```powershell
$env:Path = "C:\php84;$env:Path"
php -v
composer install --no-interaction
npm.cmd ci
npm.cmd run build

@'
import { startSite } from "./tests/browser/fixture.mjs";

const site = await startSite(false);
console.log(`URL: ${site.url}`);
console.log("Owner login: owner@example.test");
console.log(`Temporary password: ${site.password}`);
console.log("Keep this terminal open while testing. Press Ctrl+C to stop the server and remove its temporary database.");

let stopping = false;
async function stop() {
    if (stopping) return;
    stopping = true;
    await site.stop();
    process.exit(0);
}
process.on("SIGINT", stop);
process.on("SIGTERM", stop);
await new Promise(() => {});
'@ | node --input-type=module
```

Open the printed URL in Edge. Sign in with `owner@example.test` and the random password printed in the terminal. Keep the password local; do not put it in screenshots, evidence, or the PR. The fixture uses `.example.test` targets and does not probe them.

To test the empty dashboard instead, stop the first fixture and change `startSite(false)` to `startSite(true)` before starting it again. Ctrl+C runs fixture cleanup and removes its temporary database.

### A2. Synthetic dataset specification

The populated fixture already seeds:

| Fixture item | Detail |
|---|---|
| Owner account | `owner@example.test` with a random password generated for this fixture process |
| Monitor states | `operational`, `unknown`, `pending_down`, `down`, `pending_recovery`, and `paused` |
| Check history | 65 synthetic check results on the operational Payments monitor |
| Incidents | 29 synthetic incidents on Payments: one open and 28 resolved |
| Other monitors | 17 additional owner monitors (one empty-history, four non-operational states, and 12 pagination monitors), plus one monitor owned by a synthetic non-owner |
| Empty dashboard | Use the separate `startSite(true)` fixture mode |
| TLS-expiring monitor | Not provided by this fixture; do not treat TLS-warning UI as verified by these steps |

---

## Part B — Walkthrough steps

**For each step:** Note your environment (browser version, screen reader version, OS settings), record actual observations, and mark PASS, FAIL, or PENDING (not run). Do not mark a check PASS without performing it. If FAIL, describe the exact symptom.

---

### Step 1 — Screen reader full flow (PENDING criteria: 4.1.3, all AT)

**Requires:** Windows Narrator (built-in) OR NVDA (free install from nvaccess.org).

**Primary:** Narrator + Edge (available)
**Setup:** Turn on Narrator: `Win + Ctrl + Enter`

**Procedure:**

1. With Narrator ON and Edge focused at the fixture URL followed by `/login`, listen to the page announcement.
   - **Expected:** "Sign in — SitePulse" or similar page title announced.
   - **Actual:** ___
   - **Result:** PASS / FAIL

2. Navigate using Tab. Verify skip link "Skip to main content" is first announced.
   - **Expected:** Narrator reads "Skip to main content, link"
   - **Actual:** ___
   - **Result:** PASS / FAIL

3. Tab to email field. Verify label announced.
   - **Expected:** "Email address, edit, [type here to search]" or equivalent
   - **Actual:** ___
   - **Result:** PASS / FAIL

4. Enter the local fixture credentials from Part A. Tab to password. Enter the password. Tab to Sign In button. Press Enter.
   - **Expected:** Page changes, Narrator announces dashboard page or "Dashboard" in title
   - **Actual:** ___
   - **Result:** PASS / FAIL

5. On dashboard, Tab through monitor status cards. Verify each card's status is announced.
   - **Expected:** The visible status text (for example, "Operational" or "Down") is announced with the associated monitor link.
   - **Actual:** ___
   - **Result:** PASS / FAIL

6. Navigate to Monitors list. Tab through table rows.
   - **Expected:** Column headers announced when moving between cells
   - **Actual:** ___
   - **Result:** PASS / FAIL

7. Create a monitor: Tab to "Add monitor" link, activate, fill form by Tab. Submit.
   - **Expected:** Success flash message announced (`role="status"`) without focus moving
   - **Actual:** ___
   - **Result:** PASS / FAIL — **This is criterion 4.1.3**

8. On monitor detail, expand latency summary with Enter. Verify table announced.
   - **Expected:** Narrator reads table caption, then column headers
   - **Actual:** ___
   - **Result:** PASS / FAIL

9. Turn off Narrator: `Win + Ctrl + Enter`

---

### Step 2 — Keyboard focus visible (PENDING criteria: 2.4.7)

**Browser:** Edge (no screen reader)

**Procedure:**

1. Navigate to the printed fixture URL followed by `/login` in Edge.
2. Press Tab repeatedly. After each Tab press, verify a visible focus ring appears on the focused element.
   - Check: skip link, email field, password field, Sign in button
   - **Expected:** Visible outline/ring on each focused element in both light and dark mode.
   - **Actual observations:**
     - Skip link: ___
     - Email field: ___
     - Password field: ___
     - Sign In button: ___
   - **Result:** PASS / FAIL

3. After login, Tab through dashboard. Check all navigation links, monitor card links.
   - **Any element missing visible focus ring:** ___
   - **Result:** PASS / FAIL

4. On monitor create form, Tab through all fields. Verify each has visible focus ring.
   - **Result:** PASS / FAIL

---

### Step 3 — Keyboard complete flows (PENDING: 2.4.7 confirmation, any new 2.1.1 issues)

**Procedure:** Complete the following flows entirely by keyboard (no mouse):

1. **Login:** Tab to email → type email → Tab to password → type password → Tab to Sign In → Enter
   - **Result:** PASS / FAIL

2. **Create monitor:** Tab to Add Monitor → Enter → fill all fields → Tab to Save → Enter
   - **Result:** PASS / FAIL

3. **Edit monitor:** From monitors list → Tab to monitor row edit link → Enter → change name → Tab to Save → Enter
   - **Result:** PASS / FAIL

4. **Delete monitor:** Detail page → Tab to Delete section summary → Enter to expand → Tab to delete button → Enter → confirm
   - **Result:** PASS / FAIL

5. **Filter incidents:** Detail page → Tab to Status filter combobox → Arrow down to select status → Enter
   - **Result:** PASS / FAIL

---

### Step 4 — Forced colors / High contrast (PENDING: 1.4.3 in forced-colors context)

**Procedure:**

1. Windows Settings → Accessibility → Contrast themes → Select "Aquatic" → Apply
2. Navigate to the printed fixture URL followed by `/login` in Edge.
3. Verify all text is readable, focus indicators visible, status badges distinguishable.
   - **Login page observations:** ___
   - **Dashboard observations:** ___
   - **Monitors list observations:** ___
   - **Any content invisible or unreadable:** ___
   - **Result:** PASS / FAIL

4. Switch to "Desert" contrast theme. Repeat check.
   - **Observations:** ___
   - **Result:** PASS / FAIL

5. Turn off contrast theme: Settings → Contrast themes → None

---

### Step 5 — Orientation (PENDING: 1.3.4)

Use Edge DevTools device emulation. The fixture binds to `127.0.0.1` and is not reachable from a phone on the local network.

**Procedure:**
1. Load login page in portrait orientation. Verify content is accessible and not locked.
   - **Result:** PASS / FAIL
2. Rotate to landscape. Verify content reflows and remains accessible.
   - **Result:** PASS / FAIL
3. Load dashboard in both orientations. Verify no content is cut off.
   - **Result:** PASS / FAIL

---

### Step 6 — Resize text / Zoom / Reflow (PENDING: 1.4.4, 1.4.10)

**Procedure:**

1. In Edge, navigate to the printed fixture URL followed by `/dashboard`.
2. Set Edge zoom to exactly 200% using the browser zoom menu (verify the displayed percentage).
   - **Verify:** No content overlaps, no horizontal scroll at 1280px viewport, all text legible.
   - **Observations:** ___
   - **Result:** PASS / FAIL — criterion 1.4.4

3. Set Edge zoom to exactly 400% (verify the displayed percentage).
   - **Verify at 400% zoom + 1280px:** No horizontal scroll needed to read content (1.4.10 Reflow).
   - **Exception:** Data tables and latency charts may require horizontal scroll — this is acceptable if the table itself is not removed or replaced.
   - **Observations:** ___
   - **Result:** PASS / FAIL — criterion 1.4.10

4. Reset zoom: `Ctrl + 0`

5. Test OS-level text scaling: Settings → Accessibility → Text size → 200% → verify in Edge.
   - **Observations:** ___
   - **Result:** PASS / FAIL — criterion 1.4.4

6. Reset OS text size to default.

---

### Step 7 — Text spacing (PENDING: 1.4.12)

**Procedure:**

1. Create a bookmarklet in Edge. Right-click bookmark bar → Add page → Paste this URL:

```
javascript:(function(){var s=document.createElement('style');s.textContent='*{line-height:1.5!important;letter-spacing:0.12em!important;word-spacing:0.16em!important}p{margin-bottom:2em!important}';document.head.appendChild(s)})();
```

2. Navigate to the printed fixture URL followed by `/monitors`. Click the bookmarklet.
   - **Verify:** No text is clipped, no content overlaps, no functionality lost.
   - **Specific checks:**
     - Navigation bar: ___
     - Monitor table rows: ___
     - Form fields (create page): ___
     - Detail page status badges: ___
   - **Any content clipped or overlapping:** ___
   - **Result:** PASS / FAIL — criterion 1.4.12

3. Reload page to remove injection.

---

### Step 8 — Recheck content on hover/focus (1.4.13: source-audited NOT APPLICABLE)

The source review found no tooltip or other additional content displayed on hover or focus, so criterion 1.4.13 is recorded as NOT APPLICABLE. If you observe such content during the other steps, pause and record it; otherwise no hover/focus test is required for this criterion.

**If additional content is observed:** record its trigger, whether it can be dismissed, whether it persists while hovered, and whether it obscures other content. Update the evidence matrix before assigning a disposition.

---

## Part C — Evidence recording template

For each step above, capture:

```
Step: [1–8]
Date: YYYY-MM-DD
Tester: @ayjed
OS: Windows 11 Pro build 26200
Browser: Microsoft Edge 152.0.4191.53
Screen reader (if used): Windows Narrator 10.0.26100.10075
SitePulse commit: 18185325cd7a2e7945bb43f348fcd160cdef34a1

Observations:
[Exact observations — not interpretations]

Result: PENDING (not run) / PASS / FAIL / N/A
Criterion: [WCAG ID]
Evidence file (optional screenshot path): [path or N/A]
```

---

## Part D — What to do with failures

If any step produces a **FAIL**:

1. Note the exact symptom and the WCAG criterion.
2. File an issue on the branch `audit/phase-05-accessibility-verification` by creating a file `docs/audits/P05_05_DEFECT_{criterion}.md` with symptom, reproduction steps, and expected behavior.
3. Notify the agent to implement a targeted fix within the approved UI scope.
4. Re-execute the failed step after the fix is deployed and confirmed in a new CI run.

---

## Part E — Gate closure

When the required manual checks in Steps 1–7 are complete with recorded outcomes (and Step 8 remains NOT APPLICABLE unless new hover/focus content is found):

1. If all results are PASS or PENDING criteria are confirmed PASS: notify the agent to update `docs/audits/P05_05_ACCESSIBILITY_EVIDENCE.md` with your recorded outcomes and disposition updates.
2. The agent will commit the evidence and update `PHASE_05_RELEASE.md` gate item 2 to CLOSED.
3. You explicitly state "@ayjed approves closure of the P05-05 accessibility release gate on commit 18185325cd7a2e7945bb43f348fcd160cdef34a1" (or the latest candidate commit if fixes were applied).
4. The agent records this in `SITEPULSE_PHASE_TRACKER.md` and the gate closes.

**The gate remains OPEN and blocks public release until step 3 above is performed.**
