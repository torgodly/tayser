<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Models\Branch;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\User;
use App\Policies\Concerns\ScopesCatalogActors;
use Illuminate\Auth\Access\Response;

/**
 * Handover and delivery (MW-1.4, MW-4): staff holding the handover permission (owner, branch
 * manager and seller) enter pickup codes, assign drivers and record outcomes; branch-bound staff
 * only at their own branch. Tayser sees the board and details read-only (A-5.1); banks have no
 * access, and another store's order does not exist (404).
 */
class DeliveryPolicy
{
    use ScopesCatalogActors;

    public function viewBoard(User $actor, Merchant $merchant): Response
    {
        if ($this->isTayser($actor)) {
            return $this->tayserStaff($actor, AdminPermission::OrdersView);
        }

        return $this->merchantStaff($actor, $merchant->id, MerchantPermission::FulfilmentHandover);
    }

    /**
     * The delivery details of an order, with its timeline (MW-4.1).
     */
    public function viewOrder(User $actor, Order $order): Response
    {
        if ($this->isTayser($actor)) {
            return $this->tayserStaff($actor, AdminPermission::OrdersView);
        }

        return $this->fulfil($actor, $order);
    }

    /**
     * Enter a pickup code at a branch (MW-1.4, from any page).
     */
    public function handOverAt(User $actor, Branch $branch): Response
    {
        return $this->branchStaff($actor, $branch, MerchantPermission::FulfilmentHandover);
    }

    /**
     * Assign a driver, send the order out, record a failure or reschedule (MW-4.1, MW-4.2).
     */
    public function fulfil(User $actor, Order $order): Response
    {
        $staff = $this->merchantStaff($actor, $order->merchant_id, MerchantPermission::FulfilmentHandover);

        if ($staff->denied()) {
            return $staff;
        }

        return $actor->branch_id === null || $actor->branch_id === $order->branch_id ? Response::allow() : Response::denyAsNotFound();
    }
}
