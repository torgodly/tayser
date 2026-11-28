# Icons, fonts, and brand assets

Contents
- 1. Icons
- 2. Logos and brand marks
- 3. Illustrations and images
- 4. Fonts
- 5. App icons and favicons
- 6. Handling rules for every asset

File locations and loaders are in the stack file. Image and font performance budgets are in
`performance-ux` (and the stack's performance skill).

## 1. Icons

Identify the designer's icon set: icon component names, their library (`get_libraries`,
`search_design_system` with `entity: "component"`), and a sample of glyphs. Then:

| Designer's icons | Do |
| --- | --- |
| The same public set as the project's icon package | Map by name. Record the naming rule (Figma name → export name) and only the exceptions in the docs icon table |
| A different public set | Owner decision, because the project has one icon set: switch the set (`package-first`, and the primitives library's icon setting if it has one), or the designer approves glyph-by-glyph substitutions from the current set. Never mix two sets |
| A custom set | Export each glyph's SVG (`download_assets` gives `svgAssets`; `get_design_context` gives asset URLs). Turn each into an icon component in the kit's icon folder. A large custom set (more than about 30) → propose a build step through `package-first` |
| Mixed: a public set plus a few custom glyphs | Public glyphs from the package; custom glyphs as icon components with the same API |

Custom icon component rules:
- Keep the `viewBox` and the glyph's paths exactly. Never redraw, trace, simplify by hand, or
  pull paths out of a screenshot.
- Color through `currentColor` (fills and strokes the designer set to the icon color), so the
  icon follows text color and modes. Multicolor icons keep their colors and become assets.
- Default size = the designer's icon size; other sizes through classes or a size prop matching
  the icon package's API.
- Decorative by default (hidden from assistive tech). An icon-only control gets its accessible
  name on the control, translated.
- Name icons by what they show (`arrow-start`, `receipt`), kebab-case files.

RTL: directional icons (arrows, chevrons, back and forward, undo, reply, send, progress) mirror
in RTL with a horizontal flip, never a rotation, so asymmetric glyphs stay upright. Never mirror
logos, media controls, checkmarks, clocks, or brand marks. Confirm the directional list with the
designer and record it in the docs icon table.

## 2. Logos and brand marks

- Assets, not icons: never recolored, mirrored, redrawn, or re-proportioned.
- Get every variant the brand page defines (full logo, mark only, light and dark backgrounds,
  monochrome). A missing dark-background variant is a gap, not a CSS filter.
- SVG from `download_assets`. Keep its `viewBox` and its root size as the default size.
- Text alternative: the product name, translated. Decorative repeats get empty alt text.
- Clear space and minimum size from the brand page go in the docs.

## 3. Illustrations and images

- Raster originals come from `download_assets` (`rawImages`, with their real format). Use the
  original, then produce web formats and sizes per the performance budgets.
- Photos in the design are usually sample content (stock, avatars, products). Data imagery
  stays dynamic: it comes from props or storage, never shipped as a kit asset. Ask when unsure.
- Empty-state and error illustrations used by kit composites are kit assets. Decorative ones get
  empty alt text; meaningful ones a translated description.
- Text inside an image is a gap (i18n rule: text must be live and translatable).
- Illustrations with a direction (a character pointing, a flow left to right) need an RTL
  version or designer confirmation that they stay as is.

## 4. Fonts

1. **Identify** the families and styles from the text styles (`get_variable_defs` on the type
   frames, or the fallback variables script), not from guesses. Confirm the weights actually used. Load only those.
2. **Script coverage.** The product renders Arabic: verify each family has Arabic glyphs (the
   foundry's page or the font file). Latin-only family → gap: ask the designer for the Arabic
   family that pairs with it. Never let Arabic fall back to a system font silently.
3. **License.** Web embedding needs a web license for commercial fonts. Ask the owner when the
   source is not an open-license library (Google Fonts, Bunny Fonts, Fontsource). Never commit
   font files without a confirmed license.
4. **Source.** Prefer the stack's font loader (self-hosted, `font-display: swap`, preloads,
   metric-matched fallbacks). Self-host files the owner provides under the stack's font folder.
5. **Tokens.** One sans stack covering every script (Latin family, Arabic family, system
   fallbacks), plus mono or display families only if the design has them. Per-script line
   height and letter spacing: token-mapping §8.
6. **Variable fonts**: one file covers many weights; prefer it when the foundry offers one.
7. **Budget:** at most two families and four preloaded files (performance budgets). Over that
   → kit proposal item with options.

## 5. App icons and favicons

- Take them from the brand page: favicon (SVG plus a small PNG or ICO), the touch icon, and
  the install icons (192 and 512 px) if the product is installable.
- Missing sizes → gap. Never generate them by scaling the logo without designer approval: small
  sizes usually need a simplified mark.

## 6. Handling rules for every asset

- Download asset URLs at once: they are temporary. No `figma.com` or MCP asset URL stays in code.
- Download only the assets the kit needs. Screen-specific assets are `design-implementation`'s.
- Kebab-case names by meaning (`logo-full-dark.svg`), in the folders the stack file names.
- Optimize vectors without changing geometry (strip editor metadata only); compress rasters to
  the performance budgets.
- Record every kit asset in the docs assets table: Figma source node, file path, variants, alt
  text key, license (fonts and illustrations).
