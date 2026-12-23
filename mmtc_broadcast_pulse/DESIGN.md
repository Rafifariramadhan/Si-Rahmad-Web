---
name: MMTC Broadcast Pulse
colors:
  surface: '#f8f9ff'
  surface-dim: '#ccdbf4'
  surface-bright: '#f8f9ff'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#eff4ff'
  surface-container: '#e6eeff'
  surface-container-high: '#dde9ff'
  surface-container-highest: '#d5e3fd'
  on-surface: '#0d1c2f'
  on-surface-variant: '#5c3f40'
  inverse-surface: '#233144'
  inverse-on-surface: '#ebf1ff'
  outline: '#906f70'
  outline-variant: '#e5bdbe'
  surface-tint: '#be0037'
  primary: '#b80035'
  on-primary: '#ffffff'
  primary-container: '#e11d48'
  on-primary-container: '#fffaf9'
  inverse-primary: '#ffb3b6'
  secondary: '#565e74'
  on-secondary: '#ffffff'
  secondary-container: '#dae2fd'
  on-secondary-container: '#5c647a'
  tertiary: '#815100'
  on-tertiary: '#ffffff'
  tertiary-container: '#a36700'
  on-tertiary-container: '#fffaf9'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#ffdada'
  primary-fixed-dim: '#ffb3b6'
  on-primary-fixed: '#40000c'
  on-primary-fixed-variant: '#920028'
  secondary-fixed: '#dae2fd'
  secondary-fixed-dim: '#bec6e0'
  on-secondary-fixed: '#131b2e'
  on-secondary-fixed-variant: '#3f465c'
  tertiary-fixed: '#ffddb8'
  tertiary-fixed-dim: '#ffb95f'
  on-tertiary-fixed: '#2a1700'
  on-tertiary-fixed-variant: '#653e00'
  background: '#f8f9ff'
  on-background: '#0d1c2f'
  surface-variant: '#d5e3fd'
typography:
  headline-xl:
    fontFamily: Plus Jakarta Sans
    fontSize: 36px
    fontWeight: '800'
    lineHeight: 44px
    letterSpacing: -0.03em
  headline-xl-mobile:
    fontFamily: Plus Jakarta Sans
    fontSize: 28px
    fontWeight: '800'
    lineHeight: 34px
    letterSpacing: -0.02em
  headline-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 28px
    fontWeight: '700'
    lineHeight: 36px
    letterSpacing: -0.02em
  headline-lg-mobile:
    fontFamily: Plus Jakarta Sans
    fontSize: 22px
    fontWeight: '700'
    lineHeight: 28px
    letterSpacing: -0.01em
  headline-md:
    fontFamily: Plus Jakarta Sans
    fontSize: 20px
    fontWeight: '700'
    lineHeight: 26px
    letterSpacing: -0.01em
  title-sm:
    fontFamily: Plus Jakarta Sans
    fontSize: 16px
    fontWeight: '600'
    lineHeight: 22px
    letterSpacing: 0em
  body-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 16px
    fontWeight: '400'
    lineHeight: 24px
    letterSpacing: 0em
  body-md:
    fontFamily: Plus Jakarta Sans
    fontSize: 14px
    fontWeight: '400'
    lineHeight: 20px
    letterSpacing: 0em
  body-sm:
    fontFamily: Plus Jakarta Sans
    fontSize: 12px
    fontWeight: '400'
    lineHeight: 16px
    letterSpacing: 0.01em
  label-lg:
    fontFamily: Inter
    fontSize: 14px
    fontWeight: '600'
    lineHeight: 18px
    letterSpacing: 0.02em
  label-md:
    fontFamily: Inter
    fontSize: 11px
    fontWeight: '700'
    lineHeight: 14px
    letterSpacing: 0.05em
  label-numeric:
    fontFamily: Inter
    fontSize: 13px
    fontWeight: '700'
    lineHeight: 16px
    letterSpacing: 0.04em
rounded:
  sm: 0.25rem
  DEFAULT: 0.5rem
  md: 0.75rem
  lg: 1rem
  xl: 1.5rem
  full: 9999px
spacing:
  gutter: 1rem
  gutter-compact: 0.5rem
  margin: 1rem
  margin-expanded: 1.5rem
  space-xs: 0.25rem
  space-sm: 0.5rem
  space-md: 0.75rem
  space-lg: 1rem
  space-xl: 1.5rem
---

## Brand & Style

