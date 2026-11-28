<?php

declare(strict_types=1);

namespace App\Enums\Activation;

/**
 * Documents an officer can ask the customer for (B-2.3).
 */
enum DocumentType: string
{
    case IdentityProof = 'identity_proof';
    case SalaryStatement = 'salary_statement';
    case EmployerLetter = 'employer_letter';
    case SalaryAssignmentProof = 'salary_assignment_proof';
    case Other = 'other';

    public function label(): string
    {
        return __('activation.enums.document_type.'.$this->value);
    }

    public function requiresNote(): bool
    {
        return $this === self::Other;
    }
}
