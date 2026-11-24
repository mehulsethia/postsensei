---
version: alpha
name: Founderos
description: |
  Founder OS presents a bold, modern operating system interface disguised as a
  marketing platform. The design exudes confidence and momentum through
  high-contrast typography, vibrant neon-lime accents, and purposeful
  whitespace. It balances minimalist layouts with striking display type—no
  decoration for decoration's sake, only purposeful visual hierarchy. The brand
  radiates energy and approachability: founder-friendly, tech-forward, and
  unafraid of bold color. The aesthetic feels like a tech product designed for
  ambitious creators, not a corporate SaaS tool.
source:
  url: "https://www.founderos.com/"
  pagesAnalyzed: 1
  extractedAt: 2026-11-24
  tokensMeasured: true
colors:
  primary: "#D4F53C"
  canvas: "#FAF9F6"
  on-primary: "#161616"
  ink: "#161616"
  body: "#2B2B28"
  muted: "#C8C6BD"
  hairline: "#E4E2D9"
  accent-1: "#5A5850"
typography:
  display-xl:
    fontFamily: "Helvetica Neue"
    fontSize: 88px
    fontWeight: 700
    lineHeight: 1
    letterSpacing: -1.8px
  display-lg:
    fontFamily: "Helvetica Neue"
    fontSize: 56px
    fontWeight: 500
    lineHeight: 1.11
    letterSpacing: -1.5px
  display-lg-2:
    fontFamily: "Helvetica Neue"
    fontSize: 56px
    fontWeight: 500
    lineHeight: 1.11
    letterSpacing: -1.4px
  display-lg-3:
    fontFamily: "Helvetica Neue"
    fontSize: 56px
    fontWeight: 500
    lineHeight: 1.11
    letterSpacing: -1px
  display-md:
    fontFamily: "Helvetica Neue"
    fontSize: 44px
    fontWeight: 500
    lineHeight: 1.18
    letterSpacing: -1px
  heading-xl:
    fontFamily: "Helvetica Neue"
    fontSize: 34px
    fontWeight: 500
    lineHeight: 1.24
    letterSpacing: -0.6px
  heading-lg:
    fontFamily: "Helvetica Neue"
    fontSize: 32px
    fontWeight: 400
    lineHeight: 1.06
    letterSpacing: 0px
  heading-md:
    fontFamily: "Helvetica Neue"
    fontSize: 30px
    fontWeight: 700
    lineHeight: 1.27
    letterSpacing: 0px
  heading-sm:
    fontFamily: "Helvetica Neue"
    fontSize: 28px
    fontWeight: 500
    lineHeight: 1.21
    letterSpacing: -0.28px
  heading-xs:
    fontFamily: "Helvetica Neue"
    fontSize: 24px
    fontWeight: 700
    lineHeight: 1.21
    letterSpacing: 0px
  heading-xs-uppercase:
    fontFamily: "Helvetica Neue"
    fontSize: 24px
    fontWeight: 700
    lineHeight: 1.25
    letterSpacing: 0.24px
    textTransform: uppercase
  body-lg:
    fontFamily: "Helvetica Neue"
    fontSize: 19px
    fontWeight: 400
    lineHeight: 1.47
    letterSpacing: 0px
  body-md:
    fontFamily: "Helvetica Neue"
    fontSize: 18px
    fontWeight: 400
    lineHeight: 1.39
    letterSpacing: 0px
  body-md-loose:
    fontFamily: "Helvetica Neue"
    fontSize: 18px
    fontWeight: 400
    lineHeight: 1.44
    letterSpacing: 0px
  body-sm:
    fontFamily: "Helvetica Neue"
    fontSize: 15px
    fontWeight: 400
    lineHeight: 1.4
    letterSpacing: 0px
  body-sm-tight:
    fontFamily: "Helvetica Neue"
    fontSize: 15px
    fontWeight: 400
    lineHeight: 1.2
    letterSpacing: 0px
  body-xs:
    fontFamily: "Helvetica Neue"
    fontSize: 13px
    fontWeight: 400
    lineHeight: 1.46
    letterSpacing: 0px
rounded:
  none: 0px
  xs: 8px
  sm: 10px
  md: 12px
  full: 9999px
spacing:
  xxs: 4px
  xs: 8px
  sm: 12px
  md: 16px
  lg: 20px
  xl: 24px
  xxl: 28px
  xxxl: 32px
  section: 36px
  band: 40px
