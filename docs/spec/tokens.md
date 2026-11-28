# Tayser design foundation — token digest (Figma `t7QfCOvy3sUNLvsDCMkv8Y`)

Source pages read: Colors `291:5`, Typography `291:6`, Spacing & Grid `291:7`, Radius & Elevation `291:8`, Motion `363:15`, plus icon instances across Merchant/Bank/Admin Web V2 metadata. Values below are exact Figma variable values (via `get_variable_defs` and the Doc/Token Row tables, which print `Primitive · hex` per mode). Also read: Icons `291:9`. Not read, because of the Figma MCP seat rate limit: Style Guide `6:3147`, Design System Guide `364:4`, Getting Started `291:4`, Build · Libraries `4049:857`, and variable bindings of a live merchant screen. Screen-level data comes from the existing metadata dumps in the scratchpad plus notes.md from the components agent.

Collection structure (inferred from variable names):

- **Primitives**: `Color/<Ramp>/<Step>` (Green, Ink, Red, Amber, Blue; 50…950), `Base/White`, `Alpha/*`.
- **Semantic** (2 modes: **Light**, **Dark**): `Background/*`, `Text/*`, `Border/*`, `Icon/*`, `Effect/*`, `Component/*`.
- **Type**: `Font/Family`, `Font/Weight/*`, `Size/*`, `Line/*`, `Tracking/none`; text styles `Display/*`, `Heading/*`, `Body/*`, `Number/*`, `Eyebrow`.
- **Space**: `Space/0…96`. **Radius**: `Radius/none…full`, `Radius/Mobile/*`. **Effect styles**: `Shadow/*`, `Focus/*`. **Motion**: `Duration/*`, `Easing/*`.

**Dark mode: YES** — every semantic variable has Light and Dark values (Colors page section "الوضع الفاتح والداكن"). Rule: "same roles, different steps; components never hard-code hex, only the mode changes."

---

## 1. Primitive palette (hex)

| step | Green (brand) | Ink (neutral) | Red (danger) | Amber (warning) | Blue (info) |
| ---- | ------------- | ------------- | ------------ | --------------- | ----------- |
| 50   | #F1FAF6       | #F6F7F7       | #FEF3F2      | #FFFAEB         | #EFF8FF     |
| 100  | #DFF3E9       | #EEEFF0       | #FEE4E2      | #FEF0C7         | #D1E9FF     |
| 200  | #BAE5D0       | #DDDFE1       | #FECDCA      | #FEDF89         | #B2DDFF     |
| 300  | #8CD4B1       | #BFC4C6       | #FDA29B      | #FEC84B         | #84CAFF     |
| 400  | #52BE8A       | #98A0A4       | #F97066      | #FDB022         | #53B1FD     |
| 500  | #19A863       | #768085       | #F04438      | #F79009         | #2E90FA     |
| 600  | #168C53       | #58656B       | #D92D20      | #DC6803         | #1570EF     |
| 700  | #137144       | #3E4D54       | #B42318      | #B54708         | #175CD3     |
| 800  | #105836       | #293941       | #912018      | #93370D         | #1849A9     |
| 900  | #0E422A       | #1A2629       | #7A271A      | #7A2E0E         | #194185     |
| 950  | #082A1A       | #0F171A       | #55160C      | #4E1D09         | #102A56     |

