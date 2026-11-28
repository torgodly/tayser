# Layers to intent

Contents
- The three questions
- Translation table
- Semantic regions
- Interactive or not
- Values and tolerance
- Accessibility from the design
- Worked example

Snippets use the MCP's default notation (JSX with Tailwind-style utilities). The pattern is the
same in any stack; the pack's `references/stack-*.md` gives the exact utilities and kit imports.

## The three questions

Ask of each layer that is not obviously a wrapper, in order:

1. **Meaning:** is it a region, a heading, a list, a control, a figure? Then it needs a
   semantic element.
2. **Layout:** does it set its own direction, gap, padding, or alignment, different from its
   parent? Then it needs an element with those styles.
3. **Box:** does it draw something (fill, border, radius, shadow, clip)? Then it needs an
   element with those styles.

No to all three → the layer disappears and its children join the parent. Yes to several →
**one** element carries all of them (a `section` with padding, background, and gap), never a
wrapper per concern. Typical result: a 40-layer card becomes 6–10 elements.

## Translation table

| Figma | Code | Notes |
| --- | --- | --- |
| Frame or group with no meaning, layout, or box | Nothing | Groups never carry layout; Figma exports them as `contents` |
| Frame that is a region | `header`, `nav`, `main`, `section` (with a heading), `aside`, `footer`, `form`, `fieldset`, `article`, `figure`, dialog | The same element takes the frame's layout and box |
| Section on the canvas | Nothing | Organises frames for designers |
| Auto layout, horizontal or vertical | Flex row or column with `gap` | Direction, gap, padding, alignment → flex properties with spacing tokens |
| Auto layout "space between" | `justify-content: space-between` | Not spacer elements |
| Auto layout wrap | `flex-wrap` with row and column gaps | Counter-axis spacing = row gap |
| Grid flow, or cards repeated in rows | CSS grid: column count per breakpoint, or `repeat(auto-fill, minmax(…))` | Not a wrapper per row |
| Layout grid on a frame (columns, gutters) | The page container (max-width token plus inline padding) and grid columns where content aligns to them | Not one element per column |
| Hug contents | No size: intrinsic | — |
| Fill container (in a row) | `flex: 1` plus `min-width: 0` | `min-width: 0` lets text truncate or wrap |
| Fill container (in a column) | Nothing: flex columns stretch by default | Drop `w-full` on stretched children |
| Fixed width on a container | `width: 100%` plus a `max-width` token, or a `flex-basis` | Fixed only for icons, avatars, control heights |
| Fixed width on a text block | `max-width` in `ch` (about 65ch) | Lines stay readable at any width |
| Fixed height | Remove it; `min-height` if needed; media → `aspect-ratio` | Fixed heights clip translated and Arabic text |
| Min or max width | `min-width`, `max-width` from the scale | — |
| Constraints left and right / top and bottom | Stretch (`width: 100%`, or `inset-inline: 0` on an overlay) | Only in frames without auto layout |
| Constraint center | Centered by the parent (`margin-inline: auto`, `justify-content: center`) | — |
| Constraint scale | Percentages or `fr` units | Rarely intended; confirm |
| Absolute position (in or out of auto layout) | Normal flow | — |
| True overlay (badge on avatar, caption on image, floating action, decorative backdrop) | `position: relative` parent, `absolute` child with logical insets | The only legitimate absolute positioning |
| "Fixed when scrolling" | `position: sticky` (headers) or `fixed` (bottom bars) plus scroll padding | Focus must not hide under it |
| Clip content | `overflow: hidden` only when content must clip; scrolling frame → `overflow: auto` | — |
| Layer order | DOM order = reading order (start to end, top to bottom) | Figma order is z-order, not reading order |
| Text layer | The element for its role: `h1`–`h6`, `p`, `label`, `a`, button text, `li`, `th`/`td`, `figcaption`, `time`, `dt`/`dd` | Every text is `<p>` in the export |
| Mixed styles in one text | Inline elements (`strong`, `em`, `a`) | Not separate positioned texts |
| Text truncation setting | `truncate` or a line clamp, with the full text reachable | — |
| Text style | Typography token (size, line height, weight, family) | Uppercase text case → CSS on Latin only |
| Fill (hex or variable) | Color token by role | Layer opacity → token with alpha |
| Inside stroke | `border` with a border token; single sides → logical `border-inline-start`… | Outside stroke → `outline` or ring |
| Drop shadow, inner shadow | Shadow tokens | — |
| Layer blur, background blur | `filter: blur()`, `backdrop-filter` tokens | — |
| Corner radius | Radius token; single corners → logical radii | — |
| Component instance | Kit component; variant properties → variant props | Code Connect tells you which |
| Boolean, text, or instance-swap property | Optional prop or conditional, text prop (translated), slot or icon prop | — |
| Overrides on an instance | Props and slots | Never fork the component |
| Detached instance or look-alike | The kit component | List it as drift |
| Vector icon | The kit icon component | `aria-hidden` when it sits beside text |
| Illustration, logo, complex vector | SVG asset file | Keep its root width and height |
| Simple shapes (divider line, circle backdrop) | CSS (`border`, `hr` for a thematic break, background, radius) | Not an image |
| Image fill on a rectangle | `img` with `width`/`height` and `object-fit` from the fill mode (Fill → cover, Fit → contain, Crop → position) | Data imagery stays dynamic |
| Mask group | `overflow: hidden` with radius, or `clip-path` | — |
| Hidden layer | A state (error text, expanded panel, empty state) | Not junk; not `display: none` markup |
| Repeated siblings with one structure | A list rendered from data (`ul`, `ol`), a table, or a grid | Never copy-paste per item |
| Rows aligned in columns with a header | `table` with `th scope` | Frames-as-table is still a table |
| Empty fixed-size frame (spacer) | `gap` or padding on the parent | — |

