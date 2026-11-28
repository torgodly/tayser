<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Who may invite and suspend staff: active users with their portal's manage-users permission,
 * inside their own organization, and branch-scoped managers only inside their own branch.
 */
class UserPolicy
{
    public function invite(User $actor): bool
    {
        return $actor->isActive() && $actor->hasPermissionTo($actor->portal()->manageUsersPermission());
    }

    public function suspend(User $actor, User $target): Response
    {
        if (! $target->belongsToOrganization($actor->organization)) {
            return Response::denyAsNotFound();
        }

        if (! $this->invite($actor)) {
            return Response::deny();
        }

        return $actor->branch_id === null || $actor->branch_id === $target->branch_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