This design system establishes a high-energy collegiate broadcast aesthetic merged with clean, utilitarian asset-tracking pragmatism. Built specifically for a dual-purpose mobile environment—live campus radio broadcasting and equipment inventory management—the interface projects immediacy, dynamic audio culture, and strict operational clarity.

### Personality & Tone
- **Urgent & Live:** Reflects real-time streaming, broadcast cues, and time-bound inventory checkouts with luminous status signifiers and focused telemetry.
- **Academic Precision:** Balances campus vitality with dependable equipment logistics, clear chain-of-custody markers, and zero-ambiguity workflows.
- **Intelligent & Responsive:** Features an integrated AI Agent persona that feels integrated, assistive, and technically adept rather than purely ornamental.

### Design Direction
The interface utilizes an **editorial broadcast modernism** direction: high-density typography, deep slate scaffolding, elevated card panels, and high-visibility chromatic status indicators inspired by on-air studio hardware tally lights and broadcast production switchers.

## Colors

The palette derives from physical broadcast hardware, live warning indicators, and clean digital administration boards.

### Palette Architecture
- **Primary Broadcast Red (`#E11D48`):** The definitive on-air beacon. Used strictly for critical studio actions, active live recording states, primary call-to-action triggers, and audio player scrub highlights.
- **Deep Slate Canvas (`#0F172A`):** The primary grounding structure for bottom navigation, mini-players, top studio banners, and modal sheets, giving the interface a professional control-room presence.
- **Electric Amber (`#F59E0B`):** Conveys warm radio frequency energy and operational states in flux (pending requests, items currently checked out, cue status).
- **AI Agent Accent (`#6366F1`):** A dedicated indigo tone isolating the automated assistant's interface elements, system chat bubbles, and predictive booking suggestions from manual studio workflows.
- **Studio Status Accents:**
  - **Live / Rejected (`#EF4444`):** Active transmission indicators and declined equipment authorizations.
  - **Available / Approved (`#10B981`):** Ready-for-checkout gear status and confirmed studio time slots.

### Application Rules
1. Background default is `#F8FAFC`, providing contrast against elevated white surfaces (`#FFFFFF`) and dark slate media docks (`#0F172A`).
2. The primary crimson (`#E11D48`) must never be used for generic informative badges to preserve its psychological signal for "Live" states and direct transactional actions.

## Typography

Typography prioritizes fast visual parsing in mobile studio settings. The system pairs Plus Jakarta Sans for welcoming yet structured display and editorial hierarchy, with Inter for tabular data, technical inventory SKU tags, and timecode readouts.

### Usage Standards
- **Numerical Regularity:** Equipment serial codes, live broadcast countdowns, and return dates must use `label-numeric` set with tabular number alignment (`tnum`).
- **Metadata Uppercase:** Category chips, equipment health states, and frequency badges (`FM 107.5`, `ON AIR`, `AI VERIFIED`) utilize `label-md` in uppercase with subtle letter-spacing for clean separation from standard conversational text.
- **Hierarchy Separation:** Conversational AI prompts and responses adhere to `body-md` to remain distinct from formal equipment specification fields.

## Layout & Spacing

The layout is built upon an 8pt dynamic fluid grid designed for standard mobile viewport widths (360px to 430px), scaling upward into tablet presentation displays.

### Layout Rules
- **Canvas Boundaries:** Screen horizontal gutters rely on `margin` (16px) on compact handhelds, stretching to `margin-expanded` (24px) on mini-tablets and landscape control terminals.
- **Card-Level Spacing:** Nested equipment details use `space-md` (12px) internal gaps, while major operational cards (On-Air Deck, Current Checkouts) use `space-lg` (16px) margins.
- **Dual-Mode Bottom Insets:** The layout accounts for a persistent floating bottom mini-player (64px base height) and bottom navigation dock by reserving a 96px minimum scrollable clearance zone at the bottom of standard list views.

## Elevation & Depth

Visual depth follows the physical metaphor of broadcast hardware racks: flat resting surfaces with precise, high-contrast separation lines and soft ambient elevation for floating operational widgets.

