<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permissions\MerchantPermission;
use App\Models\Branch;
use App\Models\Merchant;
use App\Models\SaleSession;
use App\Models\User;
use App\Policies\Concerns\ScopesCatalogActors;
use Illuminate\Auth\Access\Response;

/**
 * In-store sales (MW-1.2): staff who sell (sellers, branch managers, owners) start and manage
 * sessions at a branch, branch-bound staff only at their own branch. Tayser and banks have no
 * access; another store's session does not exist (404).
 */
class SaleSessionPolicy
{
    use ScopesCatalogActors;

    public function viewAny(User $actor, Merchant $merchant): Response
    {
        return $this->merchantStaff($actor, $merchant->id, MerchantPermission::SalesCreate);
    }

    public function create(User $actor, Branch $branch): Response
    {
        return $this->branchStaff($actor, $branch, MerchantPermission::SalesCreate);
    }

    public function manage(User $actor, SaleSession $session): Response
    {
        $staff = $this->merchantStaff($actor, $session->merchant_id, MerchantPermission::SalesCreate);

        if ($staff->denied()) {
            return $staff;
        }

        return $actor->branch_id === null || $actor->branch_id === $session->branch_id ? Response::allow() : Response::denyAsNotFound();
    }
}
