# Design system

How the UI kit maps to the design file. Maintained with the `design-system-kit` skill; linked
from the atlas. Values live in the theme file, component purpose in doc comments (see the
components catalog); this doc holds only the bridge between Figma and code. Over 300 lines →
split into `docs/design-system/` (README, tokens, components, assets).

## Source

| Item | Value |
| --- | --- |
| Design file | [<file name>](<figma file link>) |
| Library | [<library name>](<library file link>), or "local to the design file" |
| Synced | <YYYY-MM-DD>, <designer's version label or "none"> |
| Theme file | `<path to the theme file>` |
| Primitives library | <registry and base library>, RTL on |
| Figma plan | <plan>. Code Connect: <on: simple mappings or template files> or <off: reason, e.g. "no Organization or Enterprise plan"> |
| Component mapping | The component map below (always), plus Code Connect when on |
| Kit preview | <route or surface where every kit component renders, or "none"> |

## Token architecture

| Figma collection | Modes | Layer | Code |
| --- | --- | --- | --- |
| <Primitives> | <Value> | primitive | `--palette-*`, not utilities |
| <Color> | <Light, Dark> | semantic | role variables per mode |

Mode selection: <how light and dark are chosen and stored>. Other modes: <brand, density,
breakpoint, locale, or "none">.

## Tokens

One row per Figma variable or style: mapped, unused (with the reason), or a gap ID.

| Figma (collection / name) | Light | Dark | Code token | Utility | Notes |
| --- | --- | --- | --- | --- | --- |
| <Color / color/bg/primary> | <alias (hex)> | <alias (hex)> | `<--primary>` | `<bg-primary>` | <registry role, contrast> |

Type scale, radius, shadows, motion, layers, and breakpoints use the same table, grouped under
sub-headings.

## Component map

The mapping from design components to kit components, on every plan. Before implementing a
frame, match each instance to a row by component name or key and read its variant string
through the value map. No row → run `design-system-kit` for that component first.

| Figma component | Key | Kit component | Import | Value map | Slots and text | No prop | Code Connect | Status |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| [<Button>](<node link>) | `<component key>` | `<Button>` | `<import path>` | <Variant: Primary→default, Danger→destructive; Size: S→sm, M→default, L→lg> | <Icon→child icon; Label→children> | <State→CSS states> | <off, simple, or template> | <built> |

Write property and option names exactly as Figma reports them, with one syntax in every row
(`Property: Option→value, …; Next: …`). Every option appears in the value map or under "No prop".

Edited registry primitives (re-check after re-adding one from the registry): <list>.
Domain components from the library (built in their features): <list with node links>.

## Icons and assets

| Asset | Figma source | Code | Notes |
| --- | --- | --- | --- |
| Icon set | <library name> | <icon package or icon folder> | <naming rule; exceptions> |
| Directional icons (mirror in RTL) | <list> | | <confirmed by designer on date> |
| <Logo, full, dark background> | [node](<link>) | `<path>` | <alt text key; clear space> |
| <Font family> | <text styles> | <loader or font folder> | <weights; scripts; license> |

## Decisions

| Date | ID | Decision | Approved by | Change |
| --- | --- | --- | --- | --- |
| <YYYY-MM-DD> | <DS-01> | <decision> | <owner / designer via owner> | <what changed> |

## Gaps (blocked on design)

Kit pieces not built because the design is missing or inconsistent. Remove a row when answered
(it moves to Decisions).

| ID | Kit piece | Question | Asked |
| --- | --- | --- | --- |
| <DS-02> | <Card padding> | <off-grid 18 px: 16 or 20?> | <YYYY-MM-DD> |
