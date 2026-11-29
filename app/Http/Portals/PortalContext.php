<?php

declare(strict_types=1);

namespace App\Http\Portals;

use App\Enums\Identity\Portal;
use App\Models\Merchant;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request as HttpRequest;
use LogicException;
use Symfony\Component\HttpFoundation\Request;

/**
 * The portal a request belongs to, set by the `portal.context` middleware on every portal route.
 */
final class PortalContext
{
    public const string ATTRIBUTE = 'portal';

    public static function set(Request $request, Portal $portal): void
    {
        $request->attributes->set(self::ATTRIBUTE, $portal);
    }

    public static function of(Request $request): Portal
    {
        return self::find($request) ?? throw new LogicException('The route is outside a portal route group.');
    }

    /**
     * The signed-in staff user of a portal request (routes behind `auth` and `portal:*`).
     */
    public static function staff(HttpRequest $request): User
    {
        $user = $request->user();

        return $user instanceof User ? $user : throw new AuthenticationException;
    }

    /**
     * The signed-in merchant staff member and their store (merchant portal routes).
     *
     * @return array{0: User, 1: Merchant}
     */
    public static function merchantStaff(HttpRequest $request): array
    {
        $user = self::staff($request);
        $merchant = $user->organization;

        return $merchant instanceof Merchant ? [$user, $merchant] : throw new AuthenticationException;
    }

    public static function find(Request $request): ?Portal
    {
        $portal = $request->attributes->get(self::ATTRIBUTE);

        return $portal instanceof Portal ? $portal : null;
    }
}
