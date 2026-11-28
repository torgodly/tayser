---
name: laravel-database
description: "Use when changing the database in a Laravel app: models, migrations, columns, foreign keys, indexes, status enums, money and dates, ULID public IDs, casts, strict mode, morph map, soft deletes, package-owned tables, relationships, eager loading, factories, seeders, or a safe migration on a populated table. Entry point for schema and Eloquent work. Not for business logic (laravel-actions)."
---

# Laravel Database (schema, models, Eloquent)

Entry point for schema and Eloquent work. Design rules (naming, keys, constraints, indexes,
history, migration safety) live in [database-design](../database-design/SKILL.md); this skill
gives the Laravel APIs. Boost's `laravel-best-practices` covers general syntax. Business logic
stays in actions (`laravel-actions`).

Assumes Laravel 13, strict mode outside production, an enforced morph map, integer `id` plus
ULID `public_id`, and CI on the production engine (PostgreSQL recommended). If one is missing,
propose it to the owner.

## Procedure: add or change a table

1. **Design first:** list the queries the table serves and apply
   [schema conventions](references/schema-conventions.md). Open `database-design` only for a
   modeling decision (new entity, lifecycle, keys, tenancy, polymorphism, package-owned or large
   table, populated-table change). Design-only requests stop at a *Data* section draft.
2. **Generate:** `php artisan make:model Order -mf --no-interaction`, or
   `php artisan make:migration add_cancellation_to_orders_table --no-interaction`.
3. **Migration and model** as below ([migrations](references/migrations.md)).
4. **Relationships:** both sides of every foreign key, pivot, or morph, typed, plus convenience
   relationships; factory with `for()`, `has()`, one state per lifecycle state
   ([relationships](references/relationships.md), [factories and seeders](references/factories-and-seeders.md)).
5. **Review:** `php artisan migrate --pretend`, `migrate`, `db:table orders`, `model:show Order`.
6. **Query through relationships**, an index per new list, filter, or sort
   ([queries and indexes](references/queries-and-indexes.md)); test money and state
   constraints and add a query-count test per new list. Update the feature doc's *Data* section.

## Canonical migration

```php
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('team_id')->constrained('teams')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('placed_by_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 32)->default('draft');
            $table->string('source', 16);
            $table->bigInteger('total_minor');
            $table->char('currency', 3);
            $table->dateTimeTz('placed_at')->nullable();
            $table->dateTimeTz('cancelled_at')->nullable();
            $table->foreignId('cancelled_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('cancellation_reason', 500)->nullable();
            $table->timestampsTz();

            $table->index(['team_id', 'status', 'placed_at']); // staff list: status filter, newest first
            $table->index(['customer_id', 'placed_at']);       // customer history; also the FK index
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
```

Every FK column leads an index (PostgreSQL and SQLite add none); actor columns skip it when no
query filters by them. Add the `total_minor >= 0` check per
[migrations](references/migrations.md#check-constraints).

## Canonical model

```php
/** A customer's order, from draft to fulfilment. */
#[Fillable(['customer_id', 'placed_by_id', 'status', 'source', 'total_minor', 'currency', 'placed_at'])]
#[RouteKey('public_id')]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory, HasUlids;

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['public_id']; // HasUlids fills public_id; id stays the integer primary key
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'source' => OrderSource::class,
            'placed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
```

`team_id` is not fillable: the action creates through the parent (`$team->orders()->create(...)`).
Route binding uses `public_id` and answers 404 for a malformed ULID before querying.

## Package-owned tables

Rule: [database-design](../database-design/SKILL.md#package-owned-tables). Publish the
package's migrations with its `vendor:publish` tag and keep them as published; names and key
types change only through its config, before the first migrate. Reference its key with the
matching type (`foreignId()`, `foreignUuid()`, `foreignUlid()`) plus `constrained()` and a delete
rule. Use its traits; add models in its `*_type` columns to the morph map; extend its models by
subclassing in `app/Models/` and registering in its config. Your extra facts live in your own
1:1 table.

## Where the kit differs from Boost

| Boost (`laravel-best-practices`) | Kit rule |
|---|---|
| `migrations.md` shows `constrained('users')` with no delete action | Every foreign key states its delete rule (`restrictOnDelete()` by default) |
| `foreignIdFor(User::class)` is common in examples | Migrations never import models: `foreignId('user_id')->constrained('users')` |
| `eloquent.md` casts money as `'decimal:2'` | Money is `bigInteger('{name}_minor')` + `char('currency', 3)` |
| `migrations.md`: deployed migrations are immutable | Stricter: immutable once merged or run in any shared environment |
| `$table->enum()` appears in docs | Status is `string(…, 32)` + backed enum cast; never `enum()` |

## Checklist

- [ ] Every foreign key: explicit table in `constrained()`, explicit delete rule, leading column of an index.
- [ ] Own tables: NOT NULL unless unknown is real; money `_minor` + currency; status string + enum cast; instants UTC.
- [ ] Indexes match the listed queries; no redundant prefix; `db:table` reviewed.
- [ ] Model: `#[Fillable]`, `casts()`, both relationship sides typed, factory with lifecycle states.
- [ ] Populated table: expand → migrate → contract; no merged migration edited; destructive steps approved.

## References

| Reference | Load when |
|---|---|
| [migrations](references/migrations.md) | Any migration: foreign keys, indexes, checks, populated tables |
| [schema-conventions](references/schema-conventions.md) | Column types and casts, keys, public IDs, strict mode, soft deletes, tenancy |
| [relationships](references/relationships.md) | A foreign key, pivot, morph; a raw `*_id` filter; lazy-loading or morph violations |
| [queries-and-indexes](references/queries-and-indexes.md) | A list, report, or export; N+1 or slow query; a query-count test |
| [factories-and-seeders](references/factories-and-seeders.md) | Factories, states, seeders, demo or volume data |
| [database-design](../database-design/SKILL.md) | A modeling decision or a design-only request |
| [domain-building-blocks](../laravel-actions/references/domain-building-blocks.md) | A model nears 300 lines, or an enum needs labels |
