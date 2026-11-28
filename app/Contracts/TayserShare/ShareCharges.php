<?php

declare(strict_types=1);

namespace App\Contracts\TayserShare;

use App\Data\TayserShare\ShareChargeMonth;
use App\Models\Merchant;
use Carbon\CarbonImmutable;

/**
 * What a merchant owes Tayser, month by month. Phase 1 reads the accruals; the invoicing domain
 * can bind an implementation that reads issued invoices instead, without changing the statement.
 */
interface ShareCharges
{
    /**
     * Every month with a charge, oldest first, up to and including the Tripoli month of `$month`.
     *
     * @return list<ShareChargeMonth>
     */
    public function monthlyUpTo(Merchant $merchant, CarbonImmutable $month): array;
}
