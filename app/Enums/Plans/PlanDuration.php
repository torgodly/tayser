<?php

declare(strict_types=1);

namespace App\Enums\Plans;

/**
 * The only installment plan lengths, in months (ADR 0002 §5). Each merchant enables a subset.
 */
enum PlanDuration: int
{
    case ThreeMonths = 3;
    case SixMonths = 6;
    case TwelveMonths = 12;
}
