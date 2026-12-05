<?php

declare(strict_types=1);

use App\Enums\Identity\Portal;
use App\Exceptions\DomainRefusal;
use App\Http\Errors\RenderErrorPage;
use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\CaptureAuditContext;
use App\Http\Middleware\EnforceIdleTimeout;
use App\Http\Middleware\EnsurePortalAccess;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\SetPortalContext;
use App\Models\MerchantApplication;
use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Middleware\ValidatePostSize;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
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

        // Checked after the session starts, so an oversize upload can come back as a field error (QA MW0-3).
        $middleware->remove(ValidatePostSize::class);

        $middleware->web(append: [
            ValidatePostSize::class,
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

        // A throttled Inertia request comes back to the page with an inline, translated error naming the wait, never
        // the framework's English 429 page in Inertia's modal (QA MW0-4). Other clients keep the plain 429.
        $exceptions->render(function (ThrottleRequestsException $throttled, Request $request): ?Response {
            if (! $request->header('X-Inertia') || $request->isMethod('GET')) {
                return null;
            }

            SetLocale::apply($request);
            $seconds = max(1, (int) ($throttled->getHeaders()['Retry-After'] ?? 60));
            $message = $seconds < 60
                ? trans_choice('auth.throttled_seconds', $seconds)
                : trans_choice('auth.throttled_minutes', (int) ceil($seconds / 60));

            return back()->withErrors(['throttle' => $message])->withInput($request->except(['password', 'password_confirmation', 'code', 'file']));
        });

        // An upload above the server's post limit is a field error on the page, not a raw 413 (QA MW0-3).
        $exceptions->render(function (PostTooLargeException $tooLarge, Request $request): ?Response {
            if (! $request->header('X-Inertia') || ! $request->hasSession()) {
                return null;
            }

            SetLocale::apply($request);

            return back()->withErrors(['file' => __('auth.too_large', ['size' => (int) floor(MerchantApplication::DOCUMENT_MAX_KILOBYTES / 1024)])]);
        });

        // Every domain refusal (OrderRefusal, CatalogRefusal, OnboardingRefused, OtpInvalid…) is an expected business
        // answer, not a fault: it is rendered below (or answered 409 by its own screen) and never logged as an error.
        $exceptions->dontReport([DomainRefusal::class]);

        // Expected business refusals become field errors: back with errors on web, 422 for JSON.
        $exceptions->render(function (DomainRefusal $refusal, Request $request): Response {
            $errors = [$refusal->field() => [$refusal->userMessage()]];

            return $request->expectsJson()
                ? response()->json(['message' => $refusal->userMessage(), 'errors' => $errors], 422)
                : back()->withErrors($errors)->withInput($request->except(['password', 'password_confirmation', 'code']))
                    ->with($refusal->status() === null ? [] : ['status' => $refusal->status()]);
        });

        // A 403, 404, 419, 429, 500 or 503 page is the app's translated error page inside the portal shell (QA MW4 M4).
        Inertia::handleExceptionsUsing(new RenderErrorPage);
    })->create();