## Semantic regions

- Separate the **app shell** (header, sidebar, footer) from the page content. The shell already
  lives in the project's layout. Reuse it, never rebuild it per page.
- Page content: one `main` with one `h1`, then sections. Each section gets a heading, visible
  or visually hidden.
- Heading levels follow the outline. The text style only sets the look: a page title drawn in
  the "H3" style is still the `h1`, styled with the H3 token.
- Two or more siblings with the same structure form a list or a grid of `article`s.
  Label–value pairs form a description list (`dl`).
- Inputs grouped with a submit control form a `form`. Related choices form a `fieldset` with
  a `legend`.
- Overlay frames (dialogs, drawers, menus) become kit components opened from a trigger, not
  sections hidden in the page.

## Interactive or not

Signals that a layer is interactive:

- It is an instance of a kit control (button, input, checkbox, tab, link, menu item).
- It has a prototype reaction (see [mcp-workflow](mcp-workflow.md), flows section).
- Its component set has hover, pressed, selected, or disabled variants.
- It looks like a link (link color, underline), or a row ends with a chevron.
- It is an icon inside a small framed area (an icon button).
- An annotation says so.

Then choose the element:

| It… | Element |
| --- | --- |
| Goes to another page or anchor | Link (`a` with `href`, or the stack's link component) |
| Changes state, submits, or opens an overlay | `button` (kit Button) |
| Collects data | The kit's input, select, textarea, checkbox, radio, or switch |
| Shows or hides content | A disclosure button with `aria-expanded`, or the kit accordion |
| Makes a whole card clickable | One link on the card's title, stretched over the card; no other controls inside it |

## Values and tolerance

| Value | Write |
| --- | --- |
| Bound to a variable | The kit token mapped to that variable (the mapping table in `docs/design-system.md`) |
| Unbound, equal to a token | That token |
| Unbound, off the scale but close (spacing within 2 px of a step, radius within 1 px, a visually identical color) | The nearest token; list it as drift in the report |
| Off the scale and not close, used once | Ask the owner or designer |
| Off the scale and repeated | Probably a missing token → `design-system-kit` |
| Intrinsic size of an asset (illustration, logo) | The asset's own width and height attributes |
| Layout size (content width, sidebar width) | A layout token or the kit container; missing → `design-system-kit` |

Never write an arbitrary value silently. If one is truly needed, justify it in the report.

## Accessibility from the design

Design-specific traps; the full checklist is
[accessibility](../../frontend-architecture/references/accessibility.md).

- **Reading order:** build the DOM in reading order. Absolute layers are often listed out of
  order, and visual reordering (`order`, reversed rows) must never change the reading order.
- **Headings by outline**, not by size (see Semantic regions).
- **Labels:** an input drawn with only a placeholder still needs a visible label. Flag it as a
  conflict, and use a visually hidden label only if the owner keeps the design.
- **Names:** icon-only buttons and links get a translated accessible name.
- **Images:** decide meaningful (translated `alt`) or decorative (`alt=""`). Use the
  designer's alt text from annotations when given.
- **Focus:** designs rarely draw it. Use the kit's visible focus ring everywhere.
- **Hit areas:** a 16 px icon button still gets a target of at least 24 px through padding,
  with no visual change. List it in the report; ask only when the targets would then overlap.
- **Color alone:** a red or green dot needs text or an icon too. Flag it if that changes the
  look.
- **Uppercase:** write copy in normal case and apply uppercase in CSS for Latin scripts only.
- **Truncation:** the full text stays reachable (wrapping, an expand control, or the detail page).

## Worked example

Reference code for a balance card (abridged design-context output):

```jsx
<div className="absolute bg-[#ffffff] box-border content-stretch flex flex-col gap-[12px] items-start left-[24px] top-[184px] p-[20px] rounded-[12px] shadow-[0px_1px_3px_0px_rgba(0,0,0,0.1)] w-[342px]" data-name="Card" data-node-id="12:40">
  <div className="content-stretch flex gap-[8px] items-center relative shrink-0 w-full" data-node-id="12:41">
    <div className="relative shrink-0 size-[20px]" data-name="icon/wallet" data-node-id="12:42">
      <img alt="" className="block max-w-none size-full" src={imgWallet} />
    </div>
    <p className="font-['Inter:Medium',sans-serif] leading-[20px] text-[14px] text-[color:var(--muted-foreground,#6b7280)]">Balance</p>
  </div>
  <p className="font-['Inter:Bold',sans-serif] leading-[36px] text-[28px] text-[#111827]">LYD 1,250.000</p>
  <div className="bg-[#2563eb] box-border content-stretch flex h-[40px] items-center justify-center px-[16px] rounded-[8px] w-full" data-name="Button" data-node-id="12:45">
    <p className="font-['Inter:Semi_Bold',sans-serif] text-[14px] text-white">Top up</p>
  </div>
</div>
```

Implemented with intent (the token names are examples; use the project's):

```jsx
<section aria-labelledby="balance-title" className="flex flex-col gap-3 rounded-xl bg-card p-5 shadow-sm">
  <h2 id="balance-title" className="flex items-center gap-2 text-sm font-medium text-muted-foreground">
    <WalletIcon aria-hidden className="size-5" />
    {t('wallet.balance_title')}
  </h2>
  <p className="text-amount">{formatMoney(balance.amountMinor, balance.currency, locale)}</p>
  <Button>{t('wallet.top_up')}</Button>
</section>
```

What changed and why:

- Ten layers became five elements. The icon frame and its `img` became the kit icon, and the
  text row became the region's heading.
- `absolute left-[24px] top-[184px] w-[342px]` is gone: the parent grid places and sizes the
  card. The flex column stretches the button, so it needs no `w-full`.
- Every hex value, pixel value, and font string became a token. The bound variable
  `muted-foreground` mapped directly; `#111827` was unbound and equal to the foreground token
  (the default text color, so no class). The "Amount" text style maps to the `text-amount` token.
- The "Button" frame became the kit Button. The flow showed `NAVIGATE`, so in the real page it
  is a link styled as a button (see the stack file).
- The copy goes through `t()`, and the amount comes from props through the shared money
  formatter. The design's sample amount is seed data.
