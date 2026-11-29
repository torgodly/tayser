<?php

declare(strict_types=1);

namespace App\Support\Orders;

use App\Data\Catalog\PricingTerms;
use App\Data\Orders\CartLine;
use App\Data\Orders\CheckoutCart;
use App\Data\Orders\PlannedLine;
use App\Data\Orders\PlannedOrder;
use App\Enums\Orders\OrderRefusalReason;
use App\Enums\Orders\PaymentType;
use App\Enums\Organizations\BranchStatus;
use App\Enums\Organizations\MerchantStatus;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\BranchStock;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Settings\PlatformSettings;
use App\Support\Catalog\CustomerPricing;
use Illuminate\Support\Collection;

/**
 * Reviews a cart against the catalog as it is now (GS3-04, GS3-05, R2.5): each product (every item
 * of a bundle line) still visible to customers, a bundle still active with one variant picked per
 * product, its store active and selling, the way of paying allowed, the price and stock unchanged
 * since the customer saw them, and a valid plan per store. Returns one planned order per merchant,
 * priced now; refuses with the reason otherwise.
 */
final class CartReview
{
    public function __construct(private readonly PlatformSettings $settings) {}

    /**
     * @return list<PlannedOrder>
     */
    public function review(CheckoutCart $cart): array
    {
        return PlanSelection::apply($this->priced($cart), $cart);
    }

    /**
     * The cart's lines priced now, before plans are applied; refuses like review().
     *
     * @return list<array{CartLine, PlannedLine}>
     */
    public function priced(CheckoutCart $cart): array
    {
        $this->ensureQuantities($cart->lines);
        $visible = $this->visibleProductIds($cart->lines);
        $stocks = $this->stocksOf($cart->lines);
        $priced = [];
        $changes = [];

        foreach ($cart->lines as $line) {
            $this->ensureSellable($line, $visible, $cart->paymentType);
            $planned = $this->price($line, $cart->paymentType);
            $available = $this->available($line, $stocks);

            if (! $planned->unitPrice()->equals($line->shownUnitPrice) || $available < $line->quantity) {
                $changes[] = $this->updatedLine($line, $planned, $available);
            }

            $priced[] = [$line, $planned];
        }

        if ($changes !== []) {
            throw new OrderRefusal(OrderRefusalReason::CartChanged, ['updated_cart' => $changes]);
        }

        return $priced;
    }

    /**
     * @param  list<CartLine>  $lines
     */
    private function ensureQuantities(array $lines): void
    {
        if ($lines === []) {
            throw new OrderRefusal(OrderRefusalReason::CartEmpty);
        }

        foreach ($lines as $line) {
            if ($line->quantity < 1 || $line->quantity > CartLine::MAX_QUANTITY) {
                throw new OrderRefusal(OrderRefusalReason::QuantityInvalid, ['max' => CartLine::MAX_QUANTITY]);
            }
        }
    }

    /**
     * @param  list<CartLine>  $lines
     * @return Collection<int, int>
     */
    private function visibleProductIds(array $lines): Collection
    {
        $ids = array_merge(...array_map(fn (CartLine $line): array => array_map(fn (Product $product): int => $product->id, $line->products()), $lines));

        return Product::query()->visibleToCustomers($this->settings->cash_purchase_mode)->whereKey($ids)->pluck('id');
    }

    /**
     * @param  list<CartLine>  $lines
     * @return Collection<string, BranchStock>
     */
    private function stocksOf(array $lines): Collection
    {
        $units = array_merge(...array_map(fn (CartLine $line): array => $line->stockUnits(), $lines));

        return BranchStock::query()
            ->whereIn('product_variant_id', array_map(fn (array $unit): int => $unit['variant']->id, $units))
            ->whereIn('branch_id', array_map(fn (CartLine $line): int => $line->branch->id, $lines))
            ->get()
            ->keyBy(fn (BranchStock $stock): string => "{$stock->product_variant_id}:{$stock->branch_id}");
    }

