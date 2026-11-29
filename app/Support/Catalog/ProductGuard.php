<?php

declare(strict_types=1);

namespace App\Support\Catalog;

use App\Data\Catalog\PricingTerms;
use App\Data\Catalog\ProductDetails;
use App\Data\Catalog\PublicationReview;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Governance\CashPurchaseMode;
use App\Enums\Plans\PlanDuration;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\Merchant;
use App\Models\Product;
use App\Support\Money\Lyd;
use Brick\Math\BigRational;
use Illuminate\Support\Facades\Validator;

/**
 * The product invariants shared by create, edit, import and publish: valid texts, plan lengths
 * the merchant offers, the publishing conditions and the large-price-change warning.
 */
final class ProductGuard
{
    /** A price change larger than 30% asks the merchant to confirm (MW-2.0 «تنبيه سعر»). */
    private const int LARGE_CHANGE_BPS = 3000;

    public static function validate(Merchant $merchant, ProductDetails $details, ?Product $ignore = null): void
    {
        Validator::make([
            'name' => $details->name, 'sku' => $details->sku, 'description' => $details->description, 'specs' => $details->specs,
            'brand' => $details->brand, 'warranty_months' => $details->warrantyMonths,
        ], CatalogRules::productTexts($merchant->id, $ignore))->validate();

        self::assertPlanMonthsOffered($merchant, $details->allowedPlanMonths);
    }

    /**
     * @param  list<PlanDuration>  $months
     */
    public static function assertPlanMonthsOffered(Merchant $merchant, array $months): void
    {
        $offered = $merchant->offeredPlanDurations();
        $outside = array_filter($months, fn (PlanDuration $month): bool => ! in_array($month, $offered, true));

        if ($outside !== []) {
            throw new CatalogRefusal(CatalogRefusalReason::PlanMonthsNotOffered);
        }
    }

    /**
     * Needs the product's merchant, category, variants and media loaded.
     */
    public static function review(Product $product, CashPurchaseMode $mode): PublicationReview
    {
        $category = $product->category;
        $variant = $product->variants->firstOrFail();
        $quote = CustomerPricing::quote(PricingTerms::forVariant($variant, $mode));
        $sellsOnInstallments = $category->installments_allowed;

        return new PublicationReview([
            PublicationReview::HAS_IMAGE => $product->getMedia(Product::IMAGES)->isNotEmpty(),
            PublicationReview::CATEGORY_ACTIVE => $category->is_active,
            PublicationReview::HAS_PRICE => $sellsOnInstallments ? $variant->merchantInstallmentPrice() !== null : $variant->merchantCashPrice() !== null,
            PublicationReview::HAS_PLAN => ! $sellsOnInstallments || $quote->plans !== [],
            PublicationReview::CASH_AVAILABLE => $sellsOnInstallments || $quote->cashPrice !== null,
        ], $quote);
    }

    /**
     * Whether moving a price from `$old` to `$new` changes it by more than 30%.
     */
    public static function isLargeChange(?Lyd $old, ?Lyd $new): bool
    {
        if ($old === null || $new === null || $old->isZero()) {
            return false;
        }

        $change = BigRational::of($new->dirham() - $old->dirham())->abs()->dividedBy($old->dirham());

        return $change->isGreaterThan(BigRational::of(self::LARGE_CHANGE_BPS.'/10000'));
    }
}
