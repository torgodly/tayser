<?php

declare(strict_types=1);

namespace App\Enums\Activation;

/**
 * The automatic match result shown for each activation request (B-2.0 «الحالة»), most blocking first.
 */
enum MatchOutcome: string
{
    case NotBankCustomer = 'not_bank_customer';
    case NameMismatch = 'name_mismatch';
    case DataMismatch = 'data_mismatch';
    case JointAccount = 'joint_account';
    case SalaryMismatch = 'salary_mismatch';
    case Matched = 'matched';

    public function label(): string
    {
        return __('activation.enums.match_outcome.'.$this->value);
    }

    /**
     * Why the officer may not activate, or null when activation is allowed: never for a
     * non-customer or a name or account mismatch (B2-04, B2-07), and a joint account only when the
     * salary is paid in the customer's own name (B2-06).
     */
    public function activationBlock(bool $salaryInOwnName): ?ActivationRefusalReason
    {
        return match ($this) {
            self::NotBankCustomer => ActivationRefusalReason::NotBankCustomer,
            self::NameMismatch => ActivationRefusalReason::NameMismatch,
            self::DataMismatch => ActivationRefusalReason::DataMismatch,
            self::JointAccount => $salaryInOwnName ? null : ActivationRefusalReason::JointAccountNotOwnSalary,
            self::SalaryMismatch, self::Matched => null,
        };
    }
}
