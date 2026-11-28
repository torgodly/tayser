# Backend performance (stack-agnostic principles)

Contents: [Targets](#targets) · [N+1 queries](#n1-queries) · [Indexes](#indexes) ·
[Pagination & data volume](#pagination--data-volume) · [Payload size](#payload-size) ·
[Moving slow work out of the request](#moving-slow-work-out-of-the-request) (**canonical**) ·
[Caching](#caching-server-side) · [Observability](#observability-production) ·
[Query-count test](#query-count-test-pattern-pseudocode)

This file sets the **targets** and **decision rules**. Stack mechanics (APIs, helpers, config)
live in `references/stack-*.md` files that packs add to this folder; read the ones that are
present. Other skills link to the thresholds here instead of restating them.

## Targets

| Metric | Target |
|---|---|
| Server time, reads | p95 ≤ 300 ms |
| Server time, writes | p95 ≤ 500 ms |
| Queries per request | ≤ 15, constant as data grows |
| Single query | ≤ 100 ms on production-like data |
| Payload | ≤ 100 KB uncompressed; lists paginated per [forms-and-lists.md](forms-and-lists.md#lists--tables) |
| Synchronous external API calls in a request | None when avoidable. Otherwise use a timeout ≤ 3 s and do retries in jobs, not in requests. |

## N+1 queries

**Definition:** a query per row (or per related item) while iterating, so the query count grows with data size.

**Detect** (in this order):
1. **Fail fast in dev and test:** turn on the framework's lazy-loading guard so that accessing an
   unloaded relation throws outside production. In production, log violations instead.
2. **Scale-invariance test:** call the endpoint with 2 rows, then with 20. The query counts must be equal.
3. **Absolute ceiling** for hot endpoints: assert an exact query count, and change it deliberately.
4. **Dev tooling:** use a query log or debug toolbar on every page you build.

**Fix:** eager-load relations, use aggregate counts or sums in the query instead of loading
collections, and select only the needed columns. Watch serializers, API resources, computed
attributes, and permission checks inside loops. They hide N+1s.

## Indexes

The index rules (composite order, foreign keys per engine, partial and covering indexes, what
not to index) live in `database-design`
([index design](../../database-design/references/keys-constraints-indexes.md#index-design)).
The performance targets:

- Add indexes for **measured** query patterns: filters, sorts, and joins on hot paths. Confirm
  with `EXPLAIN` / the query plan on production-like data.
- A filter or sort exposed in the UI is a hot path. Index it before launch, not after a complaint.
- Every index costs write time and storage. Remove unused ones.

## Pagination & data volume

- **Never** return unbounded collections from an endpoint or page.
- Choose offset or cursor pagination with the canonical table in
  [forms-and-lists.md](forms-and-lists.md#choosing-the-pagination-type-canonical). Needs page
  numbers or a total → offset, with an index and a max `per_page`. Feed, deep, or infinite → cursor.
- Process large sets in chunks or lazy streams inside jobs and commands, never all in memory.

## Payload size

- Send only the fields the UI renders, through explicit transformers, resources, or DTOs. Never
  serialize whole models. That is also a **security** rule, because it leaks hidden or internal fields.
- Keep data shared on every page (current user, permissions, settings) **minimal**, since every
  request pays for it. Send large shared data once and let the client remember it.
- Defer secondary data to a separate follow-up request. Load below-the-fold data when it becomes visible.
- Compress responses (Brotli or gzip).

## Moving slow work out of the request

This table is canonical. Backend skills link here.

| Work | Where |
|---|---|
| The user needs the result in this response, and it takes ≤ ~300 ms | In the request |
| The user needs the result, but it takes ~300 ms – 1 s | Optimize first (queries, indexes, cache). Keep it in the request only if it stays ≤ 1 s at p95. |
| Anything that still takes > 1 s | A queued job. Respond immediately (202, or a redirect with a "processing" state) and show progress. |
| Small, non-critical work that may be lost in a crash (touch "last seen", metrics ping) | After the response is sent (the framework's defer or terminate hook). It isn't durable. |
| Emails, SMS, notifications, outgoing webhooks | A queued job |
| External API calls the response doesn't need | A queued job with timeout, retries, and backoff |
| File processing (image conversions, PDFs, imports, exports) | A queued job plus progress UI |
| Dashboard aggregations | A scheduled job writing summary tables, or a cache refreshed in the background |

**Job rules:** jobs are idempotent (safe to retry), have explicit timeout, retries, and backoff,
are unique when duplicates are harmful, and have a failure handler that updates the UI state.
Report progress to the UI by polling (short interval, status field only) or by broadcasting.

## Caching (server side)

Cache computed results that are expensive **and** read much more often than they change, after
the queries are fixed. Follow the cache rules in [assets-and-caching.md](assets-and-caching.md#cache-rules):
owner, TTL, invalidation, locale in keys, and stampede protection.

## Observability (production)

- Log or alert when a request's **cumulative query time** passes a threshold (e.g. 500 ms).
- Log slow requests (e.g. > 1 s) with route, user ID, and query count. Never log personal data.
- Track p50/p95 per route, slow queries, slow jobs, queue wait time, and cache hit rate in an
  APM or dashboard. Keep debug toolbars to local development.
- Measure **queue wait time** as well as job runtime. A backed-up queue makes "async" slow.

## Query-count test pattern (pseudocode)

```
test "orders index has no N+1":
    user = factory.user()
    factory.orders(for: user, count: 2)
    small = countQueries(() => get("/orders", as: user))
    factory.orders(for: user, count: 20)
    large = countQueries(() => get("/orders", as: user))
    assert large == small          // scale-invariant
    assert small <= 15             // absolute ceiling for this endpoint
```

`countQueries` enables the database query log, runs the callback, and counts the log entries.
Put it in the shared test helpers per [testing-strategy](../../testing-strategy/SKILL.md). The
stack's version is in `references/stack-*.md` when a pack provides one.
