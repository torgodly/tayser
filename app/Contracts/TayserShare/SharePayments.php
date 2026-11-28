<?php

declare(strict_types=1);

namespace App\Contracts\TayserShare;

use App\Models\Merchant;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;

/**
 * What a merchant has paid Tayser. Phase 1 reads the payments posted to Tayser's book
 * (LedgerPostings::merchantPaymentRecorded); the payments domain can bind its own records.
 */
interface SharePayments
{
    /**
     * The total paid before the given instant, net of reversed payments.
     */
    public function paidBefore(Merchant $merchant, CarbonImmutable $asOf): Lyd;
}