    /**
     * How many of the line its branch can still serve: the scarcest of its variants.
     *
     * @param  Collection<string, BranchStock>  $stocks
     */
    private function available(CartLine $line, Collection $stocks): int
    {
        $available = array_map(function (array $unit) use ($line, $stocks): int {
            $stock = $stocks->get("{$unit['variant']->id}:{$line->branch->id}");

            return $stock === null || ! $stock->is_available ? 0 : $stock->available();
        }, $line->stockUnits());

        return $available === [] ? 0 : min($available);
    }

    /**
     * @param  Collection<int, int>  $visible
     */
    private function ensureSellable(CartLine $line, Collection $visible, PaymentType $paymentType): void
    {
        $merchant = $line->merchant();
        $store = ['store' => $merchant->displayName()];
        $hidden = array_filter($line->products(), fn (Product $product): bool => ! $visible->contains($product->id));

        match (true) {
            $merchant->status === MerchantStatus::Suspended => throw new OrderRefusal(OrderRefusalReason::StoreSuspended, $store),
            ! $merchant->isActive(), $line->branch->merchant_id !== $merchant->id, $line->branch->status !== BranchStatus::Active => throw new OrderRefusal(OrderRefusalReason::StoreUnavailable, $store),
            $paymentType === PaymentType::Installment && ! $merchant->sellsOnInstallments() => throw new OrderRefusal(OrderRefusalReason::InstallmentSellingSuspended, $store),
            $line->bundle !== null && ! $line->bundle->isActive() => throw new OrderRefusal(OrderRefusalReason::ProductUnavailable, ['product' => $line->name()]),
            $line->bundle !== null && ! self::picksOnePerProduct($line) => throw new OrderRefusal(OrderRefusalReason::BundleOptionsInvalid, ['bundle' => $line->name()]),
            $hidden !== [] => throw new OrderRefusal(OrderRefusalReason::ProductUnavailable, ['product' => reset($hidden)->name]),
            default => null,
        };
    }

    /**
     * A bundle line picks exactly one offered variant of each of the bundle's products.
     */
    private static function picksOnePerProduct(CartLine $line): bool
    {
        $picked = array_map(fn (ProductVariant $variant): int => $variant->product_id, $line->components);
        $bundled = $line->bundle?->products->modelKeys() ?? [];
        sort($picked);
        sort($bundled);

        return $picked === $bundled && array_filter($line->components, fn (ProductVariant $variant): bool => $variant->isArchived()) === [];
    }

    private function price(CartLine $line, PaymentType $paymentType): PlannedLine
    {
        $mode = $this->settings->cash_purchase_mode;
        $quote = CustomerPricing::quote($line->bundle !== null ? PricingTerms::forBundle($line->bundle, $mode) : PricingTerms::forVariant($line->variant(), $mode));

        if ($paymentType === PaymentType::Cash && $quote->cashPrice === null) {
            throw new OrderRefusal(OrderRefusalReason::CashNotAvailable, ['product' => $line->name()]);
        }

        if ($paymentType === PaymentType::Installment && $quote->installmentPrice === null) {
            throw new OrderRefusal(OrderRefusalReason::InstallmentsNotAvailable, ['product' => $line->name()]);
        }

        return new PlannedLine($line->variant, $line->quantity, $paymentType, $quote, bundle: $line->bundle, components: $line->components);
    }

    /**
     * @return array<string, int|string>
     */
    private function updatedLine(CartLine $line, PlannedLine $planned, int $available): array
    {
        return [
            ...($line->bundle !== null ? ['bundle' => $line->bundle->public_id] : ['variant' => $line->variant()->public_id]),
            'branch' => $line->branch->public_id,
            'quantity' => $line->quantity,
            'available' => $available,
            'unit_amount' => $planned->unitPrice()->dirham(),
            'shown_unit_amount' => $line->shownUnitPrice->dirham(),
        ];
    }
}
