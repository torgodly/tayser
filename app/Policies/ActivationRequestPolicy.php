<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Permissions\BankPermission;
use App\Enums\Identity\Portal;
use App\Models\ActivationRequest;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Activation is a bank decision (ADR 0003 §6): the bank's activation officers review, claim and
 * decide their own requests, the manager assigns them; Tayser can only watch; merchants and other
 * banks never see a request (404).
 */
class ActivationRequestPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isActive() && match ($actor->portal()) {
            Portal::Bank => $actor->hasPermissionTo(BankPermission::ActivationsReview),
            Portal::Admin => $actor->hasPermissionTo(AdminPermission::CustomersView),
            Portal::Merchant => false,
        };
    }

    public function view(User $actor, ActivationRequest $request): Response
    {
        if (! $this->isOwnBank($actor, $request) && $actor->portal() !== Portal::Admin) {
            return Response::denyAsNotFound();
        }

        return $this->viewAny($actor) ? Response::allow() : Response::deny();
    }

    /**
     * Taking an unassigned request (or one already the actor's).
     */
    public function claim(User $actor, ActivationRequest $request): Response
    {
        return $this->bankAbility($actor, $request, BankPermission::ActivationsReview);
    }

    /**
     * Distributing requests to officers (B-2.0 «توزيع الطلبات»), including overdue escalations.
     */
    public function assign(User $actor, ActivationRequest $request): Response
    {
        return $this->bankAbility($actor, $request, BankPermission::ActivationsAssign);
    }

    /**
     * Activating, rejecting or asking for a document: only the officer the request is assigned to;
     * a colleague sees it read-only (B2-08).
     */
    public function decide(User $actor, ActivationRequest $request): Response
    {
        $allowed = $this->bankAbility($actor, $request, BankPermission::ActivationsReview);

        if ($allowed->denied()) {
            return $allowed;
        }

        return $request->isAssignedTo($actor) ? Response::allow() : Response::deny(__('activation.refusals.assigned_to_colleague'));
    }

    private function bankAbility(User $actor, ActivationRequest $request, BankPermission $permission): Response
    {
        if ($actor->portal() === Portal::Admin) {
            return Response::deny();
        }

        if (! $this->isOwnBank($actor, $request)) {
            return Response::denyAsNotFound();
        }

        return $actor->isActive() && $actor->hasPermissionTo($permission) ? Response::allow() : Response::deny();
    }

    private function isOwnBank(User $actor, ActivationRequest $request): bool
    {
        return $actor->portal() === Portal::Bank && $actor->organization_id === $request->bank_id;
    }
}
