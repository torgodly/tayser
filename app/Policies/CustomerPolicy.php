<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Permissions\BankPermission;
use App\Enums\Identity\Portal;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Customers belong to their bank: its staff see and manage them; Tayser monitors every bank's
 * customers but never decides (ADR 0003 §6); merchants have no access at all. Outside those, a
 * customer does not exist for the actor (404).
 */
class CustomerPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isActive() && match ($actor->portal()) {
            Portal::Bank => $actor->hasPermissionTo(BankPermission::CustomersView),
            Portal::Admin => $actor->hasPermissionTo(AdminPermission::CustomersView),
            Portal::Merchant => false,
        };
    }

    public function view(User $actor, Customer $customer): Response
    {
        if (! $this->isOwnBank($actor, $customer) && $actor->portal() !== Portal::Admin) {
            return Response::denyAsNotFound();
        }

        return $this->viewAny($actor) ? Response::allow() : Response::deny();
    }

    public function suspend(User $actor, Customer $customer): Response
    {
        return $this->bankAbility($actor, $customer, BankPermission::CustomersSuspend);
    }

    public function reinstate(User $actor, Customer $customer): Response
    {
        return $this->bankAbility($actor, $customer, BankPermission::CustomersSuspend);
    }

    public function decideSalaryUpdate(User $actor, Customer $customer): Response
    {
        return $this->bankAbility($actor, $customer, BankPermission::SalaryUpdatesApprove);
    }

    /**
     * A decision only the customer's own bank takes: Tayser sees the customer but is refused.
     */
    private function bankAbility(User $actor, Customer $customer, BankPermission $permission): Response
    {
        if ($actor->portal() === Portal::Admin) {
            return Response::deny();
        }

        if (! $this->isOwnBank($actor, $customer)) {
            return Response::denyAsNotFound();
        }

        return $actor->isActive() && $actor->hasPermissionTo($permission) ? Response::allow() : Response::deny();
    }

    private function isOwnBank(User $actor, Customer $customer): bool
    {
        return $actor->portal() === Portal::Bank && $customer->bank_id !== null && $actor->organization_id === $customer->bank_id;
    }
}