borderWidths:
  thin: 1px
elevationStrategy: color-blocking
themes:
  derived: dark   # the other theme is the site's measured palette
  light:
    bg: "#FAF9F6"
    surface: "#F3F2EF"
    surfaceRaised: "#EAE9E6"
    text: "#161616"
    textMuted: "#2B2B28"
    border: "#E4E2D9"
    accent: "#809A08"
    accentFg: "#000000"
    focusRing: "#D4F53C"
    elevation: shadow
  dark:
    bg: "#12130B"
    surface: "#20211A"
    surfaceRaised: "#2C2D26"
    text: "#FDFFF7"
    textMuted: "#A4A59D"
    border: "#383932"
    accent: "#D4F53C"
    accentFg: "#0B0B0C"
    focusRing: "#D4F53C"
    elevation: "border+surface"
components:
  button-primary:
    textColor: "{colors.ink}"
    border: "1px solid {colors.primary}"
    height: 56px
    padding: "15px 40px 15px 40px"
    fontSize: 18px
    fontFamily: "Helvetica Neue"
    fontWeight: 600
    lineHeight: 1.33
    rounded: "{rounded.full}"
    backgroundColor: "{colors.primary}"
  button-secondary:
    textColor: "{colors.canvas}"
    border: "1px solid {colors.on-primary}"
    height: 56px
    padding: "15px 40px 15px 40px"
    fontSize: 18px
    fontFamily: "Helvetica Neue"
    fontWeight: 600
    lineHeight: 1.33
    rounded: "{rounded.full}"
    backgroundColor: "{colors.on-primary}"
  button-primary-sm:
    textColor: "{colors.ink}"
    height: 30px
    padding: "5px 18px 5px 18px"
    fontSize: 12px
    fontFamily: "Helvetica Neue"
    fontWeight: 400
    lineHeight: 1.33
    backgroundColor: "{colors.primary}"
  button-outline:
    textColor: "{colors.ink}"
    border: "1px solid {colors.primary}"
    height: 32px
    padding: "5px 14px 5px 14px"
    fontSize: 12px
    fontFamily: "Helvetica Neue"
    fontWeight: 400
    lineHeight: 1.33
    rounded: "100px 0px 0px 100px"
  link:
    textColor: "{colors.ink}"
    fontSize: 12px
    fontFamily: "Helvetica Neue"
    fontWeight: 400
    lineHeight: 1.33
  link-sm:
    textColor: "{colors.ink}"
    padding: "8px 15px 8px 15px"
    fontSize: 16px
    fontFamily: "Helvetica Neue"
    fontWeight: 500
    lineHeight: 1.06
    rounded: 99px
states:
  other-focus:
    target: other
    state: focus
    outline: none
  input-focus:
    target: input
    state: focus
    borderColor: "rgb(56, 152, 236)"
  other-hover:
    target: other
    state: hover
    opacity: 1
  link-hover:
    target: link
    state: hover
    rounded: 4px
    textDecoration: none
  button-hover:
    target: button
    state: hover
    transform: "scale3d(1.1, 1.1, 1.1)"
    rounded: 999px
  nav-hover:
    target: nav
    state: hover
    rounded: 999px
  card-hover:
    target: card
    state: hover
    backgroundColor: "rgb(255, 255, 255)"
breakpoints:
  - width: 375
    containerWidth: 335
    gridColumns: 5
    navLinksVisible: 0
    menuToggleVisible: false
    headingPx: 53
    bodyPx: 16
    sectionPaddingX: 20
  - width: 768
    containerWidth: 720
    gridColumns: 7
    navLinksVisible: 0
    menuToggleVisible: false
    headingPx: 75
    bodyPx: 18
    sectionPaddingX: 24
  - width: 1024
    containerWidth: 976
    gridColumns: 7
    navLinksVisible: 0
    menuToggleVisible: false
    headingPx: 88
    bodyPx: 18
    sectionPaddingX: 24
  - width: 1280
    containerWidth: 1232
    gridColumns: 7
    navLinksVisible: 0
    menuToggleVisible: false
    headingPx: 88
    bodyPx: 18
    sectionPaddingX: 24
  - width: 1440
    containerWidth: 1392
    gridColumns: 5
    navLinksVisible: 0
    menuToggleVisible: false
    headingPx: 88
    bodyPx: 18
    sectionPaddingX: 24
