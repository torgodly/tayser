<?php

declare(strict_types=1);

namespace App\Data\Catalog;

use App\Enums\Plans\PlanDuration;
use App\Models\Category;
use App\Support\Money\Lyd;

/**
 * What a merchant enters for a product (MW-2.1, MW-2.2): its category, name, texts, the two
 * merchant prices, the optional compare-at, cost and delivery fee, the plan lengths it allows (a
 * subset of the merchant's offered 3/6/12), and the optional brand and warranty in months (MW-2.2).
 */
final readonly class ProductDetails
{
    /**
     * @param  array<string, string>|null  $specs
     * @param  list<PlanDuration>  $allowedPlanMonths
     */
    public function __construct(
        public Category $category,
        public string $name,
        public ?Lyd $merchantInstallmentPrice,
        public ?Lyd $merchantCashPrice,
        public array $allowedPlanMonths,
        public ?string $sku = null,
        public ?string $description = null,
        public ?array $specs = null,
        public ?Lyd $compareAtPrice = null,
        public ?Lyd $costPrice = null,
        public ?Lyd $deliveryFee = null,
        public ?string $brand = null,
        public ?int $warrantyMonths = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        return [
            'name' => trim($this->name),
            'sku' => $this->sku === null || trim($this->sku) === '' ? null : trim($this->sku),
            'description' => $this->description,
            'specs' => $this->specs,
            'merchant_installment_amount' => $this->merchantInstallmentPrice?->dirham(),
            'merchant_cash_amount' => $this->merchantCashPrice?->dirham(),
            'compare_at_amount' => $this->compareAtPrice?->dirham(),
            'cost_amount' => $this->costPrice?->dirham(),
            'delivery_fee_amount' => $this->deliveryFee?->dirham(),
            'allowed_plan_months' => $this->allowedPlanMonths,
            'brand' => $this->brand === null || trim($this->brand) === '' ? null : trim($this->brand),
            'warranty_months' => $this->warrantyMonths,
        ];
    }
}
