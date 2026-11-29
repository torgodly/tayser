<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Models\Branch;
use App\Models\Driver;
use App\Models\Merchant;
use App\Models\User;
use App\Policies\Concerns\ScopesCatalogActors;
use Illuminate\Auth\Access\Response;

/**
 * The driver registry (MW-4.4): owners and branch managers add, edit, suspend and reactivate
 * drivers, a branch manager only for their branch (cash differences: CashCollectionPolicy).
 * Tayser reads it; everyone else is refused, and another store's driver does not exist (404).
 */
class DriverPolicy
{
    use ScopesCatalogActors;

    public function viewAny(User $actor, Merchant $merchant): Response
    {
        if ($this->isTayser($actor)) {
            return $this->tayserStaff($actor, AdminPermission::OrdersView);
        }

        return $this->merchantStaff($actor, $merchant->id, MerchantPermission::DriversManage);
    }

    public function view(User $actor, Driver $driver): Response
    {
        if ($this->isTayser($actor)) {
            return $this->tayserStaff($actor, AdminPermission::OrdersView);
        }

        return $this->manage($actor, $driver);
    }

    public function create(User $actor, Branch $branch): Response
    {
        return $this->branchStaff($actor, $branch, MerchantPermission::DriversManage);
    }

    /**
     * Edit, suspend or reactivate the driver.
     */
    public function update(User $actor, Driver $driver): Response
    {
        return $this->manage($actor, $driver);
    }

    private function manage(User $actor, Driver $driver): Response
    {
        $staff = $this->merchantStaff($actor, $driver->merchant_id, MerchantPermission::DriversManage);

        if ($staff->denied()) {
            return $staff;
        }

        return $actor->branch_id === null || $actor->branch_id === $driver->branch_id ? Response::allow() : Response::denyAsNotFound();
    }
}
