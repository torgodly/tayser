<?php

declare(strict_types=1);

namespace App\Enums\Customers;

/**
 * A salary update waits for the bank, which confirms it or keeps the previous salary.
 */
enum SalaryUpdateStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Rejected = 'rejected';

    public function label(): string
    {
        return __('customers.enums.salary_update_status.'.$this->value);
    }
}
