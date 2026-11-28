# Visual verification loop

Contents
- Match the frame's conditions
- Capture both images
- Compare region by region
- Classify every difference
- Iterate, then go beyond the frame
- Keep a regression net

"It renders without errors" is not "it matches the design". Loop until the implementation
matches the frame, then check everything the frame does not show.

## Match the frame's conditions

| Condition | Set it to |
| --- | --- |
| Viewport | The frame's width and height from `get_metadata` (e.g. 1440 × 1024, 390 × 844) |
| Locale and direction | The language the frame is drawn in (an Arabic frame → the RTL locale) |
| Theme mode | The variable mode the frame uses (light, dark, brand) |
| Data | The same content as the frame: counts, lengths, names, amounts. Use the project's factories or a local seeder, with fake data only, never real personal data |
| Fonts | Loaded before capture (wait for the page's fonts to be ready) |
| Signed-in pages | The stack's test helpers (e.g. acting as a factory user in a browser test) or a local seeded test account. Never real credentials |

Use whatever browser automation the session has: a browser tool or MCP, or the stack's browser
test runner (the stack file names it). Read the console while rendering; errors fail the loop.

## Capture both images

- Implementation: a full-page screenshot at the frame's viewport, device pixel ratio 1 (or the
  same ratio for both images).
- Design: `get_screenshot` with `maxDimension` at least the frame's `original_width`, so both
  images share a scale. Use region nodes for close-ups.
- Save both in a scratch folder or the test runner's ignored screenshot folder. Never commit
  them.

## Compare region by region

Put the two images side by side and walk the regions, zooming in where unsure:

| Check | Look for |
| --- | --- |
| Structure | Every region and element present, in the same order; nothing extra |
| Alignment | Edges, baselines, and centers line up as in the design |
| Spacing | Gaps and padding match their tokens (about 2 px is noise; a whole step is a bug) |
| Size | Widths at this viewport, control heights, icon and image sizes, aspect ratios |
| Typography | Family, size, weight, line height, color, wrapping points |
| Color and surface | Backgrounds, borders, radii, shadows, opacity: the right tokens |
| Assets | The right glyph or image in the right slot, not stretched or cropped |
| Overlays | Badges, sticky bars, and floating elements in the right place and layer |

An automated pixel diff needs an approved tool (e.g. the browser runner's screenshot
assertion). Never add a dependency for it on your own; the visual walk above is the default.

## Classify every difference

| Class | Examples | Do |
| --- | --- | --- |
| Bug | Wrong gap token, missing element, wrong icon, text wraps early because of a fixed width | Fix it |
| Accepted | Token rounding (15 → 16 px), real-font wrapping, kit default state, the compliant version of a flagged conflict | Keep it; list it in the report with the reason |
| Design issue | Two "identical" cards with different padding, frames that disagree, an impossible layout | List it; ask if it changes code |

## Iterate, then go beyond the frame

1. Fix the biggest differences first (structure, then layout, then details). Re-render and
   recompare.
2. Stop after about three rounds without improvement. Report what remains, per region.
3. Then check what the frame does not show:
   - widths: 320 px, the other frames' widths, around each breakpoint, wide desktop, 200 % zoom;
   - RTL in the Arabic locale, and dark mode if the product has it;
   - states: empty, error, loading, disabled, long content (force them with factories or
     development data);
   - the keyboard pass: tab order, visible focus, dialogs trap and return focus;
   - an automated accessibility check through the stack's runner, if installed.

## Keep a regression net

For a screen on a critical journey, keep a browser test that asserts structure, content, and
accessibility (not pixels). Screenshot assertions are brittle across fonts and systems; use
them only where the owner asks. Test layers and runners: `testing-strategy` and the stack's
testing skill.
