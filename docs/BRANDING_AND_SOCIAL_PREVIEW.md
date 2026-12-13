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

## 2. Open-Source Brand Identity

- **Product Name:** SitePulse
- **Tagline:** *Know when your websites go down.*
- **Logo Mark & Palette:** Pulse-waveform `<x-sitepulse-logo>` emblem (`--sp-*` semantic tokens) paired with `Inter` UI typography and `Roboto Mono` telemetry readouts, aligned across favicons and documentation.
- **Repository screenshots:** All five PNG files under [`docs/images/`](images/) (`dashboard-desktop.png`, `dashboard-dark.png`, `dashboard-mobile.png`, `monitor-detail-uptime-latency.png`, `monitor-incidents-checks.png`) were refreshed from the redesigned application using isolated synthetic fixture data (`*.acme.example.test`).

## 3. GitHub Social Preview Asset (`1280 x 640`)

Generated as a flat, high-contrast PNG ([`docs/images/social-preview.png`](images/social-preview.png), `1280 x 640 px`, `92,882` bytes / under GitHub's `1 MB` limit) embedding the official `<x-sitepulse-logo>` SVG mark, self-hosted `Inter` / `Roboto Mono` typography, and the refreshed desktop dashboard screenshot for upload under GitHub **Repository Settings -> General -> Social preview**:

| Property | Specification |
|---|---|
| **Repository asset** | [`docs/images/social-preview.png`](images/social-preview.png) |
| **Canvas size & weight** | `1280 x 640 px` (`2:1` aspect ratio, `90.7 KiB` PNG `< 1 MB`) |
| **Safe margin** | `56 px` inset on all four edges (`1168 x 528 px` active content zone) so GitHub card thumbnails never clip logos or text |
| **Background & surface** | Flat Midnight Slate (`#0F172A`) with crisp `#1E293B` / `#334155` borders (zero gradients or glass effects) |
| **Left column** | 1. Pulse waveform SVG logo (`#10B981`) + `SitePulse` wordmark (`Inter` Bold `#F8FAFC`)<br>2. `#10B981` accent bar + tagline (*"Know when your websites go down."*)<br>3. Supporting description: *"Self-hosted website monitoring."*<br>4. Flat badge (`Open Source · MIT License`) and repository URL (`github.com/ayjed/SitePulse`) |
| **Right column** | Clean flat browser window frame (`1px` `#334155` border) embedding [`docs/images/dashboard-desktop.png`](images/dashboard-desktop.png) |
| **Accessibility check** | Maintainer contrast `>= 4.5:1` (`#F8FAFC`/`#CBD5E1`/`#34D399` against `#0F172A`) |

## 4. Upload & Verification Procedure

1. Leave GitHub repository `homepage` unset (`null`).
2. Upload [`docs/images/social-preview.png`](images/social-preview.png) under GitHub **Repository Settings -> General -> Social preview** -> **Edit** -> **Upload an image...** unless already verified uploaded by the maintainer.
