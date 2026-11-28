<?php

declare(strict_types=1);

namespace App\Enums\Organizations;

/**
 * How a bank caps a customer's monthly installments.
 */
enum BankLimitPolicy: string
{
    case None = 'none';
    case FixedRatio = 'fixed_ratio';
    case BankDecides = 'bank_decides';
}
