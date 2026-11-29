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
use App\Settings\PlatformSettings;
use App\Support\Catalog\CustomerPricing;
use Illuminate\Support\Collection;

/**
 * Reviews a cart against the catalog as it is now (GS3-04, GS3-05, R2.5): each product still
 * visible to customers, its store active and selling, the way of paying allowed, the price and
 * stock unchanged since the customer saw them, and a valid plan per store. Returns one planned
 * order per merchant, priced now; refuses with the reason otherwise.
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
            $stock = $stocks->get("{$line->variant->id}:{$line->branch->id}");
            $available = $stock === null || ! $stock->is_available ? 0 : $stock->available();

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
        return Product::query()->visibleToCustomers($this->settings->cash_purchase_mode)
            ->whereKey(array_map(fn (CartLine $line): int => $line->variant->product_id, $lines))
            ->pluck('id');
    }

    /**
     * @param  list<CartLine>  $lines
     * @return Collection<string, BranchStock>
     */
    private function stocksOf(array $lines): Collection
    {
        return BranchStock::query()
            ->whereIn('product_variant_id', array_map(fn (CartLine $line): int => $line->variant->id, $lines))
            ->whereIn('branch_id', array_map(fn (CartLine $line): int => $line->branch->id, $lines))
            ->get()
            ->keyBy(fn (BranchStock $stock): string => "{$stock->product_variant_id}:{$stock->branch_id}");
    }

    /**
     * @param  Collection<int, int>  $visible
     */
    private function ensureSellable(CartLine $line, Collection $visible, PaymentType $paymentType): void
    {
        $product = $line->variant->product;
        $merchant = $product->merchant;
        $store = ['store' => $merchant->displayName()];

        match (true) {
            $merchant->status === MerchantStatus::Suspended => throw new OrderRefusal(OrderRefusalReason::StoreSuspended, $store),
            ! $merchant->isActive(), $line->branch->merchant_id !== $merchant->id, $line->branch->status !== BranchStatus::Active => throw new OrderRefusal(OrderRefusalReason::StoreUnavailable, $store),
            $paymentType === PaymentType::Installment && ! $merchant->sellsOnInstallments() => throw new OrderRefusal(OrderRefusalReason::InstallmentSellingSuspended, $store),
            ! $visible->contains($product->id) => throw new OrderRefusal(OrderRefusalReason::ProductUnavailable, ['product' => $product->name]),
            default => null,
        };
    }

    private function price(CartLine $line, PaymentType $paymentType): PlannedLine
    {
        $quote = CustomerPricing::quote(PricingTerms::forVariant($line->variant, $this->settings->cash_purchase_mode));

        if ($paymentType === PaymentType::Cash && $quote->cashPrice === null) {
            throw new OrderRefusal(OrderRefusalReason::CashNotAvailable, ['product' => $line->variant->product->name]);
        }

        if ($paymentType === PaymentType::Installment && $quote->installmentPrice === null) {
            throw new OrderRefusal(OrderRefusalReason::InstallmentsNotAvailable, ['product' => $line->variant->product->name]);
        }

        return new PlannedLine($line->variant, $line->quantity, $paymentType, $quote);
    }

    /**
     * @return array{variant: string, branch: string, quantity: int, available: int, unit_amount: int, shown_unit_amount: int}
     */
    private function updatedLine(CartLine $line, PlannedLine $planned, int $available): array
    {
        return [
            'variant' => $line->variant->public_id,
            'branch' => $line->branch->public_id,
            'quantity' => $line->quantity,
            'available' => $available,
            'unit_amount' => $planned->unitPrice()->dirham(),
            'shown_unit_amount' => $line->shownUnitPrice->dirham(),
        ];
    }
}
