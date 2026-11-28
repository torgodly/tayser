# Laravel mechanics for performance-ux

Laravel APIs for the rules in [backend-performance.md](backend-performance.md). Eloquent depth
(eager loading, aggregates, indexes, EXPLAIN, query-count tests) lives in `laravel-database`
([queries-and-indexes](../../laravel-database/references/queries-and-indexes.md)), which goes
further than Boost's `laravel-best-practices` rule files; read those (`rules/caching.md`,
`rules/queue-jobs.md`) for caching and queues rather than repeating them here.

## N+1 guard and query counts

- Strict mode `Model::shouldBeStrict(! app()->isProduction())` stays on (Laravel guideline); it
  includes the lazy-loading guard. Logging violations in production as well means enabling the guard everywhere and
  adding a `Model::handleLazyLoadingViolationUsing()` callback that logs in production. That
  departs from the guideline, so it needs the owner's approval.
- Exact ceiling: `$this->expectsDatabaseQueryCount(5)` counts from the moment it is called, so
  arrange the factories first.
- Scale-invariance helper for the shared test helpers (`tests/Pest.php`):

```php
/**
 * Count the database queries executed while running the callback.
 */
function countQueries(Closure $callback): int
{
    DB::flushQueryLog();
    DB::enableQueryLog();

    try {
        $callback();

        return count(DB::getQueryLog());
    } finally {
        DB::disableQueryLog();
    }
}

it('lists orders with a constant number of queries', function () {
    $user = User::factory()->create();
    Order::factory()->for($user)->count(2)->create();
    $queriesForTwo = countQueries(fn () => $this->actingAs($user)->get(route('orders.index'))->assertOk());

    Order::factory()->for($user)->count(20)->create();
    $queriesForTwentyTwo = countQueries(fn () => $this->actingAs($user)->get(route('orders.index'))->assertOk());

    expect($queriesForTwentyTwo)->toBe($queriesForTwo)
        ->and($queriesForTwo)->toBeLessThanOrEqual(15);
});
```

- Inertia deferred props don't run on the first request. Count them by running
  `assertInertia(fn (Assert $page) => $page->loadDeferredProps(...))` inside the callback.
  `reloadOnly()` does the same for optional props.

## Pagination

| Canonical choice | Laravel |
|---|---|
| Page numbers or total | `->paginate($perPage)`, or `->simplePaginate($perPage)` when the total is too expensive |
| Feed, deep, infinite | `->cursorPaginate($perPage)` with an `orderBy` on indexed columns of the paginated table |
| All rows in a job | `chunkById()` / `lazyById()` (Boost `rules/db-performance.md`) |

Clamp page size: `$perPage = min($request->integer('per_page', 25), 100);`. For Inertia
infinite scroll, wrap the paginator in `Inertia::scroll()` (see `react-performance`).

## Payload

- Shared props (`HandleInertiaRequests::share()`) send explicit fields (e.g. `id`, `name`,
  `avatar_url`, abilities), never `$request->user()` as a whole model. Stable shared data uses
  `Inertia::shareOnce()`.
- Cap preload `Link` headers so they don't overflow proxy buffers:
  `AddLinkHeadersForPreloadedAssets::using(limit: 10)` in `bootstrap/app.php` (Laravel 12.12+,
  recommended by the Inertia code-splitting docs).

## Slow work and observability

- After-response, non-durable work: `use function Illuminate\Support\defer;` then
  `defer(fn () => Metrics::reportOrder($order));`. It runs only on successful responses
  unless you chain `->always()`.
- Queued work, retries, uniqueness, Horizon: Boost `rules/queue-jobs.md`. Action-as-job
  wiring: [laravel-actions](../../laravel-actions/SKILL.md).
- Cumulative query time per request, in `AppServiceProvider::boot()`:
  `DB::whenQueryingForLongerThan(500, fn (Connection $connection, QueryExecuted $event) => Log::warning(...))`.
- Caching APIs (`Cache::remember`, `Cache::flexible` stale-while-revalidate, locks, `once()`):
  Boost `rules/caching.md`.
