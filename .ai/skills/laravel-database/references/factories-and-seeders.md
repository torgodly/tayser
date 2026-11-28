# Factories and seeders

Laravel conventions for test and demo data. The policy is set elsewhere: test data comes from
factories with named states, built inside each test ([testing-strategy](../../testing-strategy/SKILL.md));
every model uses `HasFactory` (the arch test in [arch-rules.md](../../laravel-pest-testing/references/arch-rules.md));
no production data outside production ([data-protection.md](../../secure-coding/references/data-protection.md#test-and-non-production-data)).
Boost's `testing-best-practices` covers test-data choices in general.

Contents: [Definitions](#factory-definitions) · [States](#states) ·
[Relationships](#relationships-in-factories) · [In tests](#factories-in-tests) ·
[Seeders](#seeders) · [Deterministic seeds](#deterministic-seeds) ·
[Never production data](#never-production-data) · [Checklist](#checklist)

## Factory definitions

- One factory per model, typed: `/** @extends Factory<Order> */` on the factory and
  `/** @use HasFactory<OrderFactory> */` on the model. Use `#[UseFactory(OrderFactory::class)]`
  only when the name breaks the convention.
- `definition()` returns the **minimal valid row**: every required column, values that pass the
  model's validation rules and database constraints, nothing optional. Optional data comes from states.
- Parents are factories, created only when the test doesn't supply one:
  `'customer_id' => Customer::factory()`.
- Defaults are the start of the lifecycle (`OrderStatus::Pending`), not a random status, so a
  bare factory is predictable.
- Values are consistent with each other and with the children: money in integer minor units,
  `shipped_at` after `placed_at` (compute it in a closure that receives `$attributes`), and
  totals derived from the lines, never an independent random number.
- Use `fake()`, the Laravel 13 stub convention, with formats for the product's locale
  (`APP_FAKER_LOCALE`, a project choice). Emails use reserved domains (`safeEmail()`, or `@example.test`).
- Unique columns use `fake()->unique()`; composite uniques use `sequence()`, never luck.
- Factories write state directly. They never call actions, send HTTP, or dispatch jobs.
- Hash a password once per run, as the stub does: `static::$password ??= Hash::make('password')`.

## States

- One named state per lifecycle status and per meaningful variant: `paid()`, `shipped()`,
  `cancelled()`, `overdue()`, `suspended()`. Use the same words as the model's predicates
  (`isShipped()`).
- A state sets **every** column the status implies, so tests never assemble a status by hand.
- Parameterized states for values tests assert: `priced(int $amountMinor)`, `placedAt(CarbonImmutable $at)`.
- States compose, later ones win: `Order::factory()->paid()->shipped()`. Soft-deletable models
  get `trashed()` for free.

```php
/** @extends Factory<Order> */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'status' => OrderStatus::Pending,
            'total_minor' => 0,
            'currency' => 'USD',
            'placed_at' => now(),
        ];
    }

    public function shipped(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => OrderStatus::Shipped,
            'shipped_at' => now(),
            'tracking_number' => fake()->bothify('TRK-########'),
        ]);
    }

    public function withLines(int $count = 2): static
    {
        return $this->has(OrderLine::factory()->count($count), 'lines')
            ->afterCreating(fn (Order $order) => $order->update(['total_minor' => $order->lines()->sum('amount_minor')]));
    }
}
```

`afterCreating()` runs after the `has()` children are stored, so the total matches the lines.

## Relationships in factories

Factories mirror the relationships ([relationships.md](relationships.md)): every `belongsTo` has
a parent factory in `definition()`, and tests build graphs through the relationship names.

| Need | Factory call |
|---|---|
| Child of a given parent | `Order::factory()->for($customer)->create()`; named relation: `->for($manager, 'approver')` |
| New parent with a state | `->for(Customer::factory()->vip())`, or magic `->forCustomer(['country_code' => 'LY'])` |
| Parent with children | `Customer::factory()->has(Order::factory()->count(3)->paid())`, or magic `->hasOrders(3)` |
| Many-to-many with pivot data | `Team::factory()->hasAttached(User::factory()->count(3), ['role' => TeamRole::Member])` |
| One shared parent across the graph (tenant, company, store) | `->recycle($company)`: every nested `Company::factory()` reuses it; a collection picks one at random |
| Polymorphic child | `Comment::factory()->for($post, 'commentable')`; `Post::factory()->has(Comment::factory()->count(2))` |
| Varied rows | `->count(4)->sequence(['status' => OrderStatus::Paid], ['status' => OrderStatus::Cancelled])`, `forEachSequence()`, `crossJoinSequence()` |
| A model without its parents, no database | `Order::factory()->withoutParents()->make()` |

`recycle()` matters most in multi-tenant graphs: without it, each nested factory creates its own
tenant and the test data crosses tenant boundaries that production never would.

## Factories in tests

- Build only what the test needs, inside the test. Pass every value the test asserts explicitly
  (`->create(['total_minor' => 1500])` or a parameterized state); never assert a Faker value.
- `make()` when no database is needed, `create()` otherwise. Keep counts small: 2 vs 20 rows is
  enough for query-count tests; volume belongs to the volume seeder.
- A lazy load on a factory-made model does not trip strict mode; see the blind spot in
  [queries-and-indexes.md](queries-and-indexes.md#query-count-tests).
- Factory changes ship with schema changes: a new required column updates `definition()`, a new
  status adds a state, a new foreign key adds the parent.
- A pivot model or read-only view model may stay factory-less, excluded in the arch test with a
  reason ([arch-rules.md](../../laravel-pest-testing/references/arch-rules.md#adapting-the-template)).

## Seeders

| Seeder | Holds | Runs | Rules |
|---|---|---|---|
| `ReferenceDataSeeder` (may call one child per domain) | Data the app needs to work: roles, permissions, currencies, plan catalog | Every environment, production included, on deploy: `php artisan db:seed --class=ReferenceDataSeeder --force` | Idempotent `upsert()` by natural key (needs a unique index on it); values from enums or config; no Faker |
| `DemoSeeder` | Realistic fake data for local work, review apps, staging, screenshots | `php artisan migrate:fresh --seed` | Refuses production; factories and states; one known account per role; deterministic |
| `VolumeSeeder` | Production-like row counts for EXPLAIN and load checks | On demand, locally or in a performance environment | Refuses production; `insert()` in batches; skewed like real data (a few parents with many children) |

```php
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([ReferenceDataSeeder::class, DemoSeeder::class]);
    }
}

class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        Currency::query()->upsert(
            array_map(fn (CurrencyCode $code): array => ['code' => $code->value, 'decimals' => $code->decimals()], CurrencyCode::cases()),
            uniqueBy: ['code'],
            update: ['decimals'],
        );
    }
}

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        throw_if(app()->isProduction(), RuntimeException::class, 'Demo data never runs in production.');

        fake()->seed(2026);
        $company = Company::factory()->create(['name' => 'Demo Company']);

        User::factory()->recycle($company)->admin()->create(['email' => 'admin@example.test']);
        User::factory()->recycle($company)->create(['email' => 'member@example.test']);

        Customer::factory()->count(30)->recycle($company)
            ->has(Order::factory()->count(3)->withLines(), 'orders')
            ->create();
    }
}

// VolumeSeeder::run(), after the same production guard and fake()->seed()
$customers = Customer::factory()->count(5_000)->create();
foreach (range(1, 100) as $batch) {
    Order::factory()->count(2_000)->recycle($customers)->insert(); // no events, one query per batch
}
```

- List the demo accounts (emails only, the password is the factory default) in `docs/setup.md`.
- Dates in demo data are relative (`now()->subDays(3)`), so the data never looks stale.
- The stock `DatabaseSeeder` uses `WithoutModelEvents`, which silences observers. Keep it unless a
  package fills data through model events (slugs, search indexes).
- Tests never run `DemoSeeder` for their data. When many tests need reference data, set
  `protected bool $seed = true;` and `protected string $seeder = ReferenceDataSeeder::class;` on
  the base `TestCase`.
- One feature test runs `$this->seed()` on a fresh database and asserts a few rows exist, and
  one runs `ReferenceDataSeeder` twice and asserts the counts do not change. Seeders then never
  rot when the schema moves.

## Deterministic seeds

- `fake()->seed(2026)` at the top of a demo or volume seeder makes every run produce the same
  people, orders and amounts. Faker's `seed()` calls `mt_srand()`, so it covers both `fake()` and
  `$this->faker` for the rest of the process, as long as the call order stays the same.
- Not covered by the seed: UUIDs and ULIDs, `Str::random()`, password hashes, `now()`, and
  `recycle()` with a collection or `Collection::random()` (both use PHP's secure `Randomizer`).
  Recycle a single model where the demo must be identical; never build demo logic or
  assertions on the rest.
- Tests don't seed Faker: they pass explicit values for what they assert
  ([determinism rules](../../testing-strategy/SKILL.md)).

## Never production data

- Never copy production rows, dumps or exports into local, CI, staging, demo or the repository,
  not even "just one customer to reproduce a bug". Reproduce with factories and the record's
  shape instead.
- Seeders, factories and fixtures contain no real people, phone numbers, emails, national IDs,
  IBANs, card numbers or live keys. Use Faker, reserved domains (`example.test`), and only a
  payment provider's published test values in its test mode.
- The only exception is an owner-approved dataset, irreversibly anonymized before it leaves
  production ([data-protection.md](../../secure-coding/references/data-protection.md#test-and-non-production-data)).

## Checklist

- [ ] Every model has a typed factory whose `definition()` is the minimal valid row, with parents as factories.
- [ ] One state per lifecycle status and variant, setting every column that status implies.
- [ ] Tests pass explicitly every value they assert and build relations with `for()`, `has()`, `hasAttached()`, `recycle()`.
- [ ] Reference data is idempotent; demo and volume seeders refuse production and seed Faker.
- [ ] A test runs the seeders on a fresh database; no production data anywhere.
