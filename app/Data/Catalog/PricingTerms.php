<?php

declare(strict_types=1);

namespace App\Data\Catalog;

use App\Enums\Governance\CashPurchaseMode;
use App\Enums\Plans\PlanDuration;
use App\Models\Bundle;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Money\Lyd;

/**
 * Everything a customer price depends on, for a product variant or a bundle: the merchant (rate,
 * offered plans, installment bounds), the merchant's two prices, the plan lengths the item
 * allows and whether its category (and the cash switch) permit each way of paying.
 */
final readonly class PricingTerms
{
    /**
     * @param  list<PlanDuration>  $allowedMonths
     */
    public function __construct(
        public Merchant $merchant,
        public ?Lyd $merchantInstallmentPrice,
        public ?Lyd $merchantCashPrice,
        public array $allowedMonths,
        public bool $installmentsAllowed,
        public bool $cashAllowed,
    ) {}

    /**
     * Terms of a product variant; needs product.merchant and product.category loaded.
     */
    public static function forVariant(ProductVariant $variant, CashPurchaseMode $mode): self
    {
        $product = $variant->product;
        $category = $product->category;

        return new self(
            merchant: $product->merchant,
            merchantInstallmentPrice: $variant->merchantInstallmentPrice(),
            merchantCashPrice: $variant->merchantCashPrice(),
            allowedMonths: $product->allowedPlanDurations(),
            installmentsAllowed: $category->is_active && $category->installments_allowed,
            cashAllowed: $category->is_active && $category->cash_allowed && $product->merchant->acceptsCash($mode),
        );
    }

    /**
     * Terms of a bundle: each way of paying needs every contained product's category to allow
     * it. Needs merchant and products.category loaded.
     */
    public static function forBundle(Bundle $bundle, CashPurchaseMode $mode): self
    {
        $categories = $bundle->products->map(fn (Product $product): Category => $product->category);

        return new self(
            merchant: $bundle->merchant,
            merchantInstallmentPrice: $bundle->merchantInstallmentPrice(),
            merchantCashPrice: $bundle->merchantCashPrice(),
            allowedMonths: $bundle->planDurations(),
            installmentsAllowed: $categories->every(fn (Category $category): bool => $category->is_active && $category->installments_allowed),
            cashAllowed: $bundle->merchant->acceptsCash($mode)
                && $categories->every(fn (Category $category): bool => $category->is_active && $category->cash_allowed),
        );
    }
}
