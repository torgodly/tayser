# Accessibility baseline: WCAG 2.2 AA

Target: WCAG 2.2 level AA for every screen. Accessibility is part of "done", not a later pass. Automated checks catch roughly a third of issues; the manual keyboard pass below is mandatory for new interactive UI.

## Semantics and structure

- [ ] Use the native element for the job: `button` (action), `a href` (navigation), `input`/`select`/`textarea` (data entry), `table` (tabular data), `ul/ol` (lists). A clickable `div` is a bug.
- [ ] Landmarks: one `header`, `nav` (labelled if several), one `main`, `footer`. Add a "skip to content" link as the first focusable element of the shell.
- [ ] One `h1` per page; headings never skip levels; headings describe the section.
- [ ] Each page sets a unique, translated document title (1.3.1, 2.4.2).
- [ ] ARIA only to fill gaps native HTML cannot (e.g. `aria-expanded` on a disclosure). No ARIA beats bad ARIA. Never put `role="button"` on a `div` when a `button` would do.
- [ ] The root element has `lang` (and `dir`) matching the content (3.1.1); mark inline foreign-language passages with `lang`.

## Keyboard and focus

- [ ] Every interactive element is reachable with Tab in a logical order and operable with Enter/Space (and arrows for composite widgets like menus, tabs, listboxes) (2.1.1).
- [ ] No keyboard traps, except modal dialogs, which trap focus intentionally and return it to the trigger on close (2.1.2, 2.4.3).
- [ ] Focus is always visible: a focus ring with ≥ 3:1 contrast against its background. Never remove outlines without a visible replacement (2.4.7).
- [ ] **Focus not obscured (2.4.11, new in 2.2):** the focused element is never fully hidden by sticky headers, footers, cookie bars, or chat widgets; add scroll padding equal to sticky UI height.
- [ ] Never use positive `tabindex`. Use `tabindex="-1"` only to move focus programmatically (e.g. to a heading after navigation or to an error summary).
- [ ] After client-side navigation, move focus to the main heading or announce the new page; after closing a dialog, return focus.

## Names, labels, and forms

- [ ] Every form control has a visible `label` tied to it (`for`/`id` or wrapping). Placeholder text is not a label (3.3.2, 4.1.2).
- [ ] Icon-only buttons and links have a translated accessible name (`aria-label` or visually hidden text).
- [ ] Group related controls with `fieldset` + `legend` (radio groups, address blocks).
- [ ] Errors: shown in text next to the field, linked with `aria-describedby`, field marked `aria-invalid`, and summarised/announced on submit (3.3.1, 3.3.3).
- [ ] Use correct `type`, `inputmode`, and `autocomplete` tokens (`email`, `tel`, `one-time-code`, `street-address`) (1.3.5).
- [ ] **Redundant entry (3.3.7, new):** do not ask for the same information twice in one process; prefill or offer to reuse it.
- [ ] **Accessible authentication (3.3.8, new):** allow paste and password managers in login/OTP fields; no cognitive puzzles without an alternative.
- [ ] Destructive or financial actions get confirmation or undo (3.3.4).

## Perception

- [ ] Text contrast ≥ 4.5:1; large text (≥ 24 px, or ≥ 18.66 px bold) ≥ 3:1 (1.4.3).
- [ ] Non-text contrast ≥ 3:1 for icons, input borders, focus rings, chart lines, and state indicators (1.4.11).
- [ ] Information is never conveyed by color alone: add text, icon, or pattern (1.4.1).
- [ ] Images: meaningful images have translated `alt`; decorative images use `alt=""` (1.1.1).
- [ ] Layout reflows at 320 CSS px width without horizontal scrolling (1.4.10); text resizes to 200% without loss (1.4.4); custom text spacing does not break layout (1.4.12).
- [ ] Never disable pinch zoom.
- [ ] Media: captions for video with speech; no audio that autoplays for more than 3 s without a control.

## Pointer, motion, and timing

- [ ] **Target size (2.5.8, new):** pointer targets are at least 24×24 CSS px, or have equivalent spacing. Aim for 44×44 on touch-first screens.
- [ ] **Dragging movements (2.5.7, new):** every drag interaction (reorder, slider, map pan) has a single-pointer alternative (buttons, inputs).
- [ ] Hover/focus-revealed content (tooltips, popovers) is dismissible with Escape, hoverable, and persistent until dismissed (1.4.13).
- [ ] Respect `prefers-reduced-motion`: disable or reduce non-essential animation and parallax. No content flashes more than 3 times per second (2.3.1).
- [ ] Moving or auto-updating content longer than 5 s can be paused (2.2.2). Session timeouts warn and allow extension (2.2.1).

## Dynamic content

- [ ] Status messages (saved, N results, upload done) are announced via a polite live region without moving focus (4.1.3).
- [ ] Loading states expose progress to assistive tech (`aria-busy` on the region, or a live "Loading…" message); skeletons are hidden from screen readers.
- [ ] **Consistent help (3.2.6, new):** help/contact links appear in the same place across pages.
- [ ] Opening content in a new window/tab is announced in the link text.

## Verification

1. **Lint:** the a11y lint plugin runs in the verify command (e.g. `jsx-a11y` rules) with errors failing CI.
2. **Automated tests:** run axe (or equivalent) against rendered components/pages in the test suite (`testing-strategy`).
3. **Manual keyboard pass** for every new interactive UI: Tab through everything, operate every control, open/close every dialog, check focus visibility and order.
4. **Screen-reader smoke test** for new complex widgets (VoiceOver or NVDA): names, roles, states, and announcements make sense, in both LTR and RTL locales.
5. **Zoom/reflow:** check 200% zoom and a 320 px viewport.

Prefer a well-tested primitive library (headless or styled) for complex widgets (dialogs, menus, comboboxes, tabs) instead of hand-rolling keyboard and ARIA behaviour.
