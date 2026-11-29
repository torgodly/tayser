<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Models\Merchant;
use App\Models\MerchantPayment;
use App\Models\User;
use App\Policies\Concerns\ScopesFinanceActors;
use Illuminate\Auth\Access\Response;

/**
 * Payments of Tayser's share: the owner reports a payment and adds a receipt
 * (`merchant.finance.pay`); Tayser finance records, verifies, marks not found and matches
 * (`admin.finance.manage`, rules.md R5.5). Both sides read the payment history.
 */
class MerchantPaymentPolicy
{
    use ScopesFinanceActors;

    public function viewAny(User $actor, Merchant $merchant): Response
    {
        return $this->eitherSide($actor, $merchant->id, MerchantPermission::FinanceView, AdminPermission::FinanceManage);
    }

    public function view(User $actor, MerchantPayment $payment): Response
    {
        return $this->eitherSide($actor, $payment->merchant_id, MerchantPermission::FinanceView, AdminPermission::FinanceManage);
    }

    public function report(User $actor, Merchant $merchant): Response
    {
        return $this->store($actor, $merchant->id, MerchantPermission::FinancePay);
    }

    public function addReceipt(User $actor, MerchantPayment $payment): Response
    {
        return $this->store($actor, $payment->merchant_id, MerchantPermission::FinancePay);
    }

    public function record(User $actor, Merchant $merchant): Response
    {
        return $this->tayser($actor, AdminPermission::FinanceManage, $merchant->id);
    }

    public function verify(User $actor, MerchantPayment $payment): Response
    {
        return $this->tayser($actor, AdminPermission::FinanceManage, $payment->merchant_id);
    }

    public function match(User $actor, MerchantPayment $payment): Response
    {
        return $this->tayser($actor, AdminPermission::FinanceManage, $payment->merchant_id);
    }
}
