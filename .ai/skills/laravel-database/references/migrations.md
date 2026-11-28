# Migrations (Laravel 13)

Contents: [Files](#files-and-structure) · [Foreign keys](#foreign-keys) · [Link tables and morphs](#link-tables-and-morphs) ·
[Indexes](#indexes) · [Check constraints](#check-constraints) · [Populated tables](#populated-tables-expand-migrate-contract) ·
[Locks and engine notes](#locks-and-engine-notes) · [Deploy and commands](#deploy-and-commands) ·
[SQLite in tests](#sqlite-in-tests)

The rules are in [database-design](../../database-design/SKILL.md) (keys, constraints, indexes) and
its [migration safety](../../database-design/references/migration-safety.md) reference (canonical
expand → migrate → contract). Column types and casts: [schema-conventions.md](schema-conventions.md).

## Files and structure

- Generate with Artisan: `create_orders_table`, `add_cancellation_to_orders_table`,
  `drop_legacy_code_from_orders_table` (`php artisan make:migration … --no-interaction`).
- Anonymous classes (`return new class extends Migration`), one concern per migration.
- **No application code inside a migration:** no models (so no `foreignIdFor(Order::class)`), no
  app enums (`OrderStatus::values()`), no `config()` lookups that can change. Literal table names
  and values only. A migration is a snapshot; the model may be renamed or switch key type later.
- **Never edit a migration once it is merged** or has run in any shared environment. Add a new one.
- `down()` reverses safely or says in a comment that it destroys data. Production fixes forward.

## Foreign keys

```php
$table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();         // business data (default)
$table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();                // composition
$table->foreignId('assigned_to_id')->nullable()->constrained('users')->nullOnDelete();  // optional reference
$table->foreignUlid('document_id')->constrained('documents')->restrictOnDelete();       // parent with a ULID key
```

- Always pass the table to `constrained()`: it otherwise guesses from the column name
  (`author_id` → `authors`, `approved_by_id` → nonsense).
- Always chain the delete rule: `restrictOnDelete()`, `cascadeOnDelete()`, `nullOnDelete()`, or
  `noActionOnDelete()`. Never an `onUpdate` rule.
- Column modifiers (`nullable()`, `index()`, `comment()`) come **before** `constrained()`.
- **FK index:** `foreignId()->constrained()` creates no index on PostgreSQL or SQLite (InnoDB adds
  one itself). Make the FK the leading column of a composite you need anyway, or add `->index()`
  before `constrained()`. Never both: `(customer_id)` beside `(customer_id, placed_at)` is redundant.
- Long names: PostgreSQL truncates identifiers at 63 characters. Pass
  `constrained('customers', indexName: 'inv_customer_fk')` or name the index.
- Dropping: `$table->dropConstrainedForeignId('customer_id')` removes the constraint and the
  column; `$table->dropForeign(['customer_id'])` removes only the constraint (contract step).

## Link tables and morphs

```php
Schema::create('product_tag', function (Blueprint $table) {
    $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
    $table->foreignId('tag_id')->constrained('tags')->cascadeOnDelete();
    $table->foreignId('added_by_id')->constrained('users')->restrictOnDelete();
    $table->timestampsTz();

    $table->primary(['product_id', 'tag_id']);
    $table->index(['tag_id', 'product_id']); // the reverse direction; generous relationships query both
});
```

A link that grows its own lifecycle becomes an entity with `id()` and a `unique(['team_id',
'user_id'])` ([modeling](../../database-design/references/modeling.md#cardinality)).

Polymorphic columns: `$table->morphs('commentable')` adds `commentable_type`,
`commentable_id`, and a `(type, id)` index; `nullableMorphs()` for optional ones; `ulidMorphs()` when
the targets use ULID keys. The type column stores aliases from the enforced morph map
([relationships](relationships.md#polymorphism-and-the-enforced-morph-map)); renaming an alias is
a data migration. When to avoid morphs: [polymorphism trade-offs](../../database-design/references/modeling.md#polymorphism-trade-offs).

## Indexes

```php
$table->index(['team_id', 'status', 'placed_at']);                         // equality columns, then range or sort
$table->unique(['team_id', 'slug']);                                       // tenant-scoped natural key
$table->index(['team_id', 'customer_id', 'placed_at'], 'orders_team_customer_placed_index'); // name long ones
$table->rawIndex('(lower(email))', 'customers_email_lower_index');         // expression: PostgreSQL, SQLite, MySQL 8.0.13+
$table->fullText(['title', 'body']);                                       // PostgreSQL, MySQL, MariaDB
$table->unique(['team_id', 'external_ref'])->nullsNotDistinct();           // PostgreSQL 15+
```

**Partial indexes** have no Blueprint method. Use a statement after the `Schema` call:

```php
DB::statement('create unique index customers_team_email_live_unique on customers (team_id, email) where deleted_at is null');
```

PostgreSQL and SQLite run it as written. On MySQL, index a generated column instead:

```php
$table->string('live_email')->nullable()->virtualAs('(case when deleted_at is null then email end)');
$table->unique(['team_id', 'live_email']);
```

Branch on the engine when a project supports more than one:
`in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)`.

**Online builds on a populated table:**

```php
return new class extends Migration
{
    public $withinTransaction = false; // PostgreSQL refuses CREATE INDEX CONCURRENTLY inside a transaction

    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index(['team_id', 'source'])->online()->lock('none'); // PostgreSQL: CONCURRENTLY; MySQL: LOCK=NONE
            $table->unique(['team_id', 'reference'])->online();           // PostgreSQL: concurrent index, then attach as constraint
        });
    }
};
```

A failed concurrent build leaves an `INVALID` index on PostgreSQL: drop it and rerun. One
online index per migration keeps failures easy to retry.

## Check constraints

Laravel has no check-constraint method. Two routes:

**New table or new column, single-column rule:** declare the check inline with `rawColumn()`.
It is enforced on SQLite too, so tests catch violations. Use portable types (`bigint`,
`integer`, `varchar(n)`).

```php
$table->rawColumn('total_minor', 'bigint check (total_minor >= 0)');
$table->rawColumn('discount_bps', 'integer check (discount_bps between 0 and 10000)')->default(0);
```

PostgreSQL names inline checks `{table}_{column}_check`; MySQL names them `{table}_chk_{n}`
(see `SHOW CREATE TABLE`). The generated SQL is standard PostgreSQL and MySQL 8.0.16+ syntax;
run the migration test on the production engine before relying on it. MySQL rejects an inline
check that mentions another column.

**Cross-column rule (`ends_at > starts_at`) or an existing, populated table:** a named
constraint. SQLite cannot add one to an existing table, so skip it there.

```php
$driver = DB::getDriverName();

if ($driver === 'pgsql') {
    DB::statement('alter table orders add constraint orders_total_minor_check check (total_minor >= 0) not valid');
    DB::statement('alter table orders validate constraint orders_total_minor_check'); // no write lock while validating
} elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
    DB::statement('alter table orders add constraint orders_total_minor_check check (total_minor >= 0)');
}
```

Status allowed values: a named check listing literal values, dropped and re-added by the
migration that adds an enum case. Never `$table->enum()`.

## Populated tables: expand, migrate, contract

Adding a required `source` column to a large `orders` table:

**Release N, expand.** Nullable column, instant on MySQL 8:

```php
Schema::table('orders', function (Blueprint $table) {
    $table->string('source', 16)->nullable()->instant(); // drop ->instant() on PostgreSQL (already instant) and SQLite
});
```

The action that creates orders now writes `source`.

**Release N, migrate.** An action run as a command (`laravel-actions`), idempotent and resumable:

```php
/** Fills orders.source for rows created before the column existed. */
class BackfillOrderSource
{
    use AsAction;

    public string $commandSignature = 'orders:backfill-source';

    public function handle(): int
    {
        $updated = 0;

        Order::query()->whereNull('source')->chunkById(1000, function (Collection $orders) use (&$updated): void {
            $updated += Order::query()->whereKey($orders->modelKeys())->update(['source' => 'web']);
        });

        return $updated;
    }

    public function asCommand(Command $command): int
    {
        $command->info("Backfilled {$this->handle()} orders.");

        return Command::SUCCESS;
    }
}
```

Verify: `Order::query()->whereNull('source')->count()` is 0 on production.

**Release N+1, contract.** Restate every modifier you keep (`change()` drops the rest):

```php
Schema::table('orders', function (Blueprint $table) {
    $table->string('source', 16)->nullable(false)->change();
});
```

On a large PostgreSQL table, `SET NOT NULL` scans under an exclusive lock: add a
`check (source is not null) not valid` constraint, validate it, then `change()`, then drop the check
([operation safety](../../database-design/references/migration-safety.md#operation-safety)).

## Locks and engine notes

- PostgreSQL runs each migration in a transaction (`$withinTransaction`); start a risky one with
  `DB::statement("set local lock_timeout = '5s'")` so it fails fast instead of blocking traffic.
- MySQL commits every DDL statement: a failed migration with several statements stays half
  applied. Keep one DDL concern per migration; `DB::statement('set session lock_wait_timeout = 5')`.
- MySQL column changes can request `->instant()` or `->lock('none')`; MySQL errors instead of
  silently locking when the operation cannot honour it.
- `->after('column')` (MySQL) cannot combine with `->instant()`; column order is cosmetic.

## Deploy and commands

| Purpose | Command |
|---|---|
| Show the SQL of pending migrations | `php artisan migrate --pretend` |
| Run in a deploy (one server at a time, shared cache lock) | `php artisan migrate --force --isolated` |
| Pending and ran | `php artisan migrate:status` |
| Inspect a table's columns, indexes, foreign keys | `php artisan db:table orders` |
| Squash history (owner decision; one dump per engine the tests use) | `php artisan schema:dump --prune`, `--database=testing` |

Never run `migrate:fresh`, `migrate:refresh`, `migrate:reset`, or `db:wipe` against a shared
environment. A production rollback is a new forward migration.

## SQLite in tests

| Feature | SQLite |
|---|---|
| Foreign keys | Enforced when `foreign_key_constraints` is true (default `DB_FOREIGN_KEYS=true`) |
| Partial and expression indexes | Supported |
| Check constraints | Inline at create or add-column time only; `alter table … add constraint` fails |
| `change()`, dropping columns | Laravel rebuilds the table; fine in tests |
| `timestamptz`, `jsonb`, `inet`, concurrent builds | Mapped to plain types or ignored |
| JSON path operators, full-text | Differ from production |

A schema that relies on engine-specific DDL (named checks, `NOT VALID`, GIN, partitions) needs its
migration tests on the production engine in CI (a service container in the Laravel baseline).
