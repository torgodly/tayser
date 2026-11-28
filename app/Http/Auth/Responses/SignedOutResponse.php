<?php

declare(strict_types=1);

namespace App\Http\Auth\Responses;

use App\Http\Portals\PortalContext;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LogoutResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * After sign-out, back to the same portal's sign-in page.
 */
final class SignedOutResponse implements LogoutResponse
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        return redirect()->route(PortalContext::of($request)->route('login'));
    }
}
