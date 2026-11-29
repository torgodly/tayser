<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * The store application's pages keep their history entries encrypted (`EncryptHistory`), and every save rotates the
 * key. Browser Back to an earlier step can then not reuse the old snapshot: Inertia asks the server again, so the step
 * shows what is saved now (QA MW0-10: a saved branch list looked empty after Back). It also keeps passport data out of
 * readable browser history.
 */
class RefreshHistoryAfterWrites
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethodSafe()) {
            Inertia::clearHistory();
        }

        return $next($request);
    }
}
