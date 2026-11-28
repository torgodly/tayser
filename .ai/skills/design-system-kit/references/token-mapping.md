# Token mapping: Figma variables and styles into the theme

Contents
- 1. Token layers
- 2. Collections and modes → code
- 3. Naming translation
- 4. The mapping table
- 5. Light and dark
- 6. Other modes
- 7. Value conversion
- 8. Scales: type, spacing, radius, shadow, motion, layers, breakpoints
- 9. RTL and tokens
- 10. Interchange files (W3C DTCG)
- 11. Completeness checks

The theme file (the stack file names it) is the only place raw values appear in code. Its
syntax is in the stack file; this file decides what goes in it.

## 1. Token layers

| Layer | Holds | In code | Used by components? |
| --- | --- | --- | --- |
| Primitive | The raw palette and scales (`blue/500`, `gray/900`, `space/4`) | Plain custom properties (e.g. `--palette-blue-500`), never framework utilities | No |
| Semantic | Roles with a value per mode (`color/bg/primary` → light and dark) | The registry's role variables (e.g. `--primary`), exposed as utilities | Yes, only these |
| Component | Variables scoped to one component (`button/primary/bg`) | Rare. Aliases a semantic role → use that role in the component's variant map. Own raw value → gap: reusable role or one-off? | Through the variant map |

Keep the alias chain the designer built: a semantic role points at a primitive
(`--primary: var(--palette-blue-600)`), so a palette change stays a one-line edit. A semantic
variable with a raw value (no alias) is fine. Copy the value and note "no primitive".

## 2. Collections and modes → code

| Figma pattern | Code |
| --- | --- |
| Primitives collection, one mode | Primitive custom properties on the root, outside the framework theme |
| Semantic color collection, Light and Dark modes | Role variables: light values on the root, dark values under the dark selector (§5) |
| Spacing, radius, size collections, one mode | The framework scale (§8); named scales only when off the framework's grid |
| Typography variables or text styles | Font families and a named type scale (§8) |
| Effect styles | Shadow tokens |
| Paint styles (older files without variables) | Same as variables. Style folders named "Light/…" and "Dark/…" are modes: confirm with the designer |
| Grid styles | Container widths, columns, gutters, breakpoints (§8) |
| Brand, density, contrast, breakpoint, or locale modes | §6 |

## 3. Naming translation

Figma names serve designers; code names follow the project's registry. Rules, in order:

1. **Registry role first.** When a variable means what a registry role means, use the role's
   name, whatever the Figma path: `color/surface/default` → `background`, `color/text/default`
   → `foreground`, `color/action/primary` → `primary`, `color/text/on-primary` →
   `primary-foreground`, `color/border/default` → `border`, `color/focus` → `ring`,
   `color/bg/danger` → `destructive`.
2. **Designer's code syntax next.** A variable whose WEB code syntax names a variable that fits
   rule 1 or rule 3 keeps that name. A conflict between the two goes on the gap list.
3. **New roles follow the registry pattern.** A surface role plus a `-foreground` partner for
   its text and icons (`success` / `success-foreground`); kebab-case; named by purpose (`warning`,
   `info`, `brand`, `surface-raised`), never by appearance (`blue`, `light-gray`, `500`).
   A state color the designer defined as its own variable keeps the role plus the state
   (`primary-hover`); never derive one with opacity unless the design's value equals it.
4. **Primitives keep the designer's scale names**, flattened to kebab-case with a group prefix
   (`blue/500` → `--palette-blue-500`), so diffs against Figma stay obvious.
5. **Never derive by string replace alone** (`color/bg/primary` → `--color-bg-primary`) when
   rule 1 applies. Never rename a Figma variable to match code; the mapping table bridges them.
6. Two Figma variables with the same role and value → one code token plus a gap row
   ("duplicate role"). Same name, different values across collections → gap.

Common roles to look for (the registry may name more): `background`, `foreground`, `card`,
`popover`, `primary`, `secondary`, `muted`, `accent`, `destructive`, each with `-foreground`;
`border`, `input`, `ring`; `chart-1…n`; sidebar roles; plus status roles the design adds
(`success`, `warning`, `info`).

