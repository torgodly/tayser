<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\Identity\Portal;
use App\Http\Portals\PortalContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `portal.context:merchant` marks every route of a portal group, signed in or not.
 */
class SetPortalContext
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $portal): Response
    {
        PortalContext::set($request, Portal::from($portal));

        return $next($request);
    }
}
