<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Models\Branch;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\User;
use App\Policies\Concerns\ScopesCatalogActors;
use App\Settings\OperationsSettings;
use Illuminate\Auth\Access\Response;

/**
 * Orders (MW-3, A-5): merchant staff see their own store's orders, branch-bound staff only their
 * branch (the seller sees their branch, MW-1.0); owners and branch managers answer and prepare
 * them, and so do sellers while the operations setting `sellers_respond_to_orders` is on (MW-3.2,
 * ADR 0006 «Operations settings»). Tayser monitors every order but decides none (A-5.0 «تيسير تراقب وتصعّد، والمحل والمصرف
 * يقرروا»). Banks have no access, and another store's order does not exist (404).
 */
class OrderPolicy
{
    use ScopesCatalogActors;

    public function viewAny(User $actor, Merchant $merchant): Response
    {
        return $this->merchantStaff($actor, $merchant->id, MerchantPermission::OrdersView);
    }

    /**
     * Tayser's cross-merchant monitoring list (A-5.0).
     */
    public function monitor(User $actor): Response
    {
        return $this->tayserStaff($actor, AdminPermission::OrdersView);
    }

    public function view(User $actor, Order $order): Response
    {
        if ($this->isTayser($actor)) {
            return $this->tayserStaff($actor, AdminPermission::OrdersView);
        }

        return $this->atBranch($actor, $order, MerchantPermission::OrdersView);
    }

    /**
     * Whether the actor answers the store's orders at all: the orders page's `can.respond`.
     */
    public function respondAny(User $actor, Merchant $merchant): Response
    {
        return $this->merchantStaff($actor, $merchant->id, $this->respondPermission($actor));
    }

    /**
     * Accept, reject, prepare, mark ready, transfer or resume an order.
     */
    public function respond(User $actor, Order $order): Response
    {
        return $this->atBranch($actor, $order, $this->respondPermission($actor));
    }

    /**
     * The merchant's net and Tayser's share on an order; hidden from sellers (MW-3.1 «البائع»).
     */
    public function viewFinancials(User $actor, Order $order): Response
    {
        if ($this->isTayser($actor)) {
            return $this->tayserStaff($actor, AdminPermission::OrdersView);
        }

        return $this->atBranch($actor, $order, MerchantPermission::OrdersViewFinancials);
    }

    /**
     * Manual or automatic acceptance for a branch (MW-11.3).
     */
    public function configureAcceptance(User $actor, Branch $branch): Response
    {
        return $this->branchStaff($actor, $branch, MerchantPermission::OrdersRespond);
    }

    /**
     * `orders.respond`, which owners and branch managers hold; a seller who may answer orders needs
     * only to see them.
     */
    private function respondPermission(User $actor): MerchantPermission
    {
        $sellerResponds = $actor->staffRole() === MerchantRole::Seller && app(OperationsSettings::class)->sellers_respond_to_orders;

        return $sellerResponds ? MerchantPermission::OrdersView : MerchantPermission::OrdersRespond;
    }

    private function atBranch(User $actor, Order $order, MerchantPermission $permission): Response
    {
        $staff = $this->merchantStaff($actor, $order->merchant_id, $permission);

        if ($staff->denied()) {
            return $staff;
        }

        return $actor->branch_id === null || $actor->branch_id === $order->branch_id ? Response::allow() : Response::denyAsNotFound();
    }
}
