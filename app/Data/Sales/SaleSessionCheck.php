<?php

declare(strict_types=1);

namespace App\Data\Sales;

use App\Enums\Plans\PlanDuration;
use App\Enums\Sales\SaleSessionOutcome;
use App\Support\Money\Lyd;

/**
 * What the seller learns when linking a customer (GS4-03): the outcome with its advice; within
 * the limit, the plan checked and its monthly installment; over the limit, only the monthly
 * difference (never the customer's available amount) and whether a limit increase may be
 * requested (MW-1.2 → MW-8.1).
 */
final readonly class SaleSessionCheck
{
    public function __construct(
        public SaleSessionOutcome $outcome,
        public ?PlanDuration $months = null,
        public ?Lyd $monthly = null,
        public ?Lyd $difference = null,
        public bool $canRequestLimitIncrease = false,
    ) {}

    /**
     * The figures the seller's panel keeps after the check (MW-1.2): never the customer's available amount.
     *
     * @return array{plan_months: int|null, monthly_amount: int|null, difference_amount: int|null, can_request_limit_increase: bool}
     */
    public function figures(): array
    {
        return [
            'plan_months' => $this->months?->value,
            'monthly_amount' => $this->monthly?->dirham(),
            'difference_amount' => $this->difference?->dirham(),
            'can_request_limit_increase' => $this->canRequestLimitIncrease,
        ];
    }

    public function sentToCustomer(): bool
    {
        return $this->outcome === SaleSessionOutcome::WithinLimit;
    }

    /**
     * @return array{outcome: string, label: string, advice: string, plan_months: int|null, monthly_amount: int|null, difference_amount: int|null, can_request_limit_increase: bool}
     */
    public function toArray(): array
    {
        return [
            'outcome' => $this->outcome->value,
            'label' => $this->outcome->label(),
            'advice' => $this->outcome->advice(),
            'plan_months' => $this->months?->value,
            'monthly_amount' => $this->monthly?->dirham(),
            'difference_amount' => $this->difference?->dirham(),
            'can_request_limit_increase' => $this->canRequestLimitIncrease,
        ];
    }
}
