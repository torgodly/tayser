# Figma inventory: tools, sequence, fallbacks, limits

Contents
- 1. Figma MCP tool table (canonical)
- 2. Links, ids, and the session
- 3. Inventory sequence: default reads
- 4. Fallback scripts
- 5. What to record
- 6. Reading designer intent
- 7. Limits

Section 1 is the kit's one Figma tool table; `design-implementation` links here and keeps only
its call order. Tool mechanics belong to the Figma plugin skills; follow them as written. Exact
parameters: load the live schemas (in a deferred-tool client, one batched `ToolSearch` with
`select:` for every Figma tool you need).

## 1. Figma MCP tool table (canonical)

| Tool | Answers | Key parameters and gotchas | Load first |
| --- | --- | --- | --- |
| `whoami` | Plans and seats: is Code Connect possible (Organization or Enterprise)? | First call when access or rate limits fail | — |
| `create_session` | Required before any file tool | `fileKey`, `description`; pass the returned id as `sessionId` on every file tool | — |
| `get_metadata` | Pages; the tree of a page or frame (ids, types, names, sizes, instances) | No `nodeId` → page list. Positions are never layout | — |
| `get_libraries` | Libraries the file uses or can add, with keys | Paginated (`offset`); an empty list does not prove there is none | — |
| `search_design_system` | Library components (name, key, description), variables (name, type, collection, scopes), styles | `queries: [{ entity, query }]` with `entity` = component, variable, or style; one batched call, one intent per query, no synonyms; `includeLibraryKeys` to scope | — |
| `get_variable_defs` | Variables and styles a node uses, as `name: value` | Needs a `nodeId`. Values are resolved for that node, so one call shows one mode: call it on one frame per mode | — |
| `get_context_for_code_connect` | A component set's properties (VARIANT, BOOLEAN, TEXT, INSTANCE_SWAP, SLOT) and descendant tree | Case-sensitive names: they feed the value map | — |
| `get_screenshot` | The visual target of a set or frame | `maxDimension` (≥ the natural width for frames); returns a short-lived URL to download | — |
| `get_design_context` | Reference code, styles, bound variables, assets, Code Connect snippets, annotations, screenshot | `clientFrameworks`, `clientLanguages`, `skillNames`; never set `disableCodeConnect`, `forceCode`, or `excludeScreenshot` unless the owner asks. A description to translate, never code to paste | `figma-design-to-code` |
| `download_assets` | A node's export, original raster images, SVGs of vector layers | URLs are temporary: download at once. Only assets the design context did not give; `defaultFormat`/`defaultScale` only on request | — |
| `get_code_connect_map` | Which instances map to code | `codeConnectLabel` when several frameworks are mapped | — |
| `get_code_connect_suggestions` → `send_code_connect_mappings`; `add_code_connect_map` | Create mappings (a write) | Organization or Enterprise plan and owner approval: [component-mapping](component-mapping.md) | `figma-code-connect` for template files |
| `get_motion_context` | Animated nodes, keyframes, easing, snippets; motion tokens | `recursive: true` for descendants | `figma-implement-motion` |
| `get_figjam` | Flows or specs drawn in FigJam | A `/board/` file key | — |
| `use_figma` (read-only) | Fallback reads (§4): all modes, aliases, scopes, code syntax, styles, usage, unbound values, reactions, annotations | Return data only; one page switch per call | `figma-use` |
| `get_figma_skill` | Vendor skill text when the Figma plugin is not installed | `skill://` URIs only (`skill://index.json`) | — |

Writes stay off unless the owner explicitly asks for a change in Figma: `use_figma` writes,
`create_new_file`, `upload_assets`, `generate_image`, and the shader and plugin tools. Some
servers also offer `generate_figma_design` or a `create_design_system_rules` prompt; use them
only if the server offers them and the owner asks. If that prompt was run, fold its facts into
`docs/design-system.md`, never into a second rules file.

## 2. Links, ids, and the session

| Link shape | `fileKey` | `nodeId` |
| --- | --- | --- |
| `figma.com/design/<key>/<name>?node-id=12-34` | `<key>` | `12:34` (hyphen → colon) |
| `figma.com/design/<key>/branch/<branchKey>/<name>` | `<branchKey>` | from `node-id` |
| `figma.com/make/…`, `/board/…`, `/slides/…` | not a design file | variable and Code Connect tools reject them |

