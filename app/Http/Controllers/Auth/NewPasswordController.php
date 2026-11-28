<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Identity\ResetPassword;
use App\Http\Auth\PendingPasswordReset;
use App\Http\Controllers\Controller;
use App\Http\Portals\PortalContext;
use App\Http\Requests\Auth\NewPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The last reset step: choose a new password within 10 minutes of confirming the code.
 */
class NewPasswordController extends Controller
{
    public function edit(Request $request): Response|RedirectResponse
    {
        $portal = PortalContext::of($request);
        $pending = PendingPasswordReset::find($request->session(), $portal);

        if ($pending === null || ! $pending->isVerified()) {
            return redirect()->route($portal->route('password.request'));
        }

        return Inertia::render("{$portal->value}/auth/reset-password");
    }

    public function update(NewPasswordRequest $request): RedirectResponse
    {
        $portal = PortalContext::of($request);
        $pending = PendingPasswordReset::find($request->session(), $portal);
        $user = $pending?->isVerified() ? $pending->user() : null;

        if ($user === null) {
            return redirect()->route($portal->route('password.request'));
        }

        ResetPassword::run($user, $request->password());
        PendingPasswordReset::forget($request->session());

        return redirect()->route($portal->route('login'))->with('status', 'password_reset');
    }
}
