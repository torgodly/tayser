<?php

declare(strict_types=1);

namespace App\Data\Catalog;

use App\Enums\Plans\PlanDuration;
use App\Models\Product;
use App\Support\Money\Lyd;

/**
 * A bundle as the merchant edits it (MW-2.4): a name, 2–5 of its products, its own merchant
 * prices and the plan lengths offered.
 */
final readonly class BundleDetails
{
    /**
     * @param  list<Product>  $products
     * @param  list<PlanDuration>  $planMonths
     */
    public function __construct(
        public string $name,
        public array $products,
        public Lyd $merchantInstallmentPrice,
        public array $planMonths,
        public ?Lyd $merchantCashPrice = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        return [
            'name' => trim($this->name),
            'merchant_installment_amount' => $this->merchantInstallmentPrice->dirham(),
            'merchant_cash_amount' => $this->merchantCashPrice?->dirham(),
            'plan_months' => $this->planMonths,
        ];
    }
}
