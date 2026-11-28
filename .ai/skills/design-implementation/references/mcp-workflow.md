# Figma MCP workflow for implementation

Contents
- Vendor overlap
- 1. Before the first call
- 2. Call sequence
- 3. Reading the reference code
- 4. Annotations and Dev Mode
- 5. Flows and prototypes
- 6. Large frames and context budget
- 7. Failures and fallbacks

The canonical Figma tool table (each tool, its key parameters, gotchas, and the tools never used
without an owner request) is [figma-inventory §1](../../design-system-kit/references/figma-inventory.md#1-tool-map-for-kit-work).
This file adds only what screen work needs: the order, what to take from each call, and how to
read the output. The vendor skills (`figma-design-to-code`, `figma-implement-motion`,
`figma-use`) own the mechanics.

## Vendor overlap

The Figma plugin skills own the tool mechanics: `skillNames`, screenshots, sparse responses,
asset downloads, SVG root sizes, Code Connect reuse, motion snippets. Follow them as written.
Kit guidelines rank above vendor skills, so on project conventions the kit wins:

- How positioning, structure, and values are translated is defined by this skill. The vendor
  only says to "translate raw absolute positioning into project-native layout".
- Text flattened into an image: the kit's i18n rule wins over "never substitute an asset".
  Write live, translated text and flag the layer.
- A kit icon that renders the same glyph is the vendor's "exact match in the codebase".
- Simple decoration (a divider, a solid circle, a plain gradient) as CSS with tokens is the
  kit's call. The vendor's "never redraw an asset" covers real assets: icons, logos,
  illustrations, and images.
- Motion uses the motion library the project already has. A new one (e.g. `motion`) is a
  dependency and needs owner approval (`package-first`); until then, adapt the CSS snippet.
- The design file is read-only: no `use_figma` writes, comments, or Code Connect mappings
  from this skill (mappings are `design-system-kit`'s, with owner approval).
- Verification: the vendor's asset checks, plus this skill's widths, RTL, states, and keyboard.

## 1. Before the first call

- Load the vendor `figma-design-to-code` skill. It is mandatory before `get_design_context`.
- Link parsing, ids, and the session: [figma-inventory §2](../../design-system-kit/references/figma-inventory.md#2-links-ids-and-the-session).
  Never guess or pass an empty `nodeId`.
- The remote server needs a link per frame. Only the desktop server can also read "the current
  selection".
- If the Figma tools are deferred, load all their schemas in one tool search
  (`select:get_metadata,get_design_context,get_screenshot,…`).
- Authentication belongs to the owner. If a tool reports it is not authorized, ask the owner to
  connect the Figma MCP server; never work from guesses meanwhile.

## 2. Call sequence

Parameters and gotchas per tool: the canonical table linked above. Order for a screen:

1. `create_session` once; its id goes on every later file call.
2. `get_metadata` on the frame. Take the region tree, node types, sizes, frame widths, repeated
   siblings, overlaps, and hidden layers. Never take x/y positions as layout.
3. `get_design_context` per region, with `skillNames` as the vendor skill says and
   `clientFrameworks`/`clientLanguages` from the stack file (or `unknown`). Take styles, bound
   variables, Code Connect snippets, asset URLs, annotations, and the trailing `IMPORTANT`
   instructions (follow them). Never take the markup structure or the arbitrary values.
4. `get_variable_defs` on the frame. Take the variable and style names; map them to tokens.
5. `get_screenshot` per frame, `maxDimension` at least the frame's natural width. It is the
   visual target, downloaded into a scratch folder, never an image to ship.
6. `get_code_connect_map`, then `search_design_system` for unmapped instances.
7. Only when needed: `get_motion_context` (animated nodes), `download_assets` (assets the design
   context did not provide), `get_figjam` (flows drawn in FigJam), and read-only `use_figma`
   (reactions, flow starting points, nested annotations: sections 4 and 5).

Never set `disableCodeConnect`, `forceCode`, or `excludeScreenshot` unless the owner asks.

## 3. Reading the reference code

The design context returns React + Tailwind by default, whatever your stack. Its markup mirrors
the layer tree. Read each pattern for its meaning:

| You see | It means | You write |
| --- | --- | --- |
| `data-node-id="13:76"`, `data-name="Card"` | Trace back to the layer | Nothing. Keep ids only in your notes (motion matching uses them while you work) |
| `absolute left-[24px] top-[120px]` | Where the layer sat on the canvas | Normal flow inside a flex or grid parent |
| `flex flex-col gap-[16px] p-[24px] items-start` | Auto layout | Flex with spacing tokens; drop defaults such as `items-start` when the parent already stretches |
| `w-[342px]`, `h-[56px]`, `size-full`, `shrink-0` | Figma sizing modes (fixed, fill, hug) | Fluid sizing per [layers-to-intent](layers-to-intent.md#translation-table) |
| `content-stretch`, `box-border`, `contents` | Figma export artifacts, groups | Nothing |
| `text-[color:var(--text-primary,#111827)]` | A **bound variable** named `text-primary` | The kit token mapped to that variable (`docs/design-system.md`) |
| `bg-[#ffffff]` with no `var(` | An **unbound** raw value | Nearest token plus a drift note, or ask ([values and tolerance](layers-to-intent.md#values-and-tolerance)) |
| `font-['Inter:Semi_Bold',sans-serif] text-[14px] leading-[20px]` | A text style | The typography token; the family comes from the theme |
| `<p>` for every text | Figma text layers have no role | The element for the role: heading, label, link, button text, list item, cell |
| `const img = "http://localhost:3845/assets/…"` or a `figma.com/api/mcp/asset/…` URL | A temporary asset | A project asset file, downloaded as the response instructs |
| `inset-[-5%]` around a vector | Icon bleed inside its frame | The kit icon component at its size |
| `data-annotations`, `data-development-annotations`, `data-content-annotations` | Designer notes on that node | Requirements for that node |

## 4. Annotations and Dev Mode

- Dev Mode annotations reach the model as attributes on the annotated node in that node's
  `get_design_context` output. Attribute names vary by server version; check the raw output. Notes on nested nodes may need a call on that node itself.
- To list every annotation in a frame at once, run a read-only `use_figma` script returning
  `node.annotations` (`label`, `labelMarkdown`, pinned `properties` such as `width`,
  `maxWidth`, `padding`, `itemSpacing`).
- Annotations that pin a property (max width, padding, "sticky on scroll", "truncate after two
  lines") are requirements, so honour them as constraints, not as pixel values to copy.
- Dev resources linked to a layer (tickets, docs, code) are context. Read them, and ask when
  they disagree with the frame.
- When the design changes after implementation, re-run `get_metadata` and `get_screenshot`,
  compare with the last implemented version (Dev Mode's compare changes helps the owner), and
  change only the delta. Component drift goes to `design-system-kit`.

## 5. Flows and prototypes

The design context does not include prototype interactions. The vendor motion skill states that
transitions between frames (Smart Animate) are not exported. Get the flow from, in order:

1. The owner's or designer's flow description, or a FigJam board (`get_figjam`).
2. A read-only `use_figma` script (load `figma-use` first; it must mutate nothing):

```js
// Read-only: flows and interactions on one page. Replace PAGE_ID with the page's id.
const page = await figma.getNodeByIdAsync('PAGE_ID');
await figma.setCurrentPageAsync(page);
const nodes = page.findAll((node) => 'reactions' in node && node.reactions.length > 0);
return {
    flows: page.flowStartingPoints,
    interactions: nodes.map((node) => ({
        id: node.id,
        name: node.name,
        reactions: node.reactions.map((reaction) => ({
            trigger: reaction.trigger?.type ?? null,
            actions: (reaction.actions ?? []).map((action) => ({
                type: action.type,
                navigation: action.navigation ?? null,
                destinationId: action.destinationId ?? null,
            })),
        })),
    })),
};
```

3. Frame names and their order within a section, confirmed with the owner before coding.

Map each interaction to code intent, then route it through the stack file:

| Figma action | Code intent |
| --- | --- |
| `NODE` + `NAVIGATE` | A link to that screen's route |
| `NODE` + `OVERLAY` | A dialog, sheet, popover, or menu from the kit |
| `NODE` + `SWAP` / `CHANGE_TO` | Component state or a variant change (tabs, toggles, expanded rows) |
| `NODE` + `SCROLL_TO` | An in-page anchor link |
| `BACK` | A link to the parent route (explicit, not browser history) |
| `URL` | An external link, allow-listed on the server when it carries user data |
| `SET_VARIABLE`, `CONDITIONAL` | Client state logic. Confirm the rule with the owner |
| `ON_HOVER` reveal | Also reveal on focus and on tap. Never hover-only |
| Smart Animate transition | Motion: `figma-implement-motion`; surface the vendor's verbatim limitation message |

A flow is a user story. Write it as a table (screen → trigger → destination → route or state)
in the plan for a multi-screen flow. Ask about any screen the flow reaches that has no frame (error, empty, success).

## 6. Large frames and context budget

- `get_metadata` first for any frame with more than a handful of sections. Then call
  `get_design_context` per region, in parallel where independent.
- "Too large to fit into context" → you got metadata only. Request the visible children.
- Request the overview screenshot at a moderate `maxDimension`, then each region at its natural
  width when comparing details.
- Skip hidden layers unless they are states (error text, expanded panel); list those as states.
- Stop fetching once every region can be built.

## 7. Failures and fallbacks

| Problem | Do |
| --- | --- |
| No Figma MCP in the session | Ask the owner for frame exports plus specs (spacing, tokens). Say which values were estimated from images |
| Not authorized | Ask the owner to connect the server. Do not continue from screenshots alone without saying so |
| No screenshot returned | Call `get_screenshot` before editing (vendor rule) |
| Code Connect returns nothing | The component map in `docs/design-system.md`, `search_design_system`, then the kit catalog; gap → `design-system-kit` |
| Variables missing (raw values everywhere) | Map by value to tokens, list every value as drift, ask the designer to bind variables |
| Messy file (groups, no auto layout, detached instances) | Lean on the screenshot and metadata sizes, infer the grid and spacing scale, and ask when two readings differ |
