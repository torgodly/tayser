# Component design: layers, reuse, props, variants

Contents
- 1. The layers (and promotion rules)
- 2. Reuse decision table
- 3. Props API rules
- 4. Variants and when to split
- 5. Compound components
- 6. Making a component findable

## 1. The layers

```
pages/screens   route entry; reads server data; composes features inside a layout
   ↓
layouts         app shell, navigation, persistent chrome
   ↓
features/<x>    domain UI + domain hooks + domain helpers (one folder per business domain)
   ↓
components      shared composites: app-agnostic building blocks made of primitives
   ↓
components/ui   primitives: button, input, dialog, select, tooltip… (design-system level)
   ↓
hooks           shared hooks/composables with no domain knowledge
   ↓
lib, types      pure functions, formatters, shared types; design tokens live in the theme
```

Arrows show the only allowed import direction. Same-layer imports are fine inside `components`, `lib`, `hooks`, and inside ONE feature. Typed backend routes / API clients may be imported only by features, layouts, and pages: shared components receive URLs and callbacks as props, which keeps them reusable and testable.

### What belongs where

| Question | Answer → layer |
| --- | --- |
| Does it know a business noun (invoice, merchant, transfer)? | feature |
| Does it call the backend or know a route? | feature, layout, or page |
| Would another product be able to use it unchanged? | primitive or shared composite |
| Is it a single interactive element styled by the design system? | primitive |
| Is it a combination of primitives with a fixed layout but generic content? | shared composite |
| Does it decide which data a URL shows? | page |

### Promotion rules (feature → shared)

Promote only when ALL hold: (1) a second feature needs it now, (2) it can be made domain-free by turning domain data into generic props, (3) both callers would change for the same reason. Otherwise keep two feature components that share primitives: they only look alike.

Demote back (inline into callers) when a shared component starts growing per-caller conditionals (`if (context === 'billing')`).

## 2. Reuse decision table

The search itself is `feature-workflow` A3. For UI, search the components catalog → primitives → shared composites → the current feature → other features (promotion candidates), grepping by **UI role** and **domain noun**. Then decide:

| Situation | Action |
| --- | --- |
| Same structure, different color/size/icon/label/spacing | Add or use a `variant`/`size` prop or a slot. Never copy. |
| Same structure, one extra region (badge, footer, action) | Add an optional slot/children region. |
| Same behaviour, different markup per caller | Extract a hook/composable for the behaviour; each caller keeps its markup. |
| Different structure and behaviour, similar look | New component that reuses the same primitives and tokens. |
| Needs a boolean that switches between two behaviours | Two components sharing smaller parts (a mode flag is a fork in disguise). |

Record the decision (reuse / extend / compose / new) in the plan.

## 3. Props API rules

1. **Inherit native attributes.** A component that renders a `button` accepts every button attribute and spreads the rest onto it. Users can then add `aria-*`, `data-*`, `type`, `disabled` without you adding props.
2. **Merge `className` last** through the project's class-merge helper so callers can override.
3. **Variants over booleans.** `variant: 'primary' | 'secondary' | 'ghost' | 'destructive'` replaces `isPrimary`, `isGhost`, `isDanger`. Booleans are fine for true binary states (`disabled`, `loading`, `open`).
4. **Composition over configuration.** Accept `children` or named slots for content. Growing props like `title`, `subtitle`, `icon`, `actions`, `footer`, `badge` is a sign to switch to compound parts (`Card`, `Card.Header`, `Card.Content`).
5. **Controlled and uncontrolled.** Support `value` + `onValueChange` (controlled) and `defaultValue` (uncontrolled). Never mix both silently.
6. **Naming.** Event props `onX` (`onSelect`, `onOpenChange`); boolean props as adjectives or `is/has` (`disabled`, `isLoading` — follow the primitive library's convention); collections plural (`items`).
7. **Minimal, generic inputs for shared components.** Pass `label`, `href`, `onSelect`, render slots — not an `Invoice` object or a route name.
8. **Discriminated unions for conditional props.** If `href` is required only when `as="link"`, encode that in the type so invalid combinations do not compile.
9. **Defaults in one place** (destructuring defaults or the variant map's defaults), never scattered conditionals.
10. **No dead props.** Every prop is used; every documented variant has a visual difference.
11. **Accessible by default.** Icon-only variants require an accessible name prop in the type; interactive components forward refs/focus to the real control.
12. **Polymorphism through composition**, e.g. an `asChild` / `render` slot pattern, instead of duplicating `Button` and `ButtonLink`.

## 4. Variants and when to split

Keep styling branches in a single variant map (e.g. a `cva` call) next to the component, with `defaultVariants`. Callers pick variants; they never pass long override class strings.

### Variant explosion: split when

- More than ~4 independent variant axes, or the combinations need special-case compound variants to look right.
- A variant changes the **structure** (different children, different element, extra regions), not just styles.
- A prop is only meaningful for one variant (signals two components).
- The component file nears 300 lines because of branches.
- You need `if (variant === …)` in logic, not just in styles.

How to split: extract the shared shell as a primitive (or keep using the existing primitive), then build the specialised components on top of it (`StatCard`, `ChartCard` on top of `Card`). Callers choose by component name, not by flag.

## 5. Compound components

Use compound parts when a component has several regions the caller should arrange:

```
<Dialog>            ← owns state; shares it through scoped context
  <Dialog.Trigger/>
  <Dialog.Content>
    <Dialog.Title/>
    <Dialog.Description/>
  </Dialog.Content>
</Dialog>
```

Rules: the root owns state and exposes it through a context scoped to that component; parts throw a clear error when used outside the root; each part forwards native attributes; keep all parts in one file while it stays under 300 lines, then split parts into sibling files.

## 6. Making a component findable

Catalogs are generated from code, never hand-edited. Give every exported component and hook a one-line doc-comment summary that says what it is for, then regenerate:

```
/** Placeholder for an empty list or search, with an optional action. */
```

The catalog is what the next agent reads first (SKILL §1). A shared component without a summary will be rebuilt.
