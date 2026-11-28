<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permissions\MerchantPermission;
use App\Models\Bundle;
use App\Models\Merchant;
use App\Models\User;
use App\Policies\Concerns\ScopesCatalogActors;
use Illuminate\Auth\Access\Response;

/**
 * Bundles (MW-2.4) follow products: every merchant role reads them, owners and branch managers
 * create, edit, stop and reactivate them.
 */
class BundlePolicy
{
    use ScopesCatalogActors;

    public function viewAny(User $actor, Merchant $merchant): Response
    {
        return $this->merchantStaff($actor, $merchant->id, MerchantPermission::ProductsView);
    }

    public function create(User $actor, Merchant $merchant): Response
    {
        return $this->merchantStaff($actor, $merchant->id, MerchantPermission::ProductsManage);
    }

    public function update(User $actor, Bundle $bundle): Response
    {
        return $this->merchantStaff($actor, $bundle->merchant_id, MerchantPermission::ProductsManage);
    }
}
