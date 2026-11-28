# Components and variants: from Figma components to kit components

Contents
- 1. Classify every library component
- 2. Registry-first decision
- 3. Figma structure is not component structure
- 4. Property → prop translation
- 5. States
- 6. Sizes, density, and touch targets
- 7. RTL
- 8. Build and verify one kit component

Component API rules (variants vs split, slots, controlled props) are canonical in
[component-design](../../frontend-architecture/references/component-design.md). This file applies them to a
design library. Stack code (variant maps, file paths) is in the stack file.

## 1. Classify every library component

| Kind | Signals | Goes to |
| --- | --- | --- |
| Primitive | Single control or surface: button, input, select, checkbox, switch, badge, avatar, card, dialog, tabs, tooltip, toast, table parts | Kit now: the registry primitive, themed |
| Shared composite | Generic arrangement of primitives: page header, empty state, stat card, field with label and help, pagination | Kit now: shared composite |
| Domain component | Names a business noun or shows domain data: order row, invoice status, merchant card | Not the kit: a feature component, built with the first screen that uses it |
| Layout helper | Spacers, dividers, grids, "container" frames, safe areas | No component: layout utilities and tokens |
| Icon | Single vector glyph, often hundreds of them | The icon set ([assets-icons-fonts](assets-icons-fonts.md)) |
| Brand asset or illustration | Logo, mark, empty-state art | Assets |
| Documentation only | Swatches, spec cards, annotations kits, "how to use" frames | Nothing |

Scope the kit to v1: components that screens use (the `usage` counts) plus the primitives
those need. A library component no screen uses goes on the gap list ("in v1?"), not into code.

## 2. Registry-first decision

For each kit component, stop at the first rung that fits:

1. **The registry has it.** Add it with the registry's CLI, then theme it: tokens first (most of
   the look comes from role values), then the primitive's variant map for the variants and sizes
   the design defines. A new primitive that pulls a package needs approval (`package-first`).
2. **Composition of registry primitives** → a shared composite.
3. **The project's configured registries** (blocks, extra registry items) have a fit → same as
   rung 1, after checking what it installs.
4. **Nothing fits** → a new component built from primitives and tokens, with the reason in the
   component map.

Never: rebuild a primitive because its Figma layers differ; keep a second button for one
variant; wrap a primitive only to rename its props; let a composite reach into a primitive's
internals. Edits to vendored primitives stay token-only (the arbitrary-color lint rule and the
residue scan cover the primitives folder) and use logical utilities (reviewed by hand there,
because CLI output is exempt from the logical-utility rule). List every edited primitive in
`docs/design-system.md`, so re-adding it from the registry never silently drops design edits.

Library component close to a registry primitive but different (extra slot, different
structure): extend with a variant or slot if the structure is the same. Otherwise split and
build on the primitive ("Variant explosion" in component-design).

## 3. Figma structure is not component structure

- Frames, groups, and auto-layout wrappers inside a component are drawing structure. Rebuild the
  component with the primitive's own markup, flex or grid, and `gap`.
- Sub-components (`_Button/Base`, `.Label`) are building blocks for designers. They become a
  kit component only if they are used on their own in screens.
- Fixed widths in a component are usually sample content. Size by content and container,
  except fixed controls (icon buttons, avatars, control heights).
- Text in a component is sample copy. It becomes children or a prop, translated by the caller.
- The full layers-to-intent table: [layers-to-intent](../../design-implementation/references/layers-to-intent.md).

## 4. Property → prop translation

`get_context_for_code_connect` gives the exact property names and every option. Translate:

