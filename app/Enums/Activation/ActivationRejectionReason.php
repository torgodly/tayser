<?php

declare(strict_types=1);

namespace App\Enums\Activation;

/**
 * The reasons an officer can give when rejecting an activation (B-2.2 «لماذا ترفض الطلب؟»); the
 * reason is sent to the customer. `incomplete` closes a request whose document never arrived.
 */
enum ActivationRejectionReason: string
{
    case DataMismatch = 'data_mismatch';
    case NotBankCustomer = 'not_bank_customer';
    case AccountBlocked = 'account_blocked';
    case SalaryNotAssigned = 'salary_not_assigned';
    case Incomplete = 'incomplete';
    case Other = 'other';

    public function label(): string
    {
        return __('activation.enums.activation_rejection_reason.'.$this->value);
    }

    public function requiresNote(): bool
    {
        return $this === self::Other;
    }
}
