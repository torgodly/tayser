---
name: frontend-architecture
description: "Use when a UI design question needs depth: reuse vs extend vs new, layers and folders, splitting, props and variants, state placement, tokens, accessibility, i18n and RTL, error boundaries. React entry: react-components. Not for performance or tests."
---

# Frontend Architecture

Stack-agnostic rules for UI code. With a frontend pack, start from its skill (React:
`react-components`), which links here for depth. Read any `references/stack-*.md` a pack adds.

## 1. Reuse before you build

Search the component catalog first, then decide with [component-design §2](references/component-design.md):

- **Extend** (prop, variant, slot) for "almost the same". Never fork for a color, size, icon, label, or spacing.
- **Split** when the need changes structure or behaviour, not style.
- A new or changed shared component gets a one-sentence doc-comment summary.

## 2. Put it in the right layer

| Layer | Contains | Must NOT |
| --- | --- | --- |
| Foundation (`lib`, `types`, tokens) | pure functions, formatters, types | touch UI, routes, or state |
| Shared hooks | reusable stateful logic | know domain types or routes |
| Primitives (`components/ui`) | button, input, dialog… | fetch data, know routes, contain copy |
| Shared composites (`components`) | page header, data table, error state | import features or pages |
| Features (`features/<domain>`) | domain UI, hooks, helpers | import another feature, layouts, pages |
| Layouts | app shell, navigation | import pages |
| Pages | route entry: server data in, features composed | import pages; hold business logic |

Imports go down only; features never import each other; no barrel files. [enforce: the pack's
boundary lint rule] Folders: [structure-and-naming](references/structure-and-naming.md).

## 3. Stay under the size limits

Files ≤ 300 lines, components ≤ 120. At ~200 lines extract, cheapest first: types and constants,
pure logic into `lib/` (unit-tested), stateful logic into a `use-*` hook, markup into sibling
subcomponents. Never `part-2` files, junk `utils`, or a size-rule disable.
[splitting-files](references/splitting-files.md)

## 4. Props API

- Extend the native element's attributes, forward the rest, merge `className` last.
- `variant`/`size` enums, not boolean stacks; slots or compound parts past ~3 optional content props.
- Controlled + uncontrolled (`value`/`onValueChange` + `defaultValue`); events `onX`, handlers `handleX`.
- Shared components take generic props, never domain objects or route names.

[component-design](references/component-design.md)

## 5. State placement

First match wins: server-owned → page data, never copied; shareable (filters, sort, page, tab) →
URL; being edited → the form helper; derivable → compute in render; one component → local; a few
neighbours → lift; deep and rarely changing → scoped context; global client state → a store, only
with owner approval. [state-management](references/state-management.md)

## 6. Tokens

Colors, radii, shadows, fonts, and motion come from semantic tokens (`primary`, `muted`,
`destructive`), never raw palette values or hex. Siblings are spaced with `gap`. [enforce: the
pack's arbitrary-color lint rule]

## 7. Accessibility (WCAG 2.2 AA)

Native semantics; keyboard-operable with visible focus; every control named; contrast 4.5:1
(text) and 3:1 (icons, focus); targets ≥ 24 px; reduced motion respected. [enforce: a11y lint +
axe in tests] [accessibility](references/accessibility.md)

## 8. i18n and RTL from day one

All copy through the translation function (including `alt`, `placeholder`, `aria-label`); CLDR
plurals; one shared `Intl` formatter module; `lang` + `dir` on the root; logical CSS only; mirror
directional icons. [enforce: literal-text and logical-CSS lint rules] [i18n-rtl](references/i18n-rtl.md)

## 9. Errors and types

- One error page per HTTP status. A widget that can fail alone gets its own error boundary with
  the shared error state and Retry; never wrap whole pages.
- Strict types: no `any`, casts only after a runtime check; type props and page data (prefer
  backend-generated types). Kebab-case files, PascalCase components, `useX` hooks.
- No lint disable without owner approval, except the pack's pre-approved hatches (`-- <reason>`).

## Checklist

- [ ] Reused or extended before building; doc-comment summary added and catalogs regenerated.
- [ ] Right layer; imports point down; no cross-feature import or barrel.
- [ ] Files ≤ 300 lines; variants instead of booleans; `className` merged.
- [ ] Tokens and logical CSS only; all copy translated; checked in RTL.
- [ ] Keyboard pass done (reachable, visible focus, labelled).