| Figma property | Kit API | Notes |
| --- | --- | --- |
| VARIANT visual axis (`Variant`, `Type`, `Style`, `Hierarchy`, `Emphasis`, `Tone`) | One variant key (`variant`, `tone`) in the variant map | Option names follow the registry when the meaning matches (`Primary` → the registry default, `Danger` → `destructive`); new options get purpose names |
| VARIANT `Size` | `size` key | Registry size names; each option must look different |
| VARIANT `State` (Default, Hover, Pressed, Focused, Disabled) | **No prop.** CSS states: hover, active, focus-visible, disabled | The variants with prototype reactions confirm this axis |
| VARIANT `State` (Error, Invalid) | **No prop.** `aria-invalid` styling from the field's validation | |
| VARIANT `State` (Selected, Checked, Open, Expanded, Active tab) | **No prop.** The primitive's own state (`data-state`, ARIA) | Controlled through the primitive's value props |
| VARIANT `State` (Loading) | A loading prop, if the registry or kit has the convention | Keeps size; announces busy |
| VARIANT `Theme` (Light, Dark) | **No prop.** Mode tokens | |
| VARIANT `Direction` (LTR, RTL) | **No prop.** `dir` plus logical utilities | |
| VARIANT `Device`, `Breakpoint` (Mobile, Desktop) | **No prop.** Responsive utilities | A genuine compact variant used side by side on one screen is a `size` |
| BOOLEAN `Show icon`, `Has description`, `Show badge` | **No boolean.** Optional slot: render the part when it is passed | Avoids dead props |
| BOOLEAN `Disabled`, `Required`, `Read only` | The native attribute | |
| TEXT `Label`, `Title`, `Placeholder`, `Helper` | `children` or a named string prop | Copy comes from the translation function at the call site |
| INSTANCE_SWAP `Icon`, `Leading icon`, `Avatar` | A slot (`ReactNode` or the stack's slot type), filled with an icon from the icon set | `preferredValues` lists the icons the designer intended |
| SLOT | `children` or a compound part | |
| Nested instance not exposed as a property | Composition: its own kit component, placed by the caller | |

Rules:
- **Exhaustive.** Every option of every property maps to code or is a gap row. No option is
  silently dropped; an option with no visual difference is a gap ("duplicate option?").
- **No invented props.** A prop exists only for a design property or a kit rule. A property
  with no code meaning (a designer helper such as `Show grid`) is recorded as ignored.
- **Record the value map.** The component map row lists Figma option → code value. Code
  Connect templates and `design-implementation` reuse it.
- **More than about 4 independent axes, or an axis that changes structure** → split the
  component (component-design "Variant explosion").

## 5. States

For every interactive kit component, fill this list from the design, then from the registry:

| State | Source order | If missing |
| --- | --- | --- |
| Default, hover, active (pressed) | Design variant → registry style with tokens | Registry style; report "kit default, confirm" |
| Focus visible | Design variant → registry ring with the `ring` token | Always present (accessibility); report as kit default |
| Disabled | Design variant → registry style | Kit default; check contrast exemption rules |
| Invalid / error | Design variant → registry `aria-invalid` style with `destructive` | Kit default; the message text is a screen concern |
| Loading | Design variant → kit convention (spinner, busy state, same size) | Kit default |
| Selected, checked, open | Design variant → primitive's `data-state` styles | Kit default |
| Empty, long content, truncation | Design → registry behaviour | Ask when truncation vs wrap changes meaning |

The four async states of screens (loading, empty, error, success) are `design-implementation`'s
concern. The kit supplies their building blocks (skeleton, empty state, error state).

## 6. Sizes, density, and touch targets

- Interactive targets are at least 24 × 24 CSS px. A design control below that (a 16 px icon
  button) keeps its look but gets the larger hit area. Report it (kit-rule conflict).
- Control heights come from the design's size variants; record them in the map.
- Density modes are tokens (token-mapping §6), not size props.

## 7. RTL

- Logical utilities only: start and end, never left and right; icons placed at start or end.
- Directional icons inside components (chevrons, arrows, back) mirror in RTL. Logos, media
  controls, checkmarks, and clocks never do. Confirm the designer's list of directional icons.
- Portaled content (popover, tooltip, menu) receives the direction (stack file).
- If the design has RTL variants, compare them with the mirrored LTR build. A difference beyond
  mirroring (different order, different icon) is a gap or a decision, never a `dir` prop.
- Check every kit component in RTL with Arabic text: wrapping, clipping, number isolation.

## 8. Build and verify one kit component

1. Inputs: the inventory row, `get_context_for_code_connect` properties, the set's screenshot,
   descriptions and annotations, token rows.
2. Rung from §2, then the API from §4. Write the value map into the component map.
3. Build with the stack's patterns. Tokens only; logical utilities; native element semantics.
4. One-line doc comment saying what it is for (the catalog entry).
5. Behaviour tests where it has behaviour (stack testing skill).
6. Render all variants and states, light and dark, LTR and RTL, on the stack's kit preview
   surface. Compare with the set's screenshot region by region
   ([visual-verification](../../design-implementation/references/visual-verification.md)). Fix
   differences or record each one as a decision with its reason.
7. Write its docs component map row; Code Connect it where the plan allows
   ([component-mapping](component-mapping.md)).

Done when: every Figma option maps or is a gap; every state has a source; the visual comparison
passes in both modes and directions; the docs row, doc comment, and mapping exist.
