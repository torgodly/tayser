---
name: design-system-kit
description: "Use when a project's UI comes from a design file (Figma MCP) and its UI kit must be built or synced before screens: variables and modes to theme tokens, components and variants to kit components, Code Connect or its mapping fallback, icons, fonts, assets, design changes, gaps for the designer. The design file stays read-only. Not for screens from frames (design-implementation) or React APIs."
---

# Design System Kit

Turns a designer's file into the project's **UI kit** before screens are built: tokens in the
theme, kit components on the primitives library, a mapping from every design piece to its code,
and `docs/design-system.md`. Screens then come from the kit (`design-implementation`). Packs add
`references/stack-*.md` here (paths, theme syntax, variant code); read them before Step 4.

## Ground rules

1. **The design file is read-only.** No `use_figma` write, variable code syntax, description,
   or Code Connect mapping without the owner's approval for that write.
2. **Primitives library first.** Every kit component starts from the project's primitives,
   themed with tokens. Never hand-roll a primitive, rename-wrap one, or copy Figma layers.
3. **Never invent.** A value, mode, state, variant, or component the design lacks goes on the
   gap list. A kit rule (accessibility, RTL, async states) that needs a missing piece gets the
   primitive's default with existing tokens, reported as "kit default, confirm".
4. **One home per fact.** Values in the theme file; the Figma-to-code mapping in
   `docs/design-system.md`; component purpose in a one-line doc comment. No second copy.
5. **Roles, not values.** Components use semantic tokens only.

## Works with

- **Figma plugin skills** own the tool mechanics: `figma-use` before any `use_figma` (read-only
  too), `figma-design-to-code` before `get_design_context`, `figma-code-connect` for templates.
  `figma-generate-library` and `figma-generate-design` only when the owner asks for a Figma change.
- **`frontend-architecture`** for component APIs and tokens; **`package-first`** for any package.
- **`design-implementation`** consumes the kit and calls this skill for a missing piece.

## When to run

| Situation | Run |
| --- | --- |
| Project starts from a design file | Stages 1–3 below, before the first screen |
| A screen needs one missing token or component | Steps 1–8 for that piece only |
| The design changed, or drift was found | Step 10 |

## Step 0: Stages and preconditions

A full kit build doesn't fit one session. Run it as three stages; each ends with
`docs/design-system.md` updated, so the next stage resumes from the docs.

| Stage | Steps | Ends with |
| --- | --- | --- |
| 1. Inventory and tokens | 1–4 | Kit proposal approved; theme written |
| 2. Assets and components | 5, 6, 8 | Kit rendered and checked; component map rows |
| 3. Mapping and report | 7, 9 | Component map final; Code Connect where allowed; report |

Preconditions: Figma MCP connected (not authorized → ask the owner; never rebuild from pasted
screenshots); file key and node ids from the owner's links, one `create_session`; baseline
present (primitives with RTL, i18n, lint, `docs/`), otherwise propose the missing pieces to the owner first.

## Stage 1: Inventory and tokens

**Step 1: Inventory (read-only).** Tool table and fallbacks: [figma-inventory](references/figma-inventory.md).

1. `get_metadata` without a node id: classify pages (foundations, components, icons, screens, archive).
2. `get_libraries`, then one batched `search_design_system` (components, variables, styles).
3. `get_variable_defs` on the foundation frames and one frame per mode (light, dark).
4. `get_context_for_code_connect` and `get_screenshot` per component set.
5. Only if a hole remains: [scripts/figma-read-variables.js](scripts/figma-read-variables.js) or
   [scripts/figma-read-components.js](scripts/figma-read-components.js) via `figma-use`.

Draft `docs/design-system.md` from [templates/design-system.md](templates/design-system.md).

**Step 2: Gaps.** Check the inventory against [sync-and-gaps](references/sync-and-gaps.md): raw
values, near-duplicates, missing dark values or states, contrast failures, fonts without Arabic.
One gap row each, with the node link. Resolve none by guessing.

**Step 3: Kit proposal (ask once, ≤ 15 lines).** Token layers, component list with each one's
primitive, packages needed, Figma writes requested, and the gap list for the designer.
"Approve all" is the normal answer. End the turn and wait.

**Step 4: Tokens into the theme.** Primitives → semantic roles per mode → exposed to the
framework → type, radius, shadow, motion, z-index, breakpoints → default palette removed. Done
when every variable is mapped, unused with a reason, or a gap. [token-mapping](references/token-mapping.md)

## Stage 2: Assets and components

**Step 5: Fonts, icons, assets.** One icon set, licensed fonts with Arabic glyphs, downloaded
assets (never temporary Figma URLs, never redrawn). [assets-icons-fonts](references/assets-icons-fonts.md)

**Step 6: Kit components.** Primitives first, then composites; Figma properties → props; every
state; RTL. Domain components ("order row") wait for the first screen that uses them. One-line
doc comment each. [components-and-variants](references/components-and-variants.md)

**Step 8: Verify the kit.** Render every component in all variants, light/dark, LTR/RTL, and
compare with each set's screenshot ([visual-verification](../design-implementation/references/visual-verification.md)).
No raw value outside the theme [enforce: the pack's arbitrary-color lint rule and the residue
scan]; contrast passes; visible focus; behaviour tests per the stack's testing skill.

## Stage 3: Mapping and report

**Step 7: Component map.** One row per kit component in `docs/design-system.md`: Figma name,
key, node link → import, and the option → prop value map. This is the mapping on every Figma
plan. Code Connect publishes it into Figma only with an Organization or Enterprise plan, a
published library, and owner approval; try one mapping first. [component-mapping](references/component-mapping.md)

**Step 9: Report.** `docs/design-system.md` complete and ≤ 300 lines; catalogs regenerated. Report: components built, tokens added, kit defaults to confirm, gaps sent,
Figma writes done, remaining visual differences.

## Step 10: Keep design and code in sync

Re-run Step 1 on the changed areas and diff against the map. Value changes touch the theme
only; renames touch the map only; new or restructured pieces go through Steps 2–7. Breaking prop
changes need the owner. Never push code into Figma unless asked.
[Sync procedure](references/sync-and-gaps.md#sync-procedure)

## Checklist

- [ ] Every variable, style, and library component mapped, unused with a reason, or a gap.
- [ ] No invented value, mode, state, or component; gaps sent once with the proposal.
- [ ] Theme holds every value; components use semantic roles; default palette removed.
- [ ] Kit components come from the primitives library; no copied layers or rename wrappers.
- [ ] Component map row for every kit component; kit checked in light, dark, LTR, and RTL.
