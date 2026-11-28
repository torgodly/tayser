<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Identity\RequestPasswordReset;
use App\Enums\Identity\ResetCodeRequest;
use App\Http\Auth\PendingPasswordReset;
use App\Http\Controllers\Controller;
use App\Http\Portals\PortalContext;
use App\Http\Requests\Auth\PhoneRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Starts a password reset: texts a code when the number is an active account of this portal,
 * and shows the same code page either way.
 */
class ForgotPasswordController extends Controller
{
    public function store(PhoneRequest $request): RedirectResponse
    {
        $portal = PortalContext::of($request);
        $dispatch = RequestPasswordReset::run($portal, $request->phone(), ResetCodeRequest::Form);
        PendingPasswordReset::start($request->session(), $portal, $request->phone(), $dispatch);

        return redirect()->route($portal->route('password.code'));
    }
}
