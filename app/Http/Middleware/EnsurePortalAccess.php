<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\Identity\Portal;
use App\Http\Portals\PortalContext;
use App\Models\User;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * `portal:merchant|bank|admin`: only active staff of that portal's organization type get in,
 * and permission checks for the request are scoped to the user's organization (ADR 0001 §2).
 */
class EnsurePortalAccess
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $portal): Response
    {
        $portal = Portal::from($portal);
        PortalContext::set($request, $portal);
        $user = $request->user();

        if (! $user instanceof User) {
            throw new AuthenticationException(redirectTo: route($portal->route('login')));
        }

        if (! $user->isActive()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw new AuthenticationException(redirectTo: route($portal->route('login')));
        }

        abort_if($user->portal() !== $portal, Response::HTTP_FORBIDDEN);

        setPermissionsTeamId($user->organization_id);

        return $next($request);
    }
}
