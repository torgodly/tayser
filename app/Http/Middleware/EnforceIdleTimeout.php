<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Portals\PortalContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends a signed-in session after the portal's idle timeout (merchant 30, bank and admin
 * 15 minutes) and remembers the page, so the user returns to it after signing in again.
 * Unsaved form input is kept client-side (resources/js/hooks/use-form-draft.ts).
 */
class EnforceIdleTimeout
{
    private const string KEY = 'auth.last_activity_at';

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $portal = PortalContext::of($request);
        $lastActivity = $request->session()->get(self::KEY);

        if (is_int($lastActivity) && now()->getTimestamp() - $lastActivity > $portal->idleTimeoutMinutes() * 60) {
            $intended = $request->isMethod('GET') && ! $request->header('X-Inertia-Partial-Data')
                ? $request->fullUrl()
                : url()->previous();

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->put('url.intended', $intended);

            return redirect()->route($portal->route('login'))->with('status', 'session_expired');
        }

        self::touch($request);

        return $next($request);
    }

    public static function touch(Request $request): void
    {
        $request->session()->put(self::KEY, now()->getTimestamp());
    }
}