coverage:
  statesFound: 61
  gradientsFound: 0
  rolesUnassigned: 1
  archetypesUnnamed: 0
  archetypesDetected: 0
  responsiveMeasured: true
  stylesheetsBlocked: true
  semanticRampDeclared: false
---

# Design System Inspired by Founder OS

## 1. Visual Theme & Atmosphere

Founder OS presents a bold, modern operating system interface disguised as a marketing platform. The design exudes confidence and momentum through high-contrast typography, vibrant neon-lime accents, and purposeful whitespace. It balances minimalist layouts with striking display type—no decoration for decoration's sake, only purposeful visual hierarchy. The brand radiates energy and approachability: founder-friendly, tech-forward, and unafraid of bold color. The aesthetic feels like a tech product designed for ambitious creators, not a corporate SaaS tool.

**Key Characteristics**
- Bold, tight negative letter-spacing on display sizes creates visual tension and forward momentum
- Neon lime (`{colors.primary}` — `#D4F53C`) used sparingly for critical CTAs and brand moments, ensuring maximum impact
- Generous whitespace allows breathing room between sections and reinforces premium positioning
- Pill-shaped buttons (`{rounded.full}` — 9999px) signal interactivity and approachability
- High-contrast text: deep blacks and grays on cream canvas create crisp readability
- Motion on hover: subtle scale transforms and color transitions maintain engagement without distraction

## 2. Color Palette & Roles

### Primary
- **Primary / Brand** (`{colors.primary}` — `#D4F53C`): Core brand accent driving all primary CTAs, hover states, and hero highlight bands. Neon lime that pops against neutral backgrounds. Use sparingly to maintain impact.

### Neutral Scale
- **Canvas** (`{colors.canvas}` — `#FAF9F6`): Default page background; warm off-white providing subtle warmth and reducing glare while maintaining pristine minimalism.
- **On Primary** (`{colors.on-primary}` — `#161616`): Deep charcoal used for headings and all label text applied over brand surfaces (buttons, highlighted sections). Ensures maximum contrast and readability.
- **Body** (`{colors.body}` — `#2B2B28`): Primary body copy color; slightly warmer than pure black to reduce eye strain while maintaining legibility.
- **Muted** (`{colors.muted}` — `#C8C6BD`): Secondary and tertiary text; captions, helper text, metadata. Recedes visually while remaining readable.
- **Hairline** (`{colors.hairline}` — `#E4E2D9`): 1px borders, dividers, and subtle separators. Nearly invisible at distance but provides structure on close inspection.

### Accent / Decorative
- **Accent (Decorative)** (`{colors.accent-1}` — `#5A5850`): Warm taupe with no assigned role; used in isolated decorative or illustrative contexts only. Do not apply as a semantic color in interface text or interaction states.

## 3. Typography Rules

### Font Family
**Primary:** Helvetica Neue, Helvetica, Arial, sans-serif

All type rendered in Helvetica Neue without fallback weights or optical sizing. The system uses a narrow weight palette (400, 500, 600, 700) to maintain consistency and load speed.

### Hierarchy

| Role | Font | Size | Weight | Line Height | Letter Spacing | Notes |
|---|---|---|---|---|---|---|
| Display XL | Helvetica Neue | 88px | 700 | 1.0 | -1.8px | Hero headlines; maximum impact |
| Display Large | Helvetica Neue | 56px | 500 | 1.11 | -1.5px | Major section headers; alt variants at -1.4px and -1.0px |
| Display Medium | Helvetica Neue | 44px | 500 | 1.18 | -1.0px | Secondary display; medium emphasis |
| Heading XL | Helvetica Neue | 34px | 500 | 1.24 | -0.6px | Large content headings |
| Heading Large | Helvetica Neue | 32px | 400 | 1.06 | 0px | Standard large heading |
| Heading Medium | Helvetica Neue | 30px | 700 | 1.27 | 0px | Subsection headers; bold weight |
| Heading Small | Helvetica Neue | 28px | 500 | 1.21 | -0.28px | Card titles; subtle negative spacing |
| Heading XS | Helvetica Neue | 24px | 700 | 1.21 | 0px | Label headers; uppercase variant at +0.24px letter-spacing |
| Body Large | Helvetica Neue | 19px | 400 | 1.47 | 0px | Feature copy; long-form content |
| Body Medium | Helvetica Neue | 18px | 400 | 1.39–1.44 | 0px | Standard body; loose variant at 1.44 line-height |
| Body Small | Helvetica Neue | 15px | 400 | 1.2–1.4 | 0px | Navigation, supplementary text; tight variant at 1.2 line-height |
| Body XS | Helvetica Neue | 13px | 400 | 1.46 | 0px | Captions; metadata; fine print |

