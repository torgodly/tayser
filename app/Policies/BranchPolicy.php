<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Enums\Identity\Portal;
use App\Models\Branch;
use App\Models\Merchant;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Branch settings (MW-11.1, MW-11.3). The owner adds, edits, opens, closes and removes branches; a
 * branch manager edits their own branch's hours, auto-reply and acceptance. Staff of other stores
 * and banks get 404; Tayser may look.
 */
class BranchPolicy
{
    public function viewAny(User $actor, Merchant $merchant): Response
    {
        if ($actor->portal() === Portal::Admin) {
            return $actor->isActive() && $actor->hasPermissionTo(AdminPermission::MerchantsView) ? Response::allow() : Response::deny();
        }

        return $actor->portal() === Portal::Merchant && $actor->belongsToOrganization($merchant) && $actor->isActive()
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function create(User $actor, Merchant $merchant): Response
    {
        if ($actor->portal() !== Portal::Merchant || ! $actor->belongsToOrganization($merchant)) {
            return Response::denyAsNotFound();
        }

        return $this->managesAllBranches($actor) ? Response::allow() : Response::deny();
    }

    public function update(User $actor, Branch $branch): Response
    {
        if (! $this->reaches($actor, $branch)) {
            return Response::denyAsNotFound();
        }

        return $actor->isActive() && $actor->hasPermissionTo(MerchantPermission::BranchesManage) ? Response::allow() : Response::deny();
    }

    /**
     * Opening, closing or removing a branch: the owner only.
     */
    public function manage(User $actor, Branch $branch): Response
    {
        if (! $this->reaches($actor, $branch)) {
            return Response::denyAsNotFound();
        }

        return $this->managesAllBranches($actor) ? Response::allow() : Response::deny();
    }

    private function reaches(User $actor, Branch $branch): bool
    {
        return $actor->portal() === Portal::Merchant
            && $actor->organization_id === $branch->merchant_id
            && ($actor->branch_id === null || $actor->branch_id === $branch->id);
    }

    private function managesAllBranches(User $actor): bool
    {
        return $actor->isActive() && $actor->branch_id === null && $actor->hasPermissionTo(MerchantPermission::BranchesManage);
    }
}
