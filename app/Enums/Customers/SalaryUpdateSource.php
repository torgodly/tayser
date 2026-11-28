<?php

declare(strict_types=1);

namespace App\Enums\Customers;

/**
 * Who reported a new salary: the customer in the app, or the bank's salary file (GS11-01, B-3.2).
 */
enum SalaryUpdateSource: string
{
    case Customer = 'customer';
    case Bank = 'bank';

    public function label(): string
    {
        return __('customers.enums.salary_update_source.'.$this->value);
    }
}
