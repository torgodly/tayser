<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Governance\ApprovalAbility;
use App\Enums\Governance\ApprovalType;
use App\Models\ApprovalRequest;
use App\Models\User;
use App\Support\Governance\ApprovalPayload;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * Maker-checker access. Who may propose or decide is the type handler's decision (it can look at
 * the subject and at amounts in the payload); this policy adds what holds for every type: the
 * actor is active, deciders belong to the approver organization, only the requester withdraws,
 * and a request outside the actor's organizations does not exist for them (404).
 */
class ApprovalRequestPolicy
{
    public function create(User $actor, ApprovalType $type, ?Model $subject, ApprovalPayload $payload): bool
    {
        return $actor->isActive() && $type->handler()->authorize(ApprovalAbility::Request, $actor, $subject, $payload);
    }

    public function decide(User $actor, ApprovalRequest $request): Response
    {
        if (! $actor->belongsToOrganization($request->approverOrganization)) {
            return $actor->belongsToOrganization($request->organization) ? Response::deny() : Response::denyAsNotFound();
        }

        $handler = $request->type->handler();

        return $actor->isActive() && $handler->authorize(ApprovalAbility::Decide, $actor, $request->subject, $request->proposedChange())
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
