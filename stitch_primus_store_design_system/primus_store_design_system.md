---
name: "Primus Store — Crafted Tool Design System"
description: "Technical-tactical, warm wood e-commerce and admin design system for Primus Store, an Indonesian mechanical puzzle and brain teaser retailer."
---

## Overview

Primus Store is an Indonesian e-commerce platform selling mechanical puzzles and brain teasers—speedcubes, wooden burr puzzles, gear mechanisms, and precision wooden construction sets—for children aged 6–12 (purchased by parents) and serious collectors aged 16–40.

The design language follows a **Crafted Tool** aesthetic: technical-tactical, warm wood, clear, and transparent. Every interface feels like a precision drafting instrument—clean, grid-based, and honest about structure.

- **User-App (Mobile-First):** Warm, approachable, and trustworthy for parents and collectors browsing catalog, specs, difficulty levels, and orders. Single-column below 768px, anchored by a deep navy top bar with copper accents.
- **Admin-App (Desktop-First):** Calm, cool-neutral, and data-dense for order fulfillment, inventory, and KPI tracking. Anchored by a navy left sidebar with a copper active indicator along the left edge.

### Visual Character & Strict Constraints
- **Technical Drafting Motif:** Thin blueprint-style hairlines (`1px` borders), softly rounded wood-like corners, and small copper dot accents (`4px`–`6px` circles) to mark active states or section anchors.
- **Subtle Watermarks Only:** Light, low-opacity line-art puzzle illustrations (cubes, interlocking gears, burr sticks) may appear strictly as background watermarks.
- **Forbidden:** NO glassmorphism, NO gradients, NO neon colors, NO pill-shaped buttons or badges, NO generic template clutter.

## Colors

The palette pairs warm **Copper Wood** (`#B45309`) for primary actions with **Deep Navy** (`#0F2447`) for structural authority, supported by **Technical Blue** (`#1D4ED8`) for informational and tracking elements.

- **Primary (Copper Wood `#B45309`):** Main CTA buttons, active links, active sidebar edge indicators, and focus rings. Always paired with white text (`#FFFFFF`) in light mode.
- **Secondary (Navy `#0F2447`):** Headers, top navbar, admin sidebar, and primary headings.
- **Accent (Blue `#1D4ED8`):** Informational callouts, secondary links, and shipment tracking elements.
- **User-App Neutrals (Warm):** `#F8F9FB` page background, `#EEF2F8` card/surface, `#DBE3EE` hairline borders, `#94A3B8` icons, `#475569` secondary text, `#1E293B` primary body text.
- **Admin-App Neutrals (Calm Cool):** `#F8FAFC` page background, `#F1F5F9` surface, `#E2E8F0` borders.
- **Status Badges (Dark text on pastel background):**
  - `Baru` / Info / `Dikirim`: `#1D4ED8` on `#DBEAFE`
  - `Diproses` / Warning: `#B45309` on `#FEF3C7`
  - `Siap-pickup` / `Diterima` / Paid / Success: `#166534` on `#DCFCE7`
  - Cancelled / Refunded / Error: `#991B1B` on `#FEE2E2`
- **Dark Mode (Optional Variant):** Deep slate-navy `#0F1725` background, `#151E2E` surface, `#223047` borders, `#E2E8F0` text, `#C9660A` copper, `#16325C` navy.

```yaml
colors:
  accent: "#1D4ED8"
  on-accent: "#FFFFFF"
  destructive: "#991B1B"
  on-destructive: "#FFFFFF"
  badge-info-bg: "#DBEAFE"
  badge-info-text: "#1D4ED8"
  badge-warning-bg: "#FEF3C7"
  badge-warning-text: "#B45309"
  badge-success-bg: "#DCFCE7"
  badge-success-text: "#166534"
  badge-error-bg: "#FEE2E2"
  badge-error-text: "#991B1B"
  admin-bg: "#F8FAFC"
  admin-surface: "#F1F5F9"
  admin-border: "#E2E8F0"
  light:
    primary: "#B45309"
    on-primary: "#FFFFFF"
    secondary: "#0F2447"
    on-secondary: "#FFFFFF"
    background: "#F8F9FB"
    on-background: "#1E293B"
    surface: "#EEF2F8"
    on-surface: "#1E293B"
    on-surface-muted: "#475569"
    border: "#DBE3EE"
    icon: "#94A3B8"
  dark:
    primary: "#C9660A"
    on-primary: "#0F1725"
    secondary: "#16325C"
    on-secondary: "#E2E8F0"
    background: "#0F1725"
    on-background: "#E2E8F0"
    surface: "#151E2E"
    on-surface: "#E2E8F0"
    on-surface-muted: "#94A3B8"
    border: "#223047"
    icon: "#94A3B8"
```

## Typography

**Inter** handles all interface copy, headings, labels, and descriptions. **JetBrains Mono** is strictly reserved for numerical precision: Rupiah prices (`Rp149.000`), stock counts, product weights, order numbers, and admin KPI figures (right-aligned in data tables with tabular numerals).

- **Icons:** Consistent outline style (`Material Symbols Outlined`), `1.5px`–`2px` stroke weight, always paired with a clear text label. Never use icon-only buttons without a visible label.
- **Accessibility:** Minimum `14px` body on desktop and `16px` on mobile; all text pairs maintain WCAG AA contrast (`>= 4.5:1` normal text, `>= 3:1` large text).

