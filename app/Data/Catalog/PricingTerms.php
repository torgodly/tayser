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

        return self::forPrices($product->merchant, [$product->category], $variant->merchantInstallmentPrice(), $variant->merchantCashPrice(), $product->allowedPlanDurations(), $mode);
    }

    /**
     * Terms of a bundle: each way of paying needs every contained product's category to allow
     * it. Needs merchant and products.category loaded.
     */
    public static function forBundle(Bundle $bundle, CashPurchaseMode $mode): self
    {
        $categories = array_values($bundle->products->map(fn (Product $product): Category => $product->category)->all());

        return self::forPrices($bundle->merchant, $categories, $bundle->merchantInstallmentPrice(), $bundle->merchantCashPrice(), $bundle->planDurations(), $mode);
    }

    /**
     * Terms of prices the merchant is still typing (MW-2.2 and MW-2.4 previews): each way of
     * paying needs every given category to allow it.
     *
     * @param  list<Category>  $categories
     * @param  list<PlanDuration>  $months
     */
    public static function forPrices(Merchant $merchant, array $categories, ?Lyd $installment, ?Lyd $cash, array $months, CashPurchaseMode $mode): self
    {
        $allow = fn (string $way): bool => array_filter($categories, fn (Category $category): bool => ! ($category->is_active && $category->{$way})) === [];

        return new self(
            merchant: $merchant,
            merchantInstallmentPrice: $installment,
            merchantCashPrice: $cash,
            allowedMonths: $months,
            installmentsAllowed: $allow('installments_allowed'),
            cashAllowed: $merchant->acceptsCash($mode) && $allow('cash_allowed'),
        );
    }
}
