<?php

declare(strict_types=1);

namespace App\Enums\Customers;

/**
 * The kind of salary account on the bank's file (B-2.1 «نوع الحساب»).
 */
enum BankAccountType: string
{
    case Individual = 'individual';
    case Joint = 'joint';

    public function label(): string
    {
        return __('customers.enums.bank_account_type.'.$this->value);
    }
}
