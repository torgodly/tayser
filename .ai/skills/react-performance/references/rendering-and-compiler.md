# Rendering performance & React Compiler (React 19.2)

Contents: [Compiler: what it does](#what-react-compiler-does) · [Confirming compilation](#confirming-a-component-was-compiled) ·
[What the compiler does not fix](#what-the-compiler-does-not-fix) · [Responsive interactions](#keeping-interactions-responsive-inp) ·
[Lists & virtualization](#lists--virtualization) · [Effects hygiene](#effects-hygiene-performance-angle)

## What React Compiler does

A build-time Babel plugin memoizes **components and hooks**: computed values, callbacks, and JSX.
Unchanged subtrees skip re-rendering, and expensive calculations inside a component or hook are
cached. In Vite it is wired as `@rolldown/plugin-babel` + `reactCompilerPreset()` from `@vitejs/plugin-react`.

**Memo policy** (the ban, the pre-approved hatch, legacy code, and `"use no memo"`) is canonical in
[react-compiler.md](../../react-components/references/react-compiler.md). The compiler lint rules
are the project's oxlint `react/*` rules, documented there too. This file only covers performance.

### Confirming a component was compiled

1. **React DevTools → Components tab** (development build): compiled components carry the **"Memo ✨"** badge.
2. **Compiled output:** compiled functions import `c as _c` from `react/compiler-runtime` and call
   `const $ = _c(n)`. Look for this in the component's module in the dev server's Sources panel.
3. **Build diagnostics:** pass a logger to the compiler that prints skipped or failed functions
   (see [measuring.md](measuring.md#compiler-diagnostics-which-components-were-skipped)).

A component without the badge was skipped, usually because of a Rules of React violation or an
incompatible library hook. Fix the cause and don't hand-memoize around it.

## What the compiler does NOT fix

| Problem | Fix |
|---|---|
| Network waterfalls (fetch after mount, chained requests) | Send data as page props and defer in parallel groups ([patterns](inertia-loading-patterns.md#deferred-props)) |
| Bundle size | Route splitting, lazy widgets ([assets-and-bundles.md](assets-and-bundles.md)) |
| Huge DOM, long lists | Pagination, virtualization, `content-visibility` |
| Expensive work in plain functions outside components and hooks, or the same calculation repeated in many components | Compute once on the server, or in one hook and pass the result down. Use a worker for heavy CPU work. |
| State placed too high (whole page re-renders on each keystroke) | Colocate state in the smallest component that needs it |
| Fast-changing value in app-wide context | Split contexts by update frequency. Keep high-frequency state local or in a store with selectors ([state-management.md](../../frontend-architecture/references/state-management.md)). |
| Layout thrashing (reading layout after writing styles in loops) | Batch reads, then writes. Use CSS for layout, not JS measurement. |
| Long tasks (> 50 ms) in event handlers | Update the UI first, then yield or use a worker (below) |
| Rules of React violations | The compiler skips those components entirely, so fix them |

## Keeping interactions responsive (INP)

### `useTransition`: mark the expensive update as non-urgent

```tsx
const [isPending, startTransition] = useTransition();

function selectTab(tab: Tab) {
    startTransition(() => setActiveTab(tab));   // input stays responsive; the old tab stays visible
}

<TabPanel className={cn(isPending && 'opacity-60')}>{/* … */}</TabPanel>
```

Use it for tab switches and client-side filter or sort over large loaded data. In React 19,
`startTransition` also accepts async functions (Actions). For Inertia visits, use Inertia's own
`processing` and progress state instead.

### `useDeferredValue`: a fast input drives a slow render

```tsx
const [query, setQuery] = useState('');
const deferredQuery = useDeferredValue(query);
const isStale = query !== deferredQuery;

<input value={query} onChange={(e) => setQuery(e.target.value)} />
<div className={cn('transition-opacity', isStale && 'opacity-50 delay-200')}>
    <ProductList query={deferredQuery} />
</div>
```

- Unlike debounce, there is no fixed delay. Rendering is interruptible and adapts to the device.
  Use debounce for **network** calls and the deferred value for **rendering**.
- The slow child must skip re-rendering when its props are unchanged. React's docs require `memo`
  for that; with the compiler, the parent's memoized JSX does the same job. If the child or parent
  lacks the "Memo ✨" badge, fix the bail-out instead of adding `memo`.
- `useDeferredValue(value, initialValue)` (React 19) can show a cheap initial value on the first render.

### `<Activity>` (React 19.2): keep state, pre-render

```tsx
<Activity mode={activeTab === 'history' ? 'visible' : 'hidden'}>
    <OrderHistory />
</Activity>
```

- `hidden` hides the children, unmounts their effects, and defers their updates until idle, but
  keeps their state (form input, scroll) and can pre-render the next likely view.
- Use it for a few panes: tabs, a side drawer, a wizard's previous step. Don't wrap list items;
  hidden trees still cost memory.

### Breaking up long tasks

```ts
async function importRows(rows: Row[]) {
    setStatus('importing');              // 1. visible feedback first
    for (const [index, row] of rows.entries()) {
        process(row);
        if (index % 200 === 0) {
            await yieldToMain();         // 2. let the browser paint and handle input
        }
    }
}
```

`yieldToMain` is defined in [budgets-and-measurement.md](../../performance-ux/references/budgets-and-measurement.md#inp-phases). For CPU-heavy work
(parsing big files, crypto, image processing), use a Web Worker. Vite supports
`new Worker(new URL('./worker.ts', import.meta.url), { type: 'module' })`.

## Lists & virtualization

Thresholds are canonical in [forms-and-lists.md](../../performance-ux/references/forms-and-lists.md#lists--tables)
(virtualize at about 200 rendered rows). The stack tools:

| Case | Tool |
|---|---|
| Below the threshold | Plain list with stable `key={item.id}` |
| Above the threshold | `@tanstack/react-virtual` (`useVirtualizer`). If it isn't installed, propose it through [package-first](../../package-first/SKILL.md); agents never add dependencies on their own. |
| Long static content (articles, docs) | CSS `content-visibility: auto` + `contain-intrinsic-size` |

The compiler skips components that call `useVirtualizer` (see the react catalog note). Keep that
component tiny (scroll container plus row mapping) and render rows through a separate, compiled
row component.

Virtualization checklist: fixed or measured row heights, overscan of 5–10 rows, keyboard
navigation, `aria-rowcount`/`aria-rowindex` for grids, scroll restoration on Back, and RTL
(horizontal virtualizers must handle `dir="rtl"`).

## Effects hygiene (performance angle)

- Don't use effects for derived data. Compute during render (the compiler caches it).
- Don't chain effects that set state, which renders in cascades. Use one event handler or one computation.
- Use `useEffectEvent` (React 19.2) for "event" logic read inside an effect, so changing values
  (theme, locale) don't re-run the effect (e.g. reconnecting sockets).
- Subscriptions (resize, scroll, sockets) clean up and use passive listeners for scroll and touch.
