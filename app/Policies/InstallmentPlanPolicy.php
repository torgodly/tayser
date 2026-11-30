<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Permissions\BankPermission;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Models\Bank;
use App\Models\InstallmentPlan;
use App\Models\Merchant;
use App\Models\User;
use App\Policies\Concerns\ScopesBankActors;
use App\Policies\Concerns\ScopesCatalogActors;
use Illuminate\Auth\Access\Response;

/**
 * Installment plans (MW-6.0, MW-6.2, B-5): the store's finance sees its own plans (never the
 * customer's salary or limit), branch-bound staff only their branch's; the deducting bank's
 * collection and customer staff see theirs; Tayser monitors plans read-only (admin-web.md §1.1
 * «orders & plans (monitor)»). Anyone else gets 404.
 */
class InstallmentPlanPolicy
{
    use ScopesBankActors, ScopesCatalogActors;

    public function viewMerchant(User $actor, Merchant $merchant): Response
    {
        if ($this->isTayser($actor)) {
            return $this->tayserStaff($actor, AdminPermission::OrdersView);
        }

        return $this->merchantStaff($actor, $merchant->id, MerchantPermission::InstallmentsView);
    }

    /**
     * The home's «أقساط هذا الشهر» and «قسط لم يُخصم» (MW-1.0 4103:40202): the store's finance, and a branch manager
     * who sees money, for their own branch only (SummarizeHomeInstallments scopes it). Sellers see no money.
     */
    public function viewHomeSummary(User $actor, Merchant $merchant): Response
    {
        $finance = $this->merchantStaff($actor, $merchant->id, MerchantPermission::InstallmentsView);

        return $finance->allowed() || $actor->branch_id === null ? $finance : $this->merchantStaff($actor, $merchant->id, MerchantPermission::OrdersViewFinancials);
    }

    /**
     * Aging of the installments in arrears (R8.3) for the bank's or the store's own book.
     */
    public function viewArrears(User $actor, Bank|Merchant $organization): Response
    {
        return $organization instanceof Bank
            ? $this->bankStaff($actor, $organization->id, BankPermission::DeductionsManage, BankPermission::ReportsView)
            : $this->merchantStaff($actor, $organization->id, MerchantPermission::InstallmentsView);
    }

    public function view(User $actor, InstallmentPlan $plan): Response
    {
        if ($this->isTayser($actor)) {
            return $this->tayserStaff($actor, AdminPermission::OrdersView);
        }

        if (! $this->worksFor($actor, $plan->merchant_id)) {
            return $this->bankStaff($actor, $plan->bank_id, BankPermission::DeductionsManage, BankPermission::CustomersView);
        }

        $staff = $this->merchantStaff($actor, $plan->merchant_id, MerchantPermission::InstallmentsView);

        return $staff->denied() || $actor->branch_id === null || $actor->branch_id === $plan->order->branch_id ? $staff : Response::denyAsNotFound();
    }
}
