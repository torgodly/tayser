<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Enums\Organizations\MerchantStatus;
use App\Models\Bundle;
use App\Models\Merchant;
use App\Models\User;
use App\Policies\Concerns\ScopesCatalogActors;
use Illuminate\Auth\Access\Response;

/**
 * Bundles (MW-2.4) follow products: every merchant role reads them, owners and branch managers
 * create, edit, stop and reactivate them. Images of an active bundle of an active store are public
 * (the customer offers); any other bundle's images reach only the staff who may view it.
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

    public function view(User $actor, Bundle $bundle): Response
    {
        if ($this->isTayser($actor)) {
            return $this->tayserStaff($actor, AdminPermission::CatalogModerate);
        }

        return $this->merchantStaff($actor, $bundle->merchant_id, MerchantPermission::ProductsView);
    }

    public function viewImages(?User $viewer, Bundle $bundle): Response
    {
        if ($bundle->isActive() && $bundle->merchant()->where('status', MerchantStatus::Active)->exists()) {
            return Response::allow();
        }

        return $viewer === null ? Response::denyAsNotFound() : $this->view($viewer, $bundle);
    }
}
