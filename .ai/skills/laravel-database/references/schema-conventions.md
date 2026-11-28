# Schema and model conventions (Laravel 13)

Contents: [Column map](#column-map) · [Keys and public IDs](#keys-and-public-ids) ·
[Model layout](#model-layout) · [Casts](#casts) · [Strict mode](#strict-mode) ·
[Soft deletes, archive, pruning](#soft-deletes-archive-pruning) · [Tenancy](#tenancy) ·
[History tables](#history-tables) · [Factories](#factories)

Names and design rules are in [database-design](../../database-design/SKILL.md) (naming table,
defaults) and its [data types](../../database-design/references/data-types.md). This file maps them
to Blueprint methods and Eloquent. Migration mechanics: [migrations.md](migrations.md).
Relationships: [relationships.md](relationships.md).

## Column map

| Concept | Blueprint | Model | Notes |
|---|---|---|---|
| Primary key | `id()` | default | `bigint` (PostgreSQL `bigserial`) |
| Public identifier | `ulid('public_id')->unique()` | `HasUlids` + `uniqueIds()` + `#[RouteKey]` | [Keys](#keys-and-public-ids) |
| Foreign key | `foreignId('customer_id')->constrained('customers')->restrictOnDelete()` | `belongsTo()` + inverse | `foreignUlid()` for a ULID parent |
| Status, kind | `string('status', 32)->default('draft')` | backed enum cast | Validate with `Rule::enum(OrderStatus::class)` |
| Boolean flag | `boolean('is_default')->default(false)` | `'boolean'` | An event with a time is `{event}_at` |
| Money | `bigInteger('total_minor')` + `char('currency', 3)` | `'integer'`, or a money value-object cast | Math through the money package from `package-first` |
| Rate, percentage | `decimal('tax_rate_percent', 7, 4)` or `integer('fee_bps')` | `'decimal:4'` (a string) or `'integer'` | Never `float`/`double` |
| Count, quantity | `integer('seats')` + check `>= 0` | `'integer'` | `unsigned*` is MySQL-only; PostgreSQL ignores it |
| Business instant | `dateTimeTz('placed_at')` | `'datetime'` | PostgreSQL `timestamptz`, MySQL `DATETIME` |
| `created_at`, `updated_at` | `timestampsTz()`; MySQL projects that chose `DATETIME`: `datetimes()` | automatic | PostgreSQL `timestamptz`; MySQL `TIMESTAMP` ends in 2038 |
| Soft delete | `softDeletesTz()` or `softDeletesDatetime()` | `SoftDeletes` | Only per [the rules below](#soft-deletes-archive-pruning) |
| Calendar date | `date('due_date')` | `'date'` | |
| Duration | `integer('duration_seconds')` | `'integer'` | |
| JSON | `jsonb('settings')` | `AsArrayObject::class`, `AsCollection::class`, or a custom cast | `jsonb` on PostgreSQL, `json` on MySQL, `text` on SQLite |
| Enum list in JSON | `jsonb('channels')` | `AsEnumCollection::of(Channel::class)` | |
| Restricted personal data | `text('national_id')` + `string('national_id_hash', 64)->index()` | `'encrypted'` + a blind-index mutator | [Data protection](../../secure-coding/references/data-protection.md#encrypt) |
| Email | `string('email', 254)` | mutator: `mb_strtolower(trim($value))` | Plain unique index then works on every engine |
| Generated column | `string('search_name')->storedAs('lower(name)')` | `#[Refreshes('search_name')]` | Reloaded after each write |
| File | `string('disk', 32)`, `string('path')`, `string('mime_type', 127)`, `bigInteger('size_bytes')`, `char('checksum', 64)` | relationship to the owner | Or a media package via `package-first` |

## Keys and public IDs

Default (integer key, ULID public ID): `id` stays auto-incrementing, `public_id` is
filled on create, and route binding answers 404 for a malformed ULID before querying.

```php
// migration
$table->id();
$table->ulid('public_id')->unique();

// model
#[RouteKey('public_id')]
class Order extends Model
{
    use HasUlids;

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['public_id'];
    }
}
```

- Inertia props and API resources send `public_id`; the integer `id` stays internal.
- Alternative (ADR): ULID primary keys: `$table->ulid('id')->primary()`, `HasUlids` without
  `uniqueIds()`, children use `foreignUlid()`, and `Schema::morphUsingUlids()` in a service
  provider makes `morphs()` create ULID columns.
- `HasUuids` generates UUIDv7 in Laravel 13 (`HasVersion4Uuids` generates random v4: never a
  primary key). UUID primary keys on PostgreSQL break `ofMany()` and `latestOfMany()`, which
  `MAX()` the key; ULIDs stored as strings do not.

## Model layout

Order inside a model class:

1. One-line class docblock (it feeds the docs catalogs).
2. Class attributes: `#[Fillable([...])]` (explicit; never `#[Unguarded]` or `$guarded = []`),
   `#[Hidden([...])]` for secrets and restricted fields, `#[RouteKey('public_id')]`,
   `#[ScopedBy(...)]` for a tenant scope, `#[Table(...)]` only when the table name breaks
   convention, `#[Refreshes(...)]` for database-generated columns.
3. Traits: `HasFactory` (with `/** @use HasFactory<OrderFactory> */`), `HasUlids`, `SoftDeletes`,
   `Prunable`.
4. `uniqueIds()`, then `casts()`.
5. Relationships, typed with generics, both sides ([relationships.md](relationships.md)).
6. Local scopes (`#[Scope]` protected methods, Boost `rules/eloquent.md`).
7. State predicates and rules about the entity's own state (`isCancellable()`). No orchestration,
   no side effects, no `#[ObservedBy]` business logic: those belong in actions.

`#[Fillable]` lists what actions assign. The tenant column is set through the parent
relationship (`$team->orders()->create([...])`), so it stays out of the list.

## Casts

- The `casts()` method, never the `$casts` property. Return type `array<string, string>` (or
  `array<string, mixed>` when casts take arguments).
- Status and kind columns cast to backed string enums in `app/Enums/` (`enum OrderStatus: string
  { case Draft = 'draft'; … }`). Enum values are stored data: renaming a case value is a data
  migration.
- Instants: `'datetime'`, or `'immutable_datetime'` everywhere if the project chose immutable
  dates (one choice per project).
- JSON: `AsArrayObject`/`AsCollection` for loose bags; a custom cast returning a value object when
  the shape is known; never `'array'` on data you mutate in place.
- Restricted fields: `'encrypted'`, `AsEncryptedArrayObject`, plus `#[Hidden]`.
- Mirror a database default in `$attributes` only when code reads it before the first save
  (Boost `rules/migrations.md`).

## Strict mode

`Model::shouldBeStrict(! app()->isProduction())` (Laravel guideline) turns on three guards:

| Guard | Throws when | Fix |
|---|---|---|
| `preventLazyLoading` | An unloaded relationship is read | Eager load in the query action ([queries-and-indexes.md](queries-and-indexes.md#eager-loading-rules)) |
| `preventSilentlyDiscardingAttributes` | `fill()`/`create()` gets a key that is not fillable | Add it to `#[Fillable]` or stop passing it |
| `preventAccessingMissingAttributes` | Code reads a column the query did not select | Select it, or don't read it |

`automaticallyEagerLoadRelationships()` stays off; it hides lazy loads from the guard
([relationships.md](relationships.md#strict-mode-and-automatic-eager-loading)).

## Soft deletes, archive, pruning

Choose per [soft delete vs archive](../../database-design/references/history-and-lifecycle.md#soft-delete-vs-archive).

- **Archive state** (default for "hide but keep"): `dateTimeTz('archived_at')->nullable()` +
  `foreignId('archived_by_id')->nullable()->constrained('users')->restrictOnDelete()`, and a
  local scope such as `active()`.
- **Soft delete** (user-facing trash): `softDeletesTz()` + `SoftDeletes`; unique columns get the
  partial unique index or generated column from [migrations.md](migrations.md#indexes); historic
  `belongsTo` relationships to the parent add `->withTrashed()`; children are handled by the action
  (delete rules do not fire).
- **Purge and retention:** `Prunable` (or `MassPrunable` for large tables, no model events) with
  a `prunable()` query, scheduled with `Schedule::command('model:prune')->daily()`, and a test.

```php
public function prunable(): Builder
{
    return static::onlyTrashed()->where('deleted_at', '<=', now()->subDays(30));
}
```

## Tenancy

- The tenant column (`team_id`, `organization_id`) on every tenant-owned table, first in
  composite indexes and uniques: `$table->unique(['team_id', 'slug'])`.
- Validation mirrors it: `Rule::unique('orders', 'slug')->where('team_id', $team->id)`.
- Scope and policy mechanics, and the `withoutGlobalScopes()` red flag, are in the
  [secure-coding Laravel reference](../../secure-coding/references/stack-laravel.md).

## History tables

```php
Schema::create('order_status_changes', function (Blueprint $table) {
    $table->id();
    $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
    $table->string('from_status', 32)->nullable();
    $table->string('to_status', 32);
    $table->foreignId('changed_by_id')->nullable()->constrained('users')->restrictOnDelete();
    $table->string('source', 16);
    $table->string('reason', 500)->nullable();
    $table->jsonb('context')->nullable();
    $table->timestampTz('created_at')->useCurrent();
    $table->index(['order_id', 'id']); // the trail in order; also the FK index
});
```

- Model: `public const UPDATED_AT = null;` (append-only, `created_at` only), enum casts on both
  status columns, `belongsTo` order and `changedBy`.
- The action writes it in the same transaction as the status change:
  `$order->statusChanges()->create([...])`. Read the trail ordered by `id`.
- Field-level audit (before/after of important edits) comes from the audit package chosen through
  `package-first` (Laravel catalog: audit log row), logged from actions.

## Factories

Every model has a factory whose defaults satisfy every NOT NULL column and foreign key (parents
through `for()`), and one state per lifecycle state that sets the status, its milestone columns,
and the actor together (`cancelled()` sets `status`, `cancelled_at`, `cancelled_by_id`,
`cancellation_reason`). Patterns: [factories-and-seeders.md](factories-and-seeders.md).
