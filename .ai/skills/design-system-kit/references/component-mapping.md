# Component mapping: the docs component map, then Code Connect

Contents
- 1. Why the kit maps components
- 2. The docs component map (every plan)
- 3. How screens use the map
- 4. Code Connect: when it applies
- 5. Code Connect: two tiers
- 6. Order and rules
- 7. Verification
- 8. Keeping mappings current

The docs component map is the mapping on every project. Code Connect is an extra layer that
publishes the same mapping into Figma, and only on an Organization or Enterprise plan. Without
that plan, which is the common case, the docs map alone carries the mapping. Template-file
mechanics belong to the Figma plugin skill `figma-code-connect`; stack setup is in the stack file.

## 1. Why the kit maps components

Without a mapping, an agent reading a frame sees layers and reference markup and rebuilds them,
which is the main source of duplicate components. With one, each design instance resolves to a
kit component with the right props. The value map (Figma option → prop value) is also the input
for Code Connect templates, so it is written once, in the docs.

## 2. The docs component map (every plan)

One table in `docs/design-system.md` (template: `templates/design-system.md`), one row per
library component in scope, written in Step 6 as each kit component is verified:

| Column | Content | Example |
| --- | --- | --- |
| Figma component | Component set name, linked to its node | Button (link with `node-id=12-40`) |
| Key | The component key from `search_design_system` (stable across renames) | `a1b2c3…` |
| Kit component | Export name | `Button` |
| Import | The import path | `@/components/ui/button` |
| Value map | Every VARIANT property: each option → prop value | `Variant: Primary→default, Danger→destructive; Size: S→sm, M→default, L→lg` |
| Slots and text | INSTANCE_SWAP, SLOT, TEXT, visibility BOOLEAN → children or slot props | `Icon→child icon; Label→children; Show icon→icon present` |
| No prop | Properties handled without props, and ignored ones | `State→CSS states; Theme→mode` |
| Status | built, feature (built on first use), gap ID | built |

Rules:
- Write property and option names exactly as `get_context_for_code_connect` returns them.
- Exhaustive: every option of every property appears in the value map or in "No prop".
- One syntax for every row (`Property: Option→value, Option→value; Next: …`), so agents can
  read it reliably.
- Domain components from the library get a row with status "feature", filled in when their
  feature component exists.
- Over about 40 rows, move the map to `docs/design-system/components.md` (linked from the doc).

## 3. How screens use the map

`design-implementation` reads the component map before reading any frame. For each instance:
1. If `get_code_connect_map` or the design context names a kit component (Code Connect), use it.
2. Otherwise match the instance's component (set name, or key from `search_design_system`) to a
   row, then read its variant string (`Variant=Danger, Size=M`) through the value map.
3. No row → a gap: run this skill scoped to that component, then continue.

## 4. Code Connect: when it applies

| Check | How | If not met |
| --- | --- | --- |
| Organization or Enterprise plan | `whoami` lists the plans. The vendor skill requires Organization or Enterprise. Figma's docs mention Professional too, but users on Professional report the mapping tools rejecting libraries outside those plans | Docs map only. Record it in the design-source decision |
| Plan really accepted | Send one simple mapping first (§5). A plan or library error means stop | Docs map only, with the error text in the decision |
| Components published to a library | `get_code_connect_suggestions` says "no published components", or the fallback components script shows `publishStatus` | Gap row: "publish the library or confirm scope"; docs map meanwhile |
| Write approval | Mappings are visible to the whole team in Dev Mode, so they are a write to the design file | Ask in the kit proposal; never map without approval |
| Kit component verified | Step 8 passed for it | Map later; never map to a placeholder |

## 5. Code Connect: two tiers

| Tier | What it gives | How | Needs |
| --- | --- | --- | --- |
| Simple mapping | Component name, source path, and a basic snippet | MCP: `get_code_connect_suggestions` (`excludeMappingPrompt: true` for a light list) → review with the owner → `send_code_connect_mappings`; one at a time: `add_code_connect_map` | No package. `label` = the stack's framework label; `source` = repo path; `componentName` = export name |
| Template file | A correct snippet per instance: options mapped to kit prop values, slots and icons resolved | One `.figma.ts` file per component, next to the component, published with the Code Connect CLI (`@figma/code-connect`) | Owner approval of the dev dependency (`package-first`), a token in a CI secret, the stack's lint and type setup |

Start with simple mappings. Add template files when the kit's prop values differ from Figma's
option names (usually) and the owner approves the CLI. Templates use the parserless format only:
framework parsers (`.figma.tsx`, `figma.connect()`) no longer receive updates. The MCP `template`
parameter is feature-flagged, so prefer committed files, reviewed and versioned with the component.

Token: the CLI reads `FIGMA_ACCESS_TOKEN` from the environment (CI secret store or the
developer's shell), never from the repo or `.env.example` values. Figma recommends a plan access
token for CI; personal tokens expire within 90 days.

## 6. Order and rules

1. **Primitives first, composites second.** Composite templates render nested primitives through
   their own templates, so those must exist first.
2. **Copy the value map from the docs.** Every VARIANT option maps (exhaustive), written in the
   kit's names (`Danger` → `destructive`).
3. **State, theme, direction, and breakpoint axes emit no props** (components-and-variants §4).
   Visibility booleans become present-or-absent slots.
4. **Never invent props.** If no kit prop fits a property, omit it and list it under "No prop".
5. **Icons.** A public icon set that matches the project's icon package needs no per-icon
   mapping when the component name equals the Figma name: record that naming rule in the docs.
   A custom set: one simple mapping per icon, sent in bulk.
6. **Copy text.** Snippets show the design's sample text; the implementing agent still routes
   copy through the translation function (the literal-text lint rule catches misses).
7. **Domain components** are mapped in the change that builds their feature component.

## 7. Verification

- Docs map: every kit component has a row; every value map is exhaustive against
  `get_context_for_code_connect`.
- Code Connect: `get_code_connect_map` on each set shows `componentName`, `source`, and label;
  `get_design_context` on a screen instance names the kit component with kit prop values.
- Template files: the CLI's parse command (stack file), and a test publish under a temporary
  `label` when the owner wants to try before replacing existing mappings.

## 8. Keeping mappings current

| Change | Same change must also |
| --- | --- |
| Kit component renamed or moved | Update the docs row; Code Connect `source` and `componentName` |
| Prop or variant value renamed in code | Update the value map; re-publish the template |
| Figma option added or renamed | Add it to the value map (and template), or a gap row |
| Kit component deleted | Remove the row; unpublish its mapping |
| New kit component | Add its row once verified; map it where Code Connect applies |
