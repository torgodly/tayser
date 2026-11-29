<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Permissions\BankPermission;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Models\Bank;
use App\Models\Merchant;
use App\Models\MerchantTransfer;
use App\Models\User;
use App\Policies\Concerns\ScopesBankActors;
use App\Policies\Concerns\ScopesCatalogActors;
use Illuminate\Auth\Access\Response;

/**
 * Monthly transfers to merchants (B-6.1, MW-6.3): the bank's collection staff execute and confirm
 * their own bank's transfers; the store's finance (the owner, merchant-web.md §1.1) sees its own;
 * Tayser's finance team watches read-only. Anyone else gets 404.
 */
class MerchantTransferPolicy
{
    use ScopesBankActors, ScopesCatalogActors;

    public function viewBank(User $actor, Bank $bank): Response
    {
        if ($this->isTayser($actor)) {
            return $this->tayserStaff($actor, AdminPermission::FinanceManage);
        }

        return $this->bankStaff($actor, $bank->id, BankPermission::TransfersManage);
    }

    public function viewMerchant(User $actor, Merchant $merchant): Response
    {
        if ($this->isTayser($actor)) {
            return $this->tayserStaff($actor, AdminPermission::FinanceManage);
        }

        return $this->merchantStaff($actor, $merchant->id, MerchantPermission::FinanceView);
    }

    public function view(User $actor, MerchantTransfer $transfer): Response
    {
        return match (true) {
            $this->isTayser($actor) => $this->tayserStaff($actor, AdminPermission::FinanceManage),
            $this->worksFor($actor, $transfer->merchant_id) => $this->merchantStaff($actor, $transfer->merchant_id, MerchantPermission::FinanceView),
            default => $this->bankStaff($actor, $transfer->bank_id, BankPermission::TransfersManage),
        };
    }

    public function execute(User $actor, MerchantTransfer $transfer): Response
    {
        return $this->isTayser($actor) || $this->worksFor($actor, $transfer->merchant_id)
            ? Response::deny()
            : $this->bankStaff($actor, $transfer->bank_id, BankPermission::TransfersManage);
    }
}
