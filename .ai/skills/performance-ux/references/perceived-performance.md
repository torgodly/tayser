# Perceived performance

Contents: [Response-time limits](#response-time-limits-nielsen-norman-group) ·
[Choosing the indicator](#choosing-the-indicator) · [Skeleton rules](#skeleton-rules) ·
[Optimistic UI decision table](#optimistic-ui-decision-table) · [Prefetch on intent](#prefetch-on-intent) ·
[Preventing layout shift](#preventing-layout-shift-cls) · [Motion](#motion) ·
[Async state shape](#four-async-states-a-reference-shape)

Users judge speed by **feedback**, not by milliseconds alone. A 600 ms save that reacts within
50 ms feels faster than a 300 ms save with no reaction.

## Response-time limits (Nielsen Norman Group)

| Limit | Meaning | Required feedback |
|---|---|---|
| 0.1 s | Feels instantaneous | The result itself, or an immediate state change |
| 1 s | The user's flow is unbroken but they notice the delay | Light "working" signal (busy control) |
| 10 s | Attention drifts | Progress with an estimate, a cancel option, or a move to the background |

## Choosing the indicator

| Situation | Indicator | Never |
|---|---|---|
| Button action (save, delete, send) | Disable the button, swap its label to the ongoing verb ("Saving…"), small inline spinner | Full-screen overlay |
| Page or section content loading | Skeleton (content placeholders) shaped like the final layout | Frame-only skeleton (header and footer with an empty middle) |
| Client-side navigation | Thin top progress bar after ~250 ms | Blank screen |
| Refresh of already visible data | Keep the data, add a subtle "updating" hint or dim it | Replace the data with a skeleton |
| Upload, export, import, bulk job | Determinate progress (%), cancel, background plus notification when > 10 s | Indeterminate spinner for minutes |
| Expected < ~250 ms | Nothing extra | Spinners that flash for one frame |

**Anti-flicker timing:** start indicators after a 200–300 ms delay. Once visible, keep them for
≥ ~300 ms. Some frameworks build this in (e.g. React's Suspense throttles fallback reveals).

## Skeleton rules

1. Match the final layout's **size and position** (same heights, line counts, avatar circles) so
   swapping in content causes zero layout shift.
2. Build skeletons from shared primitives (e.g. `Skeleton`, `SkeletonText`, `SkeletonRow`). Do
   not write one-off markup per page.
3. Use a subtle pulse at most. Under `prefers-reduced-motion: reduce`, make it static.
4. In RTL, place blocks with logical properties (start/end) and mirror any shimmer direction.
5. Hide the skeleton itself from screen readers (`aria-hidden`), mark the region
   `aria-busy="true"` while loading, and announce completion of significant loads in a polite
   live region. Follow [accessibility.md](../../frontend-architecture/references/accessibility.md).
6. If loading takes < 1 s almost all the time, consider showing **nothing** for the first ~250 ms.

## Optimistic UI decision table

| Question | If "no" → don't be optimistic |
|---|---|
| Does the server accept this action ≥ 99% of the time (no likely validation or permission failure)? | Show a busy state instead |
| Can the client compute the result exactly (no server-generated values needed for the next step)? | Wait for the server |
| Is it reversible and low-stakes? | Wait for the server, then confirm |
| Is it free of money movement, legal or audit effects, and external side effects (email, SMS)? | Wait for the server |

**Good fits:** like or favorite, toggle a setting, mark as read, rename, reorder, add an item to a local list.
**Never:** payments, transfers, balance changes, irreversible deletes, anything that triggers
external messages, permission changes.

**Protocol:**
1. Snapshot the affected state, then apply the change immediately.
2. Send the request. Disable conflicting actions on the same item.
3. On success, reconcile with the server's response (server values win: IDs, timestamps).
4. On failure, restore the snapshot **and** tell the user what failed, with a retry. Keep any typed input.
5. With concurrent optimistic actions on the same item, apply server responses in order or let the last one win.

**Deletes:** prefer **undo** over confirm dialogs for reversible deletes. Remove the item
immediately, show "Deleted · Undo" for ~5 s, and commit afterwards (or soft-delete on the server).

## Prefetch on intent

| Link type | Strategy |
|---|---|
| Primary navigation (sidebar, tabs) | Prefetch on hover or focus (short delay, ~75 ms) |
| The obvious next step (the ≤ 2 most likely) | Prefetch on mount or when visible |
| Rows in long lists (many links) | Hover only. Never prefetch all rows on mount. |
| Non-GET, logout, links with side effects | Never prefetch |
| Expensive or personalized pages | Hover only, short TTL |

Rules: every prefetch cache has a TTL (30 s – 5 min). Writes invalidate related cached pages
(tag-based invalidation). Don't prefetch on metered or slow connections when the platform
exposes that signal (`navigator.connection.saveData`).

## Preventing layout shift (CLS)

| Cause | Fix |
|---|---|
| Images, video, iframes without dimensions | `width` + `height` attributes or CSS `aspect-ratio` |
| Async content pushing content down | Reserve space (`min-height` matching the content), or use a skeleton with the same size |
| Banners, cookie notices, toasts inserted at the top | Overlay them (fixed position), or reserve the slot from first paint |
| Web fonts swapping metrics | Metric-matched fallback (`size-adjust`, `ascent-override`), preload the primary font |
| Animations of `top`, `left`, `width`, `height` | Animate `transform` and `opacity` only |
| Late-loading ads or embeds | Fixed-size containers |
| Client-only rendering after SSR (hydration flip) | Render a same-size placeholder on the server |

Shifts within 500 ms of a user input don't count toward CLS. Expanding an accordion on click is
fine; content appearing on its own is not.

## Motion

- **Durations:** micro interactions (hover, press, toggle) 100–150 ms; small transitions
  (dropdown, tooltip) 150–250 ms; large transitions (dialogs, page transitions) 250–400 ms.
  Nothing over 500 ms unless it is decorative and skippable.
- **Easing:** ease-out (decelerate) for entering elements, ease-in for exiting ones. Don't use linear for movement.
- **Properties:** `transform` and `opacity` only (GPU-composited). Never animate layout properties.
- **Reduced motion:** remove parallax, auto-playing carousels, large slides, and zooms. Keep short opacity fades.
- **RTL:** slide-in panels and directional icons (arrows, chevrons, progress direction) must mirror.
  Use logical properties and `dir`-aware transforms.

```css
@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
        scroll-behavior: auto !important;
    }
}
```

Prefer opting motion **in** (e.g. Tailwind `motion-safe:` variants) over this global kill switch when the codebase allows it.

## Four async states: a reference shape

The requirements for each state are in the canonical table in [SKILL.md](../SKILL.md#four-async-states-canonical).
Model every async region as **one** state value, never as scattered booleans:

```
type AsyncState<T> =
  | { status: 'loading' }                          // first load → skeleton
  | { status: 'success'; data: T; refreshing?: boolean }  // refreshing → keep data, subtle hint
  | { status: 'empty'; reason: 'none-yet' | 'filtered' }  // explain + next action
  | { status: 'error'; error: UserFacingError; data?: T } // message + Retry, keep data if any
```

Render all four with shared components (loading skeleton, empty state, error state with retry).
Before calling a feature done, check each state visually, for example by forcing errors and empty data in development.
