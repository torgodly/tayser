<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Identity\TrustDevice;
use App\Actions\Identity\VerifyOtpChallenge;
use App\Http\Auth\PendingSignIn;
use App\Http\Auth\Responses\SignedInResponse;
use App\Http\Auth\StaffSession;
use App\Http\Controllers\Controller;
use App\Http\Portals\PortalContext;
use App\Http\Requests\Auth\OtpCodeRequest;
use App\Support\Phone\LibyanPhone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The new-device code step of sign-in: show the page, confirm the code (which trusts the
 * device and signs in). Session handling lives here; the rules live in actions.
 */
class DeviceChallengeController extends Controller
{
    public function __construct(private readonly StaffSession $session) {}

    public function show(Request $request): Response|RedirectResponse
    {
        $portal = PortalContext::of($request);
        $pending = PendingSignIn::find($request->session(), $portal);

        if ($pending === null) {
            return redirect()->route($portal->route('login'));
        }

        return Inertia::render("{$portal->value}/auth/verify-device", [
            'phone' => LibyanPhone::mask($pending->user->phone),
            'resend_in' => $pending->challenge->secondsUntilResend(now()),
        ]);
    }

    public function store(OtpCodeRequest $request): RedirectResponse
    {
        $portal = PortalContext::of($request);
        $pending = PendingSignIn::find($request->session(), $portal);

        if ($pending === null) {
            return redirect()->route($portal->route('login'));
        }

        VerifyOtpChallenge::run($pending->challenge, $request->code());

        $issued = TrustDevice::run($pending->user, (string) $request->userAgent(), $request->ip());
        $this->session->start($request, $pending->user, $issued->device);

        return redirect()->to(SignedInResponse::destination($request))->withCookie(cookie()->forever(
            StaffSession::DEVICE_COOKIE,
            $issued->token,
            secure: (bool) config('session.secure'),
            sameSite: 'lax',
        ));
    }
}
