# State management decision tree

Most "state management problems" are server data copied into client state, or derived values stored instead of computed. Classify each piece of state first; the tool follows from the class.

## The tree

Ask in order. Stop at the first yes.

| # | Question | State class | Where it lives | Examples (labelled) |
| --- | --- | --- | --- | --- |
| 1 | Is it owned by the server / persisted in a database? | Server state | Framework page data (e.g. Inertia page props, server components) or a query cache (e.g. TanStack Query) | invoices list, current user, permissions |
| 2 | Should it survive reload, back/forward, or be shareable by link? | URL state | Query string / route params | filters, sort, page, selected tab, search term, open record id |
| 3 | Is the user editing it before submit? | Form state | The form helper (e.g. Inertia `useForm`/`<Form>`, a form library) | field values, dirty flags, validation errors, submitting |
| 4 | Can it be computed from props or other state? | Derived | Computed during render (no storage) | totals, filtered lists, `isEmpty`, display labels |
| 5 | Does only one component use it? | Local UI state | Component state | open/closed, hover, input draft, accordion item |
| 6 | Do a few nearby components share it? | Lifted state | Closest common parent, passed down | selected row shared by table + toolbar |
| 7 | Does a deep subtree need it, and does it change rarely? | Scoped shared state | Context / provide-inject at the subtree root | compound component internals, a widget's theme, current locale |
| 8 | Is it client-only, used by many distant components, and updated often? | Global client state | A store library (e.g. Zustand, Pinia) **after the checklist below and owner approval** | cart drawer, audio player, multi-step wizard spanning pages, upload queue |

Side cases:

| Need | Use |
| --- | --- |
| UI state that should survive back/forward without being in the URL | History state (e.g. Inertia `useRemember`) |
| Device preference read by the server render (theme, sidebar collapsed) | Cookie |
| Device preference only the client needs | Local storage, read after mount (never during server render) |
| Transient notifications | The toast/flash mechanism, fed by server flash data where possible |

## Rules

- **Single source of truth.** Each fact lives in exactly one place. Everything else derives from it.
- **Never copy server data into local or global state** to "cache" or "edit" it. To edit, initialise form state from it; to refresh, re-request it from the server (partial reload, invalidate the cache).
- **Never sync state with effects.** If an effect sets state from other state/props, delete the state and compute the value during render. Effects are for synchronising with external systems (DOM APIs, subscriptions, timers), not for data flow.
- **Never store what you can derive.** `filteredItems = filter(items, query)` is computed, not stored.
- **Keep state as low as possible**, then lift only as far as needed. Context is for low-frequency values; frequently changing values in a broad context re-render every consumer.
- **URL state is the default for anything a user would want to bookmark or share.** Debounce text-input-driven URL updates; replace (not push) history entries while typing.
- **Optimistic updates** go through the framework's optimistic API with automatic rollback, never through a parallel client copy.
- **Server-side rendering:** module-level mutable state (a global store instance) is shared between requests on the server. Create stores per request/render and provide them through context, or keep them client-only.

## Store library justification checklist

A store library (new dependency → owner approval via `package-first`) is justified only when ALL are true:

- [ ] The state is not server-owned (rung 1) and not URL-worthy (rung 2).
- [ ] At least three components in different subtrees read or write it.
- [ ] Lifting it (rung 6) would push it to the app root and drill props through ≥ 3 levels.
- [ ] It changes often enough that a context would cause noticeable re-renders, or it needs selectors, middleware (persist, devtools), or access outside components.
- [ ] It must persist across page navigations that remount the page tree.

If any box is unchecked, use the lower rung. Document the decision in the plan.

## Anti-patterns

| Anti-pattern | Fix |
| --- | --- |
| `const [items, setItems] = useState(props.items)` then edits that never reach the server | Edit through a form; show server data directly; refresh after save |
| Effect: "when `a` changes, set `b`" | Compute `b` from `a` during render |
| Global store holding the current page's API data | Server state (rung 1) |
| Filter state in a store, lost on reload and not shareable | URL state (rung 2) |
| One giant app context with user, theme, cart, modals | Split by concern; most of it belongs on lower rungs |
| Boolean soup: `isLoading`, `isError`, `isSuccess` set by hand | One status value (`'idle' \| 'loading' \| 'error' \| 'success'`) or the framework's request state |
| Reading local storage during server render | Read after mount, or use a cookie the server can read |
