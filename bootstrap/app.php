<?php

declare(strict_types=1);

use App\Enums\Identity\Portal;
use App\Exceptions\DomainRefusal;
use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\CaptureAuditContext;
use App\Http\Middleware\EnforceIdleTimeout;
use App\Http\Middleware\EnsurePortalAccess;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\SetPortalContext;
use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            foreach (Portal::cases() as $portal) {
                Route::middleware('web')->group(base_path("routes/portals/{$portal->value}.php"));
            }
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustHosts();

        $middleware->web(append: [
            ThrottleRequests::using('web'),
            CaptureAuditContext::class,
            SetLocale::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            AddSecurityHeaders::class,
        ]);

        $middleware->alias([
            'portal' => EnsurePortalAccess::class,
            'portal.context' => SetPortalContext::class,
            'portal.idle' => EnforceIdleTimeout::class,
        ]);

        $middleware->redirectGuestsTo(fn (Request $request): string => route(
            Portal::tryFrom((string) $request->segment(1))?->route('login') ?? 'home',
        ));

        $middleware->redirectUsersTo(fn (Request $request): string => $request->user() instanceof User
            ? route($request->user()->portal()->route('dashboard'))
            : route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Expected business refusals become field errors: back with errors on web, 422 for JSON.
        $exceptions->render(function (DomainRefusal $refusal, Request $request): Response {
            $errors = [$refusal->field() => [$refusal->userMessage()]];

            return $request->expectsJson()
                ? response()->json(['message' => $refusal->userMessage(), 'errors' => $errors], 422)
                : back()->withErrors($errors)->withInput($request->except(['password', 'password_confirmation', 'code']))
                    ->with($refusal->status() === null ? [] : ['status' => $refusal->status()]);
        });
    })->create();
