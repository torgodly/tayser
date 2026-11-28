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
 * Fortify sign-in pipe 1: checks phone and password for the route's portal.
 */
final class AttemptStaffSignIn
{
    public const string USER_ATTRIBUTE = 'staff_user';

    /**
     * @param  Closure(Request): (Response|Responsable)  $next
     */
    public function handle(Request $request, Closure $next): Response|Responsable
    {
        try {
            $user = AuthenticateStaff::run(
                PortalContext::of($request),
                $request->string('phone')->toString(),
                $request->string('password')->toString(),
            );
        } catch (DomainRefusal $refusal) {
            throw ValidationException::withMessages([$refusal->field() => $refusal->userMessage()]);
        }

        $request->attributes->set(self::USER_ATTRIBUTE, $user);

        return $next($request);
    }
}
