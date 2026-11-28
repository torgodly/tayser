<?php

declare(strict_types=1);

namespace App\Enums\Activation;

/**
 * The fields compared one by one between the customer's submission and the bank's file (B-2.1).
 */
enum MatchField: string
{
    case Name = 'name';
    case NationalId = 'national_id';
    case AccountNumber = 'account_number';
    case AccountType = 'account_type';
    case Employer = 'employer';
    case Salary = 'salary';
    case Phone = 'phone';

    public function label(): string
    {
        return __('activation.enums.match_field.'.$this->value);
    }
}
