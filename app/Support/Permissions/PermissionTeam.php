<?php

declare(strict_types=1);

namespace App\Support\Permissions;

use Closure;

/**
 * Runs code with spatie/laravel-permission scoped to one team (an organization id), then
 * restores the previous team, so a check for one user never leaks into another's.
 */
final class PermissionTeam
{
    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     * @return TResult
     */
    public static function using(?int $teamId, Closure $callback): mixed
    {
        $previous = getPermissionsTeamId();
        setPermissionsTeamId($teamId);

        try {
            return $callback();
        } finally {
            setPermissionsTeamId($previous);
        }
    }
}
