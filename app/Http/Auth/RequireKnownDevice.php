<?php

declare(strict_types=1);

namespace App\Http\Auth;

use App\Actions\Identity\StartDeviceChallenge;
use App\Data\Identity\StaffCredentials;
use App\Http\Portals\PortalContext;
use Closure;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;
use LogicException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fortify sign-in pipe 2: a trusted device signs straight in; any other device gets an SMS
 * code and goes to the code page (ADR 0003 §5).
 */
final readonly class RequireKnownDevice
{
    public function __construct(private StaffSession $session) {}

    /**
     * @param  Closure(Request): (Response|Responsable)  $next
     */
    public function handle(Request $request, Closure $next): Response|Responsable
    {
        $credentials = $request->attributes->get(AttemptStaffSignIn::CREDENTIALS_ATTRIBUTE);

        if (! $credentials instanceof StaffCredentials) {
            throw new LogicException('RequireKnownDevice must run after AttemptStaffSignIn.');
        }

        $user = $credentials->user;
        $portal = PortalContext::of($request);

        if ($credentials->device !== null) {
            $this->session->start($request, $user, $credentials->device);

            return $next($request);
        }

        $challenge = StartDeviceChallenge::run($user);
        (new PendingSignIn($user, $portal, $challenge))->store($request->session());

        return redirect()->route($portal->route('login.verify'));
    }
}
