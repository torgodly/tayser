# API setup, auth, rate limits, versioning

Contents: [Enabling the API](#enabling-the-api) · [Bootstrap and rate limits](#bootstrap-and-rate-limits) ·
[Sanctum tokens](#sanctum-tokens) · [CORS](#cors) · [Versioning and deprecation](#versioning-and-deprecation) ·
[Webhooks](#incoming-webhooks)


## Enabling the API

A new Laravel 11+ app has no `routes/api.php`. `php artisan install:api` creates it, adds
`api: __DIR__.'/../routes/api.php'` to `withRouting()` in `bootstrap/app.php`, runs
`composer require laravel/sanctum:^4.0`, and publishes the `personal_access_tokens` migration.

This runs as the an owner proposal items `laravel-api-setup` and `laravel-api-docs` (one owner
approval for Sanctum and Scramble); the steps below are what those items do.

1. Propose Sanctum through `package-first` (catalog row "API tokens"). The owner approves first.
2. `php artisan install:api --without-migration-prompt`, then `php artisan migrate`.
   If PHPStan analyses `config/` (the baseline does), the published `config/sanctum.php` fails
   level 7: `explode()` gets `bool|string`, because `env()` turns "true"/"false" into booleans.
   Convert it in the published file: `explode(',', (string) env('SANCTUM_STATEFUL_DOMAINS', …))`,
   then re-run `phpstan analyse`.
3. Add `use HasApiTokens;` (`Laravel\Sanctum\HasApiTokens`) to `User`.
4. Replace the generated stub (a closure that returns the whole user model) with the index below
   and the split files from the SKILL.
5. Wire `bootstrap/app.php` and the limiters (next section), then add the first test.

`withRouting(api: [...])` also accepts an array of files, each loaded with the same prefix and
group. The kit uses one index file instead, so the version prefix, route-name prefix and auth
group are declared once:

```php
// routes/api.php
Route::prefix('v1')->name('api.v1.')->group(function (): void {
    require __DIR__.'/api/v1/public.php';

    Route::middleware('auth:sanctum')->group(function (): void {
        require __DIR__.'/api/v1/orders.php';
        require __DIR__.'/api/v1/tokens.php';
    });
});
```

`php artisan route:cache` works with this layout.

## Bootstrap and rate limits

```php
// bootstrap/app.php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->prepend(PreferJsonForApi::class); // global: runs before routing
    $middleware->throttleApi();                     // adds throttle:api to the api group
    $middleware->alias([
        'abilities' => CheckAbilities::class,      // Laravel\Sanctum\Http\Middleware
        'ability' => CheckForAnyAbility::class,
        'idempotent' => EnsureIdempotency::class,  // from the laravel-api template, when needed
    ]);
})
->withExceptions(function (Exceptions $exceptions): void {
    // the 404 normalization from errors-and-idempotency.md
})

// app/Http/Middleware/PreferJsonForApi.php
/** Makes every api/* request expect JSON, so auth, validation and errors answer in JSON without an Accept header. */
class PreferJsonForApi
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('api/*')) {
            $request->headers->set('Accept', 'application/json');
        }

        return $next($request);
    }
}
```

Why a global middleware: clients and tools often omit `Accept: application/json`. Without it,
`expectsJson()` is false, so a guest call tries to redirect to `login` (a 500 when that route is
missing), validation redirects with 302, domain exceptions redirect back, and the Inertia
error-page hook (a `respondUsing` callback that sees every rendered error) answers an API 404 with
HTML. All five were reproduced, and this one class fixed all five, including unknown `/api/…`
URLs (global middleware runs before route matching). It replaces per-case checks such as
`shouldRenderJsonWhen()` and `redirectGuestsTo()`.

```php
// app/Providers/AppServiceProvider.php → boot()
RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(60)
    ->by($request->user()?->getAuthIdentifier() ?? $request->ip()));

RateLimiter::for('api-tokens', fn (Request $request): Limit => Limit::perMinute(5)
    ->by(Str::lower((string) $request->input('email')).'|'.$request->ip()));
```

- `throttleApi()` without a defined `api` limiter fails every API request with
  `MissingRateLimiterException`. Laravel 11+ ships no `api` limiter.
- Expensive endpoints (exports, search, report generation) get their own named limiter and
  `->middleware('throttle:exports')`. Login and OTP limits follow
  [authentication-and-sessions](../../secure-coding/references/authentication-and-sessions.md).
- 429 responses carry `Retry-After`; successful ones carry `X-RateLimit-Limit` and
  `X-RateLimit-Remaining`. Production uses a shared cache store (Redis or database);
  `throttleApi(redis: true)` switches to the Redis-optimized middleware.

## Sanctum tokens

Mobile apps and partners authenticate with personal access tokens. The Inertia app keeps
session auth and never calls `/api`.

```php
/** Issues a scoped, expiring API token to a user who proves their password. */
class IssueApiToken
{
    use AsAction;

    /** @param list<string> $abilities */
    public function handle(string $email, #[\SensitiveParameter] string $password, string $deviceName, array $abilities): NewAccessToken
    {
        $user = User::query()->where('email', $email)->first();

        if ($user === null || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        return $user->createToken($deviceName, $abilities, now()->addDays(30));
    }
}

// TokenController@store: Form Request (email, password, device_name) → IssueApiToken::run(...)
return response()->json(['data' => [
    'token' => $token->plainTextToken,
    'expires_at' => $token->accessToken->expires_at?->toIso8601ZuluString(),
]], 201);

// TokenController@destroy (DELETE tokens/current): RevokeApiToken::run($user) → $user->currentAccessToken()->delete()
```

| Concern | Do |
| --- | --- |
| Issuing | `POST /api/v1/tokens` in `public.php` with `throttle:api-tokens`. Show the plain token once; only its hash is stored |
| Expiry | Pass `expiresAt` to `createToken()` and set `expiration` (minutes) in `config/sanctum.php`; the default `null` never expires. Schedule `Schedule::command('sanctum:prune-expired --hours=24')->daily();` |
| Abilities | Name them `{resource}:{read\|write}`. Coarse checks on route groups (`abilities:orders:write`, all required; `ability:a,b`, any); per-record checks stay in policies |
| Policy + ability | Keep `tokenCan()` out of policies that web routes share: under the `web` guard there is no token, so it returns `false` (`HasApiTokens::tokenCan`). Abilities gate API route groups; policies decide per record |
| Revoking | Logout deletes the current token; a password change deletes all of them (`$user->tokens()->delete()`) |
| Secret scanning | Set `SANCTUM_TOKEN_PREFIX` (e.g. `myapp_`) so leaked tokens are recognizable |
| 2FA, passkeys | Fortify owns them. A token endpoint for 2FA users needs a second step: Tier 2, load `secure-coding` |
| Tests | `Sanctum::actingAs($user, ['orders:write'])`; a real token flow test uses `withToken($plain)` |

A separate first-party SPA on the same top-level domain would use `$middleware->statefulApi()`
and cookies instead of tokens. In an Inertia app this never applies.

## CORS

`config/cors.php` (publish with `php artisan config:publish cors`) defaults to `paths: ['api/*',
'sanctum/csrf-cookie']` and `allowed_origins: ['*']`. Native mobile apps ignore CORS. List the
browser origins that really call the API, or none. Policy:
[browser-security](../../secure-coding/references/browser-security.md).

## Versioning and deprecation

| Change | Same version? |
| --- | --- |
| New endpoint, new optional field, new response field, new enum value clients were told to tolerate | Yes |
| Removing or renaming a field, changing a type or meaning, tightening validation, new required input | No: new major version |

A new major version copies only what changes: `routes/api/v2/*.php` required from a `v2` group in
`routes/api.php`, plus `Api\V2` controllers, requests and resources. Actions, DTOs, policies and
models stay shared; versioning is an edge concern. When v2 ships, mark v1:

```php
/** Announces that an API version is deprecated (RFC 9745) and when it stops working (RFC 8594). */
class MarkApiDeprecated
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next, string $deprecatedOn, string $sunsetOn): Response
    {
        $response = $next($request);
        $response->headers->set('Deprecation', '@'.CarbonImmutable::parse($deprecatedOn, 'UTC')->getTimestamp());
        $response->headers->set('Sunset', CarbonImmutable::parse($sunsetOn, 'UTC')->toRfc7231String());

        return $response;
    }
}

// alias 'deprecated' in bootstrap/app.php, then in routes/api.php:
Route::prefix('v1')->name('api.v1.')->middleware('deprecated:2027-01-01,2027-07-01')->group(/* … */);
```

Output: `Deprecation: @1798761600` and `Sunset: Thu, 01 Jul 2027 00:00:00 GMT`. The
sunset date must not be earlier than the deprecation date. Record both dates and the client
communication plan in an ADR.

## Incoming webhooks

Providers dictate the payload, so webhooks are unversioned: `routes/api/webhooks.php`, required
outside the `auth:sanctum` group and allow-listed in the route-coverage test. Verify the
signature before anything else, store the event, answer 2xx fast, and process it in a queued,
idempotent action keyed by the provider's event ID. Package and rules: catalog
`spatie/laravel-webhook-client`; [financial-integrity](../../secure-coding/references/financial-integrity.md)
for payment providers.
