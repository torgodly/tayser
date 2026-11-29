<?php

declare(strict_types=1);

namespace App\Enums\LimitIncrease;

use App\Contracts\Customers\CustomerText;

/**
 * Text messages a customer receives about a limit increase (MW-8.2, B-4.3). Only the customer
 * learns their new monthly limit; the merchant sees the increase alone.
 */
enum LimitIncreaseMessage: string implements CustomerText
{
    case ConsentRequested = 'consent_requested';
    case ConsentReminder = 'consent_reminder';
    case Withdrawn = 'withdrawn';
    case Approved = 'approved';
    case PartiallyApproved = 'partially_approved';
    case Rejected = 'rejected';
    case BankDidNotAnswer = 'bank_did_not_answer';

    /**
     * @param  array<string, string>  $replace
     */
    public function text(array $replace = []): string
    {
        return __('limit_increase.sms.'.$this->value, $replace);
    }
}
