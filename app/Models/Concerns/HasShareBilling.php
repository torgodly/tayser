<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Enums\Billing\AutoDebitMandateStatus;
use App\Models\AutoDebitMandate;
use App\Models\MerchantPayment;
use App\Models\ShareAccrual;
use App\Models\TayserInvoice;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A store's Tayser-share records (Ledger and Billing domains): the accrued share, the monthly
 * invoices, the payments and the auto-debit mandates.
 */
trait HasShareBilling
{
    /**
     * Tayser's share earned on this merchant's transferred installments and cash sales.
     *
     * @return HasMany<ShareAccrual, $this>
     */
    public function shareAccruals(): HasMany
    {
        return $this->hasMany(ShareAccrual::class);
    }

    /**
     * Tayser's monthly share invoices (MW-7.0).
     *
     * @return HasMany<TayserInvoice, $this>
     */
    public function tayserInvoices(): HasMany
    {
        return $this->hasMany(TayserInvoice::class);
    }

    /**
     * Payments of Tayser's share, verified or waiting (MW-7.3).
     *
     * @return HasMany<MerchantPayment, $this>
     */
    public function merchantPayments(): HasMany
    {
        return $this->hasMany(MerchantPayment::class);
    }

    /**
     * @return HasMany<AutoDebitMandate, $this>
     */
    public function autoDebitMandates(): HasMany
    {
        return $this->hasMany(AutoDebitMandate::class);
    }

    /**
     * The mandate the auto-debit runs on (at most one active).
     *
     * @return HasOne<AutoDebitMandate, $this>
     */
    public function activeAutoDebitMandate(): HasOne
    {
        return $this->hasOne(AutoDebitMandate::class)->where('status', AutoDebitMandateStatus::Active);
    }
}
