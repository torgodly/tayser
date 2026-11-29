<?php

declare(strict_types=1);

namespace App\Data\Organizations;

use App\Enums\Organizations\BranchAcceptanceMode;
use App\Enums\Plans\PlanDuration;
use Illuminate\Validation\Rule;

/**
 * Step 7 (MW-0.4): how orders are accepted (by hand within a deadline, or automatically), the plan
 * lengths offered and the ways customers receive their goods. Branches can change it later.
 */
final readonly class SalesSettings
{
    use ValidatesItself;

    /**
     * @param  list<PlanDuration>  $planMonths
     */
    public function __construct(
        public BranchAcceptanceMode $acceptanceMode,
        public int $responseHours,
        public array $planMonths,
        public bool $offersPickup,
        public bool $offersDelivery,
    ) {}

    public static function rules(): array
    {
        return [
            'acceptance_mode' => ['required', Rule::enum(BranchAcceptanceMode::class)],
            'response_hours' => ['required', 'integer', 'between:1,72'],
            'plan_months' => ['required', 'array', 'min:1'],
            'plan_months.*' => ['distinct', Rule::enum(PlanDuration::class)],
            'offers_pickup' => ['boolean', 'accepted_if:offers_delivery,false'],
            'offers_delivery' => ['boolean'],
        ];
    }

    /**
     * @return array{acceptance_mode: string, response_hours: int, plan_months: list<int>, offers_pickup: bool, offers_delivery: bool}
     */
    public function toArray(): array
    {
        $months = array_map(fn (PlanDuration $duration): int => $duration->value, $this->planMonths);
        sort($months);

        return [
            'acceptance_mode' => $this->acceptanceMode->value,
            'response_hours' => $this->responseHours,
            'plan_months' => $months,
            'offers_pickup' => $this->offersPickup,
            'offers_delivery' => $this->offersDelivery,
        ];
    }

    /**
     * @param  array<string, mixed>  $stored
     */
    public static function fromArray(array $stored): self
    {
        return new self(
            BranchAcceptanceMode::from((string) $stored['acceptance_mode']),
            (int) $stored['response_hours'],
            array_values(array_map(fn (mixed $months): PlanDuration => PlanDuration::from((int) $months), (array) $stored['plan_months'])),
            (bool) $stored['offers_pickup'],
            (bool) $stored['offers_delivery'],
        );
    }
}
