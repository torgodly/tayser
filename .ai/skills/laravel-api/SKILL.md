---
name: laravel-api
description: "Use when building or changing a JSON API in Laravel for mobile, partner, or third-party clients: split route files under routes/api, versions, Form Requests, API Resources with public IDs, thin controllers calling actions, pagination, errors, Sanctum, rate limits, idempotency keys, filters, Scramble OpenAPI docs, API tests. Not for Inertia pages or business logic (laravel-actions)."
---

# Laravel API (Form Requests, API Resources, split route files)

Entry point for JSON endpoints called by clients other than the app's own Inertia frontend.
The shape is always **Form Request → one action → API Resource**. Business logic stays in
actions ([laravel-actions](../laravel-actions/SKILL.md)); design depth is in
[api-design](../backend-architecture/references/api-design.md). Kit rules win over Boost: no
inline `$request->validate()`, no `array $data` into actions, no `Action` suffix, `::run()`.

No API yet? Set it up once to the owner (items `laravel-api-setup`,
`laravel-api-docs`; [references/setup-auth-versioning.md](references/setup-auth-versioning.md)),
not mid-feature.

## Is it an API endpoint?

| Caller | Routes | Edge |
| --- | --- | --- |
| The app's own Inertia pages, forms, `useHttp` | `routes/web.php` | The project's HTTP mode (`laravel-actions`) |
| Mobile app, partner, third party | `routes/api/{version}/*.php` | **This skill**, in every HTTP mode |
| Incoming webhooks | `routes/api/webhooks.php`, unversioned | Thin controller; signature checked first |

## Procedure: add an endpoint

1. Search first (`route:list --path=api --except-vendor`, `app/Http/Resources/Api`); reuse the action and resource.
2. Write or extend the action and its test. The API never adds logic.
3. **Form Request** (`make:request Api/V1/Orders/StoreOrderRequest`): policy in `authorize()`,
   every field in `rules()`, `#[FailOnUnknownFields]`, `toData()` builds the DTO. No input
   (show, destroy)? No Form Request: `#[Authorize('view', 'order')]` on the method.
4. **Resource** (`make:resource Api/V1/OrderResource`): explicit fields, `whenLoaded()`,
   `whenCounted()`; the ID is the ULID `public_id`, never `id`. Never return a model or array.
5. **Controller** in `app/Http/Controllers/Api/V1/`: resource verbs only; one action call per
   method, wrapped in a resource. Custom verbs become sub-resource controllers.
6. **Route** in `routes/api/v1/{domain}.php`; a new file gets its `require` in `routes/api.php`.
7. Money moves? Add the `idempotent` middleware ([references/errors-and-idempotency.md](references/errors-and-idempotency.md)).
8. Tests in `tests/Feature/Api/V1/{Noun}ControllerTest.php`
   ([references/testing-and-docs.md](references/testing-and-docs.md)); re-export
   `docs/api/openapi.json`; run the verify command.