```yaml
typography:
  display:
    fontFamily: "Inter"
    fontSize: 32px
    fontWeight: 700
    lineHeight: 38px
    letterSpacing: -0.5px
  h1:
    fontFamily: "Inter"
    fontSize: 24px
    fontWeight: 700
    lineHeight: 30px
    letterSpacing: -0.25px
  h2:
    fontFamily: "Inter"
    fontSize: 20px
    fontWeight: 600
    lineHeight: 26px
    letterSpacing: -0.15px
  h3:
    fontFamily: "Inter"
    fontSize: 16px
    fontWeight: 600
    lineHeight: 22px
    letterSpacing: 0px
  body:
    fontFamily: "Inter"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 21px
    letterSpacing: 0px
  body-mobile:
    fontFamily: "Inter"
    fontSize: 16px
    fontWeight: 400
    lineHeight: 24px
    letterSpacing: 0px
  small:
    fontFamily: "Inter"
    fontSize: 12px
    fontWeight: 400
    lineHeight: 16px
    letterSpacing: 0.1px
  mono-kpi:
    fontFamily: "JetBrains Mono"
    fontSize: 28px
    fontWeight: 700
    lineHeight: 34px
    letterSpacing: -0.5px
  mono-price:
    fontFamily: "JetBrains Mono"
    fontSize: 16px
    fontWeight: 600
    lineHeight: 22px
    letterSpacing: 0px
  mono-code:
    fontFamily: "JetBrains Mono"
    fontSize: 13px
    fontWeight: 500
    lineHeight: 18px
    letterSpacing: 0px
```

## Layout & Spacing

A strict **4px base unit** governs all spacing (`8 / 12 / 16 / 24 / 32 / 48px`). Desktop layouts use a **12-column grid** with a **1280px max width** and **24px gutters**.

- **User-App Reflow:** Single-column stack below `768px` with `16px` page margins; multi-column product grids (`2` columns on tablet, `3`–`4` columns on desktop) above `768px`.
- **Admin-App Reflow:** Desktop-first fixed left sidebar (`240px`–`260px`) in Navy `#0F2447` with a `3px` Copper `#B45309` active edge bar, paired with a dense `1280px` fluid-capped content area.
- **Touch Targets:** Every interactive control (buttons, inputs, nav links, table row actions) maintains a minimum `44px` height/hit area.

```yaml
spacing:
  xs: 8px
  sm: 12px
  md: 16px
  lg: 24px
  xl: 32px
  2xl: 48px
```

## Elevation & Depth

Hierarchy is established primarily through **1px technical drafting borders** and **surface tonal contrast** rather than heavy drop shadows.

- **Cards & Containers:** Flat `#EEF2F8` (user-app) or `#F1F5F9` (admin-app) surfaces bounded by `1px` solid `#DBE3EE` / `#E2E8F0` hairlines, with at most a subtle navy-tinted shadow (`0 1px 2px rgba(15, 36, 71, 0.06)`).
- **Modals & Overlays:** Elevated strictly via a soft navy-tinted modal shadow (`0 12px 32px rgba(15, 36, 71, 0.14)`) and crisp `1px` border.
- **No Blur / No Glow:** Backdrop blur (glassmorphism) and colored/neon glows are strictly prohibited.

## Shapes

Corners are **softly rounded like planed hardwood**—precise and tactile, never sharp-brutalist and never pill-shaped.

- **Inputs & Status Badges:** `6px` (`sm`) — compact rounded-rectangles, never pills.
- **Buttons & Cards:** `10px` (`md`) — buttons are explicitly NOT pill-shaped.
- **Modals & Drawers:** `16px` (`lg`).
- **Avatars & Copper Dots:** `9999px` (`full`) — reserved strictly for circular user avatars and small `4px`–`6px` copper indicator dots.

```yaml
rounded:
  sm: 6px
  DEFAULT: 10px
  md: 10px
  lg: 16px
  full: 9999px
```

## Motion & Micro-interaction

Motion feels **crisp, mechanical, and calibrated**, like a precision wooden puzzle clicking into alignment.

- **Interactive States:** Button presses, focus rings (`2px` copper `#B45309`), and badge transitions settle within `120ms` using `ease-out`.
- **Overlays & Drawers:** Modals and slide-overs enter in `200ms` with a decisive deceleration curve and exit in `140ms`.
- **Restraint:** No decorative looping animations, no springy bounce, and full respect for `prefers-reduced-motion`.

```yaml
motion:
  state-change:
    duration: 120ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 200ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
  surface-exit:
    duration: 140ms
    delay: 0ms
    timingFunction: cubic-bezier(0.3, 0, 1, 1)
```

## Voice & Content Strategy

All UI copy is written in **Bahasa Indonesia**. Tone is **short, concrete, and free of fluff**—like clear assembly instructions on a quality tool.

- **Statuses (Always Nouns):** `Baru`, `Diproses`, `Siap-pickup`, `Dikirim`, `Diterima` (and `Dibatalkan` / `Refund` for error states).
- **Domain Terminology:**
  - Courier: **Primus Send**
  - Payment Methods: **QRIS**, **Transfer Bank**, **COD**
- **Currency & Numbers:** Whole Indonesian Rupiah with dot thousand separators and no space or decimals: `Rp149.000`. Stock, weight (`240 g`), and order IDs (`#PRM-2048`) use `JetBrains Mono`.
- **Action Labels:** Direct verb-object or single-word actions (`Tambah`, `Simpan Perubahan`, `Lacak Paket`, `Batal`).
- **Form Validation:** Always display a visible label above every `44px` input field and concrete red error text (`#991B1B`) directly below when invalid (e.g., `Nomor WhatsApp tidak valid`).

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Badge** → `@components/badge.html` — `badge-numeric`, `badge-dot`
- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Input Field** → `@components/input-field.html` — `input-field-text`, `input-field-icon`
- **Typography** → `@components/typography.html` — `typography-display`, `typography-body`, `typography-label`