## 4. The mapping table

One table in `docs/design-system.md`, one row per Figma variable or style. It is the bridge for
Code Connect, `design-implementation`, and the sync diff (Step 10), so it records the values.

| Figma (collection / name) | Light | Dark | Code token | Utility | Notes |
| --- | --- | --- | --- | --- | --- |
| Color / color/bg/primary | blue/600 (#2563eb) | blue/400 (#60a5fa) | `--primary` | `bg-primary` | registry role |
| Color / color/text/on-primary | white | gray/950 | `--primary-foreground` | `text-primary-foreground` | contrast 5.0:1 / 9.1:1 |
| Primitives / blue/600 | #2563eb | (one mode) | `--palette-blue-600` | none | primitive |
| Spacing / space/4 | 16 | (one mode) | framework scale | `p-4`, `gap-4` | on the 4 px grid |
| Text style / Heading/H1 | Inter Semi Bold 32/40, -1% | | `--text-heading-1` | `text-heading-1` | |
| Color / color/bg/legacy | #f4f4f4 | — | none | none | unused: no instance on any screen |

Every row ends as: mapped, unused (with the reason), or a gap ID.

## 5. Light and dark

- Every semantic role needs a value in every mode. A missing dark value is a gap. Never derive
  it by inverting or darkening.
- Primitives stay single-mode. Only semantic roles change per mode.
- How the mode is chosen (system preference, a user toggle, or both, and where the choice is
  stored) is a product decision for the owner. The stack file shows the mechanism.
- A design with only a light mode ships light only. Do not add a dark theme nobody designed.
- Check contrast per mode for each role pair: text 4.5:1, large text, icons, and borders that
  carry meaning 3:1. Failing pairs → gap (kit-rule conflict, see sync-and-gaps §3).

## 6. Other modes

| Mode kind | Code | Notes |
| --- | --- | --- |
| Brand (white label, sub-brands) | One role set per brand under a brand selector (e.g. `[data-brand="x"]`) | Owner decides how a brand is chosen; never a prop per component |
| Density (compact, comfortable) | Spacing and size roles under a density selector | Only if the product exposes density |
| Contrast (high contrast) | Role overrides under `@media (prefers-contrast: more)` or a selector | Keep it if designed; don't invent one |
| Breakpoint (mobile, desktop values) | Values switch in media queries on the root, or responsive utilities per breakpoint | Typography and spacing often use this; record the breakpoint widths |
| Locale or script (Latin, Arabic) | Overrides under `:lang(ar)` (or `[dir="rtl"]` for direction-only values) | Font family, line height, letter spacing (§8) |

A mode the stack cannot express cleanly goes in the kit proposal with options. It never
becomes a component prop.

## 7. Value conversion

Copy the designer's values exactly. Convert units, never values.

| Figma value | Code | Example |
| --- | --- | --- |
| Color 0–1 RGBA | The theme's color format; convert losslessly (hex, or the registry's format such as `oklch`). Keep alpha | `{r:0.145,g:0.388,b:0.922}` → `#2563eb` |
| Size in px (type, spacing, radius) | `rem` = px / 16 for type and spacing; px is fine for borders and hairlines | 14 → `0.875rem` |
| Line height px | Unitless ratio = line height / font size (rounded to 3 decimals) | 20 on 14 → `1.429` |
| Line height % | Ratio = % / 100; `AUTO` → `normal` | 150% → `1.5` |
| Letter spacing % | `em` = % / 100 | -1% → `-0.01em` |
| Letter spacing px | `em` = px / font size | |
| Font style name | Numeric weight: Thin 100, Extra Light 200, Light 300, Regular 400, Medium 500, Semi Bold 600, Bold 700, Extra Bold 800, Black 900 | `Semi Bold` → `600` |
| Drop or inner shadow | `x y blur spread color`, `inset` for inner; several effects comma-joined in Figma order | `0 1px 2px 0 rgb(0 0 0 / 0.06)` |
| Layer or background blur | `filter: blur()` / `backdrop-filter: blur()` token | |
| Opacity on a paint | The color's alpha | |

