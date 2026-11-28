---
name: react-performance
description: "Use when choosing how an Inertia v3 React page loads and refreshes data (deferred, once, merge, scroll props, partial reloads, polling), prefetching, optimistic updates, search-as-you-type, long lists, lazy-loading, images, fonts, bundle size, or render and Web Vitals profiling. Frontend performance entry; applies performance-ux. Not for memo policy or query tuning."
---

# React performance (Inertia v3 · React 19 + Compiler · Vite)

APIs and snippets for this stack. Budgets, feedback timing, the four async states, and list
thresholds live in [performance-ux](../performance-ux/SKILL.md). Boost's
`inertia-react-development` only when unsure of API syntax.

**Assumes** Inertia 3.x with lazy page chunks (no `pages`/`resolve` in `createInertiaApp()`),
the root view preloading the page chunk, React 19.2+ with the Compiler, and Vite 8. Check a
point only when something fails; a missing piece → propose it to the owner, not a substitute.

## Procedure

1. Screen decisions: [performance-ux Procedure A](../performance-ux/SKILL.md#procedure-a-building-or-changing-ui).
2. Give every prop a loading type ([table](#data-loading-decision-table)).
3. Wire navigation: prefetch, cache tags, instant visits ([table](#navigation)).
4. Mutations: [optimistic-and-forms](references/optimistic-and-forms.md).
5. Lazy-load heavy widgets; size images and fonts ([assets-and-bundles](references/assets-and-bundles.md)).
6. Verify: `vp build`, then `node .ai/skills/react-performance/scripts/check-bundle-budget.mjs`
   `[enforce: bundle-budget script]` (run it in place, never copy it). Profile only if something feels slow ([measuring](references/measuring.md)).

## Data-loading decision table

| Data | Server (Laravel) | Client |
|---|---|---|
| First paint, small | Plain prop as a closure `fn () => …` | Render directly |
| Secondary or slow, needed soon | `Inertia::defer(fn () => …, 'group', rescue: true)` | `<Deferred data="x" fallback={<XSkeleton />} rescue={…}>` |
| Below the fold | `Inertia::optional(fn () => …)` | `<WhenVisible data="x" buffer={300} fallback={…}>` |
| After a user action (tab, modal) | `Inertia::optional(fn () => …)` | `router.reload({ only: ['x'] })` |
| Rarely changes, many pages | `Inertia::once(fn () => …)` / `Inertia::shareOnce()` | Plain prop |
| Paginated feed | `Inertia::scroll(fn () => Model::query()->cursorPaginate(25))` | `<InfiniteScroll data="items">` |
| Appended or updated in place | `Inertia::merge($x)->append('data', matchOn: 'id')` | `router.reload({ only: ['x'] })`, `reset` on a filter change |
| Refreshes periodically | Plain prop | `usePoll(ms, { only: ['x'] }, { background: 'pause' })` |
| JSON not tied to a page | JSON route | `useHttp` |

- Never fetch first-paint data in `useEffect`; send it as a prop.
- Every reload, poll, and filter visit passes `only`.
- Every `<Deferred>`/`<WhenVisible>` fallback has the final dimensions; every `<Deferred>` has a `rescue` with Retry.
- Shared props stay tiny, with explicit fields.

Patterns and stale-data debugging: [inertia-loading-patterns](references/inertia-loading-patterns.md).

## Navigation

| Link | Use |
|---|---|
| Primary nav, tabs | `<Link href={…} prefetch>` |
| The obvious next step (≤ 2 per page) | `prefetch={['mount', 'hover']}` |
| Semi-static pages | `cacheFor={['30s', '5m']}` |
| Pages a form changes | `cacheTags="orders"` on the Link, `invalidateCacheTags={['orders']}` on the Form |
| Detail from a list, tab switch | `component="orders/show"` (instant visit; target renders a skeleton without props) |
| Many links, non-GET | Hover prefetch only, or none |

Filters, sort, search: `router.get(url, query, { only: ['orders'], preserveState: true, preserveScroll: true, replace: true })`.

## Rendering and assets

- Memo policy: [react-compiler](../react-components/references/react-compiler.md). The compiler
  doesn't fix waterfalls, bundle size, huge DOMs, or state placed too high
  ([rendering-and-compiler](references/rendering-and-compiler.md)).
- `useTransition` for non-urgent updates; `useDeferredValue` when a fast input drives a slow render.
- Lists: virtualize at about 200 rendered rows ([thresholds](../performance-ux/references/forms-and-lists.md#lists--tables)).
- Heavy widgets (charts, editors, maps): `React.lazy` inside `<Suspense fallback={<SameSizeSkeleton />}>`.
- Images get `width`/`height`; below the fold `loading="lazy"`; the LCP image gets
  `fetchPriority="high"`, never lazy. Fonts: `subsets` covering every script, preload the primary weight only.

## Checklist (stack-specific)

Plus the [UX smoothness checklist](../performance-ux/SKILL.md#ux-smoothness-checklist).

- [ ] First-paint data as props; secondary data deferred with sized fallbacks and a rescue.
- [ ] Reloads, polls, and filters pass `only`.
- [ ] Nav links prefetch per the table; mutating forms invalidate their cache tags.
- [ ] Heavy widgets lazy; images sized; the bundle-budget script passes.
- [ ] No memo API outside the pre-approved hatch.
