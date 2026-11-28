<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Identity\VerifyAccountCode;
use App\Exceptions\Identity\AccountLocked;
use App\Exceptions\Identity\OtpExpired;
use App\Exceptions\Identity\OtpInvalid;
use App\Http\Auth\PendingPasswordReset;
use App\Http\Controllers\Controller;
use App\Http\Portals\PortalContext;
use App\Http\Requests\Auth\OtpCodeRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The reset code step: show the code page and confirm the code. Every number gets the same
 * pages and messages, registered or not.
 */
class PasswordResetCodeController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        $portal = PortalContext::of($request);
        $pending = PendingPasswordReset::find($request->session(), $portal);

        if ($pending === null) {
            return redirect()->route($portal->route('password.request'));
        }

        return Inertia::render("{$portal->value}/auth/reset-code", [
            'phone' => $pending->maskedPhone(),
            'resend_in' => $pending->secondsUntilResend(),
        ]);
    }

    public function store(OtpCodeRequest $request): RedirectResponse
    {
        $portal = PortalContext::of($request);
        $pending = PendingPasswordReset::find($request->session(), $portal);

        if ($pending === null) {
            return redirect()->route($portal->route('password.request'));
        }

        $challenge = $pending->challenge();

        if ($challenge === null) {
            $remaining = $pending->recordFailedAttempt($request->session());

            throw $remaining > 0 ? new OtpInvalid($remaining) : new OtpExpired;
        }

        try {
            VerifyAccountCode::run($pending->user() ?? throw new OtpExpired, $challenge, $request->code());
        } catch (AccountLocked $locked) {
            PendingPasswordReset::forget($request->session());

            return redirect()->route($portal->route('password.request'))->withErrors(['phone' => $locked->userMessage()]);
        }
        $pending->markVerified($request->session());

        return redirect()->route($portal->route('password.reset'));
    }
}