Plus `Base/White #FFFFFF`; alphas `Alpha/Black-64` (#000 @64%), `Alpha/Ink-48` (#1A2629 @48%), `Alpha/Ink-8` (#1A2629 @8%), `Alpha/Ink-4` (#1A2629 @4%), `Alpha/Green-24` (#19A863 @24%).
(Red/Amber/Blue ramps are Untitled UI's error/warning/blue-light ramps verbatim; Green & Ink are custom brand ramps.)

Proposed Tailwind: `--color-green-50…950`, `--color-ink-50…950`, `--color-red-*`, `--color-amber-*`, `--color-blue-*` in `@theme` (these override Tailwind's defaults of the same name, intended). Primitives only feed semantic vars; UI code uses semantic utilities (Figma rule: "UI binds Background/Text/Border/Icon/Component; primitives for tokens only").

## 2. Semantic colors (Light / Dark) → proposed CSS var

### Background

| Figma                     | Light                 | Dark              | proposed var (shadcn name first)   |
| ------------------------- | --------------------- | ----------------- | ---------------------------------- |
| Background/Page           | #FFFFFF               | Ink/950 #0F171A   | `--background`                     |
| Background/Surface        | #FFFFFF               | Ink/900 #1A2629   | `--card`, `--popover`, `--surface` |
| Background/Subtle         | Ink/50 #F6F7F7        | Ink/800 #293941   | `--subtle` (also `--muted`)        |
| Background/Muted          | Ink/100 #EEEFF0       | Ink/700 #3E4D54   | `--muted` (shadcn) / `--secondary` |
| Background/Hover          | Ink/50 #F6F7F7        | Ink/800 #293941   | `--hover` (`--accent`)             |
| Background/Pressed        | Ink/100 #EEEFF0       | Ink/700 #3E4D54   | `--pressed`                        |
| Background/Inverse        | Ink/900 #1A2629       | #FFFFFF           | `--inverse`                        |
| Background/Disabled       | Ink/100 #EEEFF0       | Ink/800 #293941   | `--disabled`                       |
| Background/Overlay        | Ink/900 @48%          | Black @64%        | `--overlay`                        |
| Background/Brand          | **Green/700 #137144** | Green/500 #19A863 | `--primary`                        |
| Background/Brand-Hover    | Green/800 #105836     | Green/400 #52BE8A | `--primary-hover`                  |
| Background/Brand-Pressed  | Green/900 #0E422A     | Green/300 #8CD4B1 | `--primary-pressed`                |
| Background/Brand-Subtle   | Green/50 #F1FAF6      | Green/950 #082A1A | `--brand-subtle`                   |
| Background/Brand-Muted    | Green/100 #DFF3E9     | Green/900 #0E422A | `--brand-muted`                    |
| Background/Success        | Green/600 #168C53     | Green/500 #19A863 | `--success`                        |
| Background/Success-Subtle | Green/50 #F1FAF6      | Green/950 #082A1A | `--success-subtle`                 |
| Background/Warning        | Amber/500 #F79009     | Amber/400 #FDB022 | `--warning`                        |
| Background/Warning-Subtle | Amber/50 #FFFAEB      | Amber/950 #4E1D09 | `--warning-subtle`                 |
| Background/Danger         | Red/600 #D92D20       | Red/500 #F04438   | `--destructive`                    |
| Background/Danger-Hover   | Red/700 #B42318       | Red/400 #F97066   | `--destructive-hover`              |
| Background/Danger-Subtle  | Red/50 #FEF3F2        | Red/950 #55160C   | `--destructive-subtle`             |
| Background/Info           | Blue/600 #1570EF      | Blue/500 #2E90FA  | `--info`                           |
| Background/Info-Subtle    | Blue/50 #EFF8FF       | Blue/950 #102A56  | `--info-subtle`                    |

### Text

| Figma            | Light                                                           | Dark              | var                                                                |
| ---------------- | --------------------------------------------------------------- | ----------------- | ------------------------------------------------------------------ |
| Text/Primary     | **#3E4D54 bound** (doc label says Ink/900 #1A2629 — see gap G1) | Ink/50 #F6F7F7    | `--foreground` (+ card/popover-foreground)                         |
| Text/Secondary   | Ink/700 #3E4D54                                                 | Ink/300 #BFC4C6   | `--foreground-secondary`                                           |
| Text/Tertiary    | Ink/600 #58656B                                                 | Ink/400 #98A0A4   | `--muted-foreground`                                               |
| Text/Placeholder | Ink/500 #768085                                                 | Ink/500 #768085   | `--placeholder`                                                    |
| Text/Disabled    | Ink/300 #BFC4C6                                                 | Ink/600 #58656B   | `--disabled-foreground`                                            |
| Text/Inverse     | #FFFFFF                                                         | Ink/900 #1A2629   | `--inverse-foreground`                                             |
| Text/On-Brand    | #FFFFFF                                                         | Ink/950 #0F171A   | `--primary-foreground` (also success/destructive/info -foreground) |
| Text/Brand       | Green/700 #137144                                               | Green/400 #52BE8A | `--brand-foreground` (links, highlighted numbers)                  |
| Text/Success     | Green/700 #137144                                               | Green/400 #52BE8A | `--success-foreground`                                             |
| Text/Warning     | Amber/700 #B54708                                               | Amber/300 #FEC84B | `--warning-foreground`                                             |
| Text/Danger      | Red/700 #B42318                                                 | Red/400 #F97066   | `--destructive-foreground` (text on subtle)                        |
| Text/Info        | Blue/700 #175CD3                                                | Blue/400 #53B1FD  | `--info-foreground`                                                |

Note: shadcn's `*-foreground` means "text on that bg". For status we need two: on solid (`Text/On-Brand`) and on subtle (`Text/Success` etc). Proposal: `--success` (solid bg), `--success-foreground` = On-Brand white, `--success-subtle` (bg), `--success-subtle-foreground` = Text/Success. Same pattern for warning/destructive/info/brand. Warning solid uses dark text? Figma has no on-warning token; on Amber/500 use `--foreground` (decide in kit).

### Border

| Figma                | Light             | Dark              | var                                      |
| -------------------- | ----------------- | ----------------- | ---------------------------------------- |
| Border/Default       | Ink/200 #DDDFE1   | Ink/700 #3E4D54   | `--border`                               |
| Border/Strong        | Ink/300 #BFC4C6   | Ink/600 #58656B   | `--border-strong`                        |
| Border/Subtle        | Ink/100 #EEEFF0   | Ink/800 #293941   | `--border-subtle` (dividers, table rows) |
| Border/Inverse       | Ink/900 #1A2629   | #FFFFFF           | `--border-inverse`                       |
| Border/Brand         | Green/600 #168C53 | Green/500 #19A863 | `--border-brand` (selected)              |
| Border/Focus         | Green/600 #168C53 | Green/400 #52BE8A | `--ring`                                 |
| Border/Success       | Green/200 #BAE5D0 | Green/800 #105836 | `--border-success`                       |
| Border/Warning       | Amber/200 #FEDF89 | Amber/800 #93370D | `--border-warning`                       |
| Border/Danger        | Red/500 #F04438   | Red/400 #F97066   | `--border-destructive` (field error)     |
| Border/Danger-Subtle | Red/200 #FECDCA   | Red/800 #912018   | `--border-destructive-subtle` (alert)    |
| Border/Info          | Blue/200 #B2DDFF  | Blue/800 #1849A9  | `--border-info`                          |

### Icon

| Figma          | Light                                             | Dark              | var                      |
| -------------- | ------------------------------------------------- | ----------------- | ------------------------ |
| Icon/Primary   | **#3E4D54 bound** (label Ink/900 #1A2629, gap G1) | Ink/50 #F6F7F7    | `--icon`                 |
| Icon/Secondary | Ink/500 #768085                                   | Ink/400 #98A0A4   | `--icon-secondary`       |
| Icon/Tertiary  | Ink/400 #98A0A4                                   | Ink/500 #768085   | `--icon-tertiary`        |
| Icon/Disabled  | Ink/300 #BFC4C6                                   | Ink/600 #58656B   | `--icon-disabled`        |
| Icon/Inverse   | #FFFFFF                                           | Ink/900 #1A2629   | `--icon-inverse`         |
| Icon/On-Brand  | #FFFFFF                                           | Ink/950 #0F171A   | = `--primary-foreground` |
| Icon/Brand     | Green/600 #168C53                                 | Green/400 #52BE8A | `--icon-brand`           |
| Icon/Success   | Green/600 #168C53                                 | Green/400 #52BE8A | `--icon-success`         |
| Icon/Warning   | Amber/500 #F79009                                 | Amber/400 #FDB022 | `--icon-warning`         |
| Icon/Danger    | Red/600 #D92D20                                   | Red/400 #F97066   | `--icon-destructive`     |
| Icon/Info      | Blue/600 #1570EF                                  | Blue/400 #53B1FD  | `--icon-info`            |

### Effect colors

| Figma              | Light                                     | Dark                      |
| ------------------ | ----------------------------------------- | ------------------------- |
| Effect/Shadow      | Ink-8 rgba(26,38,41,0.08) `#1A262914`     | Black-64 rgba(0,0,0,0.64) |
| Effect/Shadow-Soft | Ink-4 rgba(26,38,41,0.04) `#1A26290A`     | Black-64 rgba(0,0,0,0.64) |
| Effect/Focus       | Green-24 rgba(25,168,99,0.24) `#19A8633D` | same                      |

### Component tokens (Light / Dark)

| Figma                                | Light             | Dark              |
| ------------------------------------ | ----------------- | ----------------- |
| Component/Button/Secondary-Bg        | Ink/100 #EEEFF0   | Ink/800 #293941   |
| Component/Button/Secondary-Bg-Hover  | Ink/200 #DDDFE1   | Ink/700 #3E4D54   |
| Component/Button/Outline-Bg          | #FFFFFF           | Ink/900 #1A2629   |
| Component/Button/Outline-Bg-Hover    | Ink/50 #F6F7F7    | Ink/800 #293941   |
| Component/Button/Tinted-Bg           | Green/100 #DFF3E9 | Green/900 #0E422A |
| Component/Button/Tinted-Bg-Hover     | Green/200 #BAE5D0 | Green/900 #0E422A |
| Component/Button/Tinted-Fg           | Green/800 #105836 | Green/400 #52BE8A |
| Component/Button/Primary-Disabled-Bg | Green/100 #DFF3E9 | Ink/800 #293941   |
| Component/Button/Primary-Disabled-Fg | Green/400 #52BE8A | Ink/600 #58656B   |
| Component/Input/Bg                   | #FFFFFF           | Ink/900 #1A2629   |
| Component/Input/Bg-Disabled          | Ink/50 #F6F7F7    | Ink/800 #293941   |
| Component/Input/Border               | Ink/200 #DDDFE1   | Ink/700 #3E4D54   |
| Component/Input/Border-Hover         | Ink/300 #BFC4C6   | Ink/600 #58656B   |
| Component/Toggle/Track-Off           | Ink/200 #DDDFE1   | Ink/700 #3E4D54   |
| Component/Toggle/Knob                | #FFFFFF           | #FFFFFF           |
| Component/Table/Header-Bg            | Ink/50 #F6F7F7    | Ink/800 #293941   |
| Component/Table/Row-Hover            | Ink/50 #F6F7F7    | Ink/800 #293941   |
| Component/Table/Row-Selected         | Green/50 #F1FAF6  | Green/950 #082A1A |
| Component/Nav/Item-Active-Bg         | Green/50 #F1FAF6  | Green/950 #082A1A |
| Component/Nav/Item-Active-Fg         | Green/700 #137144 | Green/400 #52BE8A |
| Component/Nav/Item-Hover-Bg          | Ink/50 #F6F7F7    | Ink/800 #293941   |
| Component/Tooltip/Bg                 | Ink/900 #1A2629   | Ink/50 #F6F7F7    |
| Component/Tooltip/Fg                 | #FFFFFF           | Ink/900 #1A2629   |
| Component/Skeleton/Bg                | Ink/100 #EEEFF0   | Ink/800 #293941   |
| Component/Skeleton/Shine             | Ink/50 #F6F7F7    | Ink/700 #3E4D54   |
| Component/Chart/Muted                | Ink/200 #DDDFE1   | Ink/700 #3E4D54   |
| Component/Chart/Highlight            | Green/500 #19A863 | Green/400 #52BE8A |
| Component/Mobile/Card-Bg             | Ink/50 #F6F7F7    | Ink/800 #293941   |
| Component/Mobile/Card-Border         | Ink/100 #EEEFF0   | Ink/800 #293941   |
| Component/Mobile/Hero-Tint           | Green/50 #F1FAF6  | Green/950 #082A1A |
| Component/Segmented/Track            | Ink/100 #EEEFF0   | Ink/700 #3E4D54   |
| Component/Segmented/Active-Bg        | Ink/800 #293941   | #FFFFFF           |
| Component/Segmented/Active-Fg        | #FFFFFF           | Ink/900 #1A2629   |
| Component/Chip/Bg                    | Ink/50 #F6F7F7    | Ink/800 #293941   |
| Component/Chip/Bg-Hover              | Ink/100 #EEEFF0   | Ink/700 #3E4D54   |
| Component/Chip/Selected-Bg           | Green/50 #F1FAF6  | Green/950 #082A1A |
| Component/Chip/Selected-Fg           | Green/700 #137144 | Green/400 #52BE8A |
| Component/Chip/Selected-Border       | Green/600 #168C53 | Green/500 #19A863 |
| Component/Currency/Bg                | Green/50 #F1FAF6  | Green/950 #082A1A |
| Component/Currency/Fg                | Green/700 #137144 | Green/400 #52BE8A |
| Component/Circle-Button/Bg           | Ink/50 #F6F7F7    | Ink/800 #293941   |
| Component/Circle-Button/Floating-Bg  | #FFFFFF           | Ink/900 #1A2629   |

Proposed mapping into shadcn/sidebar vars: `--secondary` = Button/Secondary-Bg, `--accent` = Background/Hover, `--input` = Input/Border, `--sidebar` = Background/Surface (web sidebar is white in screens), `--sidebar-accent` = Nav/Item-Hover-Bg, `--sidebar-primary` = Nav/Item-Active-Bg with `--sidebar-primary-foreground` = Nav/Item-Active-Fg (note: shadcn's sidebar-primary is a solid; Figma active nav is tinted — override in the sidebar component, or add `--nav-active`/`--nav-active-foreground`). Component-scoped values (`--button-tinted`, `--table-header`, `--tooltip`, `--skeleton`, `--chip-*`, `--currency-*`, `--segmented-*`) as their own CSS vars exposed via `@theme inline` colors (`bg-table-header`, etc.). Mobile-only tokens can be skipped for web portals.

### Charts

Only two chart tokens: `Component/Chart/Highlight` (Green/500 light) and `Component/Chart/Muted` (Ink/200). Rule: status colors are NOT data colors ("ما تستعملش كألوان بيانات"). Proposal: `--chart-1` = Chart/Highlight, `--chart-2` = Chart/Muted, `--chart-3..5` = Green/300, Green/800, Ink/400 (designer gap G4 — confirm).

### Status mapping (installments)

Paid = Success, Due soon = Warning, Overdue = Danger, same in all four apps. Status color always paired with icon + text.

### Color usage rules (Colors page)

- One brand color (green) for primary action/progress/available limit/positive amounts; no secondary accent.
- 60/30/10: white base, ink for text, green for emphasis only. One green primary button per screen region.
- White text on green requires Green/700 (that is why Light `Background/Brand` = Green/700); Green/500 only for large areas & charts.
- Neutral grey for surfaces (mobile cards, fields, secondary buttons). Ink 800–900 for dark small surfaces (Segmented, Tooltip).

## 3. Typography

- **Family**: `Font/Family` = **"thmanyah sans"** (Thmanyah Sans, the Arabic+Latin family by Thmanyah; one family covers both scripts — no separate Latin font). Weights in file: Regular 400, Medium 500, Bold 700, Black 900 ("five weights available, use four"; Light 300 exists but unused).
- **Where to get it**: Thmanyah Sans is published free by Thmanyah (thmanyah.com font release; files distributed as TTF/OTF/WOFF2 via their site/GitHub). Not on npm/Google Fonts as far as known → self-host WOFF2 in `public/fonts/thmanyah-sans/` (or `resources/fonts`) with `@font-face` (400/500/700/900, `font-display: swap`). Owner must supply/approve the files and confirm license (gap G2). Fallback stack: `'Thmanyah Sans', 'IBM Plex Sans Arabic', system-ui, sans-serif`.
- **Letter-spacing**: always 0 (`Tracking/none`) — tracking breaks Arabic joins.

Size / line-height variables: `Size/2xs 11 · Line/2xs 16`, `Size/xs 12 · 18`, `Size/sm 14 · 22`, `Size/md 16 · 26`, `Size/lg 18 · 28`, `Size/xl 20 · 30`, `Size/2xl 24 · 34`, `Size/3xl 30 · 40`, `Size/4xl 36 · 48`, `Size/5xl 48 · 60`.

| Style                         | size/line · weight  | use                                                      |
| ----------------------------- | ------------------- | -------------------------------------------------------- |
| Display/LG                    | 48/60 · Black 900   | big balance in hero                                      |
| Display/MD                    | 36/48 · Bold        | mobile hero amount                                       |
| Heading/XL                    | 30/40 · Bold        | web main page title                                      |
| Heading/LG                    | 24/34 · Bold        | screen/page title (web + mobile)                         |
| Heading/MD                    | 20/30 · Bold        | section / large card title                               |
| Heading/SM                    | 18/28 · Bold        | Sheet & dialog title                                     |
| Heading/XS                    | 16/26 · Bold        | group / small card title                                 |
| Body/LG/{Regular,Medium,Bold} | 16/26 · 400/500/700 | mobile body, mobile labels, mobile CTA                   |
| Body/MD/{Regular,Medium,Bold} | 14/22 · 400/500/700 | **web body & tables**, web labels/buttons, emphasis      |
| Body/SM/{Regular,Medium,Bold} | 12/18 · 400/500/700 | helper text & dates, badges & table headers, small links |
| Body/XS/{Medium,Bold}         | 11/16 · 500/700     | tab bar labels, chart axes, counters                     |
| Number/XL                     | 30/40 · Bold        | main amount in card                                      |
| Number/LG                     | 24/34 · Bold        | plan installment, key amounts, **web KPI**               |
| Number/MD                     | 16/26 · Medium      | amounts in mobile lists                                  |
| Number/SM                     | 14/22 · Medium      | **amounts in web tables**                                |
| Eyebrow                       | 12/18 · Medium      | small label above title                                  |

Web mapping (Figma): page title Heading/LG, card title Heading/XS, table text Body/MD/Regular, button label Body/MD/Medium, KPI number Number/LG. Minimum size 12 (11 only tab bar/charts). Never invent sizes. Standalone amounts always use Number styles. Inline links: Body Bold + Text/Brand.

Proposed `@theme` (Tailwind v4 `--text-*` with paired line-height):

```css
--font-sans:
    'Thmanyah Sans', 'IBM Plex Sans Arabic', ui-sans-serif, system-ui,
    sans-serif;
--text-2xs: 0.6875rem;
--text-2xs--line-height: 1rem; /* 11/16 */
--text-xs: 0.75rem;
--text-xs--line-height: 1.125rem; /* 12/18 */
--text-sm: 0.875rem;
--text-sm--line-height: 1.375rem; /* 14/22 */
--text-base: 1rem;
--text-base--line-height: 1.625rem; /* 16/26 (Figma "md") */
--text-lg: 1.125rem;
--text-lg--line-height: 1.75rem; /* 18/28 */
--text-xl: 1.25rem;
--text-xl--line-height: 1.875rem; /* 20/30 */
--text-2xl: 1.5rem;
--text-2xl--line-height: 2.125rem; /* 24/34 */
--text-3xl: 1.875rem;
--text-3xl--line-height: 2.5rem; /* 30/40 */
--text-4xl: 2.25rem;
--text-4xl--line-height: 3rem; /* 36/48 */
--text-5xl: 3rem;
--text-5xl--line-height: 3.75rem; /* 48/60 */
--tracking-normal: 0;
```

Optionally named style utilities via `@utility` (`text-heading-lg`, `text-body-md`, `text-number-sm` …) so screens map 1:1 to Figma style names. Numbers: add `tabular-nums` to Number styles (tables align).

## 4. Numbers, money, dates (Typography → "الأرقام والمال والتواريخ")

Same format in all four apps:

- **Digits: Western/Latin 0–9 everywhere, even inside Arabic sentences** → `numberingSystem: 'latn'` (current `format.ts` already does this ✔).
- **Money**: amount then currency, **2 decimals**, comma thousands: `4,500.00 د.ل`, `348.30 د.ل`, zero = `0.00 د.ل` (never "مجاناً" except marketing). Negative `− 500.00 د.ل` (minus sign), refund `+ 500.00 د.ل` in green. Range `150–250 د.ل`. Installment `375.00 د.ل / شهر`. Lists keep same decimals. Wrong: `4500 دينار`, `4.500 د.ل`, `348.3`, `(500)`.
  ⚠ LYD ISO has **3** minor digits; design shows **2**. `Intl` with `currency:'LYD'` + `ar-LY` gives `‏4,500.000 د.ل.‏` (3 decimals, trailing dot, RLM). Must force `minimumFractionDigits: 2, maximumFractionDigits: 2` and suffix literal `د.ل` (gap G3: decide whether minor units are dirhams/1000 or cents/100 in DB).
- **Percent**: `12.5%` (not `12,5` / `% 12.5`).
- **Date**: `22 أكتوبر 2026` or `22/10/2026` (not ISO `2026-10-22`). Arabic month names (Gregorian, Levantine/Libyan names like أكتوبر), `ar` + `calendar: 'gregory'` + latn digits.
- **Time**: `10:30 ص` (ص/م), not `10:30AM`.
- **Phone**: `091 234 5678` (local, grouped 3-3-4), not `+218912345678` inside Arabic text.
- **Reference codes** (`TS-10482`, IBAN): on their own line or between marks, never mixed in a long Arabic sentence; render inside `<bdi>`/`dir="ltr"`.
- Tables: Arabic text right-aligned; numeric columns **left-aligned** so digits line up.

## 5. Spacing

`Space/{n}` = n px: **0, 2, 4, 6, 8, 10, 12, 16, 20, 24, 28, 32, 40, 48, 56, 64, 80, 96**.
Usage: 2 icon↔dot · 4 inside badges · 6 button vertical padding · 8 icon↔text · 10 small field padding · 12 between card elements · 16 mobile side margin · 20 card padding · 24 between cards / web gutter · 32 web margin · 40 between content groups · 48 mobile section gap · 64 web section gap · 80/96 docs.
Rules: every padding/gap bound to a Space variable; mobile touch target ≥ 44×44; related items 8–12 apart, different groups ≥ 24.
Tailwind v4: keep `--spacing: 0.25rem` (all values except 2/6/10 are multiples of 4; 2 = `0.5`, 6 = `1.5`, 10 = `2.5` already work in v4's dynamic scale). No new tokens needed — just restrict usage to the scale above.

## 6. Grid, breakpoints, web shell

- Mobile 390 · 4 cols · margin 16. Tablet 768 · 8 cols · margin 24. **Desktop 1440 · 12 cols · margin 32 · gutter 24**.
- Web shell observed (Merchant home `4103:43398`, 1440×1144): **Sidebar 296 px on the inline-start (right in RTL)**; content "Panel" inset 16 px from viewport edges (x16,y16, 1128 wide), panel radius 12 + 1px Border/Default; Panel Header 84 tall; content padding 24; KPI row 4 cards (257.5 wide, gap 16, h152); card rows gap 18; cards padding ~20. Decorative "Ambient glow" ellipse behind top corner.
- Proposed: `--breakpoint-md: 48rem` (768, default), `--breakpoint-xl: 90rem` (1440) or keep Tailwind defaults; `--container-page`/max content width = fluid (panel fills viewport minus sidebar); `--spacing-sidebar: 18.5rem` (296).

## 7. Radius & elevation

Radius vars: `Radius/none 0` (tables) · `xs 4` (small badges) · `sm 6` (checkbox) · `md 8` (buttons & inputs web) · `lg 12` (cards, panels, mobile lg buttons) · `xl 16` (CTA, mobile cards) · `2xl 20` (large cards, banner) · `3xl 24` (bottom sheet) · `full 999` (avatars, pills).
Mobile aliases: `Radius/Mobile/Button 16`, `Mobile/Card 16`, `Mobile/Tile 16`, `Mobile/Card-Lg 20`, `Mobile/Sheet 24` (top corners only), `Mobile/Chip 999`.
Web roles: Checkbox sm 6; Button sm/md 8; Input & Select 8 (same height as adjacent button); Card & Panel 12 + 1px Border/Default; Button lg 12.

Proposed `@theme` (replace shadcn calc-based radii with fixed values):

```css
--radius-xs: 4px;
--radius-sm: 6px;
--radius-md: 8px;
--radius-lg: 12px;
--radius-xl: 16px;
--radius-2xl: 20px;
--radius-3xl: 24px;
--radius-full: 999px;
--radius: 8px; /* shadcn base = md */
```

Effect styles (Light; Dark uses same geometry with Effect/Shadow = black 64%):

| Style        | CSS                                                                             |
| ------------ | ------------------------------------------------------------------------------- |
| Shadow/XS    | `0 1px 2px 0 var(--effect-shadow-soft)` (rgba(26,38,41,.04)) — buttons & inputs |
| Shadow/SM    | `0 2px 4px -1px var(--effect-shadow)` (.08) — clickable card                    |
| Shadow/MD    | `0 6px 12px -2px var(--effect-shadow)` — dropdowns, floating circle btn         |
| Shadow/LG    | `0 12px 24px -4px var(--effect-shadow)` — popover, toast, cart bar              |
| Shadow/XL    | `0 24px 48px -12px var(--effect-shadow)` — dialog, drawer, sheet                |
| Shadow/Top   | `0 -2px 8px 0 var(--effect-shadow)` — bottom bars                               |
| Shadow/Inner | `inset 0 1px 2px 0 var(--effect-shadow)` — pressed toggles, segmented track     |
| Focus/Brand  | `0 0 0 3px var(--effect-focus)` (rgba(25,168,99,.24)) + border Border/Focus     |
| Focus/Danger | `0 0 0 3px rgba(240,68,56,.24)` (#F045383D) + border Border/Danger              |

Elevation levels: 0 flat (page, grey mobile cards, tables) · 1 raised XS/SM · 2 floating MD · 3 above content LG · 4 window XL. Proposed `--shadow-xs/sm/md/lg/xl/top/inner` + `--shadow-focus`, `--shadow-focus-danger` in `@theme`; z-index layers 0–4 map to these.

## 8. Icons — **Hugeicons (Stroke Rounded)**

Confirmed on Icons page `291:9`: library frame titled **"Icon Library · Hugeicons Stroke Rounded · 5,986 icons · MIT"** (`2016:192`) plus a curated core set "Icon Library · Core (Hugeicons)" (`292:4`, ~136 `Icon/<name>` components, 24×24 masters). Each component description reads e.g. "Hugeicons · search-01 (was magnifying-glass)", meaning the set was migrated from Phosphor. The page's rules table still says "Phosphor Bold only", which is stale (gap G8).
Icon size tokens (page "الأحجام والألوان"): **Icon/xs 12 · Icon/sm 16 (small buttons, badges) · Icon/md 20 (buttons, fields; web default) · Icon/lg 24 (mobile, navigation) · Icon/xl 32 (empty states)**. Tones: Primary, Secondary, Tertiary, Brand, Success, Warning, Danger, Info (= Icon/* tokens).
Rules: one set only; destructive actions always icon + text; color only from Icon/*; new icons come from the same set. RTL: directional arrows (next, back, navigation) mirror in Arabic ("التالي" uses a left-pointing arrow); non-directional symbols (check, search, clock) never mirror.
More evidence: the icon component names used across web screens follow Hugeicons' exact naming scheme with numeric variant suffixes: `checkmark-circle-02`, `search-01`, `menu-01`, `task-01`, `mail-01`, `invoice-01`, `cancel-01`, `arrow-left-01`, `pencil-edit-01`, `tick-02`, `store-01`, `plus-sign`, `information-circle`, `security-check`, `file-upload`, `hourglass`, `package`, `bank`, `scan`, `view`, `loading-03`. Button component description literally says "Hugeicons · loading-03 (was circle-notch)". Lucide/Tabler/Phosphor don't use `-01/-02` suffixes or `plus-sign`/`cancel-01`/`tick-02`.

- Sizes on screens: **20 px** (icon buttons, nav, toasts) and **18 px** (dominant in web tables/menus, 1393 instances in merchant web), 16 px inside sm/md buttons and inputs, 14 px helper/alert-circle, 12 rare. Stroke width: Hugeicons Stroke Rounded default 1.5. I could not inspect the SVG because the asset download is blocked by the proxy (gap G5).
- Package: `@hugeicons/react` + `@hugeicons/core-free-icons` (free Stroke Rounded set, MIT). Usage `<HugeiconsIcon icon={Search01Icon} size={18} strokeWidth={1.5} />`. Requires owner approval (new dependency) and switching `components.json` `"iconLibrary": "lucide"` → `"hugeicons"` (shadcn supports hugeicons as iconLibrary); remove `lucide-react` once kit is migrated.
- Directional icons (arrow-left-01, chevrons) must flip in RTL (`rtl:-scale-x-100`) — confirm per icon.
- Color via `currentColor` + Icon/* tokens.

## 9. Motion

"Taysir · Motion" group: Duration + Easing.

| Token            | value | use                                   |
| ---------------- | ----- | ------------------------------------- |
| Duration/instant | 0ms   | state change without transition       |
| Duration/fast    | 150ms | press, toggle, select, hover          |
| Duration/normal  | 250ms | toast, dialog, element entry          |
| Duration/slow    | 400ms | bottom sheet, drawer, page transition |
| Duration/slower  | 700ms | long progress, success celebration    |

| Easing            | cubic-bezier          | use                                            |
| ----------------- | --------------------- | ---------------------------------------------- |
| Easing/standard   | (0.2, 0, 0, 1)        | in-screen move: size/position change           |
| Easing/enter      | (0, 0, 0.2, 1)        | element entering (decelerate)                  |
| Easing/exit       | (0.4, 0, 1, 1)        | element leaving (accelerate)                   |
| Easing/emphasized | (0.3, 0, 0, 1)        | key moments: request accepted, contract signed |
| Easing/spring     | (0.34, 1.56, 0.64, 1) | sheet drag, plan choice, counter               |

Principles: most motion 150–250ms, >400ms needs a reason; sheet comes from below, new page enters **from the left in RTL**; **RTL: forward = moves right→left, back reverses**; money never bounces (amounts use normal, not spring); Reduce Motion → all transitions become 150ms fades, no movement.
Patterns: Button scale 0.98 on press (fast·standard) · Dialog fade + scale 0.96→1 (normal·enter, layer 4) · Drawer (web) slides in from the **left in RTL** (slow·enter, layer 4) · Toast from bottom on web, auto-hide 4s (normal·enter, layer 3) · Radio/Plan card border+dot (fast·standard) · Tabs/Segmented indicator slide (fast·standard) · Skeleton shimmer right→left 1200ms linear infinite · Amount counter tween (normal·standard) · Payment/sign success checkmark draw (slower·emphasized).
Proposed `@theme`: `--ease-standard`, `--ease-enter`, `--ease-exit`, `--ease-emphasized`, `--ease-spring`; `--duration-*` as plain CSS vars (Tailwind v4 has no duration namespace; use `duration-[var(--duration-fast)]` or define `@utility duration-fast`). Respect `motion-reduce:`.

## 10. RTL rules (collected)

- Arabic-first, `dir="rtl"`; sidebar on the right (inline-start); drawer enters from the left (inline-end).
- Arabic text right-aligned; numeric table columns left-aligned (digits align); digits Latin.
- OTP/digit inputs always LTR ("numbers left-to-right even in Arabic").
- Latin codes/IBAN isolated (`<bdi>` / `dir="ltr"`).
- Forward motion right→left; skeleton shimmer right→left.
- Tracking 0. Use logical Tailwind utilities only.

---

## 11. Gap list vs current code

**`resources/css/app.css`**

1. Font: remove `@import '@fontsource-variable/geist'`; `--font-sans` → Thmanyah Sans stack; add `@font-face` for 400/500/700/900 (self-hosted). `--font-heading` same family.
2. Colors: all shadcn neutral oklch defaults must be replaced with Figma values (hex or converted oklch) for `:root` (Light) and `.dark` (Dark) — background, foreground (#3E4D54/…), card, popover, primary (#137144 / #19A863), primary-foreground (#fff / #0F171A), secondary (#EEEFF0), muted (#EEEFF0 or #F6F7F7 – choose), muted-foreground (#58656B), accent (#F6F7F7), destructive (#D92D20 / #F04438), border (#DDDFE1 / #3E4D54), input (#DDDFE1), ring (#168C53 / #52BE8A), sidebar set.
3. Missing semantic vars to add (both modes) + `@theme inline` color mappings: `primary-hover`, `primary-pressed`, `brand-subtle`, `brand-muted`, `brand-foreground`, `success`, `success-subtle`, `success-subtle-foreground`, `warning`, `warning-subtle`, `warning-subtle-foreground`, `destructive-hover`, `destructive-subtle`, `destructive-subtle-foreground`, `info`, `info-subtle`, `info-subtle-foreground`, `foreground-secondary`, `placeholder`, `disabled`, `disabled-foreground`, `inverse`, `inverse-foreground`, `overlay`, `subtle`, `hover`, `pressed`, `border-strong`, `border-subtle`, `border-brand`, `border-success`, `border-warning`, `border-destructive`, `border-destructive-subtle`, `border-info`, `border-inverse`, icon set, effect colors, component tokens (table header/row hover/selected, nav active bg/fg, tooltip bg/fg, skeleton bg/shine, chip, currency, button secondary-hover/outline/tinted, input-bg/disabled/border-hover, toggle track).
4. Primitives: add Green/Ink/Red/Amber/Blue ramps to `@theme` (as hex).
5. Charts: replace greyscale `--chart-1..5` with Chart/Highlight, Chart/Muted (+ proposals).
6. Radius: replace `--radius: 0.625rem` + calc multipliers with fixed 4/6/8/12/16/20/24/999; `--radius` = 8px.
7. Shadows: add `--shadow-xs…xl/top/inner/focus/focus-danger` (light/dark-aware via `--effect-shadow` var).
8. Type scale: override `--text-*` sizes/line-heights to Figma pairs (Tailwind defaults differ: e.g. `text-sm` 14/20 vs 14/22, `text-base` 16/24 vs 16/26, `text-2xl` 24/32 vs 24/34, `text-3xl` 30/36 vs 30/40, `text-4xl` 36/40 vs 36/48, `text-5xl` 48/48 vs 48/60); add `--text-2xs` 11/16. Optional named `@utility` styles.
9. Motion: add `--ease-*` and duration vars; keep `tw-animate-css`.
10. Base layer: `outline-ring/50` → focus style should be border Border/Focus + 3px ring rgba(25,168,99,.24) (`shadow-focus`). `body` bg `Background/Page`.
11. Dark variant: keep `.dark` class strategy (Figma has Dark mode); decide if portals expose a theme toggle (gap G6).

**`components.json`**

- `"iconLibrary": "lucide"` → `"hugeicons"` (after owner approves `@hugeicons/react` + `@hugeicons/core-free-icons`). `"baseColor": "neutral"` irrelevant once vars are replaced. `rtl: true` ✔. Style `base-nova` fine.

**`resources/js/lib/format.ts`**

- `NUMBERING_SYSTEM = 'latn'` ✔ matches Figma.
- `formatMoney`: currently uses `style:'currency'` → for LYD yields 3 decimals and `د.ل.‏` symbol placement from ICU. Figma wants `4,500.00 د.ل` (2 decimals, comma grouping, single space, `د.ل` after amount, no trailing dot) and `0.00 د.ل`, `− 500.00 د.ل`, `+ 500.00 د.ل`. Needs: fixed 2 fraction digits, `en`-style grouping with latn digits (ar locale + latn gives `4,500.00` ✔ but check separators: ar uses `٬`/`٫` only with arab digits; with latn it gives `,`/`.`), custom suffix `د.ل`, explicit sign formatting (`−`/`+` with space), plus minor-unit scale decision (G3).
- `formatDate`: default `dateStyle:'medium'` in `ar` gives `22‏/10‏/2026` or `22 أكتوبر 2026` depending on locale variant (ar-LY uses Maghrebi month names like "أكتوبر"; ar-EG/SA differ). Set locale/calendar explicitly (`ar-LY`? check month names: Figma uses أكتوبر) and offer `long` (22 أكتوبر 2026) and `short` (22/10/2026). Add `formatTime` → `10:30 ص` (hour12, `ar` dayPeriod ص/م), `formatPercent` → `12.5%`, `formatPhone` → `091 234 5678`, `formatRange` → `150–250 د.ل`.

**`package.json`**: `lucide-react` present, `@fontsource-variable/geist` present → to be replaced (owner approval for Hugeicons packages and font files).

## 12. Designer / owner gaps

- **G1** `Text/Primary` and `Icon/Primary` Light are bound to **#3E4D54** in the file (all `get_variable_defs` resolve to it; samples render that grey), while the token table labels them `Ink/900 #1A2629`. Then Text/Primary == Text/Secondary in Light. Recommend implementing the bound value (#3E4D54) and asking the designer.
- **G2** Thmanyah Sans files + license confirmation (self-hosting).
- **G3** LYD decimals: design 2 decimals vs ISO 3; also minor-unit storage scale.
- **G4** Only 2 chart colors defined; multi-series charts need a categorical palette.
- **G5** Icon stroke width / exact Hugeicons style (Stroke Rounded assumed) — Icons page `291:9` not read (Figma MCP rate limit).
- **G6** Dark mode exists in tokens; confirm whether web portals ship a theme switch (screens are Light).
- **G7** No on-warning text token for solid Amber backgrounds.
- **G8** Icons page rules text says "Phosphor Bold", but the library and every component are Hugeicons Stroke Rounded. Treat it as stale and use Hugeicons.
