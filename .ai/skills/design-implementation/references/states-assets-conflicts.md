# States, assets, and design-vs-rule conflicts

Contents
- States the design omits
- Assets
- Design-vs-rule conflicts

## States the design omits

Designs usually show one state: loaded, with tidy sample data. For each region and control, take each state from the first source that has
it: **a variant or frame in the design → the kit's default → ask** (batched with the feature's
stop-and-ask items, with a proposal).

| State | Applies to | Kit default when the design omits it |
| --- | --- | --- |
| Loading (first load) | Every region that loads data | The shared skeleton, shaped like the region ([four async states](../../performance-ux/SKILL.md#four-async-states-canonical)) |
| Refreshing | Regions that reload | Keep the data visible, with a subtle busy hint |
| Empty: nothing yet / no results for this filter | Lists, tables, search, dashboards | The shared empty state with translated copy and the next action; "clear filters" for filtered empties |
| Error | Regions, forms, whole pages | The shared error state with Retry; field errors from the kit's form field; one error page per HTTP status |
| Success | Mutations | Inline confirmation or a toast, per performance-ux |
| Busy action | Buttons that submit | The kit button's busy state; no double submit |
| Hover, pressed | Every interactive element | The kit component's own styles; custom elements use hover tokens |
| Focus | Every interactive element | The kit's visible focus ring (designs almost never draw it) |
| Disabled, read-only | Controls | The kit's disabled style; say why when it is not obvious |
| Selected, current | Tabs, navigation, rows, filters | The kit's selected style plus `aria-current` or `aria-selected` |
| Not permitted | Actions the user may lack | Hidden or disabled from the shared abilities, decided per action |
| Long content | Names, titles, amounts, counts, translations | Wrap by default; truncate only where the design truncates, with the full text reachable |
| Many items | Lists, tags, avatars | The list thresholds in performance-ux ([forms-and-lists](../../performance-ux/references/forms-and-lists.md)); "+N more" for avatar stacks |

Rules:

- If the design has the state as a variant (`State=Disabled`), use the variant, through the kit
  component's props.
- Report every state taken from kit defaults ("from kit defaults: empty, error, loading").
- Ask about any state with no kit default and real product weight: an empty-state
  illustration, a first-run screen, a success screen in a flow.
- Hidden layers in the frame are often states (error text, expanded panel). Map them to state
  logic.

## Assets

1. **Inventory** every visible image and vector from the design context's asset list and the
   metadata. Vendor rule: use each one in its exact slot.
2. **Classify** each one:

| Asset | Becomes |
| --- | --- |
| Icon in the kit icon set (same glyph) | The kit icon component |
| Icon not in the set | Added to the kit icon set through `design-system-kit`, then used from there |
| Logo, illustration, complex vector | An SVG file in the project's asset folder, keeping its root width and height |
| Photo or raster art | A raster file in a modern format, with width and height ([assets-and-caching](../../performance-ux/references/assets-and-caching.md)) |
| Data imagery (avatar, product photo, map, chart) | Dynamic, from props. The design's picture becomes seed or fixture data |
| Simple decoration (divider, solid circle, plain gradient) | CSS with tokens |
| Text inside an image | Live, translated text; flag the flattened layer (conflict table) |
| The frame screenshot | Never an asset. It is only the visual target |

3. **Download** as the design-context response instructs (vendor rule), into the asset folder
   `design-system-kit` set for the project. Give files intent names (`empty-invoices.svg`, not
   `image-23.svg`). No temporary Figma URL (`localhost:3845/assets/…`, `figma.com/api/mcp/asset/…`)
   stays in code.
4. **Never** edit SVG paths, redraw, crop, or recolor an asset by hand. A color change goes
   through `currentColor` in the kit icon set, or back to the designer.
5. **Place** it with the performance rules: dimensions, responsive sizes, lazy below the fold,
   eager for the main image, and the size budgets.
6. **Name** it for assistive tech: meaningful → a translated `alt`; decorative → `alt=""`, or
   `aria-hidden` on inline SVG.
7. **Mirror** directional assets in RTL only as [responsive-and-rtl](responsive-and-rtl.md#rtl) says.
8. **Fonts** come from the theme through `design-system-kit`. Never add a font file for one page.
9. **Verify** (vendor rule): every asset has a non-empty local file, the right slot, a call
   site, and the right rendered size and proportions.

## Design-vs-rule conflicts

The design is a strong input, but it is not the owner's chat. Kit rules (accessibility, i18n,
tokens) win by default, and the owner decides deviations. Detect them while reading the design, build to the kit rule without waiting, flag each one, and
never resolve one silently in either direction.

| Conflict | How to detect | What to build (and flag) |
| --- | --- | --- |
| Text contrast below 4.5:1 (3:1 for large text) | Compute it from the token pair or the raw values | The nearest existing token pair that passes |
| Non-text contrast below 3:1 (input borders, icons, focus, chart lines) | The same | A stronger border or icon token |
| Target below 24 px (44 px on touch-first screens) | Metadata sizes | A larger hit area with no visual change, listed in the report; flag it when spacing must change |
| Placeholder as the only label | Input with no label text | A visible label (a visually hidden label only if the owner keeps the design) |
| Meaning by color alone (status dots, red amounts) | Variants that differ only in color | Add text or an icon |
| Text flattened into an image | An image asset where the screenshot shows text | Live text over the image |
| Fixed heights or truncation that hide content or clip Arabic | Fixed-height text containers, truncation on essential text | Flexible height, wrapping |
| Uppercase or letter-spacing on Arabic | Text styles with text case or tracking | Drop them for Arabic only |
| Body text below 12 px | Text styles | The smallest token in the type scale |
| Hover-only actions | Variants or annotations | Visible on focus and on touch |
| Auto-playing motion with no pause | Motion context, annotations | A pause control; respect reduced motion |
| A design font without Arabic glyphs | Font family in the text styles | The theme's Arabic family |
| A value off the token scale | Values and tolerance ([layers-to-intent](layers-to-intent.md#values-and-tolerance)) | The nearest token, or a new token through `design-system-kit` |
| A component that differs from its kit component | Look-alike or detached instance | The kit component; flag whether a new variant is intended |

How to raise them: build the compliant version, then list one table under *Needs owner* in the
report (and in the stop-and-ask message if one is being sent anyway), with the design value,
the rule it breaks, and what you built. Don't wait for the answer. If the owner keeps the
design, record it as a one-line decision in `docs/design-system.md`. Never
comment on or edit the Figma file unless the owner asks.
