<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Models\Branch;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\User;
use App\Policies\Concerns\ScopesCatalogActors;
use App\Settings\OperationsSettings;
use App\Settings\PlatformSettings;
use Illuminate\Auth\Access\Response;

/**
 * Products (MW-2): every merchant role reads its store's products; owners and branch managers
 * add and edit them; stock is changed per branch, branch-bound staff only at their own branch.
 * The Tayser moderation team reads every product and hides or restores reported ones (A-6.1).
 * Sellers see the store's prices only while the operations setting `sellers_see_product_prices`
 * is on (ADR 0006 «Operations settings»).
 */
class ProductPolicy
{
    use ScopesCatalogActors;

    public function viewAny(User $actor, Merchant $merchant): Response
    {
        return $this->merchantStaff($actor, $merchant->id, MerchantPermission::ProductsView);
    }

    public function view(User $actor, Product $product): Response
    {
        if ($this->isTayser($actor)) {
            return $this->tayserStaff($actor, AdminPermission::CatalogModerate);
        }

        return $this->merchantStaff($actor, $product->merchant_id, MerchantPermission::ProductsView);
    }

    /**
     * The store's product and bundle prices on MW-2: every role that reads the products, except a
     * seller while the owner's setting hides prices from sellers.
     */
    public function viewPrices(User $actor, Merchant $merchant): Response
    {
        $staff = $this->merchantStaff($actor, $merchant->id, MerchantPermission::ProductsView);

        if ($staff->denied()) {
            return $staff;
        }

        $hidden = $actor->staffRole() === MerchantRole::Seller && ! app(OperationsSettings::class)->sellers_see_product_prices;

        return $hidden ? Response::deny() : Response::allow();
    }

    public function create(User $actor, Merchant $merchant): Response
    {
        return $this->merchantStaff($actor, $merchant->id, MerchantPermission::ProductsManage);
    }

    public function update(User $actor, Product $product): Response
    {
        return $this->merchantStaff($actor, $product->merchant_id, MerchantPermission::ProductsManage);
    }

    public function manageStock(User $actor, Product $product, Branch $branch): Response
    {
        if ($branch->merchant_id !== $product->merchant_id) {
            return Response::denyAsNotFound();
        }

        return $this->branchStaff($actor, $branch, MerchantPermission::StockManage);
    }

    public function moderate(User $actor, Product $product): Response
    {
        return $this->tayserStaff($actor, AdminPermission::CatalogModerate);
    }

    /**
     * Images of a product customers can see are public; any other product's images only reach
     * the staff who may view the product.
     */
    public function viewImages(?User $viewer, Product $product): Response
    {
        $visible = Product::query()->whereKey($product->id)
            ->visibleToCustomers(app(PlatformSettings::class)->cash_purchase_mode)
            ->exists();

        if ($visible) {
            return Response::allow();
        }

        return $viewer === null ? Response::denyAsNotFound() : $this->view($viewer, $product);
    }
}
