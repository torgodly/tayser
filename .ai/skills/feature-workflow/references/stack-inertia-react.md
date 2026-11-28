# Stack add-on: Inertia + React

Which skill to load at each `feature-workflow` step with the inertia-react pack. Load one only when its condition holds. Boost skills (inertia, Tailwind, Wayfinder): only when unsure of syntax. The UI entry skill is `react-components`.

| Step | Load | Only when |
| --- | --- | --- |
| A0 | an owner proposal ([baseline-inertia-react](setup-inertia-react.md)) | shadcn, i18next, `lib/format.ts`, the kit lint plugin, or the test runner is missing |
| A0, A3 | `design-system-kit` ([stack mechanics](../../design-system-kit/references/stack-inertia-react.md)) | A design file is the source and the theme or `components/` lacks what the frames use |
| Reuse | no skill: then `components/ui/`, `components/`, the feature | UI work |
| A4 | `package-first` (React catalog) | A UI capability is missing (tables, charts, dates, drag and drop) |
| A7 | `react-components` (entry point) | Any UI change |
| A7 | `design-implementation` ([stack mechanics](../../design-implementation/references/stack-inertia-react.md)), after Figma `figma-design-to-code` | A design file is the source |
| Tests | `react-testing` | Component, hook, or page-behaviour tests |
| A8 | `react-performance` | New screen, list, search, upload, or heavy import |

Verify: `npm run types:check`, `npm run check`, and the React tests if a runner is installed. When UI files changed, also the design residue scan.

Stack stop-and-ask items: a new UI dependency (including a shadcn primitive that pulls a package) or a store library ([state-management](../../frontend-architecture/references/state-management.md)).

## Final checklist rows

| If you changed… | Also confirm |
| --- | --- |
| UI (page, component, hook) | The [react-components checklist](../../react-components/SKILL.md#checklist-unique-to-this-skill); four async states; skeletons for deferred props |
| UI from a design file | The `design-implementation` checklist; residue scan clean; visual loop at the frame width, 320 px, and `dir="rtl"` |
| Theme tokens or kit components | `@theme` tokens only (no raw colors); `docs/design-system.md` updated |
| Copy or layout | No literals (`t()`), formatting via `lib/format.ts`, checked with `dir="rtl"` |
| New heavy import | Lazy-loaded when first paint doesn't need it; `check-bundle-budget.mjs` passes after `npm run build` |
