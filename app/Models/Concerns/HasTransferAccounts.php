<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\AccountChangeRequest;
use App\Models\MerchantApplication;
use App\Models\MerchantTransfer;
use App\Models\TransferAccount;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A store's onboarding and payout records (Organizations and Transfers domains): the application
 * it came from, its transfer accounts and their change requests, and the banks' transfers to it.
 */
trait HasTransferAccounts
{
    /**
     * The application this store was created from.
     *
     * @return HasOne<MerchantApplication, $this>
     */
    public function application(): HasOne
    {
        return $this->hasOne(MerchantApplication::class);
    }

    /**
     * @return HasMany<TransferAccount, $this>
     */
    public function transferAccounts(): HasMany
    {
        return $this->hasMany(TransferAccount::class);
    }

    /**
     * The account transfers currently go to (at most one).
     *
     * @return HasOne<TransferAccount, $this>
     */
    public function activeTransferAccount(): HasOne
    {
        return $this->hasOne(TransferAccount::class)->where('is_active', true);
    }

    /**
     * @return HasMany<AccountChangeRequest, $this>
     */
    public function accountChangeRequests(): HasMany
    {
        return $this->hasMany(AccountChangeRequest::class);
    }

    /**
     * The banks' monthly transfers of deducted installments (MW-6.3).
     *
     * @return HasMany<MerchantTransfer, $this>
     */
    public function merchantTransfers(): HasMany
    {
        return $this->hasMany(MerchantTransfer::class);
    }
}
