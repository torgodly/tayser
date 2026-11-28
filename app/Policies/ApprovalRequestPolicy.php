<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Governance\ApprovalType;
use App\Models\ApprovalRequest;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Maker-checker permissions: proposing needs the type's request permission, deciding needs
 * its approve permission, and only the requester may withdraw. Requests of another
 * organization do not exist for the actor (404).
 */
class ApprovalRequestPolicy
{
    public function create(User $actor, ApprovalType $type): bool
    {
        return $actor->isActive() && $actor->hasPermissionTo($type->handler()->requestPermission());
    }

    public function decide(User $actor, ApprovalRequest $request): Response
    {
        if (! $actor->belongsToOrganization($request->organization)) {
            return Response::denyAsNotFound();
        }

        return $actor->isActive() && $actor->hasPermissionTo($request->type->handler()->approvePermission())
            ? Response::allow()
            : Response::deny();
    }

    public function cancel(User $actor, ApprovalRequest $request): Response
    {
        if (! $actor->belongsToOrganization($request->organization)) {
            return Response::denyAsNotFound();
        }

        return $actor->isActive() && $actor->id === $request->requested_by_id ? Response::allow() : Response::deny();
    }
}
