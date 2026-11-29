<?php

declare(strict_types=1);

namespace App\Data\Deductions;

use App\Models\Installment;

/**
 * An installment the customer paid in cash at a bank branch, with its receipt number (B-5.3
 * «تعليم كمدفوع», B5-06: a receipt per installment).
 */
final readonly class BranchPayment
{
    public function __construct(public Installment $installment, public string $receipt) {}
}
