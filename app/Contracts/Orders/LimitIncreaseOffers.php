<?php

declare(strict_types=1);

namespace App\Contracts\Orders;

use App\Models\Customer;
use App\Models\Merchant;

/**
 * The hook the LimitIncrease domain fills: whether a merchant may offer a limit increase request
 * to an over-limit customer right now (MW-1.2 → MW-8.1, GS4-04). It is false, for example, within
 * 30 days of a rejected request (GS4-07). Orders only report the flag; it never creates requests.
 */
interface LimitIncreaseOffers
{
    public function canRequestFor(Merchant $merchant, Customer $customer): bool;
}
