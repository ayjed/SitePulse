# SitePulse Branding & Social Preview Specification

This document tracks SitePulse's visual identity and GitHub social preview specification. The original **P05-04** baseline inspected the pre-redesign `stone-*` / plain-text UI and `0`-byte `favicon.ico` placeholder. In **PR #24** (`4786c5dea01e846f18c4c6eec8d4b7d2c505b6da` -> `637703b214cf8160b05e34bd068a0f715531e040`), SitePulse implemented the redesigned visual system (`<x-sitepulse-logo>` component, `public/favicon.svg`, `public/favicon.ico`, `public/apple-touch-icon.png`, self-hosted `Inter` and `Roboto Mono` fonts via `@fontsource`, and `--sp-*` light/dark semantic CSS tokens).

## 1. Visual System Inventory (Historical P05-04 -> Current PR #24 Baseline)

- **Wordmark & icons (updated in PR #24):** Replaced the P05-04 plain text wordmark and `0`-byte `favicon.ico` placeholder with the reusable `<x-sitepulse-logo>` pulse-waveform component, `public/favicon.svg`, non-empty `public/favicon.ico` (`3,767` bytes), and `public/apple-touch-icon.png` (`6,626` bytes).
- **Typography (updated in PR #24):** Self-hosted `@fontsource/inter` and `@fontsource/roboto-mono` bundled locally in `public/build/assets/` (replacing the earlier `Instrument Sans` system stack).
- **Theme surfaces (updated in PR #24):** Semantic `--sp-*` custom properties supporting OS `prefers-color-scheme` and Windows Contrast Themes (`forced-colors`), verified under `P05-05` (`M4`–`M8`, `40` A/AA criteria accepted under M9 scope).
- **Semantic status palette:**
  - `Operational`: Emerald (`emerald-*`) with check glyph
  - `Degraded`: Amber (`amber-*`) with exclamation glyph
  - `Down`: Rose (`rose-*`) with cross glyph
  - `Down · recovering`: Sky (`sky-*`) with recovery glyph
  - `Paused`: Stone (`stone-*`) with pause glyph
  - `Not checked`: Slate (`slate-*`) with neutral glyph
- **Chart & focus accents:** Latency sparkline (`sky`) with accessible data-table alternatives, plus visible interactive keyboard focus rings across light, dark, and `forced-colors` themes.

## 2. Open-Source Brand Identity (Implemented in Code; Publication Sign-Off Pending)

- **Product Name:** SitePulse
- **Tagline:** *Know when your websites go down.*
- **Logo Mark & Palette:** Pulse-waveform `<x-sitepulse-logo>` emblem (`--sp-*` semantic tokens) paired with `Inter` UI typography and `Roboto Mono` telemetry readouts, aligned across favicons and documentation.
- **Note on repository screenshots:** Existing `docs/images/*.png` files were captured `2026-11-28` on the pre-redesign `1818532` baseline; refreshing them to match the PR #24 redesign remains open prior to `v0.1.0` publication.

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
1. Confirm final sign-off on the integrated `<x-sitepulse-logo>`, favicons, tagline (`Know when your websites go down.`), and optional `docs/images/*.png` screenshot refresh.
2. Export and upload the `1280 x 640` PNG social preview under GitHub Repository **Settings -> Social preview** (and confirm optional repository homepage metadata).
