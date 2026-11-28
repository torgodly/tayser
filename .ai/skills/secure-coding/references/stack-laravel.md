# secure-coding: Laravel stack reference

Contents: [APIs per step](#apis-per-step) · [Production baseline](#production-baseline) ·
[Snippets](#snippets)

Laravel APIs for the `secure-coding` steps. Rules and rationale stay in the core skill
(`SKILL.md` and its references). This file adds only APIs, paths, and snippets.

## APIs per step

| Skill section | Laravel API |
|---|---|
| Authorization | Policies called from the action's `authorize()` or `Gate::forUser($actor)->authorize()` in `handle()` (skill `laravel-actions`). Return `Response::denyAsNotFound()` from a policy to answer 404. `->scopeBindings()` scopes a child to its parent; it does not authorize. Tenant scoping: a global scope plus policies; `withoutGlobalScopes()` in user-facing code is a red flag |
| Input | Validation in `rules()` or a Form Request; read only `$request->validated()`. `$fillable` on every model. `Model::shouldBeStrict(! app()->isProduction())` (includes `preventSilentlyDiscardingAttributes`). Sort allow-lists: `Rule::in([...])` then map to columns. Outbound: `Http::timeout()->connectTimeout()->withoutRedirecting()`. Uploads: `File::types([...])->max(...)` or `mimes` + `extensions` together, `store()` on a private disk, downloads via `Storage::temporaryUrl()` or an authorized route |
| Output | Blade `{{ }}`; `{!! !!}` only for sanitized HTML. Inertia props and `HandleInertiaRequests::share()` send explicit fields or resources, never whole models. CSRF: `PreventRequestForgery` (in the `web` group) accepts a valid token or same-origin `Sec-Fetch-Site`; exclude only signed webhooks via `->preventRequestForgery(except: [...])`. It is skipped in unit tests (`runningUnitTests()`), so tests cannot prove CSRF wiring. CSP nonce: `Vite::useCspNonce()` |
| History | Inertia history encryption for authenticated apps: `INERTIA_ENCRYPT_HISTORY=true` (config `inertia.history.encrypt`) or the `inertia.encrypt` middleware; `Inertia::clearHistory()` on logout (needs HTTPS: `crypto.subtle`) |
| Auth | Laravel Fortify for 2FA, passkeys, reset, verification (via the `package-first` catalog). `Password::defaults()` in `AppServiceProvider::boot()`. `HASH_DRIVER=argon2id`, or keep bcrypt with `BCRYPT_LIMIT=72` so long input fails loudly instead of being truncated. `RateLimiter::for()` + `throttle:` (Boost `laravel-best-practices/rules/security.md`). After login `$request->session()->regenerate()`; on logout `invalidate()` + `regenerateToken()`; `Auth::logoutOtherDevices($password)` after a password change (needs `AuthenticateSession`). Step-up: the `password.confirm` middleware |
| Data, secrets | `encrypted` cast + `$hidden` for restricted columns (`TEXT` columns). Key rotation: `APP_PREVIOUS_KEYS`. Encrypted env files: `php artisan env:encrypt` (key only in the deploy platform). `env()` only in `config/`. `#[\SensitiveParameter]` on methods that take secrets. Retention: `Prunable`/`MassPrunable` models + scheduled `model:prune`. Host header: `->trustHosts()`; proxies: `->trustProxies(at: [...])` |
| Money | `DB::transaction(fn () => ..., attempts: 3)`; `lockForUpdate()` inside it; atomic debit `Account::whereKey($id)->where('balance', '>=', $amount)->decrement('balance', $amount)` returns affected rows (assert 1). `Cache::lock()` for single-runner tasks; `ShouldBeUnique` jobs. Money math, wallet/ledger, webhook-signature, and audit-log packages come from the `package-first` catalog (owner approval) |
| Fail closed | One handler in `bootstrap/app.php` → `withExceptions()`; `APP_DEBUG=false` in production. `dontFlash` already excludes `password`, `password_confirmation`, `current_password` |
| Logging | Correlation: `Context::add()` / `Log::withContext()`. A dedicated `security` log channel in `config/logging.php`. Audit trail: a package from the catalog or an append-only table written by the action |
| Tests | Boost `testing-best-practices` (`rules/security.md`, `rules/endpoint-tests.md`), skill `laravel-pest-testing` (`arch()->preset()->security()`), snippets below |

## Production baseline

- `APP_DEBUG=false` and deploy with `composer install --no-dev`. With debug **on**, dev
  packages such as Boost register routes even when `APP_ENV=production` (seen:
  `POST _boost/browser-logs` without middleware). Snippet 4 guards this in CI.
- `->trustHosts()` in `bootstrap/app.php` (no argument = the `APP_URL` host and its
  subdomains; inactive in `local` and in tests). Add `subdomains: false` if none are used.
- `->trustProxies(at: [...])` with the real load-balancer addresses; avoid `'*'` unless the
  platform guarantees one trusted hop.
- `HASH_DRIVER=argon2id`. Switch before the first real user: with `HASH_VERIFY=true`, old
  bcrypt hashes are rejected after a switch.
- `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, `SESSION_SAME_SITE=lax` (`strict`
  for admin-only apps), short `SESSION_LIFETIME` for bank and admin apps.
- `INERTIA_ENCRYPT_HISTORY=true` for authenticated apps.
- Security headers middleware (snippet 1) registered in the `web` group.

`Password::defaults()` (pattern from the Laravel docs; `uncompromised()` calls the HIBP range
API, so enable it in production only):

```php
Password::defaults(function () {
    $rule = Password::min(15)->max(64); // min(8) only if MFA is always required

    return app()->isProduction() ? $rule->uncompromised() : $rule;
});
```

## Snippets

**1. Security headers + CSP (start report-only).** `app/Http/Middleware/AddSecurityHeaders.php`,
then `$middleware->web(append: [..., AddSecurityHeaders::class])`.

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class AddSecurityHeaders
{
    /**
     * Add baseline security headers and a nonce-based CSP to every web response.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        Vite::useCspNonce();

        $response = $next($request);

        $contentSecurityPolicy = implode('; ', [
            "script-src 'nonce-".Vite::cspNonce()."' 'strict-dynamic'",
            "object-src 'none'",
            "base-uri 'none'",
            "frame-ancestors 'none'",
            "form-action 'self'",
        ]);

        $response->headers->set('Content-Security-Policy-Report-Only', $contentSecurityPolicy);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $response->headers->set('X-Frame-Options', 'DENY');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=63072000; includeSubDomains');
        }

        return $response;
    }
}
```

Before enforcing (`Content-Security-Policy`): check pages under `npm run dev` (HMR) and
`npm run build` in a browser, add a `Reporting-Endpoints` header and a rate-limited report
route, and run the CSP Evaluator. A CSP package from the catalog is the alternative: pick one.

**2. Header test.**

```php
it('sends security headers on web pages', function () {
    $response = $this->get(route('home'))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('X-Frame-Options', 'DENY');

    expect($response->headers->get('Content-Security-Policy-Report-Only'))->toContain("'nonce-");
});
```

**3. Route coverage: every route is protected unless allow-listed.** Action routes are
included, because `gatherMiddleware()` returns the action's `getControllerMiddleware()`.

```php
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Route;

it('protects every route unless it is explicitly public', function () {
    $publicRouteNames = ['home', 'storage.local', 'storage.local.upload']; // API: add e.g. 'api.v1.tokens.store' and webhook routes
    $publicUris = ['up'];

    $unprotectedRoutes = collect(Route::getRoutes()->getRoutes())
        ->reject(fn (RouteDefinition $route): bool => in_array($route->getName(), $publicRouteNames, true)
            || in_array($route->uri(), $publicUris, true)
            || str_starts_with($route->uri(), '_'))
        ->reject(fn (RouteDefinition $route): bool => collect($route->gatherMiddleware())
            ->contains(fn (mixed $middleware): bool => is_string($middleware) && (
                str_starts_with($middleware, 'auth')
                || str_starts_with($middleware, 'signed')
                || str_contains($middleware, 'Authenticate')
            )))
        ->map(fn (RouteDefinition $route): string => implode('|', $route->methods()).' '.$route->uri())
        ->values()
        ->all();

    expect($unprotectedRoutes)->toBe([]);
});
```

`_`-prefixed URIs are local dev tooling (`_boost`, `_inertia`); snippet 4 guards production.
The `storage.local*` routes check signatures themselves.

**4. Dev routes absent in production (CI step).**

```bash
APP_ENV=production APP_DEBUG=false php artisan route:list --json \
  | grep -E '"uri":"_(boost|inertia)' && { echo "dev routes registered in production"; exit 1; } || true
```

**5. Zero-dependency CI greps.**

```bash
! grep -rnE 'guarded\s*=\s*\[\s*\]' app/                          # mass-assignment guard off
! grep -rn 'Model::unguard' app/                                    # seeders only
! grep -rn '{!!' resources/views/ --include='*.blade.php'           # raw Blade output: review each
! grep -rnE 'withoutMiddleware\(.*(Csrf|RequestForgery)' app/ routes/
```
