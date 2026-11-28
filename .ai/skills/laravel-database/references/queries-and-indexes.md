# Queries and indexes (Eloquent)

How to query through relationships, load related data without N+1, and give each hot query an
index that matches it. Read these instead of having them repeated here: Boost's
`laravel-best-practices` (`rules/db-performance.md`: eager loading, selected columns, chunking,
`withCount`; `rules/advanced-queries.md`: subquery selects, conditional aggregates, `whereHas` vs
`IN`, subquery ordering); targets in [backend-performance.md](../../performance-ux/references/backend-performance.md);
the Laravel test helper and pagination APIs in [stack-laravel.md](../../performance-ux/references/stack-laravel.md).

Contents: [Relationship-first](#relationship-first-querying) · [Eager loading](#eager-loading-rules) ·
[Aggregates](#aggregates-without-n1) · [`whereHas` vs join](#wherehas-vs-join-cost) ·
[Pagination](#pagination) · [Indexes](#matching-indexes-to-queries) · [EXPLAIN](#explain-workflow) ·
[Query-count tests](#query-count-tests) · [Checklist](#checklist)

## Relationship-first querying

Start from the record you hold and walk relationships. Queries live in actions or model scopes
(`laravel-architecture` guideline); the relationship policy is in [relationships.md](relationships.md).

| Question | Query |
|---|---|
| This customer's recent orders | `$customer->orders()->latest()->paginate(25)` |
| All tasks of a team's projects | `$team->tasks()` (has-many-through) |
| Orders of customers in a country | `Order::whereRelation('customer', 'country_code', 'LY')` |
| Orders with at least one refunded line | `Order::whereHas('lines', fn ($q) => $q->whereNotNull('refunded_at'))` |
| Orders with 3 or more lines; with none | `Order::has('lines', '>=', 3)`; `Order::doesntHave('lines')` |
| Rows for a model or a collection of models | `whereBelongsTo($customers)`, `whereAttachedTo($tag)`, `whereMorphedTo('commentable', $post)` |
| The latest order per customer, for a list | `Customer::with('latestOrder')` (one-of-many relationship) |

Name reusable filters as scopes by intent (`overdue()`, `visibleTo($user)`), per Boost's
`rules/eloquent.md`.

## Eager-loading rules

1. **The query that produces the models declares everything its consumer reads**: page props,
   resource, export row, notification. Relations with `with()`, counts with `withCount()`, flags
   with `withExists()`, totals with `withSum()`. The query action owns this read shape; a shape
   reused by several actions becomes a scope (`scopeWithListData()`).
2. **A model you received** (route binding, job payload, another action's return value) gets
   `$order->loadMissing(['lines.product', 'customer'])` at the top of `handle()`. It is a no-op
   for relations already loaded, so never rely on the caller.
3. **Constrain the load**: columns (`with('author:id,name')`, keeping the key and foreign key),
   filters and order in a closure, and a **per-parent limit**:
   `with(['comments' => fn ($q) => $q->latest()->limit(3)])` returns three comments per post.
   Laravel 13 applies the limit per parent (a window function), not to the whole eager-load query.
4. **Filter and load the same subset** with `withWhereHas('lines', fn ($q) => ...)`, not a
   `whereHas()` plus a duplicate `with()` closure.
5. **Nested and polymorphic**: `with('lines.product')`; morphs with `morphWith()`, `loadMorph()`.
   Parent back-references use `chaperone()` ([relationships.md](relationships.md#chaperone-for-parent-back-references)).
6. **Consumers never trigger loads.** API resources use `whenLoaded()`, `whenCounted()` and
   `whenAggregated()` (the `laravel-api` skill). Policies called per row read only what was
   eager-loaded: load `team` before calling `can('update', $task)` in a loop.
7. Don't load a relation you only count or test for existence: use `withCount()` or `withExists()`.
8. Fix a lazy-loading exception here, never by switching on autoloading
   ([strict mode](relationships.md#strict-mode-and-automatic-eager-loading)).

## Aggregates without N+1

| Need | Query | Attribute |
|---|---|---|
| Count | `withCount('comments')` | `comments_count` |
| Conditional count | `withCount(['comments as approved_count' => fn ($q) => $q->whereNotNull('approved_at')])` | `approved_count` |
| Sum, min, max, avg | `withSum('lines as lines_total_minor', 'amount_minor')` | `lines_total_minor` (default name `lines_sum_amount_minor`) |
| Existence | `withExists('payments')` | `payments_exists` (bool) |
| After the models are loaded | `$orders->loadCount('lines')`, `loadSum()`, `loadExists()`, `loadMorphCount()` | same names |
| One value of a has-many, to display | eager-load a one-of-many relationship (`latestOrder`) | relation |
| One value of a has-many, to sort or filter | `addSelect` subquery (Boost `rules/advanced-queries.md`) | alias |
| Many counts over one table | conditional aggregates with `toBase()` (Boost) | aliases |
| Dashboard totals over large tables | summary table or cache ([backend-performance.md](../../performance-ux/references/backend-performance.md#moving-slow-work-out-of-the-request)) | n/a |

Gotchas:

- `select()` called after `withCount()` replaces the aggregate subselect. Call `select()` first,
  or use `addSelect()`.
- `withSum()` and `withAvg()` return `null` when there are no rows, and a string on some
  drivers: add `->withCasts(['lines_total_minor' => 'integer'])` and read `$order->lines_total_minor ?? 0`.
  Money stays in integer minor units ([financial-integrity](../../secure-coding/references/financial-integrity.md)).
- Each aggregate is a correlated subquery per parent row. An index led by the foreign key, ideally
  covering the aggregated column (`(order_id, amount_minor)`), keeps it cheap. Paginate the parent query.

## `whereHas` vs join cost

`has()`, `whereHas()`, `whereRelation()` and `withWhereHas()` compile to a correlated
`EXISTS (select … where child.fk = parent.id …)`. It is cheap when the child's foreign key is
indexed and the outer query is already narrow. It is expensive when the outer table is large and
only the inner filter is selective. Options, in this order:

1. **Query from the selective side** through the relationship: `$tag->posts()` instead of
   `Post::whereHas('tags', fn ($q) => $q->whereKey($tag->getKey()))`.
2. **An `IN` subquery**: `whereIn('customer_id', Customer::select('id')->where(...))`. Measure it
   against `EXISTS` (Boost `rules/advanced-queries.md`).
3. **A join**, when you must sort or filter by a related column at scale. Rules:
   - always `select('orders.*')`: otherwise the joined table's `id` and same-named columns
     overwrite the model's attributes (wrong keys, wrong data);
   - a has-many join repeats the parent per child: aggregate, `distinct()`, or use a subquery;
   - joins skip the related model's global scopes, soft deletes included: add
     `whereNull('customers.deleted_at')` yourself;
   - sorting by a parent's column needs no join: `orderBy(Customer::select('name')->whereColumn('customers.id', 'orders.customer_id'))`.

Decide with [EXPLAIN](#explain-workflow) on production-like volume, not by habit.

## Pagination

The offset-vs-cursor choice is canonical in
[forms-and-lists.md](../../performance-ux/references/forms-and-lists.md#choosing-the-pagination-type-canonical),
and the Laravel calls and per-page clamp are in
[stack-laravel.md](../../performance-ux/references/stack-laravel.md#pagination). Eloquent specifics:

- End every order with a unique column (`->latest()->orderByDesc('id')`), or pages repeat or skip rows.
- `cursorPaginate()` needs order columns on the paginated table, unique together and never null.
  Expressions work only when aliased in the select. It cannot sort by a `withCount()` aggregate
  or a related column: use offset pagination for those screens.
- `paginate()` runs a second `count(*)` with the same filters. When that count is expensive and
  the screen needs no total, use `simplePaginate()`.
- Eager loads and aggregates run once per page. Paginate before anything else; never `->get()` a list.

## Matching indexes to queries

Index policy is canonical in database-design: what to index and what not, composite order,
partial, expression and covering indexes, costs, sargability
([index design](../../database-design/references/keys-constraints-indexes.md#index-design)).
Index syntax in migrations: [migrations.md](migrations.md#indexes). This section maps Eloquent
queries to the index they need.

`$customer->orders()->where('status', OrderStatus::Paid)->where('placed_at', '>=', $from)->latest('placed_at')`
needs `(customer_id, status, placed_at)`: the equalities first, then the one column that is both
the range and the sort. On a tenant-owned table the tenant column leads.

### Relationship-to-index map

| Relationship query | Index it needs |
|---|---|
| `belongsTo`, `hasMany`, `whereBelongsTo()`, `withCount()` | Led by the foreign key. MySQL and MariaDB create one with the constraint; PostgreSQL and SQLite do not |
| Inverse of an actor column (`User::approvedOrders()`) | None until a screen or job reads it: defining the relationship is free, querying it is not |
| `belongsToMany` from the first side | Link table primary key `(order_id, tag_id)` |
| `belongsToMany` from the other side | An index led by `tag_id`: generous relationships query both ways |
| `morphMany`, `whereMorphedTo()` | `(commentable_type, commentable_id)`: `morphs()` creates it |
| `latestOfMany()` | `(customer_id, id)`; an InnoDB FK index already ends with the key |
| `ofMany('total_minor', 'max')` | `(customer_id, total_minor)` |
| `withSum('lines', 'amount_minor')` on a hot list | Covering `(order_id, amount_minor)` |
| Scoped relationship `openInvoices()` | `(customer_id, status)` |
| `$customer->orders()->latest('placed_at')->paginate()` | `(customer_id, placed_at)` |

### Eloquent calls that defeat an index

| Query | Why | Rewrite |
|---|---|---|
| `whereDate('created_at', $day)`, `whereYear()`, `whereMonth()` | Wraps the column in a function | `whereBetween('created_at', [$day->copy()->startOfDay(), $day->copy()->endOfDay()])` |
| `whereLike('name', '%term%')` | Leading wildcard | Prefix match, `whereFullText()` with a full-text index, or search per the package catalog |
| `whereRaw('LOWER(email) = ?', ...)` | Function on the column | Normalize on write (cast or mutator), or an expression index |
| `orWhere()` across different columns | Usually no single index serves it | Measure; split into two indexed queries or use full-text |

## EXPLAIN workflow

1. **Volume:** generate production-like row counts with the volume seeder
   ([factories-and-seeders.md](factories-and-seeders.md#seeders)). Plans on 20 rows lie. Never copy
   production data.
2. **Engine:** the same engine and major version as production. SQLite plans say nothing about
   MySQL or PostgreSQL.
3. **Capture the SQL:** `$query->toRawSql()` or `->dumpRawSql()`; for a whole request, the query
   log from the `countQueries` helper or `DB::listen()`.
4. **Run the plan:** Boost `database-query` accepts `EXPLAIN` on read queries. MySQL 8:
   `EXPLAIN FORMAT=TREE` or `EXPLAIN ANALYZE`; PostgreSQL: `EXPLAIN (ANALYZE, BUFFERS)`; SQLite:
   `EXPLAIN QUERY PLAN`. From PHP: `$query->explain()`.
5. **Read it:**

   | Signal | MySQL / MariaDB | PostgreSQL | SQLite |
   |---|---|---|---|
   | Full scan of a large table | `type: ALL`, `key: NULL` | `Seq Scan` | `SCAN orders` |
   | Index used | `type: ref`, `range`, `eq_ref`; `key` named | `Index Scan`, `Bitmap Index Scan` | `SEARCH orders USING INDEX` |
   | Covering | `Using index` | `Index Only Scan`, low `Heap Fetches` | `USING COVERING INDEX` |
   | Sort not served by the index | `Using filesort` | `Sort` node above the scan | `USE TEMP B-TREE FOR ORDER BY` |
   | Bad estimate | `rows` far from actual rows (`EXPLAIN ANALYZE`) | `rows=` far from `actual … rows=` | n/a |

6. **Change one thing** (an index through a migration, or a rewrite), re-run, compare. Put the
   before and after plan lines and timings in the PR description.
7. **Remove what became redundant:** a new `(customer_id, placed_at)` makes `(customer_id)`
   redundant. Finding unused and redundant indexes per engine:
   [verifying indexes](../../database-design/references/keys-constraints-indexes.md#verifying-indexes).

## Query-count tests

The `countQueries` helper, the 2-rows-vs-20-rows pattern and `expectsDatabaseQueryCount()` are in
[stack-laravel.md](../../performance-ux/references/stack-laravel.md#n1-guard-and-query-counts).
Use them; this adds what makes them catch real N+1s.

- **Where:** every list or index page, API collection endpoint, export, and loop that sends
  notifications or builds rows.
- **Realistic rows:** give each row the parents and children the screen renders, or the eager
  loads (and the N+1s) are never exercised:

  ```php
  Order::factory()->count(20)->for($customer)
      ->has(OrderLine::factory()->count(3), 'lines')
      ->create();
  ```

- **Blind spot:** strict mode does not throw for models that are `wasRecentlyCreated`
  (Laravel 13 `handleLazyLoadingViolation()`), so a lazy load on a factory-made model passes
  silently. Test through the entry point, which loads fresh models, or pass `$order->fresh()` to
  `Action::run()` when testing `handle()`.
- **Ceilings change on purpose:** raising an exact count is an edit in the same PR, with the reason.

## Checklist

- [ ] Queries start from the record you hold and go through relationships.
- [ ] The query that loads models eager-loads and aggregates what its consumer reads; received models use `loadMissing()`.
- [ ] Every list has a deterministic order and the canonical pagination type.
- [ ] Each hot query has an index per the database-design rules, checked with EXPLAIN on generated volume.
- [ ] Lists, exports and collection endpoints have a query-count test with realistic related rows.