### Principles
- **Negative letter-spacing on display sizes** (-1.8px to -0.28px) is a core brand trait creating visual density and forward momentum at large scales
- **Weight hierarchy**, not size alone, establishes visual priority: 700-weight headings punch harder than 500-weight displays of similar size
- **Line-height locks** (1.0, 1.11, 1.2–1.47) ensure grid alignment and reading rhythm; no fractional values
- **Body copy** at 18px (`{typography.body-md}`) is the standard reading size; smaller type (15px and below) reserved for secondary context
- **All caps** applied only to small labels (`{typography.heading-xs-uppercase}`) with +0.24px tracking to maintain letter spacing clarity

## 4. Component Stylings

### Buttons

#### Primary Button
- **Background:** `{colors.primary}` (`#D4F53C`)
- **Text Color:** `{colors.on-primary}` (`#161616`)
- **Font:** Helvetica Neue, 18px, weight 600, line-height 24px
- **Padding:** 15px 40px
- **Border:** 1px solid `#D4F53C`
- **Border Radius:** `{rounded.full}` (9999px)
- **Width:** 180px
- **Height:** 56px
- **Hover State:** Scale 1.1, maintain `{colors.primary}` background and text; border remains `#D4F53C`

#### Secondary Button
- **Background:** `{colors.on-primary}` (`#161616`)
- **Text Color:** `{colors.canvas}` (`#FAF9F6`)
- **Font:** Helvetica Neue, 18px, weight 600, line-height 24px
- **Padding:** 15px 40px
- **Border:** 1px solid `#161616`
- **Border Radius:** `{rounded.full}` (9999px)
- **Width:** 180px
- **Height:** 56px
- **Hover State:** Scale 1.1; border changes to `{colors.primary}`

#### Small Primary Button (Outline Variant)
- **Background:** Transparent
- **Text Color:** `{colors.on-primary}` (`#161616`)
- **Font:** Helvetica Neue, 12px, weight 400, line-height 16px
- **Padding:** 5px 14px
- **Border:** 1px solid `{colors.primary}` (`#D4F53C`)
- **Border Radius:** 100px 0px 0px 100px (asymmetric pill)
- **Height:** 32px
- **Hover State:** Text color changes to `{colors.primary}`

#### Small Primary Button (Filled Variant)
- **Background:** `{colors.primary}` (`#D4F53C`)
- **Text Color:** `{colors.on-primary}` (`#161616`)
- **Font:** Helvetica Neue, 12px, weight 400, line-height 16px
- **Padding:** 5px 18px
- **Border:** None
- **Border Radius:** 0px 100px 100px 0px (asymmetric pill, inverse of outline)
- **Height:** 30px
- **Width:** 195px

### Links

#### Default Link
- **Text Color:** `{colors.on-primary}` (`#161616`)
- **Font:** Helvetica Neue, 12px, weight 400, line-height 16px
- **Background:** Transparent
- **Padding:** 0px
- **Border:** None
- **Hover State:** Underline applied; text color remains `#161616`; no background tint

#### Small Link (Pill Style)
- **Text Color:** `{colors.on-primary}` (`#161616`)
- **Font:** Helvetica Neue, 16px, weight 500, line-height 17px
- **Background:** Transparent
- **Padding:** 8px 15px
- **Border:** None
- **Border Radius:** 99px (soft pill)
- **Hover State:** Background becomes `{colors.primary}` (`#D4F53C`); text remains `#161616`

### Cards & Containers

#### Standard Card
- **Background:** `{colors.canvas}` (`#FAF9F6`)
- **Border:** 1px solid `{colors.hairline}` (`#E4E2D9`)
- **Border Radius:** `{rounded.md}` (12px)
- **Padding:** Variable by content; typically `{spacing.xl}` (24px) or `{spacing.band}` (40px)
- **Shadow:** None (flat design)
- **Hover State:** Box-shadow emerges with lime tint: `rgba(212, 245, 60, 0.3) 0px 0px 0px 1px, rgba(212, 245, 60, 0.08) 0px 8px 32px`; content lifts via `translateY(-2px)`