### Depth System
1. **Level 0 (Floor Canvas):** Neutral cool gray (`#F8FAFC`). Flat, non-interactive backdrop.
2. **Level 1 (Structural Cards & Surfaces):** Pure White (`#FFFFFF`) with a micro-stroke border (`1px solid #E2E8F0`). Flat elevation; separation relies on surface contrast and hairline division.
3. **Level 2 (Interactive Modules & Input Shells):** Applied to active booking summary cards, calendar selection tiles, and filter bars. Elevated via an ambient drop shadow: `0 4px 12px -2px rgba(15, 23, 42, 0.06), 0 2px 4px -2px rgba(15, 23, 42, 0.04)`.
4. **Level 3 (Broadcast Master Bar & Dialogs):** Persistent studio player, bottom sheets, and floating role switcher. Features deep studio contrast: `0 12px 32px -4px rgba(15, 23, 42, 0.16)`.
5. **On-Air Emissive Layer:** For active live signals, shadows transition from neutral drop shadows to a chromatic ambient radiance: `0 0 16px 0 rgba(225, 29, 72, 0.35)`.

## Shapes

The design uses a defined `0.5rem` (`8px`) base radius standard, achieving an approachable mobile feel without compromising the authoritative, hardware-like aesthetic needed for equipment inventories.

### Radii Application
- **Buttons, Text Inputs, and Chat Bubbles:** `0.5rem` (`rounded-md`).
- **Inventory Cards, Audio Playback Controls, and Summary Panels:** `1rem` (`rounded-lg`).
- **Full Modals & Bottom Navigation Container:** `1.5rem` (`rounded-xl`) at top corners.
- **Pills & Status Indicators:** Fully rounded (`9999px`) for `ON AIR`, `Tersedia`, `Sedang Dipinjam`, and frequency tags to differentiate dynamic states from static content cards.

## Components

### 1. Buttons
- **Primary Studio Action:** Fill in Crimson `#E11D48`, text `#FFFFFF`, font `label-lg`, height 48px, radius `0.5rem`.
- **Secondary Logistics Action:** Fill in Slate `#0F172A`, text `#FFFFFF`, height 48px, radius `0.5rem`.
- **Ghost / Utility:** Transparent fill, border `1px solid #CBD5E1`, text `#334155`.
- **AI Assist Action:** Fill in `#6366F1` with subtle indigo edge-glow for prompt submission.

### 2. Status Pill Badges
Compact horizontal badges with uppercase `label-md` typography:
- **On Air:** Deep Red background (`rgba(239, 68, 68, 0.12)`), text `#EF4444`, prefixed with a glowing, pulsing 6px round indicator.
- **Tersedia (Available):** Emerald background (`rgba(16, 185, 129, 0.12)`), text `#059669`.
- **Sedang Dipinjam / Pending:** Amber background (`rgba(245, 158, 11, 0.12)`), text `#D97706`.
- **AI Verified / Agent Rahmat:** Violet/Indigo background (`rgba(99, 102, 241, 0.12)`), text `#4F46E5`.

### 3. Audio On-Air Pulse Indicator
A hardware-inspired live beacon composed of:
- A central dot (`#EF4444`) enveloped by a concentric ring animating at `1.6s` cycle easing (`scale: 1 -> 1.8`, `opacity: 0.6 -> 0`).
- Text "LIVE ON-AIR" styled in `label-md` tracking wide (+0.08em).

### 4. Role Switcher Toggle
A segmented control situated within the top header or quick-switch panel:
- Scaffolding container in `#E2E8F0` with `0.5rem` radius and 4px internal padding.
- Sliding pill indicator in `#0F172A` with `#FFFFFF` label text for active role ("Penyiar / Crew" vs. "Mahasiswa / Borrower").

### 5. Conversational AI Chat Bubbles (Rahmat Agent)
- **User Message:** Aligned right, background `#0F172A`, text `#FFFFFF`, rounded corners with bottom-right corner sharpened (`0.125rem`).
- **Agent Rahmat:** Aligned left, background `#FFFFFF`, border `1px solid #E0E7FF`, text `#1E293B`, featuring an Indigo (`#6366F1`) micro-badge icon at the top corner, and bottom-left corner sharpened.
- **Quick Action Chips:** Horizontally scrollable suggestion pills underneath AI responses (`border: 1px solid #C7D2FE`, `bg: #EEF2FF`, `text: #4338CA`).

### 6. Structured Booking Summary Cards
Modular inventory verification cards:
- Equipment thumbnail (64x64px, `rounded-md`) left-aligned.
- Primary Title (`title-sm`), serial code (`label-numeric` in `#64748B`), and availability pill.
- Footer drawer within the card featuring dynamic borrow duration progress bar and pickup barcode trigger button.

### 7. Form & Input Fields
- Single and multiline text entries: 48px height, `1px solid #CBD5E1` border, `#F8FAFC` idle background, shifting to `#FFFFFF` background with a crisp `2px solid #E11D48` border on focus.
- Placeholder styling in `body-md` muted slate (`#94A3B8`).