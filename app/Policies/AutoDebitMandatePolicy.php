<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permissions\MerchantPermission;
use App\Models\Merchant;
use App\Models\User;
use App\Policies\Concerns\ScopesFinanceActors;
use Illuminate\Auth\Access\Response;

/**
 * Only the store's owner enables or stops the auto-debit (MW-7.2, `merchant.finance.pay`); Tayser
 * never consents for a store.
 */
class AutoDebitMandatePolicy
{
    use ScopesFinanceActors;

    public function manage(User $actor, Merchant $merchant): Response
    {
        return $this->store($actor, $merchant->id, MerchantPermission::FinancePay);
    }
}
