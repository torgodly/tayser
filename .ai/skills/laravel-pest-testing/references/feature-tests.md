# Feature Tests for Action Routes and Inertia Pages

Contents: The HTTP block · Example · Inertia page responses · Precognition controllers

Test-file placement, the action fake API, and job/listener/command entry points:
[testing-actions.md](testing-actions.md). JSON API endpoints (Sanctum, versioned routes, API
Resources): the `laravel-api` [testing reference](../../laravel-api/references/testing-and-docs.md).

## The HTTP block

An action with `asController()` **is** the controller. Its `describe('as controller')`
block proves the wiring; the business matrix stays in `describe('handle')`.

| Case | Assertion |
| --- | --- |
| Guest | `assertRedirectToRoute('login')` for pages; `assertUnauthorized()` for JSON |
| `authorize()` refuses | One refused role → `assertForbidden()`; the full permission matrix lives in the policy test |
| Other tenant's record | `assertNotFound()`, record untouched |
| Each rule in `rules()` | `assertSessionHasErrors(['field' => 'exact message'])` (Inertia/web) or `assertJsonValidationErrors` (API), and nothing persisted |
| Happy path | Redirect or `assertInertia(...)`, plus the persisted state |

Each case is one request. Do not repeat business branches through HTTP, and never fake
the routed action except with `partialMock()` (see [testing-actions.md](testing-actions.md)).

## Example

```php
describe('as controller', function () {
    it('redirects guests to sign in', function () {
        $this->post(route('orders.store'))->assertRedirectToRoute('login');
    });

    it('forbids suspended customers', function () {
        $this->actingAs(User::factory()->suspended()->create())
            ->post(route('orders.store'), ['items' => []])
            ->assertForbidden();
    });

    it('requires at least one item', function () {
        $this->actingAs(User::factory()->create())
            ->post(route('orders.store'), ['items' => []])
            ->assertSessionHasErrors(['items' => 'The items field is required.']);

        $this->assertDatabaseCount('orders', 0);
    });

    it('creates the order and redirects to it', function () {
        $product = Product::factory()->create();

        $response = $this->actingAs(User::factory()->create())
            ->post(route('orders.store'), ['items' => [['product_id' => $product->id, 'quantity' => 1]]]);

        $response->assertRedirectToRoute('orders.show', Order::sole());
    });
});
```

## Inertia page responses

Assert the props contract, not markup:

```php
use Inertia\Testing\AssertableInertia;

it('shows the order to its owner without internal notes', function () {
    $order = Order::factory()->create();

    $this->actingAs($order->customer)
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('orders/show')
            ->where('order.id', $order->id)
            ->missing('order.internal_notes'));
});
```

| Need | inertia-laravel v3 helper |
| --- | --- |
| Page component (also fails if the page file is missing while `inertia.testing.ensure_pages_exist` is `true`, the default) | `component('orders/show')` |
| Prop exists / count / value / absent | `has('orders', 3)`, `where('order.id', 1)`, `missing('secret')` |
| Allow unchecked props in a scope | `etc()` |
| Deferred props | `loadDeferredProps(fn ($reload) => $reload->has('stats'))`, or a group name first |
| Partial reloads | `reloadOnly('filters', fn ($reload) => ...)`, `reloadExcept(...)` |
| Flash on a rendered page / on a redirect | `hasFlash('notification.type', 'success')` / `$response->assertInertiaFlash('message', 'Saved')` |
| Raw props for custom checks | `$response->inertiaProps('order')` |

Use `missing()` for every field that must not reach the browser (internal notes, tokens,
other users' data): Inertia props are visible to the user. Props are explicit fields,
never whole models (`laravel-architecture`), so assert the exact keys you send.

## Precognition controllers

If the project's ADR chose Precognition, **every** form submission uses a thin controller
plus a Form Request that calls `Action::run(...)` (never mixed with action routes). Test
the controller's HTTP behaviour (guest, Form Request authorization, validation messages,
redirect) and fake the action with `CreateOrder::shouldRun()->once()->andReturn($order)`:
the controller resolves it through `::run()`, so the full fake works, and the action's own
test file covers the business matrix.
