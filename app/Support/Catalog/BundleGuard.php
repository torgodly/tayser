<?php

declare(strict_types=1);

namespace App\Support\Catalog;

use App\Data\Catalog\BundleDetails;
use App\Enums\Catalog\BundleStatus;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\Bundle;
use App\Models\Merchant;
use App\Models\Product;
use App\States\Catalog\ProductStatus\Archived;
use Illuminate\Support\Facades\Validator;

/**
 * The bundle invariants (MW-2.4): 2–5 distinct products of the same store, plan lengths the
 * store offers, at most three active bundles per store, and every item on sale and in stock
 * while the bundle is active.
 */
final class BundleGuard
{
    public static function validate(Merchant $merchant, BundleDetails $details): void
    {
        Validator::make(['name' => $details->name, 'plan_months' => $details->planMonths], [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'plan_months' => ['required', 'array', 'min:1'],
        ])->validate();

        $ids = array_map(fn (Product $product): int => $product->id, $details->products);
        $foreign = array_filter($details->products, fn (Product $product): bool => $product->merchant_id !== $merchant->id
            || $product->status->equals(Archived::class));

        if (count(array_unique($ids)) !== count($ids) || count($ids) < Bundle::MIN_ITEMS || count($ids) > Bundle::MAX_ITEMS || $foreign !== []) {
            throw new CatalogRefusal(CatalogRefusalReason::BundleItemsInvalid, ['min' => Bundle::MIN_ITEMS, 'max' => Bundle::MAX_ITEMS]);
        }

        ProductGuard::assertPlanMonthsOffered($merchant, $details->planMonths);
    }

    /**
     * Refuses a fourth active bundle. Call inside a transaction holding the merchant row lock.
     */
    public static function assertRoomForAnotherActive(Merchant $merchant, ?Bundle $except = null): void
    {
        $active = $merchant->bundles()->where('status', BundleStatus::Active)
            ->when($except !== null, fn ($query) => $query->whereKeyNot($except?->id))
            ->count();

        if ($active >= Bundle::MAX_ACTIVE_PER_MERCHANT) {
            throw new CatalogRefusal(CatalogRefusalReason::BundleLimitReached, ['max' => Bundle::MAX_ACTIVE_PER_MERCHANT]);
        }
    }

    /**
     * Whether every item is on sale (published, not hidden) and has an available piece.
     */
    public static function itemsAvailable(Bundle $bundle): bool
    {
        return $bundle->products->every(fn (Product $product): bool => $product->status->isOnSale()
            && ! $product->isHiddenByTayser()
            && StockLedger::productAvailable($product->id) > 0);
    }
}
