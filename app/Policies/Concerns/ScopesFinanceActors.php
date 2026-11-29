<?php

declare(strict_types=1);

namespace App\Policies\Concerns;

use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Enums\Organizations\OrganizationType;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * The two kinds of share-billing actor: the store's own finance staff (the owner, ADR 0006) and
 * Tayser finance. Another store's records, and every record for a bank, do not exist (404).
 */
trait ScopesFinanceActors
{
    /**
     * Read access shared by the store's finance staff and Tayser finance.
     */
    protected function eitherSide(User $actor, int $merchantId, MerchantPermission $merchantPermission, AdminPermission $adminPermission): Response
    {
        return $this->isTayser($actor) ? $this->tayser($actor, $adminPermission) : $this->store($actor, $merchantId, $merchantPermission);
    }

    /**
     * A step only the store's owner takes; Tayser staff may see the record but are refused.
     */
    protected function store(User $actor, int $merchantId, MerchantPermission $permission): Response
    {
        if ($this->isTayser($actor)) {
            return Response::deny();
        }

        if ($actor->organization_type !== OrganizationType::Merchant->value || $actor->organization_id !== $merchantId) {
            return Response::denyAsNotFound();
        }

        return $this->holds($actor, $permission);
    }

    /**
     * A step only Tayser finance takes; the store's staff are refused, everyone else gets 404.
     */
    protected function tayser(User $actor, AdminPermission $permission, ?int $merchantId = null): Response
    {
        if (! $this->isTayser($actor)) {
            $ownStore = $merchantId !== null && $actor->organization_type === OrganizationType::Merchant->value && $actor->organization_id === $merchantId;

            return $ownStore ? Response::deny() : Response::denyAsNotFound();
        }

        return $this->holds($actor, $permission);
    }

    private function isTayser(User $actor): bool
    {
        return $actor->organization_type === OrganizationType::Tayser->value;
    }

    private function holds(User $actor, MerchantPermission|AdminPermission $permission): Response
    {
        return $actor->isActive() && $actor->hasPermissionTo($permission) ? Response::allow() : Response::deny();
    }
}
