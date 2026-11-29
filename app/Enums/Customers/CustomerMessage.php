<?php

declare(strict_types=1);

namespace App\Enums\Customers;

use App\Contracts\Customers\CustomerText;

/**
 * Text messages a customer receives about their activation, salary and account (B2, B3). The SMS
 * gateway carries them until the customer app has push notifications.
 */
enum CustomerMessage: string implements CustomerText
{
    case Activated = 'activated';
    case ApprovedOnBankSalary = 'approved_on_bank_salary';
    case Rejected = 'rejected';
    case DocumentRequested = 'document_requested';
    case UnderReview = 'under_review';
    case SalaryUpdateConfirmed = 'salary_update_confirmed';
    case SalaryUpdateRejected = 'salary_update_rejected';
    case Suspended = 'suspended';
    case Reinstated = 'reinstated';
    case AvailableChanged = 'available_changed';

    /**
     * @param  array<string, string>  $replace
     */
    public function text(array $replace = []): string
    {
        return __('customers.sms.'.$this->value, $replace);
    }
}
