<?php

declare(strict_types=1);

namespace App\Enums\Deductions;

use App\Enums\Concerns\LabelledInCollections;

/**
 * Why a deduction did not go through (B-5.3 «السبب»): the reason is shown to the bank, the store and
 * the customer, so it never names an amount on the account.
 */
enum DeductionFailureReason: string
{
    use LabelledInCollections;

    case InsufficientBalance = 'insufficient_balance';
    case PartialDeduction = 'partial_deduction';
    case SalaryNotReceived = 'salary_not_received';
    case AccountHold = 'account_hold';
    case AccountClosed = 'account_closed';
    case Other = 'other';
}
