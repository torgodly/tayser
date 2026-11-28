<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Identity\RequestPasswordReset;
use App\Http\Auth\PendingPasswordReset;
use App\Http\Controllers\Controller;
use App\Http\Portals\PortalContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Sends a new reset code for the reset in progress; answers the same for unknown numbers.
 */
class ResendPasswordResetCodeController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $portal = PortalContext::of($request);
        $pending = PendingPasswordReset::find($request->session(), $portal);

        if ($pending === null) {
            return redirect()->route($portal->route('password.request'));
        }

        $challenge = RequestPasswordReset::run($portal, $pending->phone()) ?? $pending->challenge();
        PendingPasswordReset::start($request->session(), $portal, $pending->phone(), $challenge);

        return back()->with('status', 'code_resent');
    }
}
