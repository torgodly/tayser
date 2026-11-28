# API tests and API docs

Contents: [Test matrix](#test-matrix) · [Example file](#example-file) · [Idempotency tests](#idempotency-tests) ·
[API docs with Scramble](#api-docs-with-scramble)

What to test and at which layer: [testing-strategy](../../testing-strategy/SKILL.md). Action tests
and the fake API: [laravel-pest-testing](../../laravel-pest-testing/references/testing-actions.md).

## Test matrix

The business matrix lives in the action's test (`::run()`). An endpoint test proves the HTTP
contract, one request per case, in `tests/Feature/Api/V1/{Noun}ControllerTest.php` with a
`describe()` per controller method.

| Case | Assertion |
| --- | --- |
| No token | `assertUnauthorized()` and `assertExactJson(['message' => 'Unauthenticated.'])` |
| Missing token ability | `Sanctum::actingAs($user, ['orders:read'])` on a write route → `assertForbidden()` |
| Other user's or tenant's record | `assertNotFound()` with `{"message": "Not found."}`, record unchanged |
| Each validation rule, unknown field, unknown filter/sort/include, `per_page` above the cap | `assertUnprocessable()->assertJsonValidationErrors([...])`, nothing persisted |
| Domain error | Status plus `assertJsonPath('code', 'order_not_cancellable')` |
| Happy path | Status (201 + `Location` for creates), the resource shape with `AssertableJson`, persisted state |
| Hidden fields | `->missing('data.0.internal_notes')`; relations absent unless included |
| Lists | Pagination `meta`/`links`, deterministic order, and a query count (no N+1) |
| Rate limit (named limiters) | Exceed it once → `assertTooManyRequests()->assertHeader('Retry-After')` |

Use `getJson()`/`postJson()`. Keep one test without the `Accept` header (`$this->get('/api/v1/…')`)
to prove the JSON-only setup. The route-coverage test in secure-coding covers `auth:sanctum` on
every API route.

## Example file

```php
describe('index', function () {
    it('rejects requests without a token', function () {
        $this->getJson(route('api.v1.orders.index'))->assertUnauthorized();
    });

    it('lists only the actor orders, newest first, with pagination meta', function () {
        $user = User::factory()->create();
        Order::factory()->for($user, 'customer')->create(['placed_at' => now()->subDay()]);
        $newer = Order::factory()->for($user, 'customer')->create();
        Order::factory()->create(); // someone else's
        Sanctum::actingAs($user, ['orders:read']);

        $this->getJson(route('api.v1.orders.index', ['per_page' => 1]))
            ->assertOk()
            ->assertJson(fn (AssertableJson $json) => $json
                ->has('data', 1)
                ->where('data.0.id', $newer->public_id)
                ->missing('data.0.internal_notes')
                ->where('meta.total', 2)
                ->has('links.next')
                ->etc());
    });

    it('rejects unknown filters, sorts and includes', function (string $query, string $field) {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/orders?'.$query)->assertUnprocessable()->assertJsonValidationErrors([$field]);
    })->with([
        'filter' => ['filter[secret]=1', 'filter'],
        'sort' => ['sort=internal_notes', 'sort'],
        'include' => ['include=customer', 'include.0'],
        'page size' => ['per_page=500', 'per_page'],
    ]);
});

describe('store', function () {
    it('creates the order and answers 201 with a Location header', function () {
        Sanctum::actingAs(User::factory()->create(), ['orders:write']);

        $response = $this->postJson(route('api.v1.orders.store'), [
            'currency' => 'LYD',
            'items' => [['product_name' => 'Tea', 'quantity' => 2, 'unit_amount' => 1500]],
        ]);

        $response->assertCreated()
            ->assertHeader('Location', route('api.v1.orders.show', Order::sole()))
            ->assertJsonPath('data.total', ['amount' => 3000, 'currency' => 'LYD']);
    });

    it('rejects fields the request does not declare', function () {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson(route('api.v1.orders.store'), ['currency' => 'LYD', 'status' => 'paid', 'items' => [/* … */]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status' => 'The status field is prohibited.']);
    });
});
```

- A query-count check: `DB::enableQueryLog();` before the request, then
  `expect(DB::getQueryLog())->toHaveCount(3);` (count, page, included relation).
- Token issuance tests use the real flow: post credentials, then
  `$this->withToken($response->json('data.token'))->getJson(...)->assertOk()`.

## Idempotency tests

```php
it('replays the first response for a retried key and pays once', function () {
    $order = Order::factory()->create();
    Sanctum::actingAs($order->customer, ['orders:write']);
    $headers = ['Idempotency-Key' => (string) str()->uuid()];

    $first = $this->postJson(route('api.v1.orders.payment.store', $order), [], $headers)->assertCreated();
    $second = $this->postJson(route('api.v1.orders.payment.store', $order), [], $headers)
        ->assertCreated()->assertHeader('Idempotent-Replayed', 'true');

    expect($second->json())->toBe($first->json());
    $this->assertDatabaseCount('payments', 1);
});
```

Also cover: missing key → 400 `idempotency_key_missing`; same key with a different body → 422
`idempotency_key_reused`; a held lock (`Cache::lock($scope.':lock', 30)->get()` with the
middleware's scope) → 409 `idempotency_request_in_progress`; a failed first request stores
nothing, so the retry runs the action again.

## API docs with Scramble

Pick: `dedoc/scramble` (catalog row "API docs"). It derives OpenAPI 3.1 from the code by static
analysis, with no annotations. Output for the kit's layout:

| Source in code | Documented as |
| --- | --- |
| Form Request `rules()` | Request body schema; query parameters for GET (`filter[status]` as the enum, `sort` with its allowed values, `per_page` min/max) |
| API Resource `toArray()` | Response schema; `whenLoaded()`/`whenCounted()` fields are optional |
| `->response()->setStatusCode(201)` | 201 (without it, 200) |
| Route model binding, policies, Form Request | 404, 403, 401, 422 responses |
| Action routes (`asController()` + `rules()`) | Nothing: no body, no 422 (free version). One more reason API endpoints are controllers |

Setup, after approval (a **dev** dependency, baseline item `laravel-api-docs`; pre-1.0, so
`^0.13` locks the minor). The exported file is the published contract:

```php
// composer require --dev dedoc/scramble
// app/Providers/AppServiceProvider.php → boot(); production installs skip dev packages
if (class_exists(Scramble::class)) {
    Scramble::configure()->withDocumentTransformers(
        fn (OpenApi $openApi) => $openApi->secure(SecurityScheme::http('bearer')),
    );
}
```

- UI at `/docs/api`, JSON at `/docs/api.json`, local environment only, and absent in production
  because dev packages are not installed there. Partners get the exported file. Live docs in
  production need a project ADR: move Scramble to `require` and define a `viewApiDocs` gate.
- Annotate only what static analysis cannot see: required headers
  (`#[HeaderParameter('Idempotency-Key', '…', required: true)]`), domain errors
  (`#[Response(409, '…')]`), and spatie query-builder parameters (`#[QueryParameter]`).
- Export: `php artisan scramble:export --path=docs/api/openapi.json`. It reads column types from
  the database, so run migrations first (CI: SQLite is enough). Commit the file and regenerate it
  in the same change as the endpoint, like the other generated catalogs.
- Scribe (`knuckleswtf/scribe`) is the rejected alternative: resources need `@apiResource`
  annotations, examples come from response calls, and it carries far more open issues.
