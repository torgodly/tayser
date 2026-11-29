<?php

declare(strict_types=1);

namespace App\Enums\Risk;

use App\Enums\Concerns\LabelledInCollections;

/**
 * Why a customer is flagged (docs/domain.md §2). The Deductions domain raises `three_failures`;
 * the Risk domain will raise the others.
 */
enum RiskFlagType: string
{
    use LabelledInCollections;

    case ThreeFailures = 'three_failures';
    case SalaryTransfer = 'salary_transfer';
    case FraudSuspected = 'fraud_suspected';
}
