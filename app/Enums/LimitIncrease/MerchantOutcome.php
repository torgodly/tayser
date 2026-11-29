<?php

declare(strict_types=1);

namespace App\Enums\LimitIncrease;

/**
 * The generic outcome a merchant sees for a closed request: never the bank's internal reason, the customer's limit or salary (MW8, MW-8.3 privacy).
 */
enum MerchantOutcome: string
{
    case CustomerDeclined = 'customer_declined';
    case CustomerDidNotAnswer = 'customer_did_not_answer';
    case BankDeclined = 'bank_declined';
    case BankDidNotAnswer = 'bank_did_not_answer';

    public function label(): string
    {
        return __('limit_increase.enums.merchant_outcome.'.$this->value);
    }
}
