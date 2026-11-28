<?php

declare(strict_types=1);

namespace App\Policies\Concerns;

use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Enums\Organizations\OrganizationType;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * The two kinds of catalog actor: merchant staff, scoped to their store (and their branch for
 * stock), and the Tayser team. Records of another store do not exist for merchant staff (404).
 */
trait ScopesCatalogActors
{
    protected function worksFor(User $actor, int $merchantId): bool
    {
        return $actor->organization_type === OrganizationType::Merchant->value && $actor->organization_id === $merchantId;
    }

    protected function isTayser(User $actor): bool
    {
        return $actor->organization_type === OrganizationType::Tayser->value;
    }

    protected function merchantStaff(User $actor, int $merchantId, MerchantPermission $permission): Response
    {
        if (! $this->worksFor($actor, $merchantId)) {
            return Response::denyAsNotFound();
        }

        return $actor->isActive() && $actor->hasPermissionTo($permission) ? Response::allow() : Response::deny();
    }

    protected function tayserStaff(User $actor, AdminPermission $permission): Response
    {
        if (! $this->isTayser($actor)) {
            return Response::deny();
        }

        return $actor->isActive() && $actor->hasPermissionTo($permission) ? Response::allow() : Response::deny();
    }

    /**
     * Stock of a branch: staff of its store holding the permission, and branch-bound staff only
     * at their own branch.
     */
    protected function branchStaff(User $actor, Branch $branch, MerchantPermission $permission): Response
    {
        $staff = $this->merchantStaff($actor, $branch->merchant_id, $permission);

        if ($staff->denied()) {
            return $staff;
        }

        return $actor->branch_id === null || $actor->branch_id === $branch->id ? Response::allow() : Response::denyAsNotFound();
    }
}
