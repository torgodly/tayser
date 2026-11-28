# Domain building blocks around actions

Contents: [DTOs](#dtos) · [Enums](#enums) · [Policies](#policies) · [Domain exceptions](#domain-exceptions) ·
[Notifications and mail](#notifications-and-mail) · [Cache invalidation](#cache-invalidation) ·
[Integration clients](#integration-clients) · [Observability](#observability) ·
[Class size](#class-size)

Only what the kit's conventions change. Plain API syntax is in Boost's `laravel-best-practices`
(rules `eloquent`, `caching`, `events-notifications`, `http-client`, `error-handling`). Schema,
columns and relationships: [laravel-database](../../laravel-database/SKILL.md).

## DTOs

```php
namespace App\Data\Orders;

final readonly class CreateOrderData
{
    /** @param array<int, OrderItemData> $items */
    public function __construct(public string $currency, public array $items) {}

    /** @return array<string, array<int, mixed>> */
    public static function rules(): array { /* shared by every edge that creates an order */ }

    public static function fromValidated(ValidatedInput $input): self { /* typed accessors */ }
}
```

- `app/Data/{Domain}/{Noun}Data.php` or `{VerbNoun}Data.php`; `final readonly`, promoted typed
  properties, PHPDoc shapes for arrays. No request, no model lookups, no behaviour beyond building.
- Build it only from validated input: `fromValidated($request->safe())` (works on Form Requests and
  on `ActionRequest`). Typed accessors (`string()`, `integer()`, `enum()`, `date()`, `collect()`)
  convert form strings; casts inside nested arrays are conversions, not silencing.
- Input rules live on the DTO when two edges (web action and API Form Request) accept the same
  input; each edge's `rules()` returns `CreateOrderData::rules()`. Full example:
  [laravel-api requests reference](../../laravel-api/references/requests-and-resources.md#input-rules-shared-with-the-web-edge).
- List queries take a criteria DTO (`ListOrdersCriteria`: filters, sort, includes, per page).
- `spatie/laravel-data` replaces this only through its catalog **Decision** (one ADR, all DTOs).

## Enums

```php
enum OrderStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('enums.order_status.'.$this->value);
    }

    public function isCancellable(): bool
    {
        return $this === self::Pending;
    }
}
```

- `app/Enums/{Name}.php`, string-backed, TitleCase cases, lowercase snake_case values. Values are
  stored and sent to clients, so renaming a value is a data migration and an API break.
- Predicates that depend only on the state live on the enum; the model delegates
  (`$order->status->isCancellable()`). Guarded transitions with side effects live in actions;
  several states with transition rules → `spatie/laravel-model-states` via the catalog.
- Cast in `casts()`, validate with `Rule::enum()`, compare and query with cases
  (`where('status', OrderStatus::Paid)`), never with raw strings.
- Labels are translated keys (`lang/{locale}/enums.php`). Options for a select:
  `array_map(fn (OrderStatus $s) => ['value' => $s->value, 'label' => $s->label()], OrderStatus::cases())`.
- API resources send the value; clients translate or receive a `status_label` field when needed.

## Policies

- `app/Policies/{Model}Policy.php`, auto-discovered. Use `#[UsePolicy(OrderPolicy::class)]` on the
  model only when the names differ.
- One method per ability, named after the business verb the action performs (`cancel`, `pay`,
  `refund`), not only CRUD. Each returns `bool` or `Response`.
- Records outside the actor's ownership or tenant return `Response::denyAsNotFound()`, so every
  edge answers 404 and existence never leaks.
- Check permissions, never role names (`$user->can('orders.refund')` with spatie/laravel-permission).
  No `before()` that grants everything; super-admin rights are permissions too.
- Who calls it: the action's `authorize()` (mode a), a Form Request's `authorize()` (mode b and
  APIs), `#[Authorize('view', 'order')]` (input-free API methods), or
  `Gate::forUser($actor)->authorize('refund', $order)` inside `handle()` when a non-HTTP entry
  point acts for a user. System runs (scheduler, queue) have no user; don't fake one.
- Test the full matrix once, in `tests/Feature/Policies/{Model}PolicyTest.php`, with a dataset of
  actor × record → expected; entry-point tests check one refusal each.

## Domain exceptions

- `app/Exceptions/{Domain}/{Noun}{Problem}.php` (`OrderNotCancellable`, `InsufficientBalance`),
  extending `RuntimeException`, taking the entity, with a translated message.
- `render()` answers both edges: JSON `{message, code}` with 409 or 422, or `back()->withErrors()`
  for Inertia ([HTTP reference](http-and-inertia.md#inertia-patterns)). `code` is stable and
  snake_case. `context()` adds IDs for logs.
- Nobody catches them to continue. Action tests assert the exception type; endpoint tests assert
  the status and `code`.

## Notifications and mail

- Actions send them, after commit: `$customer->notify((new OrderShipped($order))->afterCommit());`
  (or rely on the baseline's queue `after_commit`). Notification and mailable classes hold
  presentation only (channels, subject, content), never decisions.
- Queue them: the Pest `laravel` preset requires `App\Mail` classes to implement `ShouldQueue`.
- `User implements HasLocalePreference` (`preferredLocale()` returns the stored locale), so queued
  messages use the recipient's language ([backend i18n](../../backend-architecture/references/stack-laravel-i18n.md)).
- Non-user recipients: `Notification::route('mail', $address)->notify(...)`.
- Tests: `Notification::fake()` then `Notification::assertSentTo($customer, OrderShipped::class)`.

## Cache invalidation

- Cached reads live in query actions (`Cache::remember()` / `Cache::flexible()` with a TTL), keyed
  `{domain}:{purpose}:{id}` (`orders:stats:42`).
- The write action that changes the data forgets the key after commit:
  `DB::afterCommit(fn () => Cache::forget("orders:stats:{$actor->id}"));`. Never in observers or
  model events, and never before the commit (a reader would re-cache the old rows).
- Tags only on Redis or Memcached stores. Stale UI after a mutation: `feature-workflow` debugging.

## Integration clients

- One client per provider: `app/Integrations/{Provider}/{Provider}Client.php` (ask the owner once
  before creating the `app/Integrations` folder). It wraps `Http` with base URL, timeouts and
  retries for idempotent calls, reads `config('services.{provider}.*')`, returns DTOs, and throws a
  typed `{Provider}Exception`.
- Actions call the client; the client never calls actions. An interface only when a second
  implementation or a test double at that boundary is real. SDK-sized integrations (≥ 3 endpoints,
  auth flow) use Saloon from the catalog.
- Tests: `Http::fake([...])` (the baseline's `preventStrayRequests()` fails any unfaked call).

## Observability

- Correlation: a middleware sets `Context::add('request_id', $id)` (incoming `X-Request-Id` or a
  new UUID) and echoes the header. Context reaches every log line and queued job automatically.
- Failed jobs stay in `failed_jobs`; the action's `jobFailed()` reports with context; production
  alerting comes from the APM pick (Nightwatch or Pulse, catalog).
- Slow queries and N+1 budgets: [performance-ux Laravel mechanics](../../performance-ux/references/stack-laravel.md).

## Class size

Hard limits: 300 physical lines per file, and 40 physical lines per method in `app/` (signature to
closing brace; declarative `rules()`, `messages()`, `attributes()`, `casts()`, `toArray()`,
`toAttributes()` exempt). Targets tell you to split earlier:

| Class | Target | Split by |
| --- | --- | --- |
| Action | ≤ 150 lines, `handle()` ≤ 40 | Sub-actions per step; guards into enum/model predicates or value objects |
| API or Precognition controller | ≤ 100 lines, methods ≤ 10 | It holds logic: move it into the action |
| Form Request, Resource | ≤ 120 lines | Nested DTO rules; nested resources per sub-shape |
| Model | ≤ 300 lines | Scopes → a builder class (`#[UseEloquentBuilder(OrderBuilder::class)]`); state predicates → the enum; value logic → casts and value objects; a cohesive capability (relations + scopes + predicates) → a `Has{Capability}` trait |
| Policy, enum, DTO, middleware | ≤ 120 lines | One per model or concern |
| Test file | ≤ 300 lines | Per entry point (`CreateOrderHttpTest.php`) or per controller method |

Relationships stay on the model even when it grows: they are the map of the data. Never split by
line count (`Order2`), into helpers, or into traits that exist only to pass the check.
