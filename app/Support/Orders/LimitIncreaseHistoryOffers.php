<?php

declare(strict_types=1);

namespace App\Support\Orders;

use App\Contracts\Orders\LimitIncreaseOffers;
use App\Models\Customer;
use App\Models\Merchant;

/**
 * Whether the seller may offer «اطلب رفع الحد» for an over-limit customer (MW-1.2 → MW-8.1): the
 * customer can buy and the bank has their salary, and the store has no open request for them and
 * no rejection within the last 30 days (GS4-07). RequestLimitIncrease stays the authority and
 * re-checks everything when the request is made.
 */
final class LimitIncreaseHistoryOffers implements LimitIncreaseOffers
{
    public function canRequestFor(Merchant $merchant, Customer $customer): bool
    {
        if (! $customer->canPurchase() || $customer->bank_salary_amount === null || $customer->salary_transferred_at !== null) {
            return false;
        }

        $history = $merchant->limitIncreaseRequests()->whereBelongsTo($customer);

        return ! (clone $history)->open()->exists()
            && ! (clone $history)->where('next_allowed_at', '>', now())->exists();
    }
}