#### Full-Width Hero Band
- **Background:** `{colors.primary}` (`#D4F53C`)
- **Border Radius:** `{rounded.md}` (12px)
- **Padding:** `{spacing.band}` (40px) or `{spacing.xxxl}` (32px) depending on content
- **Text Color:** `{colors.on-primary}` (`#161616`)
- **Shadow:** None
- **Hover State (if interactive):** No visible state; band remains static unless wrapping a button

### Inputs & Forms

#### Text Input (Focus State)
- **Border:** 1px solid `rgba(0, 0, 0, 0.05)` on focus
- **Border Radius:** `{rounded.xs}` (8px)
- **Background:** `{colors.canvas}` (`#FAF9F6`) or white depending on context
- **Text Color:** `{colors.on-primary}` (`#161616`)
- **Font:** Helvetica Neue, `{typography.body-sm}` (15px), weight 400
- **Focus Outline:** None; focus indicated by border color shift and 1px border appearance
- **Focus Box Shadow:** None in standard state; some variants show `rgb(56, 152, 236)` border on focus (observed but not part of brand palette)

### Navigation

#### Navigation Links
- **Text Color:** `{colors.on-primary}` (`#161616`)
- **Font:** Helvetica Neue, `{typography.body-sm}` (15px), weight 400–500
- **Background:** Transparent
- **Padding:** `{spacing.sm}` (12px) to `{spacing.md}` (16px)
- **Border Radius:** 99px (pill style)
- **Hover State:** Background becomes `{colors.primary}` (`#D4F53C`); text remains `#161616`; border-radius maintained at 99px

## 5. Layout Principles

### Spacing System

Base unit: `{spacing.xs}` = 8px

**Scale in use:**
- **Micro:** `{spacing.xxs}` (4px), `{spacing.xs}` (8px) — gaps between inline elements, tight list spacing
- **Small:** `{spacing.sm}` (12px), `{spacing.md}` (16px) — component padding, section gutters
- **Medium:** `{spacing.lg}` (20px), `{spacing.xl}` (24px) — card padding, subsection spacing
- **Large:** `{spacing.xxl}` (28px), `{spacing.xxxl}` (32px) — section breaks, major padding
- **Extra Large:** `{spacing.section}` (36px), `{spacing.band}` (40px) — full-width band padding, page-level breathing room

### Grid & Container

**Max Content Width:** Responsive; measured as 1392px at 1440px viewport

**Column Strategy:**
- 5 columns at 375px (mobile)
- 7 columns at 768px–1280px (tablet and desktop)
- 5 columns at 1440px (wide desktop, re-grouped)

**Section Padding (Horizontal):**
- 20px at 375px viewport
- 24px at 768px and above

**Container Column Width:**
- 335px at 375px
- 720px at 768px
- 976px at 1024px
- 1232px at 1280px
- 1392px at 1440px

Containers are centered with symmetric horizontal padding derived from viewport width minus content column width, divided by two.

### Whitespace Philosophy

The design embraces aggressive whitespace as a premium cue. Full-width sections (hero bands, feature blocks) are surrounded by breathing room rather than packed edge-to-edge. Between major content groups (hero, comparison, results, trust footer), `{spacing.band}` (40px) or greater vertical space separates them. This creates rhythm and prevents cognitive overload. Cards and components stay loose within their containers; no cramped layouts.

### Border Radius Scale

- **Sharp** (`{rounded.none}` — 0px): Images and full-bleed graphics; no radius
- **Extra Small** (`{rounded.xs}` — 8px): Input fields, small form elements
- **Small** (`{rounded.sm}` — 10px): Minor components and accents (badge pairs, secondary cards)
- **Medium** (`{rounded.md}` — 12px): Standard cards, containers, hero bands
- **Pill** (`{rounded.full}` — 9999px): Buttons, navigation pills, prominent CTAs, asymmetric button pairs

### Border Widths

- **Thin** (1px): Hairline borders on cards, dividers, and button outlines. Used for all interactive and container borders in this system.

## 6. Depth & Elevation

| Level | Treatment | Use |
|---|---|---|
| Flat | No shadow | Cards at rest, buttons at rest, all static text |
| Lift | Box-shadow: `rgba(212, 245, 60, 0.3) 0px 0px 0px 1px, rgba(212, 245, 60, 0.08) 0px 8px 32px`; transform: `translateY(-2px)` | Card hover state; interactive containers on interaction |
| Interactive Hover | Scale: 1.1; border or background highlight | Button hover, navigation link hover |