Never guess a node id. Copy ids from `get_metadata` or a tool result.

## 3. Inventory sequence: default reads

No vendor skill is needed for these reads.

1. `whoami` (once), then `create_session`.
2. `get_metadata` without a node id: classify every page (foundations, components, icons,
   brand, screens, prototypes, archive/WIP). Ignore archive pages unless the owner says otherwise.
3. `get_libraries`. If the design file consumes a library, the kit comes from that library: ask
   the owner for its link and run steps 4–6 there too.
4. One batched `search_design_system`: the component, variable, and style names the inventory
   needs. Record component keys and descriptions.
5. Variables and styles: `get_variable_defs` on each foundation frame (color, type, spacing,
   radius, effects), then on one frame per mode (a light and a dark specimen or screen) to read
   the per-mode values.
6. Components: `get_metadata` on each component page (sets and standalone components), then per
   set in scope `get_context_for_code_connect` (properties and options) and `get_screenshot`.
7. Screens: `get_metadata` on 3–5 representative screens (which components they use) and
   `get_variable_defs` on them (which tokens they use, and raw values that never became variables).
8. Assets: icon components (names, library), logo and brand pages, illustrations, app icons, and
   the font families in the text styles.

Batch searches, take screenshots per set (not per variant), and run reads in parallel only when
they are independent.

## 4. Fallback scripts

Use them only when the default reads leave a hole: no frame per mode, aliases or scopes unclear,
or you need usage counts, unbound values, interaction states, or annotations in bulk. Load
`figma-use` first; it is large, so keep the fallback to one call per need.

- [figma-read-variables.js](../scripts/figma-read-variables.js): one `use_figma` call on the file
  that owns the variables. Every collection, mode, alias, scope, and code syntax; text, effect,
  paint, and grid styles. Effects with no CSS equivalent (noise, texture, glass, progressive
  blur) come back as `unsupported`: gap rows. Set `COLLECTIONS` to limit large files.
- [figma-read-components.js](../scripts/figma-read-components.js): one call per page, all pages in
  one message. Components with properties and published status; `interactionStates` as
  `{ variant, trigger, to, changes }` (which axis is a state); unbound colors, spacing, radii;
  instance `usage`; detached instances; annotations.

## 5. What to record

The draft `docs/design-system.md` (from the template) gets, per area:

| Area | Record |
| --- | --- |
| Source | File link, library name and link, the date, the designer's version label if any |
| Collections | Name, modes, layer (primitive, semantic, component) |
| Variables | Collection/name, value per mode (alias and resolved value), code syntax if set |
| Styles | Text styles (family, style, size, line height, letter spacing), effects, grids |
| Components | Name, key, node link, properties with options, usage, description |
| Assets | Icon set, logos (light/dark), illustrations, fonts and weights, app icons |
| Findings | Raw values, unclear scopes, detached instances, behaviour annotations |

## 6. Reading designer intent

- **Descriptions and documentation links** are the designer's usage rules. Quote them in the
  component map; they often name the code component.
- **Code syntax** already set on a variable is the designer's declared code name. Prefer it when
  it fits the registry roles; a conflict goes on the gap list.
- **Annotations** carry measurements, behaviour, and accessibility notes.
- **Prototype reactions** between variants (hover, press) mark a variant axis as a state.
- **Page and frame names** such as "WIP", "Old", or "Exploration" mean not final: ask.
- **Published status**: only published components can be Code Connected.

## 7. Limits

- `figma.teamLibrary` is not available inside `use_figma`. Library values come from the library
  file itself, or from `search_design_system` (names and types only).
- The REST variables API needs an Enterprise plan; never depend on it.
- Native DTCG export of a variable collection depends on the plan (reported as Enterprise
  first, one file per mode, descriptions dropped); otherwise designers export through a plugin.
  Accept it as a cross-check or as input when MCP access to the library is impossible.
- No MCP tool reads comments. Designer answers arrive through the owner; record them in the
  decisions table of `docs/design-system.md`.
- A tool error about access or limits → `whoami`, then tell the owner. Never retry blindly.
