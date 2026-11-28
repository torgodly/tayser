---
name: design-implementation
description: "Use when implementing a screen, flow, or component from a Figma frame or other design file: reading it through the Figma MCP, turning layers into semantic HTML, flex/grid, tokens, and kit components, responsive and RTL behaviour, omitted states, assets, and a render-and-compare loop. Pairs with figma-design-to-code. Not for building the UI kit (design-system-kit) or editing Figma files."
---

# Design Implementation

The result must **look like the design and read like a senior frontend developer wrote it**.
Figma layers record how a designer drew a picture, not how the UI is built: rebuild the intent
with semantic elements, flex/grid, tokens, kit components, fluid widths, RTL, and every state.
Never transcribe layers, canvas coordinates, or raw values.

## Works with

- **Figma plugin skills** own the tool mechanics (`figma-design-to-code` before
  `get_design_context`, `figma-implement-motion`, `figma-use` read-only); kit rules win on
  conventions ([vendor overlap](references/mcp-workflow.md#vendor-overlap)).
- **`design-system-kit`** owns the kit and the mapping in `docs/design-system.md`; run it first
  if missing, or for one missing token or component, then resume.
- Packs add `references/stack-*.md` here; code follows the stack's UI skill (`react-components`).

Need a `node-id` link per frame in scope (none → `get_metadata` and ask) and a final frame
(drafts → ask). Open items join `feature-workflow`'s single stop-and-ask question.

## Step 1: Read the design

Details: [mcp-workflow](references/mcp-workflow.md).

1. `create_session` once, then `get_metadata` on the frame: regions, sizes, instances, hidden layers.
2. `get_design_context` per region: styles, bound variables, assets, Code Connect, annotations.
3. `get_variable_defs` → tokens, through the mapping in `docs/design-system.md`.
4. `get_screenshot` at the frame's natural width: the **visual target**, never an asset.
5. `get_code_connect_map` → kit component per node. Unmapped → the docs component map, then
   `search_design_system`; still missing → `design-system-kit`.
6. Only when the screen has them: annotations, prototype flows, `get_motion_context`.

The reference code describes the design. It is not a draft of your code.

## Step 2: Plan to the screen's size

- **Simple screen** (a form, a list, a card, a settings page): no written plan. Apply the
  translation table (Step 3) and build (Step 4).
- **Complex screen** (many regions, overlays, custom layout, several widths or states): write a
  short map in the plan, one line per region: element, layout, kit components, states, reflow.
  Use the three questions in [layers-to-intent](references/layers-to-intent.md#the-three-questions).

Either way, a missing component, a state with no kit default, or a width the default reflows
don't cover goes on the stop-and-ask list.

## Step 3: Translate layers into intent

| Figma | Code |
| --- | --- |
| Auto layout | Flex with `gap` and padding tokens; grid flow or repeated rows → grid |
| Frame or group with no meaning, layout, or box | Nothing: children join the parent |
| Frame that is a region | One semantic element carrying its layout and box |
| Absolute position | Normal flow, unless truly overlaid (badge, caption, floating action) |
| Fixed width or height | Fluid: `max-width`, flex grow, intrinsic size; fixed only for icons, avatars, control heights |
| Text style | Typography token; heading level from the outline, not the size |
| Hex or raw number | Token by role; unbound → nearest token plus a drift note, or ask |
| Component instance | Kit component with props, even for a detached look-alike |

Full table and worked example: [layers-to-intent](references/layers-to-intent.md). Common
mistakes in the reference code: [anti-patterns](references/anti-patterns.md).

## Step 4: Build

Order: semantic regions and heading outline → layout with tokens → kit components at every
mapped or look-alike node → content (translated copy, server props, shared formatters; sample
text is seed data) → interactions → states, responsive, RTL, assets, motion.

- **Responsive:** a frame is one sample width. Breakpoints: the project's, then the frames',
  then the stack defaults. Where the design is silent, apply the default reflows and list them.
  Build from the smallest frame up; it works at 320 px. [responsive-and-rtl](references/responsive-and-rtl.md)
- **RTL:** logical properties only. Mirror directional icons and motion, never logos, media
  controls, or numbers. No letter-spacing or uppercase on Arabic.
  [RTL](references/responsive-and-rtl.md#rtl), [i18n-rtl](../frontend-architecture/references/i18n-rtl.md)
- **Omitted states** (loading, empty, error, success, hover, focus, disabled, long content): a
  design variant, else the kit default ([four async states](../performance-ux/SKILL.md#four-async-states-canonical)),
  else ask. Report the kit defaults used. [Table](references/states-assets-conflicts.md#states-the-design-omits)
- **Assets:** each in its slot, downloaded as the design context instructs; no temporary Figma
  URL; icons from the kit set; text never an image. [Procedure](references/states-assets-conflicts.md#assets)
- **Accessibility:** native controls, one `h1`, DOM order = reading order, visible labels, names
  on icon-only controls, `alt`, the kit focus ring, targets ≥ 24 px.
  [Checklist](../frontend-architecture/references/accessibility.md), [design traps](references/layers-to-intent.md#accessibility-from-the-design)

## Step 5: Design-vs-rule conflicts

Low contrast, small targets, placeholder-only labels, color-only meaning, text in images,
clipped Arabic: build to the kit rule without waiting and list each under *Needs owner* (design
value, rule, what you built). Never resolve one silently.
[Table](references/states-assets-conflicts.md#design-vs-rule-conflicts)

## Step 6: Verify and report

1. Render with the design's content, locale, theme, and viewport. Compare with the Figma
   screenshot region by region, fix, repeat. Then 320 px, RTL, states, and the keyboard.
   [visual-verification](references/visual-verification.md)
2. Run `node .ai/skills/design-implementation/scripts/scan-design-residue.mjs` (changed files,
   or pass paths): Figma ids, temporary URLs, raw colors, pixel values, Figma fonts, spacers,
   absolute- and wrapper-heavy markup. Fix each hit, or mark an unavoidable one
   `design-residue-ignore -- <reason>` on its line or the line above (line 1 for the file-level
   wrapper finding). [enforce: `scripts/scan-design-residue.mjs`]
3. Report: kit components used, mapping gaps, drift values, kit-default states, conflicts
   awaiting the owner, remaining visual differences.

## Checklist

- [ ] Kit components at every mapped or look-alike node; gaps sent to `design-system-kit`.
- [ ] Tokens only; residue scan clean or each hit justified.
- [ ] Works at 320 px, every frame width, and in RTL; nothing clipped.
- [ ] Omitted states from kit defaults or asked; conflicts flagged, not silently fixed.
- [ ] Render-and-compare done at the frame's viewport; remaining differences reported.
