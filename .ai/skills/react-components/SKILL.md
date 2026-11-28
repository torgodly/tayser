---
name: react-components
description: "Use when writing or changing React UI in a Laravel + Inertia v3 + React 19 + Tailwind v4 app: pages, layouts, components, shadcn primitives, hooks, file placement under resources/js, splitting, cva variants, props vs forms vs URL state, abilities, translations, RTL, Intl formatting. Entry point for React UI. Not for performance (react-performance), tests (react-testing), or Inertia syntax."
---

# React Components

Entry point for React UI in Inertia apps: paths, APIs, snippets. The reasoning lives in
[frontend-architecture](../frontend-architecture/SKILL.md); open its references only when needed.

**Assumes** React 19.2+ with the React Compiler, Inertia v3 with `@inertiajs/vite` resolving
`./pages/**/*.tsx`, Wayfinder `.form()` helpers, Tailwind ≥ 4.2, `vp check` + `tsc --noEmit`, SSR
(no `window`/`document` at module level or in render), and the baseline (shadcn, i18next,
`lib/format.ts`, kit lint plugin). Check a point only when something fails; a missing baseline
piece → propose it to the owner.

## Procedure

1. **Reuse first.** Search `components/ui/`, `components/`, then
   the feature ([component-design](../frontend-architecture/references/component-design.md)).
2. **Place the file** per the table below. Missing primitive → `npx shadcn@latest add <name>`, never hand-rolled.
3. **Write it**: named `export function`, kebab-case file, props from `ComponentProps<'el'>` +
   `VariantProps`, `cva` variants, `cn(variants, className)`, rest props spread.
   [component-patterns](references/component-patterns.md)
4. **Wire data**: page props in, `<Form>` or `useForm` out, filters in the URL.
   [state-with-inertia](references/state-with-inertia.md)
5. **Copy and locale**: `t()` from `useTranslation('<feature>')`, `lib/format.ts`, logical
   utilities. [i18n-rtl](references/i18n-rtl.md)
6. **Document** exported components and hooks with a one-sentence JSDoc
   summary.
7. **Split at the limits** (file 300 lines, component 120).
   [splitting-files](../frontend-architecture/references/splitting-files.md)
8. **Verify**: `npm run check`, `npm run types:check`, related tests (`react-testing`);
   `npm run lint:plugin-test` after lint-config changes.

## Where files go

| You are writing… | Path |
| --- | --- |
| The page `Inertia::render('invoices/index')` returns | `pages/invoices/index.tsx` (default export, thin) |
| A section, table, form, or dialog of that page | `features/invoices/components/` |
| State, effects, handlers for the feature | `features/invoices/hooks/use-*.ts` |
| A pure helper | `features/invoices/lib/*.ts` (+ unit test) |
| Types or constants shared within the feature | `features/invoices/types.ts`, `constants.ts` |
| UI a second domain needs, with no domain knowledge | promote to `components/` |
| App shell parts that know routes | `layouts/` |
| Shared props and global types | `types/` (`global.d.ts`) |

Tree and layer ranks: [folder-layout](references/folder-layout.md).

## Errors, memo, abilities

- HTTP errors render one page, `pages/error.tsx`, via `Inertia::handleExceptionsUsing(...)`. A
  widget that can fail alone gets an error boundary with the shared `ErrorState` and Retry
  (`react-error-boundary`, after owner approval).
- No `useMemo`/`useCallback`/`memo`/`forwardRef` except the pre-approved hatch:
  [react-compiler](references/react-compiler.md).
- Show or hide UI by the shared `auth.can` abilities, never role names; the server still authorizes.

## Checklist (unique to this skill)

- [ ] Only pages default-export; file placed per the table; no upward or cross-feature import.
- [ ] Primitive from the shadcn registry; no twin component; `className` merged last.
- [ ] No manual memo outside the hatch; server data from props; shareable filters in the URL.
- [ ] Exported components and hooks have a JSDoc summary; catalogs regenerated.
- [ ] Screen checked in the Arabic locale with `dir="rtl"`.
