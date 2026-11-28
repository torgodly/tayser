# React (Inertia v3 + TypeScript + Tailwind v4)

Applies to `resources/js/**`; entry point: `react-components`. Where Boost's `inertia-react-development` or `wayfinder-development` examples differ (layout default exports, `@/actions` imports, `keepAlive`), this file wins. Open Boost's inertia, tailwind, and wayfinder skills only when unsure of syntax; this overrides Boost's "IMPORTANT: Activate … when working with Inertia" lines.

- Baseline missing (translations, shadcn primitives, `lib/format.ts`, lint plugin)? Stop and propose it to the owner. Never hard-code copy or hand-roll a primitive as a stopgap.
- `pages/` holds only Inertia pages (default export). Everything else: `features/<domain>/`, `layouts/`, `components/`, `components/ui/`, `hooks/`, `lib/`, `types/`. Imports point down only; no cross-feature imports, no barrels. [enforce: `frontend/layer-boundaries`]
- Components: named `export function` in a kebab-case file of the same name, ≤ 120 lines. [enforce: lint]
- Primitives come from the project's shadcn registry (one library per project). Variants via `cva`; merge `className` last with `cn()`. A link styled as a button is `<Link className={buttonVariants()}>`, never a twin component.
- React 19: `ref` is a prop (no `forwardRef`); render `<Context value>`.
- React Compiler: no `useMemo`/`useCallback`/`memo`. Pre-approved hatch for precise control (effect deps, values passed to uncompiled library hooks, components the Compiler skips): disable `no-restricted-imports` on that import with `-- <reason>`. Render stays pure; never suppress a `react/*` rule. [enforce: lint]
- Server data = page props; never copy it into state or a store. Mutations: `<Form {...store.form()}>` (Wayfinder `formVariants`) or `useForm`, with named route imports from `@/routes/…`. Filters, sort, page: `router.get(url, query, { only: [...], preserveState: true, preserveScroll: true, replace: true })`.
- A store library (e.g. Zustand) needs owner approval and the store checklist in `frontend-architecture` → `state-management.md`.
- TypeScript `strict`; no `any`, no `!`; `type`, except `interface` for module augmentation. [enforce: lint, `tsc`]
- No user-facing literals: `t()` from `useTranslation('<feature>')`. Numbers, money, dates only via `lib/format.ts`. [enforce: `react/jsx-no-literals`]
- Logical Tailwind utilities only (`ms-`, `pe-`, `inset-s-`, `text-start`); colors from `@theme` tokens. [enforce: `frontend/logical-tailwind`, `frontend/no-arbitrary-colors`]
- Native controls, labelled; visible focus; targets ≥ 24 px; `motion-reduce:` respected. [enforce: `jsx-a11y`]
