# SitePulse Branding & Social Preview Specification

This document records the existing SitePulse UI visual tokens verified during **P05-04** alongside the proposed open-source branding and GitHub social preview specification for maintainer approval. No production UI templates, colors, or `public/favicon.ico` (`0` bytes placeholder) were altered in P05-04.

## 1. Existing Approved UI Visual Inventory

Inspected across `resources/css/app.css`, `resources/views/layouts/app.blade.php`, `resources/views/partials/owner-header.blade.php`, `resources/views/components/monitor-status-badge.blade.php`, `resources/views/components/monitor-latency-chart.blade.php`, and `app/Enums/MonitorStatus.php`:

- **Wordmark & icon:** Header displays a plain text wordmark (`SitePulse`). `public/favicon.ico` is currently a `0`-byte placeholder file.
- **Typography:** `Instrument Sans`, `ui-sans-serif`, `system-ui`, `sans-serif`.
- **Theme surfaces:** Light mode (`stone-50` canvas, `white` panels, `stone-200` borders, `stone-900` primary text); automatic dark mode via OS color scheme (`stone-950` canvas, `stone-900` panels, `stone-800` borders, `stone-100` primary text).
- **Semantic status palette:**
  - `Operational`: Emerald (`emerald-*`) with check glyph
  - `Degraded`: Amber (`amber-*`) with exclamation glyph
  - `Down`: Rose (`rose-*`) with cross glyph
  - `Down · recovering`: Sky (`sky-*`) with recovery glyph
  - `Paused`: Stone (`stone-*`) with pause glyph
  - `Not checked`: Slate (`slate-*`) with neutral glyph
- **Chart & focus accents:** Latency sparkline uses `sky` (`dark:stroke-sky-300`); interactive focus rings use `#2563eb`.

## 2. Proposed Brand Identity (Maintainer Approval Pending)

- **Product Name:** SitePulse
- **Tagline:** *Know when your websites go down.*
- **Logo Mark Concept:** Minimal geometric pulse waveform (crisp 2 px stroke heartbeat inflection) paired with the `SitePulse` wordmark in `Instrument Sans` SemiBold, scalable cleanly to `16x16` (`favicon.ico`), `32x32` header badge, `180x180` Apple touch icon, and `512x512` SVG/PNG emblem.
- **Aligned Brand Palette:**
  - **Pulse Green (Primary):** `#10B981` (`emerald-500`) / `#059669` (`emerald-600`) — matches the existing `Operational` semantic token.
  - **Midnight Slate (Primary Dark Surface):** `#0F172A` / `#1C1917` (`stone-900`) — pairs cleanly with existing `stone-950`/`stone-900` dark surfaces.
  - **Canvas Off-White (Light Surface):** `#FAFAF9` (`stone-50`) with `#E7E5E4` (`stone-200`) hairlines.
  - **Incident Alert Accent:** `#E11D48` (`rose-600`) and `#D97706` (`amber-600`) — consistent with `Down` and `Degraded` badges.

## 3. GitHub Social Preview Specification (`1280 x 640`)

Prepared as a Figma-ready design specification for export (`PNG`, under `1 MB`) and manual maintainer upload under GitHub **Repository Settings -> General -> Social preview** once approved:

| Property | Specification |
|---|---|
| **Canvas size** | `1280 x 640 px` (`2:1` aspect ratio, exported `1x` PNG `< 1 MB`) |
| **Safe margin** | `56 px` inset on all four edges (`1168 x 528 px` active content zone) so GitHub card thumbnails never clip logos or text |
| **Background** | Deep Midnight Slate (`#0F172A`) with subtle `1px` `#1E293B` coordinate grid (`4%` opacity) and soft `#10B981` radial glow behind the right preview card |
| **Left column (`x: 56..600`)** | 1. Pulse waveform icon (`48x48`, `#10B981`) + `SitePulse` wordmark (`44px` Instrument Sans Bold, `#F8FAFC`)<br>2. Tagline (`32px` Instrument Sans SemiBold, `#E2E8F0`): *"Know when your websites go down."*<br>3. Subcopy (`20px`, `#94A3B8`): *"Lightweight, self-hosted website uptime & outage alerting."*<br>4. Metadata pill (`16px` Mono, `#34D399` border `#10B981/30`): `PHP 8.3/8.4 · Laravel · Livewire · SQLite / MySQL` |
| **Right column (`x: 632..1224`)** | Framed browser window (`border-radius: 16px`, `1px` `#334155` stroke, soft drop shadow) embedding `docs/images/dashboard-dark.png` or `docs/images/dashboard-desktop.png` cropped cleanly to show the monitor status cards and latency sparkline |
| **Accessibility check** | Maintain `>= 4.5:1` contrast between `#F8FAFC`/`#E2E8F0` text and `#0F172A` surface |

## 4. Next Action Required

Before publishing a tagged release (`P05-06` / `P05-07`):
1. Confirm approval of the pulse waveform logo, color tokens, and tagline (`Know when your websites go down.`).
2. Render and replace `public/favicon.ico` and header brand icon if desired (separate UI change), and upload the exported `1280 x 640` PNG to GitHub Repository **Settings -> Social preview**.
