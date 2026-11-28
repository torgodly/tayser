# Testing Actions (canonical fake API)

Contents: Placement and structure · Fake API · Rules that follow · Patterns · Example
file · Other entry points

This is the single source for testing `lorisleiva/laravel-actions` classes. What to test
and at which layer: [../../testing-strategy/SKILL.md](../../testing-strategy/SKILL.md).
HTTP and Inertia assertions: [feature-tests.md](feature-tests.md).


## Placement and structure

- `php artisan make:action Orders/CreateOrder --pest` creates
  `tests/Feature/Actions/Orders/CreateOrderTest.php`. One test file per action, mirroring
  the class path. Action tests need the container and the database, which the default
  `tests/Pest.php` binds to `Feature` only.
- `describe('handle')` holds the business matrix. Add one `describe` per entry point the
  action exposes: `as controller`, `as job`, `as listener`, `as command`.
- `mutates(CreateOrder::class);` is optional (speeds up an on-demand mutation run).
- At 300 lines, split by entry point: `CreateOrderTest.php` (handle) and
  `CreateOrderHttpTest.php` (as controller).

## Fake API

All methods are static on the action class (traits `AsObject`, `AsFake`, `AsJob`).

| Call | Does | Works when the action is reached via… |
| --- | --- | --- |
| `X::run(...$args)` | `X::make()->handle(...$args)` | — |
| `X::make()` | `app(X::class)`: the container instance, or the fake when one is set | — |
| `X::runIf($bool, ...)` / `X::runUnless(...)` | Conditional run; returns an empty `Fluent` when skipped | — |
| `X::shouldRun()` | `X::mock()->shouldReceive('handle')`; chain `->once()->with(...)->andReturn(...)` | `run()`, `make()`, constructor injection ✔ (also inside an HTTP request to another action). Route to X ✘ |
| `X::shouldNotRun()` | `X::mock()->shouldNotReceive('handle')` | Any ✔ (fails the test if called) |
| `X::allowToRun()` | `X::spy()->allows('handle')`; assert later with `X::spy()->shouldHaveReceived('handle')->with(...)` | `run()`, injection ✔. Route to X ✘ |
| `X::mock()` / `X::spy()` | Mockery mock/spy bound in the container (protected methods mockable) | `run()`, injection ✔. Route to X ✘ |
| `X::partialMock()->shouldReceive('handle')` | Real hooks, stubbed `handle()` | Route to X ✔ (the only fake that survives the controller decorator) |
| `X::isFake()` / `X::clearFake()` | Inspect / remove the fake | Fakes never leak between tests |
| `X::dispatch(...)`, `dispatchIf`, `dispatchUnless`, `dispatchSync`, `dispatchAfterResponse`, `withChain([...])` | Run as a queued job | — |
| `X::assertPushed(?int $times, ?Closure $cb)`, `assertNotPushed(?Closure)`, `assertPushedOn($queue, ...)`, `assertPushedWith(array\|Closure, ?$queue)`, `assertNotPushedWith(...)` | Job assertions | Require `Queue::fake()` first |

"Route to X ✘": the controller decorator calls `getControllerMiddleware()` /
`asController()` on the full fake, which throws `BadMethodCallException` or returns `null`.

## Rules that follow

| Behaviour | Rule |
| --- | --- |
| `Callee::shouldRun()` intercepts `Callee::run()` called inside another action | Fake a callee through its static API; no container plumbing |
| `app(X::class)` and `X::make()` return the fake | Constructor-injected actions are faked too |
| `new X()` bypasses the fake and the decorators | Never instantiate actions with `new` |
| `$this->handle()` inside X bypasses any fake | Use it only inside the same action |
| `final class X` + `X::mock()` → Mockery "marked final" exception | Never make actions `final` (arch rule) |
| Each test gets a fresh container | No `clearFake()` in teardown |
| The queued job class is `JobDecorator`, not the action | `X::assertPushed()`, never `Queue::assertPushed(X::class)` |

Never fake the action under test. Fake a collaborator only when its effect leaves the
process (payment capture, external sync) and its own tests cover it, or when the test is
about **whether** it is called.

## Patterns

```php
// Business logic: call the action like any other caller.
it('refuses to cancel a shipped order', function () {
    $order = Order::factory()->shipped()->create();

    CancelOrder::run($order->customer, $order, 'late');
})->throws(OrderNotCancellable::class);

// Collaborator that leaves the process.
it('refunds the payment when a pending order is cancelled', function () {
    $order = Order::factory()->pending()->create();
    RefundPayment::shouldRun()->once()->withArgs(fn (Payment $payment) => $payment->is($order->payment));

    $result = CancelOrder::run($order->customer, $order, 'changed my mind');

    expect($result->status)->toBe(OrderStatus::Cancelled);
});

// The decision whether to call a collaborator.
it('skips the payment gateway for free orders', function () {
    ChargeCard::shouldNotRun();
    $order = Order::factory()->free()->create();

    CheckoutOrder::run($order);

    expect($order->refresh()->status)->toBe(OrderStatus::Paid);
});

// Routed action whose handle() must not run (rare).
CancelOrder::partialMock()->shouldReceive('handle')->once()->andReturn($order);

// Queued work.
Queue::fake();
PlaceOrder::run($user, $data);
SendOrderReceipt::assertPushed(1);
SendOrderReceipt::assertPushedWith(fn (Order $order) => $order->user->is($user));
SendOrderReceipt::assertPushedOn('mail');
SyncInvoice::assertNotPushed();
```

## Example file

```php
<?php

declare(strict_types=1);

use App\Actions\Orders\CreateOrder;
use App\Actions\Orders\SendOrderConfirmation;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

describe('handle', function () {
    it('creates a pending order totalling its items', function () {
        $customer = User::factory()->create();
        $product = Product::factory()->priced(1500)->create();

        $order = CreateOrder::run($customer, [['product_id' => $product->id, 'quantity' => 2]]);

        expect($order->status)->toBe(OrderStatus::Pending)
            ->and($order->total)->toBe(3000);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'quantity' => 2]);
    });

    it('queues the confirmation for the new order', function () {
        Queue::fake();
        $product = Product::factory()->create();

        $order = CreateOrder::run(User::factory()->create(), [['product_id' => $product->id, 'quantity' => 1]]);

        SendOrderConfirmation::assertPushedWith(fn (Order $pushed) => $pushed->is($order));
    });
});

describe('as controller', function () {
    it('requires at least one item', function () {
        $this->actingAs(User::factory()->create())
            ->post(route('orders.store'), ['items' => []])
            ->assertSessionHasErrors(['items' => 'The items field is required.']);

        $this->assertDatabaseCount('orders', 0);
    });

    // guest, refused role, happy path: see feature-tests.md
});
```

## Other entry points

| Entry point | Wiring test | Behaviour test |
| --- | --- | --- |
| Job (`AsJob`) | `Queue::fake()` + `X::assertPushed()` / `assertPushedOn('queue')` | `X::run(...)` in `handle`, or `asJob()` if it differs |
| Listener (`AsListener`) | `Event::fake([OrderPlaced::class])` + `Event::assertListening(OrderPlaced::class, SendReceipt::class)` | `SendReceipt::run(...)` |
| Command (`AsCommand`) | `$this->artisan('carts:prune --days=10')->expectsOutputToContain('Deleted')->assertSuccessful()` (requires `Actions::registerCommands()`) | Effect in the database |
