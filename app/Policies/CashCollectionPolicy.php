<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permissions\MerchantPermission;
use App\Models\CashCollection;
use App\Models\User;
use App\Policies\Concerns\ScopesCatalogActors;
use Illuminate\Auth\Access\Response;

/**
 * Cash a driver hands to the branch (MW-4.3, GS6-05): the staff who hand orders over confirm the
 * amount received; owners and branch managers settle a difference recorded against the driver
 * (MW-4.4). Branch-bound staff act only at the order's branch, another store's cash does not
 * exist (404), and Tayser decides nothing here.
 */
class CashCollectionPolicy
{
    use ScopesCatalogActors;

    public function confirm(User $actor, CashCollection $collection): Response
    {
        return $this->atBranch($actor, $collection, MerchantPermission::FulfilmentHandover);
    }

    public function settle(User $actor, CashCollection $collection): Response
    {
        return $this->atBranch($actor, $collection, MerchantPermission::DriversManage);
    }

    private function atBranch(User $actor, CashCollection $collection, MerchantPermission $permission): Response
    {
        $staff = $this->merchantStaff($actor, $collection->merchant_id, $permission);

        if ($staff->denied()) {
            return $staff;
        }

        return $actor->branch_id === null || $actor->branch_id === $collection->branch_id ? Response::allow() : Response::denyAsNotFound();
    }
}