Refactoring an API controller: keep URIs and route names and follow the
[controller refactor recipe](../laravel-actions/SKILL.md#refactor-an-existing-controller).

## Files and names

| Thing | Path | Name |
| --- | --- | --- |
| Route index | `routes/api.php` | One `require` per domain file, inside its version and auth group |
| Domain routes | `routes/api/v1/orders.php` | Route names `api.v1.orders.index`; URIs `/api/v1/orders` |
| Controller | `app/Http/Controllers/Api/V1/OrderController.php` | Custom verb = sub-resource: `OrderCancellationController@store` |
| Form Request | `app/Http/Requests/Api/V1/Orders/StoreOrderRequest.php` | `{Verb}{Noun}Request`, verbs from the controller method |
| Resource | `app/Http/Resources/Api/V1/OrderResource.php` | Versioned. Inertia props use their own unversioned resources |
| Action, DTO, policy | `app/Actions/Orders/`, `app/Data/Orders/`, `app/Policies/` | Shared by web and every API version |

## Routes

```php
// routes/api.php: the index of every API file (bootstrap/app.php adds the /api prefix and "api" group)
Route::prefix('v1')->name('api.v1.')->group(function (): void {
    require __DIR__.'/api/v1/public.php'; // unauthenticated: token issuance only

    Route::middleware('auth:sanctum')->group(function (): void {
        require __DIR__.'/api/v1/orders.php';
        require __DIR__.'/api/v1/tokens.php';
    });
});

// routes/api/v1/orders.php
Route::apiResource('orders', OrderController::class)->only(['index', 'store', 'show']);
Route::post('orders/{order}/cancellation', [OrderCancellationController::class, 'store'])
    ->name('orders.cancellation.store');
Route::post('orders/{order}/payment', [OrderPaymentController::class, 'store'])
    ->middleware(['abilities:orders:write', 'idempotent'])
    ->name('orders.payment.store');
```

Explicit `require` lines (the index reads as a table of contents). Domain files sit inside
`auth:sanctum`; only `public.php` is outside and allow-listed in the route-coverage test
([secure-coding](../secure-coding/references/stack-laravel.md#snippets)). Nested resources use
`->scopeBindings()`; the policy still authorizes.

## Canonical endpoint

```php
#[FailOnUnknownFields]
class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Order::class);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return CreateOrderData::rules(); // shared with the web edge, see the requests reference
    }

    public function toData(): CreateOrderData
    {
        return CreateOrderData::fromValidated($this->safe());
    }
}

class OrderController extends Controller
{
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = CreateOrder::run($request->user(), $request->toData());

        return OrderResource::make($order)->response()->setStatusCode(201)
            ->header('Location', route('api.v1.orders.show', $order));
    }

    #[Authorize('view', 'order')]
    public function show(#[CurrentUser] User $user, Order $order): OrderResource
    {
        return OrderResource::make(ShowOrder::run($user, $order));
    }
}
```

`setStatusCode(201)` is explicit so the generated docs say 201.

## Decisions

| Topic | Rule | Details |
| --- | --- | --- |
| Versioning | URI major version; additive changes only within it; breaking changes open `v2` folders (actions stay shared) | [setup](references/setup-auth-versioning.md#versioning-and-deprecation) |
| Auth | Sanctum tokens with abilities and an expiry; the Inertia app keeps session auth | [setup](references/setup-auth-versioning.md#sanctum-tokens) |
| Rate limits | `throttleApi()` on every route; named limiters for login, exports, search | [setup](references/setup-auth-versioning.md#bootstrap-and-rate-limits) |
| Errors | Laravel's JSON shape plus a stable `code` per domain error; 404s never name the model | [errors](references/errors-and-idempotency.md) |
| Idempotency | Money-moving POSTs require `Idempotency-Key` | [idempotency](references/errors-and-idempotency.md#idempotency-keys) |
| Pagination | Every list paginates; `per_page` capped | [resources](references/requests-and-resources.md#collections-and-pagination) |
| Filtering, sorting | `filter[status]`, `sort=-placed_at`, `include=items`, allow-listed in the Form Request | [filtering](references/requests-and-resources.md#filtering-sorting-includes) |
| Response style | Plain `JsonResource` with `data`; `JsonApiResource` only for a version declared JSON:API | [JSON:API](references/requests-and-resources.md#jsonapiresource-when) |
| Docs | Scramble reads Form Requests and Resources; annotate only what it cannot infer | [docs](references/testing-and-docs.md#api-docs-with-scramble) |

## Pitfalls

- `install:api` writes a closure route returning the whole user model; replace it.
- Action routes cannot use Form Requests and are invisible to Scramble: API endpoints are controllers.
- Without `Accept: application/json` clients get redirects or HTML; the `PreferJsonForApi`
  middleware fixes it. Normalize 404s so they don't name the model.

## Checklist

- [ ] Route in `routes/api/v1/{domain}.php`, required from `routes/api.php`, named `api.v1.…`, inside `auth:sanctum` unless public.
- [ ] Controller method: Form Request (or `#[Authorize]`) → one `Action::run()` → Resource.
- [ ] Resource: explicit fields, `public_id` as the ID, `whenLoaded()` relations, minor units + currency, UTC ISO 8601.
- [ ] Lists paginate with a capped `per_page`; filters, sorts, includes allow-listed; query-count test.
- [ ] Tests cover 401, 403 or 404, 422, the happy path, and idempotent replay on money POSTs.

## References

- [references/setup-auth-versioning.md](references/setup-auth-versioning.md): setup, rate limiters, Sanctum, CORS, versioning, webhooks.
- [references/requests-and-resources.md](references/requests-and-resources.md): Form Requests, DTOs, resources, pagination, filtering.
- [references/errors-and-idempotency.md](references/errors-and-idempotency.md): error contract, idempotency keys.
- [references/testing-and-docs.md](references/testing-and-docs.md): API tests, Scramble.
- `templates/EnsureIdempotency.php`: the idempotency middleware.
