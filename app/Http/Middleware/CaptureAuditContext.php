<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Audit\AuditContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Captures IP address and user agent once per request for the audit log.
 */
class CaptureAuditContext
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        AuditContext::capture($request);

        return $next($request);
    }
}