**Shadow Philosophy:** The design system uses color-blocking and motion rather than deep shadows. The only declared shadow is on card hover, where a lime tint and micro-lift (`translateY(-2px)`) signal interactivity. No drop shadows exist for static content. This keeps the design flat, modern, and focused on color and typography as depth cues.

### Opacity Levels

- **Full** (1.0 — 100%): Default state for all interactive and static elements
- **Hover Transparency** (0.80 — 80%): Applied to some hover states to indicate disabled or muted interaction; exact usage context varies by component

### Z-index / Layering

- **Base Layer** (z-index: 1, 2, 3): Static page content, cards, standard components
- **Dropdown / Overlay** (z-index: 50, 51): Navigation dropdowns, popovers
- **Modal** (z-index: 9989, 9999): Dialog boxes, full-screen overlays
- **Toast / Alert** (z-index: 2147483647): Notifications, temporary messages; highest stacking context

## 7. Do's and Don'ts

### Do
- **Use `{colors.primary}` (`#D4F53C`) sparingly** for critical CTAs, hover states, and hero accents only. It is powerful; overuse dilutes impact.
- **Maintain tight negative letter-spacing on display sizes** (-1.8px to -0.28px); this is a core visual signature of the brand.
- **Stack sections with `{spacing.band}` (40px) or greater vertical whitespace** between major content blocks to establish rhythm and prevent cognitive overload.
- **Apply pill-shaped borders (`{rounded.full}` — 9999px) to all primary buttons and CTAs** for consistency and approachability.
- **Use `{typography.body-md}` (18px) as the standard body copy size** for maximum readability and comfortable reading flow.
- **Implement card hover effects with lime box-shadow and subtle lift** (`translateY(-2px)`) to signal interactivity without heavy shadows.
- **Keep input borders at 1px** (`{colors.hairline}` on default; `rgba(0, 0, 0, 0.05)` on focus for visual feedback).
- **Restrict font weights to 400 (regular), 500 (medium), 600 (semi-bold), and 700 (bold)** for a cohesive, controlled aesthetic.

### Don't
- **Don't use drop shadows or multi-level elevation shadows**; the system is flat. Use color and motion instead.
- **Don't apply `{colors.primary}` to body text or secondary elements**; reserve it for interactive moments and brand moments only.
- **Don't round corners below `{rounded.xs}` (8px) on interactive elements**; the brand favors generous curves (8px minimum, 9999px for buttons).
- **Don't set font weights outside the core palette** (400, 500, 600, 700); thinner or bolder weights break brand consistency.
- **Don't use positive letter-spacing on display sizes**; negative or zero spacing is the brand norm.
- **Don't add decorative shadows or glows** beyond the single card-hover effect; flatness is intentional.
- **Don't compress whitespace aggressively**; generous padding and margins reinforce premium positioning.
- **Don't apply semantic colors (error red, success green, warning orange)** as none are declared by the brand; stick to the neutral and primary palette.
- **Don't use the decorative accent color (`{colors.accent-1}` — `#5A5850`) in interface text or buttons**; it is reserved for illustration only.

## 8. Responsive Behavior

### Breakpoints

| Breakpoint | Viewport Width | Key Changes |
|---|---|---|
| Mobile | 375px | Display XL: 53px; Body: 16px; Section padding: 20px; 5 columns; content column: 335px |
| Tablet | 768px | Display XL: 75px; Body: 18px; Section padding: 24px; 7 columns; content column: 720px |
| Desktop | 1024px | Display XL: 88px; Body: 18px; Section padding: 24px; 7 columns; content column: 976px |
| Large Desktop | 1280px | Display XL: 88px; Body: 18px; Section padding: 24px; 7 columns; content column: 1232px |
| Extra Large | 1440px | Display XL: 88px; Body: 18px; Section padding: 24px; 5 columns (re-grouped); content column: 1392px |

**Navigation:** Visible link count remains 0 across all breakpoints in the analyzed page; no hamburger menu toggle observed.

### Touch Targets

Minimum touch target size: 56px (height of primary button). Navigation links and interactive elements should measure at least 44px in height and 44px in width for comfortable touch interaction. Small buttons (30–32px height) are acceptable for secondary actions but should not be used for primary CTAs on touch devices.

### Collapsing Strategy

