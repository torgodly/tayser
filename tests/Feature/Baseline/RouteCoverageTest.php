<?php

declare(strict_types=1);

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

/**
 * Routes reachable without signing in, each on purpose: the chooser, locale switch, and every
 * portal's sign-in, code, reset and invitation steps (they run behind `guest` instead).
 */
function publicRouteNames(): array
{
    $perPortal = [
        'login', 'login.store', 'login.verify', 'login.verify.store', 'login.verify.resend',
        'password.request', 'password.request.store', 'password.code', 'password.code.verify',
        'password.code.resend', 'password.reset', 'password.update', 'invitations.show', 'invitations.accept',
    ];

    return [
        'home', 'locale.update', 'storage.local', 'storage.local.upload',
        ...collect(['merchant', 'bank', 'admin'])->crossJoin($perPortal)->map(fn (array $pair): string => implode('.', $pair))->all(),
    ];
}

/**
 * @return list<RouteDefinition>
 */
function applicationRoutes(): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->reject(fn (RouteDefinition $route): bool => $route->uri() === 'up' || str_starts_with($route->uri(), '_'))
        ->values()
        ->all();
}

it('protects every route unless it is explicitly public', function (): void {
    $unprotected = collect(applicationRoutes())
        ->reject(fn (RouteDefinition $route): bool => in_array($route->getName(), publicRouteNames(), true))
        ->reject(fn (RouteDefinition $route): bool => collect($route->gatherMiddleware())->contains(fn (mixed $middleware): bool => is_string($middleware)
            && (str_starts_with($middleware, 'auth') || str_starts_with($middleware, 'signed') || str_contains($middleware, 'Authenticate'))))
        ->map(fn (RouteDefinition $route): string => implode('|', $route->methods()).' '.$route->uri())
        ->values()
        ->all();

    expect($unprotected)->toBe([]);
});

it('puts every portal page behind its portal guard', function (): void {
    $unguarded = collect(applicationRoutes())
        ->filter(fn (RouteDefinition $route): bool => preg_match('#^(merchant|bank|admin)(/|$)#', $route->uri()) === 1)
        ->reject(fn (RouteDefinition $route): bool => in_array($route->getName(), publicRouteNames(), true) || str_ends_with((string) $route->getName(), '.logout'))
        ->reject(fn (RouteDefinition $route): bool => in_array('portal:'.explode('/', $route->uri())[0], $route->gatherMiddleware(), true))
        ->map(fn (RouteDefinition $route): string => $route->uri())
        ->values()
        ->all();

    expect($unguarded)->toBe([]);
});

it('keeps public portal steps for guests only', function (): void {
    $notGuest = collect(applicationRoutes())
        ->filter(fn (RouteDefinition $route): bool => in_array($route->getName(), publicRouteNames(), true) && preg_match('#^(merchant|bank|admin)/#', $route->uri()) === 1)
        ->reject(fn (RouteDefinition $route): bool => in_array('guest', $route->gatherMiddleware(), true))
        ->map(fn (RouteDefinition $route): string => $route->uri())
        ->values()
        ->all();

    expect($notGuest)->toBe([]);
});

it('rate-limits every route', function (): void {
    $unthrottled = collect(applicationRoutes())
        ->reject(fn (RouteDefinition $route): bool => in_array($route->getName(), ['storage.local', 'storage.local.upload'], true))
        ->reject(fn (RouteDefinition $route): bool => collect($route->gatherMiddleware())->contains(fn (mixed $middleware): bool => is_string($middleware)
            && (str_starts_with($middleware, 'throttle') || str_contains($middleware, 'ThrottleRequests'))
            || $middleware === 'web'))
        ->map(fn (RouteDefinition $route): string => $route->uri())
        ->values()
        ->all();

    expect($unthrottled)->toBe([])
        ->and(app(Kernel::class)->getMiddlewareGroups()['web'])->toContain('Illuminate\Routing\Middleware\ThrottleRequests:web');
});

it('adds a tighter limiter to every sign-in, code and invitation submission', function (): void {
    $sensitive = collect(applicationRoutes())
        ->filter(fn (RouteDefinition $route): bool => preg_match('/\.(login\.store|verify\.store|verify\.resend|request\.store|code\.verify|code\.resend|invitations\.(show|accept))$/', (string) $route->getName()) === 1);

    expect($sensitive)->toHaveCount(24)
        ->and($sensitive->reject(fn (RouteDefinition $route): bool => collect($route->gatherMiddleware())
            ->contains(fn (mixed $middleware): bool => is_string($middleware) && str_starts_with($middleware, 'throttle:')))->values()->all())
        ->toBe([]);
});

it('configures the documented limits', function (string $limiter, array $expected): void {
    $request = Request::create('/', 'POST', ['phone' => '0912345678']);
    $request->setLaravelSession(app('session.store'));
    $limits = Arr::wrap(RateLimiter::limiter($limiter)($request));

    expect(array_map(fn (Limit $limit): array => [$limit->maxAttempts, $limit->decaySeconds], $limits))->toBe($expected);
})->with([
    'web' => ['web', [[300, 60]]],
    'login' => ['login', [[10, 60], [30, 60]]],
    'otp-verify' => ['otp-verify', [[10, 60], [30, 60]]],
    'otp-send' => ['otp-send', [[3, 60], [10, 3600], [10, 3600]]],
    'invitations' => ['invitations', [[10, 60]]],
    'keep-alive' => ['keep-alive', [[4, 60]]],
    'governance' => ['governance', [[20, 60]]],
]);

it('keys per-number limits on the normalized number (M1)', function (): void {
    $limiter = RateLimiter::limiter('login');
    $key = fn (string $phone): string => Arr::wrap($limiter(Request::create('/', 'POST', ['phone' => $phone])))[0]->key;

    expect($key('0912345678'))->toBe($key('+218 91 234 5678'))
        ->and($key('091-234-5678'))->toBe($key('218912345678'));
});
