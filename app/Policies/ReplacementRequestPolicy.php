<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Models\Merchant;
use App\Models\ReplacementRequest;
use App\Models\User;
use App\Policies\Concerns\ScopesCatalogActors;
use Illuminate\Auth\Access\Response;

/**
 * Replacement requests (MW5, GS10): owners and branch managers of the store answer them, branch-bound staff only at
 * their branch; sellers have no access (merchant-web.md §1.1). Another store's request does not exist (404). Tayser
 * reads every request and its support arbitrates disputed and escalated ones (A-5.2, `admin.arbitration.decide`).
 * The customer acts through the customer actions, which check that the request is theirs.
 */
class ReplacementRequestPolicy
{
    use ScopesCatalogActors;

    public function viewAny(User $actor, Merchant $merchant): Response
    {
        return $this->merchantStaff($actor, $merchant->id, MerchantPermission::ReplacementsManage);
    }

    public function view(User $actor, ReplacementRequest $request): Response
    {
        if ($this->isTayser($actor)) {
            return $this->tayserStaff($actor, AdminPermission::OrdersView);
        }

        return $this->atBranch($actor, $request);
    }

    /**
     * Accept for inspection, record the product's arrival, reject, confirm or hand over the replacement, and attach
     * inspection photos to a dispute.
     */
    public function respond(User $actor, ReplacementRequest $request): Response
    {
        return $this->atBranch($actor, $request);
    }

    /**
     * Tayser's binding decision on a disputed or escalated request (A-5.2).
     */
    public function arbitrate(User $actor, ReplacementRequest $request): Response
    {
        return $this->tayserStaff($actor, AdminPermission::ArbitrationDecide);
    }

    private function atBranch(User $actor, ReplacementRequest $request): Response
    {
        $staff = $this->merchantStaff($actor, $request->merchant_id, MerchantPermission::ReplacementsManage);

        if ($staff->denied()) {
            return $staff;
        }

        return $actor->branch_id === null || $actor->branch_id === $request->branch_id ? Response::allow() : Response::denyAsNotFound();
    }
}
