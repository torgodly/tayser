# API errors and idempotency keys

Contents: [Error contract](#error-contract) · [Rendering](#rendering) · [Domain errors](#domain-errors) ·
[Idempotency keys](#idempotency-keys)

Each response below is the real body with `APP_DEBUG=false`.

## Error contract

The kit keeps Laravel's own JSON error shape and adds a stable `code` to every domain error.
That is the shape every built-in exception already produces, Sanctum and the throttle
middleware use it, and Scramble documents it without help. RFC 9457 Problem Details replaces
it only when an ADR says so (for example, a partner requires it); then one render callback
formats every `api/*` exception.

| Status | When | Body |
| --- | --- | --- |
| 401 | Missing, invalid or expired token | `{"message": "Unauthenticated."}` |
| 403 | Policy, `#[Authorize]` or token ability refuses | `{"message": "This action is unauthorized."}`, the policy's `Response::deny('…')` text, or `Invalid ability provided.` |
| 404 | Unknown route, unknown ID, or `Response::denyAsNotFound()` | `{"message": "Not found."}` (normalized, below) |
| 409 | Domain conflict (state, version) | `{"message": "This order can no longer be cancelled.", "code": "order_not_cancellable"}` |
| 422 | Validation | `{"message": "The selected currency is invalid. (and 1 more error)", "errors": {"currency": ["…"], "items": ["…"]}}` |
| 422 | Domain rule on well-formed input | `{"message": "…", "code": "insufficient_balance"}` |
| 429 | Rate limit | `{"message": "Too Many Attempts."}` plus `Retry-After` |
| 500 | Bug | `{"message": "Server Error"}`; never a trace in production (`APP_DEBUG=false`) |

- Clients branch on the HTTP status, then on `code`, never on the translated `message`.
- `code` values are snake_case, stable within an API version, and listed in the API docs.
- Messages are user-safe and translated (`__()`), in the locale of the request.

## Rendering

```php
// bootstrap/app.php → withExceptions()
$exceptions->render(fn (HttpExceptionInterface $exception, Request $request) => $request->is('api/*') && $exception->getStatusCode() === 404
    ? response()->json(['message' => __('Not found.')], 404)
    : null);
```

- JSON for every `api/*` response comes from the global `PreferJsonForApi` middleware
  ([setup](setup-auth-versioning.md#bootstrap-and-rate-limits)): with it, `expectsJson()` is true
  for API requests, so Laravel, domain exceptions and the Inertia error-page hook all choose JSON.
- Why the 404 callback: Laravel converts `ModelNotFoundException` into a 404 whose message is
  "No query results for model [App\Models\Order] 5", and renders that message even with debug
  off. It leaks class names and confirms IDs.
- `HttpExceptionInterface` also catches `Response::denyAsNotFound()`, which arrives as a plain
  `HttpException(404)`. Returning `null` falls through to Laravel's rendering for everything else.
- Log context and what never to log: [logging-and-alerting](../../secure-coding/references/logging-and-alerting.md).
  Exceptions add structured data through a `context()` method (Boost `rules/error-handling.md`).

## Domain errors

Named exceptions thrown by actions, in `app/Exceptions/{Domain}/`, each rendering itself for both
edges (the canonical class is in `laravel-actions`
[HTTP reference](../../laravel-actions/references/http-and-inertia.md#inertia-patterns)):

```php
public function render(Request $request): JsonResponse|RedirectResponse
{
    return $request->expectsJson()
        ? response()->json(['message' => $this->getMessage(), 'code' => 'order_not_cancellable'], 409)
        : back()->withErrors(['order' => $this->getMessage()]);
}
```

- `expectsJson()` is true for every `api/*` request once `PreferJsonForApi` is installed, so the
  same `render()` serves the Inertia edge (redirect back with errors) and the API (JSON).
- Controllers never catch domain exceptions. Tests assert the status and `code`.
- Scramble cannot infer domain errors. Document them with
  `#[Response(409, 'Order is not cancellable (code: order_not_cancellable)')]` on the method.

## Idempotency keys

Every money-moving POST (payments, refunds, transfers, payouts, top-ups) requires an
`Idempotency-Key` header. Two layers protect it:

1. **Business guard (always):** the action locks the row and checks state, and the database
   holds a unique business key. This makes a duplicate impossible even if the cache is flushed.
   Rules: [financial-integrity](../../secure-coding/references/financial-integrity.md).
2. **Replay middleware (this section):** the client gets the same 2xx response for a retry,
   instead of a 409 from layer 1.

Install: copy `.ai/skills/laravel-api/templates/EnsureIdempotency.php` to
`app/Http/Middleware/`, alias it `idempotent` in `bootstrap/app.php`, add it to the route
(`->middleware(['abilities:payments:write', 'idempotent'])`).

| Behaviour (IETF draft-ietf-httpapi-idempotency-key-header-08) | Response |
| --- | --- |
| Header missing or malformed (16–128 of `A-Za-z0-9_-`; a quoted structured-header string is accepted) | 400 `code: idempotency_key_missing` |
| Same key while the first request still runs | 409 `code: idempotency_request_in_progress` |
| Same key, same method, path and body after success | The stored status, body, `Content-Type`, `Location`, plus `Idempotent-Replayed: true` |
| Same key, different payload | 422 `code: idempotency_key_reused` |
| The first request failed (4xx or 5xx) | Nothing stored: a corrected retry with the same key runs again |

- Scope: user ID + route name + key, so keys never collide across users or endpoints. Replays
  are kept 24 hours; publish that expiry and the key format in the API docs.
- Needs a shared, lock-capable cache store in production (Redis, database, Memcached, DynamoDB),
  never `file` on several servers or `array`. The 30-second lock must exceed the endpoint's
  slowest run; money endpoints queue slow provider calls instead (`laravel-actions`).
- The tests to copy are in [testing-and-docs.md](testing-and-docs.md#idempotency-tests).
- A reused key with a different payload answers 422 (the IETF draft), not 409.