The fallback variables script already prints hex colors, CSS shadows and blurs, and px or %
measures; effects with no CSS equivalent come back as `unsupported` (gap rows).

## 8. Scales: type, spacing, radius, shadow, motion, layers, breakpoints

- **Type.** Each text style becomes one named scale step by role (`display`, `heading-1…3`,
  `body`, `body-sm`, `caption`, `label`), carrying size, line height, letter spacing, and
  weight together. Headings get their level from the page outline, never from the style name.
  Arabic usually needs a taller line height and no letter spacing or uppercase: when the design
  has an Arabic text style or a locale mode, map it under `:lang(ar)`; otherwise ask.
- **Font families.** One sans stack that covers every script the product renders (Latin family
  first, Arabic family next, then system fallbacks). A second family only if the design has one
  (mono, display). Loading and licensing: [assets-icons-fonts](assets-icons-fonts.md).
- **Spacing.** A 4 px (or 8 px) grid maps onto the framework's numeric scale. Keep its base and
  record the Figma step → utility in the table. Off-grid values (5, 13, 18) are drift: gap row,
  never an arbitrary value.
- **Radius.** One radius scale. If the registry derives steps from one base radius but the
  design's steps don't match that formula, define each step explicitly from Figma.
- **Shadows.** Name by elevation purpose (`card`, `popover`, `dialog`), not by size.
- **Motion.** Durations and easings from variables, animation styles, or `get_motion_context`
  become named tokens (`fast`, `standard`, `emphasized`). Respect reduced motion.
- **Layers.** Z-index roles (`dropdown`, `sticky`, `dialog`, `toast`) only if the design or
  the registry needs them. Never numbers in components.
- **Breakpoints.** From grid styles or breakpoint modes when the design defines them; otherwise
  the framework defaults. Frame widths (390, 1440) are samples, not breakpoints. Record them.
  `design-implementation` reads them from `docs/design-system.md`.

## 9. RTL and tokens

- Tokens are direction-free: no `left`, `right`, `ltr`, or `rtl` in names or values.
- A shadow with a horizontal offset, or a directional gradient, needs a mirrored value in RTL.
  Flag it, and use the stack's RTL variant for that one token.
- Direction-only overrides (rare) go under `[dir="rtl"]`; script overrides (fonts, line height)
  go under `:lang(ar)`, because Arabic text can appear inside an LTR page.

## 10. Interchange files (W3C DTCG)

Default: no token file. The theme file is the code source and the Figma file the design source;
the mapping table connects them. Add a token pipeline only when tokens feed two or more
platforms (web plus mobile, email, or PDF), or when the designer ships DTCG exports every
release. The tool needs `package-first` (catalog row: design-token build). Then:

- Use the W3C Design Tokens format 2025.10 (stable): `.tokens.json` files; tokens are objects
  with `$value` and `$type`, optional `$description`, `$deprecated`, and `$extensions`; groups are
  plain objects; aliases are `{group.token}`; colors are objects with `colorSpace`,
  `components`, optional `alpha` and `hex`; dimensions are `{ value, unit }`.
- Modes go through the Resolver module (`.resolver.json`: sets plus modifiers such as
  `theme: light | dark`), or one file per mode as Figma's native export produces.
- Generate the theme file's token section from the JSON and mark it generated. Never edit both.

## 11. Completeness checks

- [ ] Every variable and style has a row: mapped, unused with a reason, or a gap ID.
- [ ] Every semantic role has a value in every mode; contrast pairs checked per mode.
- [ ] No component reads a primitive; no raw color, size, or shadow outside the theme.
- [ ] The framework's default palette is removed, so only design tokens exist.
- [ ] Type scale, radius, shadows, motion, and breakpoints are recorded in the table.
- [ ] `ALL_SCOPES` variables have a role confirmed (scopes tell you background vs text vs border).
