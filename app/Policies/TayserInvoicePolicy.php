<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Models\Merchant;
use App\Models\TayserInvoice;
use App\Models\User;
use App\Policies\Concerns\ScopesFinanceActors;
use Illuminate\Auth\Access\Response;

/**
 * Share invoices (MW-7.0/7.1, A-7.0/7.1): the store's owner (`merchant.finance.view`) and Tayser
 * finance (`admin.finance.manage`) read them; only Tayser finance sends reminders and works the
 * receivables queues. Other stores and banks get 404.
 */
class TayserInvoicePolicy
{
    use ScopesFinanceActors;

    public function viewAny(User $actor, Merchant $merchant): Response
    {
        return $this->eitherSide($actor, $merchant->id, MerchantPermission::FinanceView, AdminPermission::FinanceManage);
    }

    public function view(User $actor, TayserInvoice $invoice): Response
    {
        return $this->eitherSide($actor, $invoice->merchant_id, MerchantPermission::FinanceView, AdminPermission::FinanceManage);
    }

    /**
     * The store's profit and loss holds its cost prices, so only its own finance staff see it (MW-7.4).
     */
    public function viewProfitAndLoss(User $actor, Merchant $merchant): Response
    {
        return $this->store($actor, $merchant->id, MerchantPermission::FinanceView);
    }

    public function remind(User $actor, TayserInvoice $invoice): Response
    {
        return $this->tayser($actor, AdminPermission::FinanceManage, $invoice->merchant_id);
    }

    /**
     * Tayser's receivables, revenue and verification queues across every store (A-7.0, A-7.2).
     */
    public function manageReceivables(User $actor): Response
    {
        return $this->tayser($actor, AdminPermission::FinanceManage);
    }
}
