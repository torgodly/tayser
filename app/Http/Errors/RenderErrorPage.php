<?php

declare(strict_types=1);

namespace App\Http\Errors;

use App\Enums\Identity\Portal;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetLocale;
use App\Http\Portals\PortalContext;
use Inertia\ExceptionResponse;

/**
 * The app's error pages (Inertia v3 custom exception handling): a 403, 404, 419, 429, 500 or 503 for a page request is
 * the translated, RTL `error` page, inside the signed-in member's portal shell (or the public frame for a guest),
 * instead of the framework's bare English page. JSON and API requests keep their JSON errors, and with APP_DEBUG on a
 * server error still shows the debug page. The page receives only the status code, never the exception.
 */
final class RenderErrorPage
{
    /** @var list<int> */
    public const array STATUSES = [403, 404, 419, 429, 500, 503];

    public function __invoke(ExceptionResponse $response): ?ExceptionResponse
    {
        $request = $response->request;
        $status = $response->statusCode();

        if (! in_array($status, self::STATUSES, true) || $request->is('api/*') || $request->expectsJson()) {
            return null;
        }

        if ($status >= 500 && config('app.debug') === true) {
            return null;
        }

        // A 404 before the portal's middleware ran (an unknown address, a missing record) still belongs to the portal
        // in its path; the shell is only shared when the signed-in user works in that portal.
        $portal = Portal::tryFrom((string) $request->segment(1));

        if (PortalContext::find($request) === null && $portal !== null) {
            PortalContext::set($request, $portal);
        }

        SetLocale::apply($request);

        return $response
            ->usingMiddleware(HandleInertiaRequests::class)
            ->render('error', ['status' => $status])
            ->withSharedData();
    }
}
