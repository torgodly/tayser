# Design tokens: Figma variable → token → utility

Part of [the design system map](../design-system.md). Values live only in `resources/css/tokens/*.css`; the table below is generated from those files (Light = `roles-light.css`, Dark = `roles-dark.css`, primitives = `primitives.css`). Every semantic role aliases a primitive (`--palette-<ramp>-<step>`), so a palette change is a one-line edit.

## Primitives

`Color/{Green,Ink,Red,Amber,Blue}/{50…950}` → `--palette-{green,ink,red,amber,blue}-{50…950}`; `Base/White` → `--palette-white`; `Alpha/Black-64, Ink-48, Ink-8, Ink-4, Green-24` → `--palette-black-64, -ink-48, -ink-8, -ink-4, -green-24` (+ `--palette-red-24` for Focus/Danger). Primitives are not exposed as utilities (`--color-*: initial` removes Tailwind's palette); components use the roles below only.

## Semantic and component roles

| Figma variable                                   | Light              | Dark               | Token                             | Utility                                      |
| ------------------------------------------------ | ------------------ | ------------------ | --------------------------------- | -------------------------------------------- |
| Background/Page                                  | White #ffffff      | Ink/950 #0f171a    | `--background`                    | `bg-background`                              |
| Background/Surface                               | White #ffffff      | Ink/900 #1a2629    | `--surface`                       | `bg-surface (bg-card, bg-popover)`           |
| Background/Subtle                                | Ink/50 #f6f7f7     | Ink/800 #293941    | `--subtle`                        | `bg-subtle`                                  |
| Background/Muted                                 | Ink/100 #eeeff0    | Ink/700 #3e4d54    | `--muted`                         | `bg-muted`                                   |
| Background/Hover                                 | Ink/50 #f6f7f7     | Ink/800 #293941    | `--hover`                         | `bg-hover (bg-accent)`                       |
| Background/Pressed                               | Ink/100 #eeeff0    | Ink/700 #3e4d54    | `--pressed`                       | `bg-pressed`                                 |
| Background/Inverse                               | Ink/900 #1a2629    | White #ffffff      | `--inverse`                       | `bg-inverse`                                 |
| Background/Disabled                              | Ink/100 #eeeff0    | Ink/800 #293941    | `--disabled`                      | `bg-disabled`                                |
| Background/Overlay                               | Ink/48 #1a26297a   | Black/64 #000000a3 | `--overlay`                       | `bg-overlay`                                 |
| Background/Brand                                 | Green/700 #137144  | Green/500 #19a863  | `--primary`                       | `bg-primary`                                 |
| Background/Brand-Hover                           | Green/800 #105836  | Green/400 #52be8a  | `--primary-hover`                 | `bg-primary-hover`                           |
| Background/Brand-Pressed                         | Green/900 #0e422a  | Green/300 #8cd4b1  | `--primary-pressed`               | `bg-primary-pressed`                         |
| Background/Brand-Subtle                          | Green/50 #f1faf6   | Green/950 #082a1a  | `--brand-subtle`                  | `bg-brand-subtle`                            |
| Background/Brand-Muted                           | Green/100 #dff3e9  | Green/900 #0e422a  | `--brand-muted`                   | `bg-brand-muted`                             |
| Background/Success                               | Green/600 #168c53  | Green/500 #19a863  | `--success`                       | `bg-success`                                 |
| Background/Success-Subtle                        | Green/50 #f1faf6   | Green/950 #082a1a  | `--success-subtle`                | `bg-success-subtle`                          |
| Background/Warning                               | Amber/500 #f79009  | Amber/400 #fdb022  | `--warning`                       | `bg-warning`                                 |
| Background/Warning-Subtle                        | Amber/50 #fffaeb   | Amber/950 #4e1d09  | `--warning-subtle`                | `bg-warning-subtle`                          |
| Background/Danger                                | Red/600 #d92d20    | Red/500 #f04438    | `--destructive`                   | `bg-destructive`                             |
| Background/Danger-Hover                          | Red/700 #b42318    | Red/400 #f97066    | `--destructive-hover`             | `bg-destructive-hover`                       |
| Background/Danger-Subtle                         | Red/50 #fef3f2     | Red/950 #55160c    | `--destructive-subtle`            | `bg-destructive-subtle`                      |
| Background/Info                                  | Blue/600 #1570ef   | Blue/500 #2e90fa   | `--info`                          | `bg-info`                                    |
| Background/Info-Subtle                           | Blue/50 #eff8ff    | Blue/950 #102a56   | `--info-subtle`                   | `bg-info-subtle`                             |
| Text/Primary (G1)                                | Ink/700 #3e4d54    | Ink/50 #f6f7f7     | `--foreground`                    | `text-foreground`                            |
| Text/Secondary                                   | Ink/700 #3e4d54    | Ink/300 #bfc4c6    | `--foreground-secondary`          | `text-foreground-secondary`                  |
| Text/Tertiary                                    | Ink/600 #58656b    | Ink/400 #98a0a4    | `--muted-foreground`              | `text-muted-foreground`                      |
| Text/Placeholder                                 | Ink/500 #768085    | Ink/500 #768085    | `--placeholder`                   | `placeholder:text-placeholder`               |
| Text/Disabled                                    | Ink/300 #bfc4c6    | Ink/600 #58656b    | `--disabled-foreground`           | `text-disabled-foreground`                   |
| Text/Inverse                                     | White #ffffff      | Ink/900 #1a2629    | `--inverse-foreground`            | `text-inverse-foreground`                    |
| Text/On-Brand (also Icon/On-Brand)               | White #ffffff      | Ink/950 #0f171a    | `--primary-foreground`            | `text-primary-foreground`                    |
| Text/On-Brand on Success / Danger / Info         | White #ffffff      | Ink/950 #0f171a    | `--success-foreground`            | `text-{success,destructive,info}-foreground` |
| Text/Primary on solid Warning (Badge)            | Ink/700 #3e4d54    | Ink/50 #f6f7f7     | `--warning-foreground`            | `text-warning-foreground`                    |
| Text/Brand                                       | Green/700 #137144  | Green/400 #52be8a  | `--brand-subtle-foreground`       | `text-brand-subtle-foreground`               |
| Text/Success                                     | Green/700 #137144  | Green/400 #52be8a  | `--success-subtle-foreground`     | `text-success-subtle-foreground`             |
| Text/Warning                                     | Amber/700 #b54708  | Amber/300 #fec84b  | `--warning-subtle-foreground`     | `text-warning-subtle-foreground`             |
| Text/Danger                                      | Red/700 #b42318    | Red/400 #f97066    | `--destructive-subtle-foreground` | `text-destructive-subtle-foreground`         |
| Text/Info                                        | Blue/700 #175cd3   | Blue/400 #53b1fd   | `--info-subtle-foreground`        | `text-info-subtle-foreground`                |
| Border/Default                                   | Ink/200 #dddfe1    | Ink/700 #3e4d54    | `--border`                        | `border-border`                              |
| Border/Strong                                    | Ink/300 #bfc4c6    | Ink/600 #58656b    | `--border-strong`                 | `border-border-strong`                       |
| Border/Subtle                                    | Ink/100 #eeeff0    | Ink/800 #293941    | `--border-subtle`                 | `border-border-subtle`                       |
| Border/Inverse                                   | Ink/900 #1a2629    | White #ffffff      | `--border-inverse`                | `border-border-inverse`                      |
| Border/Brand                                     | Green/600 #168c53  | Green/500 #19a863  | `--border-brand`                  | `border-border-brand`                        |
| Border/Focus                                     | Green/600 #168c53  | Green/400 #52be8a  | `--ring`                          | `border-ring`                                |
| Border/Success                                   | Green/200 #bae5d0  | Green/800 #105836  | `--border-success`                | `border-border-success`                      |
| Border/Warning                                   | Amber/200 #fedf89  | Amber/800 #93370d  | `--border-warning`                | `border-border-warning`                      |
| Border/Danger                                    | Red/500 #f04438    | Red/400 #f97066    | `--border-destructive`            | `border-border-destructive`                  |
| Border/Danger-Subtle                             | Red/200 #fecdca    | Red/800 #912018    | `--border-destructive-subtle`     | `border-border-destructive-subtle`           |
| Border/Info                                      | Blue/200 #b2ddff   | Blue/800 #1849a9   | `--border-info`                   | `border-border-info`                         |
| Icon/Primary (G1)                                | Ink/700 #3e4d54    | Ink/50 #f6f7f7     | `--icon`                          | `text-icon`                                  |
| Icon/Secondary                                   | Ink/500 #768085    | Ink/400 #98a0a4    | `--icon-secondary`                | `text-icon-secondary`                        |
| Icon/Tertiary                                    | Ink/400 #98a0a4    | Ink/500 #768085    | `--icon-tertiary`                 | `text-icon-tertiary`                         |
| Icon/Disabled                                    | Ink/300 #bfc4c6    | Ink/600 #58656b    | `--icon-disabled`                 | `text-icon-disabled`                         |
| Icon/Inverse                                     | White #ffffff      | Ink/900 #1a2629    | `--icon-inverse`                  | `text-icon-inverse`                          |
| Icon/Brand                                       | Green/600 #168c53  | Green/400 #52be8a  | `--icon-brand`                    | `text-icon-brand`                            |
| Icon/Success                                     | Green/600 #168c53  | Green/400 #52be8a  | `--icon-success`                  | `text-icon-success`                          |
| Icon/Warning                                     | Amber/500 #f79009  | Amber/400 #fdb022  | `--icon-warning`                  | `text-icon-warning`                          |
| Icon/Danger                                      | Red/600 #d92d20    | Red/400 #f97066    | `--icon-destructive`              | `text-icon-destructive`                      |
| Icon/Info                                        | Blue/600 #1570ef   | Blue/400 #53b1fd   | `--icon-info`                     | `text-icon-info`                             |
| Effect/Shadow                                    | Ink/8 #1a262914    | Black/64 #000000a3 | `--effect-shadow`                 | `shadow-sm…xl`                               |
| Effect/Shadow-Soft                               | Ink/4 #1a26290a    | Black/64 #000000a3 | `--effect-shadow-soft`            | `shadow-xs`                                  |
| Effect/Focus                                     | Green/24 #19a8633d | Green/24 #19a8633d | `--effect-focus`                  | `shadow-focus`                               |
| Focus/Danger color                               | Red/24 #f045383d   | Red/24 #f045383d   | `--effect-focus-danger`           | `shadow-focus-danger`                        |
| Component/Button/Secondary-Bg                    | Ink/100 #eeeff0    | Ink/800 #293941    | `--secondary`                     | `bg-secondary`                               |
| Component/Button/Secondary-Bg-Hover              | Ink/200 #dddfe1    | Ink/700 #3e4d54    | `--secondary-hover`               | `bg-secondary-hover`                         |
| Component/Button/Outline-Bg                      | White #ffffff      | Ink/900 #1a2629    | `--outline`                       | `bg-outline`                                 |
| Component/Button/Outline-Bg-Hover                | Ink/50 #f6f7f7     | Ink/800 #293941    | `--outline-hover`                 | `bg-outline-hover`                           |
| Component/Button/Tinted-Bg                       | Green/100 #dff3e9  | Green/900 #0e422a  | `--tinted`                        | `bg-tinted`                                  |
| Component/Button/Tinted-Bg-Hover                 | Green/200 #bae5d0  | Green/900 #0e422a  | `--tinted-hover`                  | `bg-tinted-hover`                            |
| Component/Button/Tinted-Fg                       | Green/800 #105836  | Green/400 #52be8a  | `--tinted-foreground`             | `text-tinted-foreground`                     |
| Component/Button/Primary-Disabled-Bg             | Green/100 #dff3e9  | Ink/800 #293941    | `--primary-disabled`              | `bg-primary-disabled`                        |
| Component/Button/Primary-Disabled-Fg             | Green/400 #52be8a  | Ink/600 #58656b    | `--primary-disabled-foreground`   | `text-primary-disabled-foreground`           |
| Component/Input/Bg                               | White #ffffff      | Ink/900 #1a2629    | `--field`                         | `bg-field`                                   |
| Component/Input/Bg-Disabled                      | Ink/50 #f6f7f7     | Ink/800 #293941    | `--field-disabled`                | `bg-field-disabled`                          |
| Component/Input/Border                           | Ink/200 #dddfe1    | Ink/700 #3e4d54    | `--input`                         | `border-input`                               |
| Component/Input/Border-Hover                     | Ink/300 #bfc4c6    | Ink/600 #58656b    | `--input-hover`                   | `border-input-hover`                         |
| Component/Toggle/Track-Off                       | Ink/200 #dddfe1    | Ink/700 #3e4d54    | `--toggle-track`                  | `bg-toggle-track`                            |
| Component/Toggle/Knob                            | White #ffffff      | White #ffffff      | `--toggle-knob`                   | `bg-toggle-knob`                             |
| Component/Table/Header-Bg                        | Ink/50 #f6f7f7     | Ink/800 #293941    | `--table-header`                  | `bg-table-header`                            |
| Component/Table/Row-Hover                        | Ink/50 #f6f7f7     | Ink/800 #293941    | `--table-row-hover`               | `bg-table-row-hover`                         |
| Component/Table/Row-Selected                     | Green/50 #f1faf6   | Green/950 #082a1a  | `--table-row-selected`            | `bg-table-row-selected`                      |
| Component/Nav/Item-Active-Bg                     | Green/50 #f1faf6   | Green/950 #082a1a  | `--nav-active`                    | `bg-nav-active (sidebar-primary)`            |
| Component/Nav/Item-Active-Fg                     | Green/700 #137144  | Green/400 #52be8a  | `--nav-active-foreground`         | `text-nav-active-foreground`                 |
| Component/Nav/Item-Hover-Bg                      | Ink/50 #f6f7f7     | Ink/800 #293941    | `--nav-hover`                     | `bg-nav-hover (sidebar-accent)`              |
| Component/Tooltip/Bg                             | Ink/900 #1a2629    | Ink/50 #f6f7f7     | `--tooltip`                       | `bg-tooltip`                                 |
| Component/Tooltip/Fg                             | White #ffffff      | Ink/900 #1a2629    | `--tooltip-foreground`            | `text-tooltip-foreground`                    |
| Component/Skeleton/Bg                            | Ink/100 #eeeff0    | Ink/800 #293941    | `--skeleton`                      | `bg-skeleton`                                |
| Component/Skeleton/Shine                         | Ink/50 #f6f7f7     | Ink/700 #3e4d54    | `--skeleton-shine`                | `via-skeleton-shine`                         |
| Component/Segmented/Track                        | Ink/100 #eeeff0    | Ink/700 #3e4d54    | `--segmented-track`               | `bg-segmented-track`                         |
| Component/Segmented/Active-Fg                    | White #ffffff      | Ink/900 #1a2629    | `--segmented-active-foreground`   | `text-segmented-active-foreground`           |
| Component/Chip/Bg                                | Ink/50 #f6f7f7     | Ink/800 #293941    | `--chip`                          | `bg-chip`                                    |
| Component/Chip/Bg-Hover                          | Ink/100 #eeeff0    | Ink/700 #3e4d54    | `--chip-hover`                    | `bg-chip-hover`                              |
| Component/Chip/Selected-Bg                       | Green/50 #f1faf6   | Green/950 #082a1a  | `--chip-selected`                 | `bg-chip-selected`                           |
| Component/Chip/Selected-Fg                       | Green/700 #137144  | Green/400 #52be8a  | `--chip-selected-foreground`      | `text-chip-selected-foreground`              |
| Component/Chip/Selected-Border                   | Green/600 #168c53  | Green/500 #19a863  | `--chip-selected-border`          | `border-chip-selected-border`                |
| Component/Currency/Bg                            | Green/50 #f1faf6   | Green/950 #082a1a  | `--currency`                      | `bg-currency`                                |
| Component/Currency/Fg                            | Green/700 #137144  | Green/400 #52be8a  | `--currency-foreground`           | `text-currency-foreground`                   |
| Component/Circle-Button/Bg                       | Ink/50 #f6f7f7     | Ink/800 #293941    | `--circle-button`                 | `bg-circle-button`                           |
| Component/Circle-Button/Floating-Bg              | White #ffffff      | Ink/900 #1a2629    | `--circle-button-floating`        | `bg-circle-button-floating`                  |
| Toast icon (binds Color/Green/400)               | Green/400 #52be8a  | Green/400 #52be8a  | `--toast-icon-success`            | `text-toast-icon-success`                    |
| Toast icon (binds Color/Red/400)                 | Red/400 #f97066    | Red/400 #f97066    | `--toast-icon-destructive`        | `text-toast-icon-destructive`                |
| Component/Chart/Highlight                        | Green/500 #19a863  | Green/400 #52be8a  | `--chart-1`                       | `bg-chart-1`                                 |
| Component/Chart/Muted                            | Ink/200 #dddfe1    | Ink/700 #3e4d54    | `--chart-2`                       | `bg-chart-2`                                 |
| Component/Chart/Grid                             | Ink/100 #eeeff0    | Ink/800 #293941    | `--chart-grid`                    | `stroke-chart-grid`                          |
| Component/Chart/{Brand,Info,Warning,Danger}-Area | #13714447          | #19a86361          | `--chart-brand-area`              | `--chart-{tone}-area`                        |
| Component/Chart/{tone}-Fade                      | #13714400          | #19a86300          | `--chart-brand-fade`              | `--chart-{tone}-fade`                        |
| Component/Chart/{tone}-Glow                      | #13714438          | #19a86399          | `--chart-brand-glow`              | `--chart-{tone}-glow`                        |
| Component/Shell/Bg (dark: G9)                    | Ink/50 #f6f7f7     | — (gap DS-G9)      | `--shell`                         | `bg-shell`                                   |
| Component/Shell/Panel                            | White #ffffff      | Ink/900 #1a2629    | `--shell-panel`                   | `bg-shell-panel`                             |
| Component/Shell/Card                             | White #ffffff      | #0f171a8c          | `--shell-card`                    | `bg-shell-card`                              |
| Component/Shell/Card-Border                      | Ink/200 #dddfe1    | #3e4d54b2          | `--shell-card-border`             | `border-shell-card-border`                   |
| Component/Shell/Field (dark: G9)                 | White #ffffff      | — (gap DS-G9)      | `--shell-field`                   | `bg-shell-field`                             |
| Component/Shell/Frame-Stroke (dark: G9)          | Ink/200 #dddfe1    | — (gap DS-G9)      | `--shell-frame-stroke`            | `border-shell-frame-stroke`                  |
| Component/Shell/Ambient (dark: G9)               | #13714414          | — (gap DS-G9)      | `--shell-ambient`                 | `bg-shell-ambient`                           |
| Component/Shell/Shadow                           | #0f171a14          | #19a86329          | `--shell-shadow`                  | `shadow-shell`                               |

Unused on purpose: `Component/Mobile/*` (Card-Bg, Card-Border, Hero-Tint) and `Radius/Mobile/*` are mobile-app only and are added when a web screen needs them. `Component/Segmented/Active-Bg` is not bound by the Segmented Control (its active segment binds Background/Brand), so it has no token.

## Type, radius, effects, motion, spacing

| Figma                                            | Code                                                                                  | Utility                                                                    |
| ------------------------------------------------ | ------------------------------------------------------------------------------------- | -------------------------------------------------------------------------- |
| Font/Family "thmanyah sans"                      | `--font-sans: 'IBM Plex Sans Arabic'` (ADR 0004 stand-in)                             | `font-sans`                                                                |
| Font/Weight Regular, Medium, Bold, Black         | 400, 500, 700, 700 (Black maps to Bold, ADR 0004)                                     | `font-normal`, `font-medium`, `font-bold`                                  |
| Size/2xs…5xl with Line/2xs…5xl                   | 11/16, 12/18, 14/22, 16/26, 18/28, 20/30, 24/34, 30/40, 36/48, 48/60                  | `text-2xs` … `text-5xl` (size and line height together)                    |
| Tracking/none                                    | 0 (Tailwind default)                                                                  | —                                                                          |
| Body/XS/{Medium,Bold}                            | 11/16 · 500/700                                                                       | `text-2xs font-medium`                                                     |
| Body/SM/{Regular,Medium,Bold}                    | 12/18                                                                                 | `text-xs` + weight                                                         |
| Body/MD/{Regular,Medium,Bold}                    | 14/22                                                                                 | `text-sm` + weight                                                         |
| Body/LG/{Regular,Medium,Bold}                    | 16/26                                                                                 | `text-base` + weight                                                       |
| Heading/XS, SM, MD, LG, XL                       | 16/26, 18/28, 20/30, 24/34, 30/40 · 700                                               | `text-base` … `text-3xl` + `font-bold`                                     |
| Display/MD, LG                                   | 36/48 · 700, 48/60 · 900 → 700                                                        | `text-4xl`, `text-5xl` + `font-bold`                                       |
| Number/SM, MD, LG, XL                            | 14/22 · 500, 16/26 · 500, 24/34 · 700, 30/40 · 700                                    | size + weight + `tabular-nums`                                             |
| Eyebrow                                          | 12/18 · 500                                                                           | `text-xs font-medium`                                                      |
| Radius/none, xs, sm, md, lg, xl, 2xl, 3xl, full  | 0, 4, 6, 8, 12, 16, 20, 24, 999                                                       | `rounded-none`, `-xs`, `-sm`, `-md`, `-lg`, `-xl`, `-2xl`, `-3xl`, `-full` |
| Shadow/XS, SM, MD, LG, XL, Top, Inner            | 0 1 2 0 (soft); 0 2 4 -1; 0 6 12 -2; 0 12 24 -4; 0 24 48 -12; 0 -2 8 0; inset 0 1 2 0 | `shadow-xs` … `shadow-xl`, `shadow-top`, `inset-shadow-inner`              |
| Focus/Brand, Focus/Danger                        | 0 0 0 3px Effect/Focus; 0 0 0 3px #F045383D                                           | `shadow-focus`, `shadow-focus-danger`                                      |
| Component/Shell/Shadow                           | 0 4 16 0                                                                              | `shadow-shell`                                                             |
| Duration/instant, fast, normal, slow, slower     | 0, 150, 250, 400, 700 ms                                                              | `duration-0`, `-150`, `-250`, `-400`, `-700` (default transition 150 ms)   |
| Easing/standard, enter, exit, emphasized, spring | (0.2,0,0,1), (0,0,0.2,1), (0.4,0,1,1), (0.3,0,0,1), (0.34,1.56,0.64,1)                | `ease-standard`, `-enter`, `-exit`, `-emphasized`, `-spring`               |
| Skeleton shimmer                                 | 1200 ms linear, right → left                                                          | `animate-shimmer`                                                          |
| Space/0…96                                       | Tailwind's 4 px scale (2, 6, 10 px = `0.5`, `1.5`, `2.5`)                             | `p-*`, `gap-*`                                                             |
| Grid 1440 · 12 cols · margin 32 · gutter 24      | Tailwind default breakpoints; shell widths come with the shell step                   | —                                                                          |

Reduced motion: transitions shorten to 150 ms (`app.css`), slides and the shimmer stop (`motion-reduce:`), spinners keep turning.
