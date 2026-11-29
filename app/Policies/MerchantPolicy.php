<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Portal;
use App\Models\Merchant;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Stores as Tayser sees them (A-3.0, A-3.2): the list and the details drawer for Tayser staff with
 * the merchants permission; a store's own staff see their store; banks and other stores get 404.
 * Rate and suspension changes are authorized by their approval handlers.
 */
class MerchantPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isActive() && $actor->portal() === Portal::Admin && $actor->hasPermissionTo(AdminPermission::MerchantsView);
    }

    public function view(User $actor, Merchant $merchant): Response
    {
        if ($actor->portal() === Portal::Merchant && $actor->belongsToOrganization($merchant)) {
            return $actor->isActive() ? Response::allow() : Response::deny();
        }

        if ($actor->portal() !== Portal::Admin) {
            return Response::denyAsNotFound();
        }

        return $this->viewAny($actor) ? Response::allow() : Response::deny();
    }
}
