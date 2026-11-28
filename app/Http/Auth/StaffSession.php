<?php

declare(strict_types=1);

namespace App\Http\Auth;

use App\Actions\Identity\CompleteSignIn;
use App\Http\Middleware\EnforceIdleTimeout;
use App\Models\TrustedDevice;
use App\Models\User;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\Request;

/**
 * Starts a signed-in staff session once password and device are both confirmed: logs in,
 * rotates the session id, starts the idle clock, and records the sign-in.
 */
final readonly class StaffSession
{
    public const string DEVICE_COOKIE = 'tayser_device';

    public function __construct(private StatefulGuard $guard) {}

    public function start(Request $request, User $user, TrustedDevice $device): void
    {
        $this->guard->login($user);
        $request->session()->regenerate();
        PendingSignIn::forget($request->session());
        EnforceIdleTimeout::touch($request);

        CompleteSignIn::run($user, $device);
    }
}