- **Typography:** Display sizes scale down on mobile (`{typography.display-xl}` from 88px to 53px); body text remains readable at 16px minimum
- **Containers:** Max content width compresses proportionally; horizontal padding increases on small screens to prevent cramping (`{spacing.section}` to `{spacing.band}`)
- **Components:** Button width remains fixed at 180px for primary actions; text size reduces slightly on mobile but maintains 56px height for touch comfort
- **Sections:** Full-width bands (hero, feature blocks) adapt padding internally but maintain background color and text hierarchy
- **Imagery:** No explicit guidance extracted; treated as 100% width within container constraints

## 9. Agent Prompt Guide

### Quick Color Reference

- **Primary CTA / Brand Accent:** Lime (`{colors.primary}` — `#D4F53C`)
- **Page Background / Canvas:** Off-white (`{colors.canvas}` — `#FAF9F6`)
- **Heading / Label Text:** Deep charcoal (`{colors.on-primary}` — `#161616`)
- **Body Copy:** Warm gray (`{colors.body}` — `#2B2B28`)
- **Secondary / Muted Text:** Light taupe (`{colors.muted}` — `#C8C6BD`)
- **Borders / Dividers:** Hairline taupe (`{colors.hairline}` — `#E4E2D9`)
- **Decorative Accent (Illustration Only):** Warm taupe (`{colors.accent-1}` — `#5A5850`)

### Iteration Guide

1. **All primary CTAs use `{colors.primary}` with pill border-radius (`{rounded.full}` — 9999px), no shadows**, and hover scale of 1.1.
2. **Display headings apply tight negative letter-spacing** (-1.8px for 88px, -1.5px for 56px, etc.); never set letter-spacing to 0 on display sizes.
3. **Body copy defaults to `{typography.body-md}` (18px, weight 400, line-height 1.39)** unless explicitly marked as small or caption.
4. **Card hover states add lime box-shadow with 1px outer ring and 8px blur, plus micro-lift of `translateY(-2px)`; no scale transform on cards**.
5. **Navigation links and small interactive elements use `{rounded.full}` (9999px) border-radius for pill shapes**.
6. **Sections are separated by `{spacing.band}` (40px) or greater vertical whitespace** between major content blocks.
7. **Input focus states shift border color to `rgba(0, 0, 0, 0.05)` with 1px stroke and 8px radius; no outline or box-shadow glow**.
8. **All buttons, links, and interactive text maintain `{colors.on-primary}` or `{colors.primary}` for text; never use `{colors.body}` for interactive elements**.
9. **Secondary buttons have dark background (`{colors.on-primary}` — `#161616`) with light text; hover border changes to `{colors.primary}`**.
10. **Asymmetric border-radius on small button pairs** (outline: 100px 0px 0px 100px; filled: 0px 100px 100px 0px) creates a visually unified set.

## 10. Known Gaps

- **No explicit interaction states for disabled buttons or inputs:** The extraction records no CSS for disabled state; apply opacity 0.5 or grayscale as a fallback if needed.
- **No semantic status colors (error, success, warning):** The site does not expose error red, success green, or warning orange. Use `{colors.primary}` for positive actions and `{colors.body}` for neutral messaging only.
- **No dark mode or theme variants:** The extraction captures one theme only. Light mode is assumed; dark mode behavior is not defined.
- **No gradients or mesh backgrounds:** The design is flat; all fills are solid colors only.
- **No image corner radius data:** Images were measured with `{rounded.none}` (0px); image treatment (whether full-bleed or rounded) must be inferred from context.
- **Limited elevation ladder:** Only one shadow definition observed (card hover). No progressive shadow scale; depth is primarily achieved through color-blocking and motion.
- **One decorative color without assigned role:** `{colors.accent-1}` (`#5A5850`) appears in isolation; exact usage context beyond "decorative" cannot be confirmed without reviewing every component instance.
- **No opacity / transparency rules beyond 80%:** Opacity observed only in hover states; no defined transparency tiers for disabled, overlay, or background treatment.
- **Touch interaction details inferred, not extracted:** No swipe, long-press, or multi-touch behaviors were detected; standard button and link interactions assumed.
- **Single page analyzed:** Only the homepage captured; surfaces behind authentication, account dashboards, or other pages may follow different patterns.
- **Responsive breakpoint names inferred from measured values:** Exact breakpoint logic (whether mobile-first or desktop-first) cannot be confirmed from measurements alone; breakpoints are purely descriptive of observed size changes.