# Relationships (Eloquent)

How the kit defines and uses Eloquent relationships. Boost's `laravel-best-practices`
(`rules/eloquent.md`) already covers precise relationship types, local scopes, casts and
`whereBelongsTo()`; read it there. This file goes further: the generous-relationships policy,
generics, pivots as models, the enforced morph map, `chaperone()`, the "no raw `*_id`" rule and
the strict-mode decisions.

Contents: [Policy](#the-generous-relationships-policy) ·
[Procedure](#procedure-adding-a-foreign-key) · [Typed relationships](#typed-relationships) ·
[Pivots](#pivots-as-models-when-they-carry-data) · [Morph map](#polymorphism-and-the-enforced-morph-map) ·
[chaperone](#chaperone-for-parent-back-references) · [Writing](#writing-through-relationships) ·
[No raw `*_id`](#no-raw-_id-when-a-relationship-exists) ·
[Strict mode](#strict-mode-and-automatic-eager-loading) · [Checklist](#checklist)

## The generous-relationships policy

A relationship is a method: it runs no query until used, and it makes every record reachable
for queries, eager loads, aggregates, factories and reports. Define them generously.

1. **Every foreign key gets both sides**, in the same change as the migration:

   | Schema | Child side | Parent side |
   |---|---|---|
   | `orders.customer_id` | `Order::customer(): BelongsTo` | `Customer::orders(): HasMany` |
   | unique `profiles.user_id` | `Profile::user(): BelongsTo` | `User::profile(): HasOne` |
   | link table `order_tag` | `Order::tags(): BelongsToMany` | `Tag::orders(): BelongsToMany` |
   | morph `comments.commentable_*` | `Comment::commentable(): MorphTo` | `comments(): MorphMany` on **each** target |
   | actor `orders.approved_by_id` | `Order::approver(): BelongsTo` | `User::approvedOrders(): HasMany` |

2. **Name for the domain role**, not the table: `author()`, `assignee()`, `approver()`,
   `billingAddress()`, and the inverse too: `User::authoredPosts()`. Pass the key when it differs
   from the model name: `$this->belongsTo(User::class, 'author_id')`. Plural for many, singular for one.
3. **Add convenience relationships** whenever a query would otherwise hand-join, pluck IDs, sort
   and take the first in PHP, or filter a loaded collection:

   | Need | Instead of | Define |
   |---|---|---|
   | Latest or oldest child | `$customer->orders()->latest()->first()` per row | `latestOrder()`: `$this->orders()->one()->latestOfMany()` |
   | The extreme by a column | `orderByDesc('total_minor')->first()` | `largestOrder()`: `$this->orders()->one()->ofMany('total_minor', 'max')` |
   | The flagged child | `->where('is_primary', true)->first()` | `primaryAddress()`: `$this->hasOne(Address::class)->ofMany(['id' => 'max'], fn ($q) => $q->where('is_primary', true))` |
   | Grandchildren | `Task::whereIn('project_id', $team->projects()->pluck('id'))` | `tasks()`: `$this->through('projects')->has('tasks')` |
   | A filtered subset | `$customer->invoices->where('status', 'open')` | `openInvoices()`: `$this->invoices()->withAttributes(['status' => InvoiceStatus::Open])` |

   Convenience relationships work wherever a relationship does: `with()`, `withCount()`,
   `whereHas()`, factories. `withAttributes()` also sets the attribute on `create()` through the
   relationship. `withDefault()` only for display placeholders, never where a missing parent is a
   data error.
4. **Actors and origins are foreign keys with relationships** (`created_by_id`, `approved_by_id`,
   `source_order_id`), never copied names or free text, so audits and reports reach the record.
   Deliberate snapshot columns (a price at purchase time) sit next to the FK; when to snapshot is
   decided in [database-design](../../database-design/references/modeling.md#entity-snapshot-reference-or-enum).

## Procedure: adding a foreign key

1. Write the migration with the constraint and its index ([migrations.md](migrations.md#foreign-keys)).
2. Add both sides to the models, typed, plus any convenience relationship from the table above.
3. A morph target? Add its alias to the morph map. A pivot with data? Create the pivot model.
4. Children usually shown with their parent? Add `chaperone()`.
5. Update the factory: the parent in `definition()`, states, `has()` usage
   ([factories-and-seeders.md](factories-and-seeders.md#relationships-in-factories)).
6. Check the index that the reverse direction needs
   ([queries-and-indexes.md](queries-and-indexes.md#relationship-to-index-map)).
7. Replace the raw `*_id` queries the new relationship makes unnecessary.

## Typed relationships

Native return type **and** generics in the framework's own docblock form. PHPStan (Larastan)
level 6 and above reports missing generics. [enforce: PHPStan]

```php
/** @return BelongsTo<Customer, $this> */
public function customer(): BelongsTo
{
    return $this->belongsTo(Customer::class);
}

/** @return HasMany<Order, $this> */
public function orders(): HasMany
{
    return $this->hasMany(Order::class)->chaperone();
}

/** @return HasOne<Order, $this> */
public function latestOrder(): HasOne
{
    return $this->orders()->one()->latestOfMany();
}

/** @return HasManyThrough<Task, Project, $this> */
public function tasks(): HasManyThrough
{
    return $this->through('projects')->has('tasks');
}

/** @return BelongsToMany<Team, $this, Membership, 'membership'> */
public function teams(): BelongsToMany
{
    return $this->belongsToMany(Team::class, Membership::class)
        ->as('membership')
        ->withPivot(['role', 'invited_by_id'])
        ->withTimestamps()
        ->chaperone();
}
```

Generic order: `BelongsTo`, `HasOne`, `HasMany`, `MorphOne`, `MorphMany`, `MorphTo` take
`<Related, $this>`; `HasOneThrough`, `HasManyThrough` take `<Related, Intermediate, $this>`;
`BelongsToMany`, `MorphToMany` take `<Related, $this, PivotModel, 'accessor'>` (defaults `Pivot`,
`'pivot'`). One-of-many relationships always add `MAX(primary key)` as a tiebreaker, so they
need a sortable key and fail on PostgreSQL UUID keys; there, use the `addSelect` subquery from
Boost's `rules/advanced-queries.md`.

## Pivots as models when they carry data

The table shapes come from [database-design](../../database-design/references/modeling.md#cardinality): a pure link table (`product_tag`)
holds only the two keys; a link with facts is a named entity (`memberships`) with its own `id`.

| The link table | Eloquent |
|---|---|
| Pure link, only the two foreign keys | Plain `belongsToMany()` on both models |
| Link entity with facts (role, quantity, `invited_by_id`, timestamps) | A `Pivot` class: `belongsToMany(Team::class, Membership::class)` (the class sets both the table and `using()`) with `withPivot()`, `withTimestamps()`, `as('membership')`, `chaperone()`; **plus** `memberships(): HasMany` on both parents and `belongsTo` on the pivot to both sides and to its actors |
| Link entity with its own lifecycle (status, its own screens, children, referenced by other tables) | `Membership extends Model` with the same `hasMany` and `belongsTo` relationships; keep `belongsToMany(Team::class, 'memberships')->withPivot(...)` as a convenience (`using()` needs a `Pivot` class) |

```php
#[Table(name: 'memberships', incrementing: true)] // link entities have their own id
class Membership extends Pivot
{
    protected function casts(): array
    {
        return ['role' => TeamRole::class];
    }

    /** @return BelongsTo<User, $this> */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by_id');
    }

    // plus team() and user() BelongsTo, so chaperone() can hydrate them
}
```

- Read pivot data as `$user->teams->first()->membership->role` (cast to the enum).
- Write with `attach($team, ['role' => TeamRole::Admin, 'invited_by_id' => $actor->getKey()])`, `updateExistingPivot()`,
  `syncWithPivotValues()`. With `using()`, attach, detach and sync fire the pivot model's events.
- Filter and sort by pivot columns with `wherePivot()`, `wherePivotIn()`, `orderByPivot()`.

## Polymorphism and the enforced morph map

```php
// AppServiceProvider::boot(), from the first day, even with an empty map
Relation::enforceMorphMap([
    'user' => User::class,
    'post' => Post::class,
    'order' => Order::class,
]);
```

- With the map enforced, storing a model with no alias throws `ClassMorphViolationException`,
  so the first morph forces a decision. Aliases are permanent database values: singular
  snake_case nouns, never renamed or reused without a data migration.
- The map covers **every** model stored in any `*_type` column, including package morphs:
  database notifications (`notifiable`), Sanctum tokens (`tokenable`), permission packages
  (`model_type`), media and activity logs. `User` is almost always in it.
- Query morphs through the relationship: `whereMorphedTo('commentable', $post)`,
  `whereHasMorph('commentable', [Post::class], fn ($q) => ...)`. Never hard-code a class name or
  an alias in a `*_type` filter; `$post->getMorphClass()` returns the alias.
- Eager-load morphs with `morphWith()`, `morphWithCount()`, `constrain()` and `loadMorph()`.
- Whether a morph is the right model at all (versus separate foreign keys) is a trade-off
  covered in [database-design](../../database-design/references/modeling.md#polymorphism-trade-offs).

## chaperone for parent back-references

Even with `Post::with('comments')`, reading `$comment->post` in a loop lazy-loads one query per
comment (and throws under strict mode). `chaperone()` sets each child's parent to the already
loaded instance: zero extra queries. It replaces Boost's `setRelation()` loop.

- Add `->chaperone()` to `hasMany`, `hasOne`, `morphMany` and `morphOne` when children are
  normally used with their parent: rendering parent fields, policies on a child that read the
  parent, nested resources.
- The inverse name is guessed from the parent model or morph name. Pass it when it differs:
  `User::authoredPosts()` uses `->chaperone('author')`.
- On `belongsToMany` with a pivot model, `chaperone()` hydrates both sides on each pivot;
  name them when the guess fails: `->chaperone(declaring: 'team', related: 'user')`.
- Opt in per query instead: `Post::with(['comments' => fn ($q) => $q->chaperone()])`.
- Chaperoned parents appear in `toArray()`: one more reason props and resources send explicit
  fields, never whole models.

## Writing through relationships

| Instead of | Write |
|---|---|
| `Comment::create(['post_id' => $post->id, ...])` | `$post->comments()->create([...])` |
| `$comment->author_id = $user->id` | `$comment->author()->associate($user)` |
| `DB::table('order_tag')->insert([...])` | `$order->tags()->attach($tags)` |
| `$order->customer_id === $user->id` | `$order->customer()->is($user)` (no query; compares key, table and connection) |
| `$order->lines()->count() > 0` | `$order->lines()->exists()`, or `withExists('lines')` for a list |

Writes still run inside actions (`laravel-architecture` guideline).

## No raw `*_id` when a relationship exists

Each replacement below compiles to the **same** foreign-key predicate, so it costs nothing:

| Raw | Through the relationship |
|---|---|
| `Order::where('customer_id', $customer->id)` | `$customer->orders()` or `Order::whereBelongsTo($customer)` |
| `Comment::whereIn('post_id', $posts->pluck('id'))` | `Comment::whereBelongsTo($posts)` (takes a collection; throws on an empty one, as `whereAttachedTo()` does) |
| `Post::whereIn('id', DB::table('post_tag')->where('tag_id', $tag->id)->pluck('post_id'))` | `$tag->posts()` or `Post::whereAttachedTo($tag)` |
| `->where('commentable_type', ...)->where('commentable_id', ...)` | `->whereMorphedTo('commentable', $post)` |
| `->where('user_id', $actor->id)` inside an action | `$actor->orders()` |

Never "fix" a plain FK filter with `whereHas('customer', ...)` or `whereRelation('customer', 'id', ...)`:
that turns an indexed equality into an `EXISTS` subquery. `whereRelation()` is for the parent's
*other* columns: `Order::whereRelation('customer', 'country_code', 'LY')`.

Allowed exceptions, each kept inside a model scope or an action:

- migrations, bulk `insert()`/`upsert()` arrays, and pivot attribute arrays;
- a validated scalar filter from the request (`?customer=12` on a list), through a named
  scope such as `scopeForCustomer(Builder $query, int $customerId)`, so no parent is loaded
  just to filter;
- `Rule::exists()` and `Rule::unique()` validation rules;
- external identifiers that are not foreign keys (`stripe_customer_id`).

Review aid: every hit of this search must match an exception above. [enforce: review grep]

```bash
grep -rnE "where(In)?\(\s*['\"]([a-z_]+\.)?[a-z_]+_id['\"]" app/
```

## Strict mode and automatic eager loading

- `Model::shouldBeStrict(! app()->isProduction())` (Laravel guideline, installed by
  an owner proposal) turns on `preventLazyLoading`, `preventSilentlyDiscardingAttributes` and
  `preventAccessingMissingAttributes`. A missing-attribute error usually means a `select()`
  dropped a column the code reads: add the column.
- Fix a `LazyLoadingViolationException` in the query that produced the model
  ([eager-loading rules](queries-and-indexes.md#eager-loading-rules)), with `loadMissing()` on a
  model you received, or with `chaperone()`. Never by disabling strict mode, adding a `$with`
  property, or enabling autoloading.
- `Model::automaticallyEagerLoadRelationships()` stays **off**. In Laravel 13,
  `getRelationValue()` tries autoloading *before* the lazy-loading guard, so the guard never fires
  and N+1 regressions become invisible. `->withRelationshipAutoloading()` on one collection is
  acceptable for a polymorphic tree whose paths you cannot list (an activity feed), with a
  query-count test.
- Avoid the `$with` model property: it eager-loads on every query of the model, used or not.
  Name the read shape as a scope instead (`scopeWithListData()`).
- Production does not throw. Logging violations there is an owner decision
  ([Laravel performance mechanics](../../performance-ux/references/stack-laravel.md)).

## Checklist

- [ ] Every new foreign key, pivot and morph has both sides, domain-named, with a native return type and generics.
- [ ] Convenience relationships replace hand-joins, plucked ID lists, and PHP-side sort or filter.
- [ ] Pivots with data are `Pivot` models (`withPivot`, `withTimestamps`, `chaperone`).
- [ ] New morph targets have an alias in the enforced morph map.
- [ ] No raw `*_id` filter outside the listed exceptions.
