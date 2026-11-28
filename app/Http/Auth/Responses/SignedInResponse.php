<?php

declare(strict_types=1);

namespace App\Http\Auth\Responses;

use App\Http\Portals\PortalContext;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * After sign-in, returns the user to the page they were on when the session ended, but only
 * inside the same portal; otherwise to the portal home.
 */
final class SignedInResponse implements LoginResponse
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        return redirect()->to(self::destination($request));
    }

    public static function destination(Request $request): string
    {
        $portal = PortalContext::of($request);
        $home = route($portal->route('dashboard'));
        $intended = $request->session()->pull('url.intended');

        if (! is_string($intended)) {
            return $home;
        }

        $path = '/'.ltrim((string) parse_url($intended, PHP_URL_PATH), '/');
        $sameHost = parse_url($intended, PHP_URL_HOST) === null || parse_url($intended, PHP_URL_HOST) === $request->getHost();
        $samePortal = $path === "/{$portal->value}" || str_starts_with($path, "/{$portal->value}/");

        return $sameHost && $samePortal ? $intended : $home;
    }
}
