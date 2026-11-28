<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Identity\IssueOtpChallenge;
use App\Enums\Identity\OtpPurpose;
use App\Http\Auth\PendingSignIn;
use App\Http\Controllers\Controller;
use App\Http\Portals\PortalContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Sends a new new-device code for the pending sign-in (45 seconds after the previous one).
 */
class ResendDeviceCodeController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $portal = PortalContext::of($request);
        $pending = PendingSignIn::find($request->session(), $portal);

        if ($pending === null) {
            return redirect()->route($portal->route('login'));
        }

        $challenge = IssueOtpChallenge::run($pending->user->phone, OtpPurpose::NewDeviceSignIn, $pending->user->preferredLocale());
        $pending->withChallenge($challenge)->store($request->session());

        return back()->with('status', 'code_resent');
    }
}
