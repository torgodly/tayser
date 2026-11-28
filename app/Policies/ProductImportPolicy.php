<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permissions\MerchantPermission;
use App\Models\Branch;
use App\Models\ProductImport;
use App\Models\User;
use App\Policies\Concerns\ScopesCatalogActors;
use Illuminate\Auth\Access\Response;

/**
 * Excel imports (MW-2.3) create and edit products and set a branch's quantities, so they need
 * both the product and the stock permission at that branch.
 */
class ProductImportPolicy
{
    use ScopesCatalogActors;

    public function create(User $actor, Branch $branch): Response
    {
        $products = $this->merchantStaff($actor, $branch->merchant_id, MerchantPermission::ProductsManage);

        return $products->denied() ? $products : $this->branchStaff($actor, $branch, MerchantPermission::StockManage);
    }

    public function view(User $actor, ProductImport $import): Response
    {
        return $this->branchStaff($actor, $import->branch, MerchantPermission::ProductsManage);
    }
}
