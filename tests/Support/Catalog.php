<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Data\Catalog\ProductDetails;
use App\Enums\Governance\CashPurchaseMode;
use App\Enums\Plans\PlanDuration;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Settings\PlatformSettings;
use App\Support\Money\Lyd;

/**
 * Catalog test data: a store with a branch, published stocked products and product details.
 */
final class Catalog
{
    public static function cash(CashPurchaseMode $mode): void
    {
        $settings = app(PlatformSettings::class);
        $settings->cash_purchase_mode = $mode;
        $settings->save();
    }

    public static function branch(?Merchant $merchant = null): Branch
    {
        return Branch::factory()->for($merchant ?? Merchant::factory()->create())->create();
    }

    /**
     * A published product with one variant holding `$quantity` pieces at the branch.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function product(Branch $branch, int $quantity = 10, array $attributes = [], ?Category $category = null): Product
    {
        return Product::factory()->published()->withImage()->withVariant($branch, $quantity)
            ->for($branch->merchant)
            ->for($category ?? Category::factory()->create())
            ->create($attributes);
    }

    public static function variant(Product $product): ProductVariant
    {
        return $product->variants()->firstOrFail();
    }

    public static function stock(Product $product, Branch $branch): BranchStock
    {
        return BranchStock::query()->where('product_variant_id', self::variant($product)->id)->where('branch_id', $branch->id)->firstOrFail();
    }

    /**
     * @param  list<PlanDuration>|null  $months
     */
    public static function details(Category $category, string $name = 'سامسونج A55', ?string $installment = '3750.00', ?string $cash = '3600.00', ?array $months = null): ProductDetails
    {
        return new ProductDetails(
            category: $category,
            name: $name,
            merchantInstallmentPrice: $installment === null ? null : Lyd::of($installment),
            merchantCashPrice: $cash === null ? null : Lyd::of($cash),
            allowedPlanMonths: $months ?? PlanDuration::cases(),
            sku: null,
            description: 'هاتف بشاشة 6.6 بوصة',
        );
    }
}
