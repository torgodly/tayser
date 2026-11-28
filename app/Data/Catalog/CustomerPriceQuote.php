<?php

declare(strict_types=1);

namespace App\Data\Catalog;

use App\Support\Money\Lyd;

/**
 * What a customer may pay for one item (rules R2.3, R2.4, R2.7, RP.1): the installment price
 * with the plans on offer, and the cash price. It carries customer amounts only, never the rate
 * or the merchant's prices. No installment price means the item cannot be bought on
 * installments; no cash price means cash is off for it.
 */
final readonly class CustomerPriceQuote
{
    /**
     * @param  list<PlanOffer>  $plans
     */
    public function __construct(
        public ?Lyd $installmentPrice,
        public array $plans,
        public ?Lyd $cashPrice,
    ) {}

    public function isPurchasable(): bool
    {
        return $this->installmentPrice !== null || $this->cashPrice !== null;
    }

    /**
     * The plan shown next to a price in listings (RP.2): the longest, so the lowest monthly.
     */
    public function featuredPlan(): ?PlanOffer
    {
        return $this->plans === [] ? null : $this->plans[array_key_last($this->plans)];
    }

    /**
     * The customer-facing shape. `cash_price` is omitted, not null, when cash is unavailable
     * (R6.4: hidden in API responses as well as the UI).
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $quote = [
            'installment_price' => $this->installmentPrice?->dirham(),
            'plans' => array_map(fn (PlanOffer $plan): array => $plan->toArray(), $this->plans),
            'featured_plan' => $this->featuredPlan()?->toArray(),
        ];

        if ($this->cashPrice !== null) {
            $quote['cash_price'] = $this->cashPrice->dirham();
        }

        return $quote;
    }
}
