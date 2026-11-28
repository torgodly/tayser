# Forms & lists

Contents: [Forms](#forms) (submission, validation timing, long forms, inputs) ·
[Lists & tables](#lists--tables) (**canonical** thresholds and pagination choice, infinite scroll,
virtualization, search, sorting, tables)

Other skills link to the list and pagination tables here instead of restating them.

## Forms

### Submission

| Rule | Why |
|---|---|
| Disable resubmission while a request is in flight (disable the button, or make the form inert) | Prevents duplicate records and charges |
| Change the button label to the ongoing verb ("Saving…", "Sending…") and keep its width fixed | Feedback ≤ 100 ms without layout shift |
| Make server writes idempotent where duplicates are harmful (idempotency key, unique constraint) | Double clicks and retries still happen (network retries, two tabs) |
| On success, confirm (inline "Saved" for ~2 s, a toast, or a redirect to the result) and reset only create forms | Users need closure; edit forms keep their values |
| On failure, keep every value except passwords and secrets, show field errors inline, focus the first invalid field, and add an error summary at the top of long forms | Re-typing is the most hated form failure |
| Non-validation failures (500, network) show a retryable message and keep the form intact | |

### Validation timing

| When | What |
|---|---|
| While typing (untouched field) | Nothing. Don't shout at users mid-word. |
| On blur (field touched) | Client format checks (required, length, pattern). Server checks if cheap (debounced). |
| After the first failed submit | Re-validate the field on each change so errors clear as soon as they're fixed |
| On submit | Full server validation. The server is the source of truth, always. |

Async uniqueness checks (username, email): debounce ≥ 300 ms after blur or typing stops, show
an inline "checking…" state, and cancel stale checks.

### Long and critical forms

- Autosave drafts (locally or on the server) every few seconds of inactivity, or warn on leave
  when there are unsaved changes. Never do both silently.
- Multi-step flows: keep previous steps' data when going back, show progress (step 2 of 4), and
  validate each step before advancing.
- File uploads: validate type and size on the client first, show determinate progress, allow
  cancel, and upload in the background while the user fills in other fields when possible.

### Inputs

- Use the right input types and `inputmode` (numeric keyboards for amounts, phone numbers, and
  OTP), and `autocomplete` tokens for faster entry.
- Format numbers, currency, and dates for the active locale, including Arabic-Indic digits if the
  product uses them. Always parse both digit sets.

## Lists & tables

### Thresholds (canonical)

| Data | Approach | Notes |
|---|---|---|
| ≤ 50 items, bounded (e.g. settings options) | Render all | No pagination UI |
| Unbounded collections (orders, users, logs) | Server pagination: **25 per page by default, 100 max** (clamp the requested `per_page`) | Never return unbounded lists from the server |
| > ~200 rows rendered at once, or the page exceeds ~1,400 DOM nodes | **Virtualize** (windowing), or `content-visibility: auto` for mostly static content | Lighthouse warns at ~800 nodes and errors at ~1,400 |

### Choosing the pagination type (canonical)

| The UI needs… | Use | Requirements |
|---|---|---|
| Page numbers or a total count (admin tables, reports), at any table size | **Offset** pagination | An index that matches the filter and sort, plus the max `per_page`. On very large tables, cache or approximate the total, or offer "simple" next/previous paging without a count. |
| A feed, timeline, chat, infinite scroll, or deep paging (the user may go far past page 50) | **Cursor (keyset)** pagination | A unique, indexed sort key (e.g. `(created_at, id)`). There are no page numbers; the URL carries the cursor. |
| An export or a background job over all rows | Neither. Process in chunks or a lazy stream in a job. | See [backend-performance.md](backend-performance.md#moving-slow-work-out-of-the-request) |

Offset cost grows with page depth, because the database skips the previous rows. Cursor
pagination stays constant but can't jump to page N. Pick by what the UI needs, not by table size alone.

### Feeds

Use infinite scroll or a "Load more" button with cursor pagination, and see the pitfalls below.

### Infinite scroll pitfalls

- **Unreachable footer:** if the page has a footer, use "Load more" or switch to manual loading after N pages.
- **Back button:** sync the current page to the URL and restore scroll position on Back.
- **Memory and DOM growth:** after a few hundred items, virtualize or unload far-away pages.
- **Accessibility:** announce new items in a polite live region, and keep keyboard focus stable.
- **Filters:** changing a filter resets the loaded pages. Don't append results for the new filter to the old ones.

### Virtualization

- Use the ecosystem's standard windowing library (chosen via [package-first](../../package-first/SKILL.md)). Don't build your own.
- Pitfalls: browser find-in-page can't see unrendered rows, variable row heights need
  measurement, screen readers need `aria-rowcount`/`aria-rowindex` or similar, and sticky headers
  need care.
- Cheaper first step for long, mostly static pages:

```css
.long-list-item {
    content-visibility: auto;
    contain-intrinsic-size: auto 72px; /* estimated row height; prevents scrollbar jumps */
}
```

### Search as you type

1. Keep the input responsive: update the input state immediately and treat the results as a
   separate, non-urgent update.
2. Debounce **network** requests by 250–300 ms. Rendering-only filters use the framework's
   deferred or low-priority rendering instead of fixed delays.
3. Cancel or ignore stale responses (only the latest query may update the list).
4. Keep the previous results visible and dimmed while the next ones load. Never flash an empty list.
5. Show distinct states for **no query**, **loading first results**, **no results** (with
   suggestions or a "clear filters" action), and **error** (with Retry).
6. Put the query in the URL (with replace, not a new history entry per keystroke).

### Sorting, filtering, paging

- Do these on the **server** for unbounded data. Client-side sort and filter only on fully loaded,
  bounded lists.
- Keep sort, filter, and page in the URL. Reloads, sharing, and Back must reproduce the view.
- Back each common filter and sort combination with an index (see [backend-performance.md](backend-performance.md#indexes)).

### Tables

- Keep column widths fixed (or `table-layout: fixed`) so async cell content doesn't shift the layout.
- Make row actions keyboard-reachable. Batch selection actions show progress and partial-failure results.
- On narrow screens, collapse to cards or allow horizontal scroll inside the table container, never the whole page.
