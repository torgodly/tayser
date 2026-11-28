# Responsive and RTL from fixed frames

Contents
- What the frames tell you
- Choosing breakpoints
- Default reflows
- Fluid sizing rules
- Widths to check
- RTL: designs drawn in one direction, mirror or not, typography, the RTL check

A Figma frame is one sample width, drawn in one direction. The code must work at every width
from 320 px up and in both directions.

## What the frames tell you

| Signal (from `get_metadata` and the design context) | Meaning |
| --- | --- |
| Several frames of one screen (e.g. 390, 768, 1440 wide) | Sample points. The layout changes somewhere between them |
| Auto layout "fill" children | Fluid: they grow with the frame |
| Constraints "left and right" or "scale" (no auto layout) | Stretch with the frame |
| A layout grid (columns, gutter, margin) | The content container and column count at that width |
| Fixed-width elements inside a wide frame | Usually the content's max width, not a fixed width |
| Annotations ("stacks on mobile", "max width 1200") | Requirements: they beat inference |
| One frame only | The designer did not decide. Infer, then confirm |

Resize test: designers are told to resize frames in Figma to check behaviour. If a frame was
built with auto layout and fill, its intent survives resizing; read the sizing modes, not the
pixel widths.

## Choosing breakpoints

1. **The project's breakpoints**, recorded in `docs/design-system.md` by `design-system-kit`.
   Always first.
2. **What the design implies:** a breakpoint sits where a region must change (columns drop,
   sidebar collapses), between two frame widths. Snap it to the project's scale and list it in
   the report. Never create a breakpoint at each frame's exact width.
3. **The stack defaults** (the pack's stack file names them) when the design and tokens are silent.

With one frame only (or frames that don't show a region's small-screen form), apply the
default reflows below and list each one in the report. Ask only when a screen has a pattern the
table doesn't cover (e.g. a split-pane editor, a canvas, a wide comparison view), with a
proposal, batched with the feature's stop-and-ask items.

## Default reflows

The owner accepted these as kit defaults. Use them wherever the design is silent, and list every
one you applied in the report.

| Desktop pattern | Small screens |
| --- | --- |
| Multi-column card grid | Fewer columns: `repeat(auto-fill, minmax(…))` or a column count per breakpoint |
| Two panels side by side (form + summary, text + image) | Stacked in reading order (DOM order, not reversed) |
| Sidebar navigation | The kit's drawer or sheet behind a menu button |
| Data table | Horizontal scroll inside its own container; a stacked card list only if the owner wants it |
| Toolbar or filters in one row | Wrap; secondary actions move into an overflow menu |
| Hero with media beside text | Text first, media after |
| Fixed-width form | Full width up to a max width (about 40rem) |
| Dialog | Full-height sheet or full-screen dialog |
| Long text lines | `max-width` about 65ch at every width |
| Dense icon buttons | Targets of at least 44 px on touch-first screens |

Type and spacing tokens stay the same across widths unless the design or the tokens define
responsive steps. Never shrink text below the token scale to make content fit.

## Fluid sizing rules

- Page content: the kit container (max-width token plus inline padding), centered.
- No fixed width except intrinsic things: icons, avatars, control heights, thumbnails.
- Flex children with text get `min-width: 0` so they can wrap or truncate.
- Media: `width: 100%`, `height: auto`, and `aspect-ratio` or width/height attributes
  (performance-ux: no layout shift).
- Components used in slots of different widths (a card in a sidebar and in the main area)
  use container queries, not viewport breakpoints.
- Mobile-first: base styles come from the smallest frame; larger widths add changes.

## Widths to check

320 px (WCAG reflow), each frame's width, one pixel either side of each breakpoint, a wide
desktop (1920 px or more: content stays capped), and 200 % zoom. Nothing scrolls sideways
except elements meant to (tables, carousels).

## RTL

The full rules (logical properties, icon mirroring table, bidi isolation, formatting) are
canonical in [i18n-rtl](../../frontend-architecture/references/i18n-rtl.md). This section
covers what changes when the source is a design.

### Designs drawn in one direction

- Most frames are drawn LTR even for an Arabic-first product, or RTL only. Either way, build
  once with logical properties, and the other direction follows from `dir`.
- Read "left" and "right" in the design as "start" and "end" of the frame's direction. In an RTL
  frame, the element on the right is at the start.
- Flex and grid already follow `dir`. Never add reversed rows or swapped orders for RTL.
- When both LTR and RTL frames exist and differ beyond mirroring (a different layout, not a
  mirror), implement both deliberately and confirm the difference is intended.

### Mirror or not (design-specific cases)

| Element | In RTL |
| --- | --- |
| Back/next arrows, chevrons, breadcrumb separators, steppers, progress direction | Mirror |
| Slide-in panels, carousels, swipe direction, directional motion | Mirror (transforms are physical, so use the `rtl:` variant) |
| Asymmetric shadows, offsets, gradients drawn along the inline axis | Mirror |
| Illustrations with a direction (a person walking, an arrow drawn into the art) | Ask the designer; never flip text or logos inside them |
| Logos, brand marks, media controls, clocks, checkmarks | Never mirror |
| Numbers, amounts, phone numbers, codes | Never mirror; isolate always-LTR values |
| Chart time axes | A product decision; ask once and record it |

### Typography and expansion

- The Arabic font family comes from the theme (`design-system-kit`). A design font without
  Arabic glyphs is a design-vs-rule conflict.
- Drop letter-spacing and uppercase for Arabic text, even if the text style sets them.
- Arabic needs more line height. Never fix the height of a text container.
- Translations change length. Buttons, tabs, and labels must grow or wrap, never clip.
- Mixed-direction values (names, emails, IBANs inside Arabic text) are isolated (`bdi`, or
  `dir="ltr"` for always-LTR values).

### The RTL check

Render the screen in the RTL locale at every width you checked. Compare it with the RTL frame,
if one exists; otherwise check that it is a mirror of the LTR frame, except for the
never-mirror items. Directional icons point the right way, and nothing overlaps or clips.
