<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Permissions\BankPermission;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Enums\Identity\Portal;
use App\Models\LimitIncreaseRequest;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Limit increases (MW8, B-4, ADR 0003 §6). Merchant staff who sell ask, remind and withdraw for
 * their store, branch-bound staff only at their own branch. The customer's bank decides once the
 * customer consented; above the officer's ratio only a manager does. Tayser watches and never
 * decides. Outside those, a request does not exist for the actor (404).
 */
class LimitIncreaseRequestPolicy
{
    public function create(User $actor): bool
    {
        return $actor->isActive() && $actor->portal() === Portal::Merchant && $actor->hasPermissionTo(MerchantPermission::LimitRequestsCreate);
    }

    public function viewAny(User $actor): bool
    {
        return $actor->isActive() && match ($actor->portal()) {
            Portal::Merchant => $actor->hasPermissionTo(MerchantPermission::LimitRequestsCreate),
            Portal::Bank => $actor->hasPermissionTo(BankPermission::LimitsDecide),
            Portal::Admin => $actor->hasPermissionTo(AdminPermission::CustomersView),
        };
    }

    /**
     * The store's list and KPIs (MW-8.0).
     */
    public function viewStoreRequests(User $actor): bool
    {
        return $actor->portal() === Portal::Merchant && $this->viewAny($actor);
    }

    /**
     * The bank's queue (B-4.0), which Tayser may watch across banks.
     */
    public function viewBankQueue(User $actor): bool
    {
        return $actor->portal() !== Portal::Merchant && $this->viewAny($actor);
    }

    public function view(User $actor, LimitIncreaseRequest $request): Response
    {
        $visible = match ($actor->portal()) {
            Portal::Merchant => $this->isOwnStore($actor, $request),
            Portal::Bank => $this->isOwnBank($actor, $request),
            Portal::Admin => true,
        };

        if (! $visible) {
            return Response::denyAsNotFound();
        }

        return $this->viewAny($actor) ? Response::allow() : Response::deny();
    }

    /**
     * Texting the customer again and withdrawing (MW-8.2): the store's own selling staff.
     */
    public function follow(User $actor, LimitIncreaseRequest $request): Response
    {
        if (! $this->isOwnStore($actor, $request)) {
            return $actor->portal() === Portal::Admin ? Response::deny() : Response::denyAsNotFound();
        }

        return $this->create($actor) ? Response::allow() : Response::deny();
    }

    /**
     * Approving within the officer's ratio, recommending above it, or rejecting (B-4.1).
     */
    public function decide(User $actor, LimitIncreaseRequest $request): Response
    {
        return $this->bankAbility($actor, $request, BankPermission::LimitsDecide);
    }

    /**
     * The second approval above the officer's ratio (B-4.2): bank managers only.
     */
    public function decideAboveOfficer(User $actor, LimitIncreaseRequest $request): Response
    {
        return $this->bankAbility($actor, $request, BankPermission::LimitsDecideAboveOfficer);
    }

    private function bankAbility(User $actor, LimitIncreaseRequest $request, BankPermission $permission): Response
    {
        if ($actor->portal() === Portal::Admin) {
            return Response::deny();
        }

        if (! $this->isOwnBank($actor, $request)) {
            return Response::denyAsNotFound();
        }

        return $actor->isActive() && $actor->hasPermissionTo($permission) ? Response::allow() : Response::deny();
    }

    private function isOwnStore(User $actor, LimitIncreaseRequest $request): bool
    {
        return $actor->portal() === Portal::Merchant
            && $actor->organization_id === $request->merchant_id
            && ($actor->branch_id === null || $actor->branch_id === $request->branch_id);
    }

    private function isOwnBank(User $actor, LimitIncreaseRequest $request): bool
    {
        return $actor->portal() === Portal::Bank && $actor->organization_id === $request->bank_id && $request->reachedBank();
    }
}
