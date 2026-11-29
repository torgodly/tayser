<?php

declare(strict_types=1);

namespace App\Http\Auth;

use App\Actions\Identity\AuthenticateStaff;
use App\Exceptions\DomainRefusal;
use App\Http\Portals\PortalContext;
use Closure;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fortify sign-in pipe 1: checks phone and password for the route's portal, recognizing a trusted browser.
 */
final class AttemptStaffSignIn
{
    public const string CREDENTIALS_ATTRIBUTE = 'staff_credentials';

    /**
     * @param  Closure(Request): (Response|Responsable)  $next
     */
    public function handle(Request $request, Closure $next): Response|Responsable
    {
        $deviceToken = $request->cookie(StaffSession::DEVICE_COOKIE);

        try {
            $credentials = AuthenticateStaff::run(
                PortalContext::of($request),
                $request->string('phone')->toString(),
                $request->string('password')->toString(),
                is_string($deviceToken) ? $deviceToken : null,
            );
        } catch (DomainRefusal $refusal) {
            // A refusal with its own screen (the locked account) says so to the sign-in page.
            if ($refusal->status() !== null) {
                $request->session()->flash('status', $refusal->status());
            }

            throw ValidationException::withMessages([$refusal->field() => $refusal->userMessage()]);
        }

        $request->attributes->set(self::CREDENTIALS_ATTRIBUTE, $credentials);

        return $next($request);
    }
}
