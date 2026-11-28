<?php

declare(strict_types=1);

namespace App\Enums\Customers;

/**
 * Why a bank suspends a customer (docs/spec/bank-web.md B-3.3). Some reasons also alert Tayser risk.
 */
enum CustomerSuspensionReason: string
{
    case AccountHold = 'account_hold';
    case AccountClosed = 'account_closed';
    case CustomerRequest = 'customer_request';
    case FraudSuspected = 'fraud_suspected';
    case Other = 'other';

    public function label(): string
    {
        return __('customers.enums.customer_suspension_reason.'.$this->value);
    }

    public function requiresNote(): bool
    {
        return $this === self::Other;
    }

    public function alertsTayserRisk(): bool
    {
        return in_array($this, [self::AccountHold, self::FraudSuspected], true);
    }
}
