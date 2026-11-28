# Inertia v3 loading patterns (performance view)

Contents: [Defaults](#defaults-these-patterns-rely-on) · [Code splitting](#code-splitting-how-it-actually-works) ·
[Prefetching](#prefetching) · [Instant visits](#instant-visits) · [Deferred props](#deferred-props) ·
[Load when visible](#load-when-visible) · [Partial reloads](#partial-reloads) · [Once props](#once-props) ·
[Merge & infinite scroll](#merge-props--infinite-scroll) · [Polling](#polling) · [Progress bar](#progress-bar) ·
[Stale UI after a mutation](#stale-ui-after-a-mutation)

API mechanics live in Boost's `inertia-react-development` and `search-docs`. This file covers
**when** to use each feature and its performance traps.

## Defaults these patterns rely on

Check them again after an Inertia upgrade (`node_modules/@inertiajs/core/dist/index.js`).

| Default | Value |
|---|---|
| Page resolution with no `pages`/`resolve` option | Lazy `import.meta.glob`, one chunk per page |
| Progress bar `delay` | 250 ms, so fast visits show no bar |
| Prefetch `hoverDelay` / `cacheFor` | 75 ms / 30 s |
| `router.post/put/patch/delete` `preserveState` | `true`, so form input survives validation errors |
| `usePoll` `background` | `'throttle'`: 90% fewer requests while the tab is hidden |
| `recentlySuccessful` duration | 2 s |

## Code splitting (how it actually works)

`@inertiajs/vite` rewrites `createInertiaApp()`:

- **No `pages` and no `resolve` option** (the Laravel React starter's `resources/js/app.tsx`): the plugin injects a
  resolver with `import.meta.glob(['./pages/**/*{.tsx,.jsx}', './Pages/**/*…'], { eager: false })`,
  so every page becomes its own lazily loaded chunk.
- `pages: { lazy: false }` bundles **every** page into the entry. Don't use it. It breaks the
  per-route budget as soon as the app has a few pages.
- `pages: './pages'` or `pages: { path, extension, transform }` keeps lazy loading.
- The root Blade template preloads the current page chunk so the first visit doesn't wait for an
  extra round trip:

```blade
@vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
```

- Laravel's `AddLinkHeadersForPreloadedAssets` middleware can emit `Link` headers large enough to
  break responses behind nginx. Cap them with `AddLinkHeadersForPreloadedAssets::using(limit: 10)`
  (Laravel 12.12+).

**Shared chunks:** a component imported by many pages lands in a shared chunk that those pages
load. A heavy library imported by **one** widget on **one** page lands in that page's chunk.
Lazy-load it (see [assets-and-bundles.md](assets-and-bundles.md#lazy-loading-heavy-components)).

## Prefetching

```tsx
<Link href={orders.index()} prefetch>Orders</Link>                          // hover, 75 ms delay
<Link href={orders.create()} prefetch={['mount', 'hover']}>New order</Link>  // likely next step
<Link href={reports.index()} prefetch cacheFor={['30s', '5m']}>Reports</Link>  // fresh 30 s, then stale-while-revalidate until 5 m
<Link href={orders.index()} prefetch cacheTags="orders">Orders</Link>
```

- Values: `true` (hover), `'hover'`, `'mount'`, `'click'` (on mousedown), or an array.
- Invalidate on writes: `<Form … invalidateCacheTags={['orders']}>`, the same option on
  `router.post/put/patch/delete` and `useForm` submits, or `router.flushByCacheTags('orders')`.
- The cache is **not** cleared on navigation by default. Flush it on logout or tenant switch
  (`router.flushAll()`). Don't add a global "flush on every navigate" listener; it wastes the cache.
- `usePrefetch()` exposes `isPrefetching`, `isPrefetched`, `lastUpdatedAt`, and `flush` for the current page.

## Instant visits

The target page component renders immediately. Shared props carry over, page props are
`undefined` until the server responds, and then they merge in.

```tsx
<Link href={orders.show(order.id)} component="orders/show">{order.number}</Link>
router.visit(url, { component: 'orders/show', pageProps: (current, shared) => ({ ...shared, title: order.number }) })
```

- The target page MUST tolerate missing page props. Render its skeleton when a prop is `undefined`.
- The Wayfinder `instant` prop (`<Link href={show(1)} instant>`) needs a Wayfinder version that
  supports `generate.inertia.component` in `config/wayfinder.php`. Stable `laravel/wayfinder`
  0.1.x does not (0.1.23 checked 2026-11-08), so pass `component` explicitly until
  `config/wayfinder.php` offers that key.
- Don't set `expose_shared_prop_keys` to `false` in `config/inertia.php`, or instant visits lose shared props.
- Use instant visits for list → detail, tabs, and steps of a flow. Don't use them for pages whose
  layout depends heavily on data (the skeleton would mislead).

## Deferred props

```php
return Inertia::render('orders/index', [
    'orders' => fn () => OrderResource::collection($query->paginate()),
    'stats' => Inertia::defer(fn () => $statsQuery->get(), 'stats', rescue: true),
    'filters' => Inertia::defer(fn () => Filter::options(), 'stats'),
    'activity' => Inertia::defer(fn () => Activity::recent()),   // 'default' group, own request
]);
```

```tsx
<Deferred
    data="stats"
    fallback={<StatsSkeleton />}
    rescue={() => <ErrorState onRetry={() => router.reload({ only: ['stats'] })} />}
>
    {({ reloading }) => <StatsCards stats={stats} dimmed={reloading} />}
</Deferred>
```

- Each **group** is one follow-up request, and groups run in parallel. Put independently slow
  props in separate groups.
- `rescue: true` on the server omits a failed prop (and reports it) instead of failing the page.
  The client shows `rescue` until it is reloaded.
- `Inertia::defer(...)->once()` defers on first load and then remembers the value across pages.

## Load when visible

```php
'comments' => Inertia::optional(fn () => $post->comments()->latest()->paginate(20)),
```

```tsx
<WhenVisible data="comments" buffer={300} fallback={<CommentsSkeleton />}>
    <CommentList comments={comments} />
</WhenVisible>
```

- `always` re-fetches each time the element becomes visible. The render-prop child receives `{ fetching }`.
- `params` takes extra reload options (e.g. `{ preserveErrors: false }`).
- On forms in the same page, submit with `except: ['comments']` so the validation redirect doesn't re-fetch the lazy prop.

## Partial reloads

- `router.reload({ only: ['orders'] })`, `<Link only={['orders']}>`, and `except: [...]`.
- Server props should be **closures** (`fn () => …`). Plain values are computed even when the prop isn't requested.
- `Inertia::optional()` is excluded unless requested. `Inertia::always()` is included even in partial reloads, so use it sparingly.

## Once props

```php
'plans' => Inertia::once(fn () => Plan::all())->until(now()->addDay()),
Inertia::shareOnce('countries', fn () => Country::all());   // shared, remembered client-side
```

Use them for stable reference data (countries, currencies, plans, feature lists). Combine with
`defer`, `merge`, or `optional` via `->once()`. Expired once props also invalidate prefetched pages.

## Merge props & infinite scroll

```php
// Feed → cursor pagination (canonical choice: performance-ux forms-and-lists.md)
'orders' => Inertia::scroll(fn () => Order::query()->latest('id')->cursorPaginate(25)),
'messages' => Inertia::merge($messages)->append('data', matchOn: 'id'),
```

`Inertia::scroll()` accepts `paginate()`, `simplePaginate()`, and `cursorPaginate()`. Choose
between them with the [pagination table](../../performance-ux/references/forms-and-lists.md#choosing-the-pagination-type-canonical).

```tsx
<InfiniteScroll data="orders" buffer={400} manualAfter={3} as="ul">
    {orders.data.map((order) => <OrderRow key={order.id} order={order} />)}
</InfiniteScroll>
```

- The URL query (`?page=` or `?cursor=`) follows the most visible page (shareable, works with Back). Use `preserveUrl`
  for secondary lists such as comments. Give each paginator a distinct `pageName` when several share a page.
- `manualAfter={n}` switches to a "Load more" button after n pages (keeps the footer reachable and memory bounded).
- `reverse` for chat (you reverse the display order yourself). `onlyNext` / `onlyPrevious` limit the direction.
- On a filter change, reload with `reset: ['orders']` so new results replace the old ones instead of appending.
- For very long sessions, virtualize the rendered rows (see [rendering-and-compiler.md](rendering-and-compiler.md#lists--virtualization)).

## Polling

```tsx
usePoll(5000, { only: ['jobStatus'] }, { background: 'pause', mode: 'rest' });
```

| Option | Use |
|---|---|
| `only` (2nd argument, request options) | **Always.** Poll only the props that change. |
| `background: 'throttle'` (default) / `'pause'` / `'continue'` | `pause` for most UIs. `continue` only when background freshness matters. (`keepAlive` is deprecated; the Boost skill's example still shows it.) |
| `mode: 'overlap'` (default) / `'cancel'` / `'rest'` | `rest` waits for the response before starting the next interval, so slow servers don't pile up requests |
| `autoStart: false` + `start()`/`stop()` | Poll only while something is pending (e.g. an export job). Stop when it finishes. |

Each poll is a full request through the middleware stack, so its cost is roughly (users × pages
open) / interval. Prefer ≥ 5 s intervals, stop polling when done, and use broadcasting
(WebSockets) when many users watch the same data.

## Progress bar

`createInertiaApp({ progress: { delay: 250, color, showSpinner: false } })`. Use
`showProgress: false` per visit for background work, and `async: true` for non-blocking visits
that shouldn't cancel others or show progress.

## Stale UI after a mutation

When a screen still shows old data after a successful write, check in this order:

| Cause | Symptom | Fix |
|---|---|---|
| Prefetch cache not invalidated | Navigating back shows pre-write data for up to `cacheFor` | `invalidateCacheTags` on the Form or visit, matching the Link's `cacheTags`, or `router.flushByCacheTags()` |
| `only` / `except` omits the changed prop | Other props update, this one doesn't | Add the prop to `only`, or use `reset: [...]` for merge or scroll props |
| Once prop still remembered | Reference data (plans, balances shown as shared data) never refreshes | `->fresh()` on the server after the write, a shorter `->until()`, or a partial reload naming the prop |
| Deferred group not reloaded | The section stays on old values | `router.reload({ only: ['statsGroupProp'] })` after the write, or redirect so the page reloads |
| Optimistic value never reconciled | The UI shows the guessed value | Make sure the server response returns the prop. Optimistic state is replaced only by returned props. |
| Server-side cache | A fresh request returns old data | Invalidate the cache key or tag in the same action that writes ([cache rules](../../performance-ux/references/assets-and-caching.md#cache-rules)) |
| Merge prop appended instead of replaced | Duplicates after a filter change | `reset: ['items']` on the visit; `matchOn: 'id'` on the server |
