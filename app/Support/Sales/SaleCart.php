<?php

declare(strict_types=1);

namespace App\Support\Sales;

use App\Actions\Catalog\QuoteCustomerPrice;
use App\Data\Orders\CartLine;
use App\Data\Orders\CheckoutCart;
use App\Data\Orders\PlannedOrder;
use App\Data\Sales\SaleLine;
use App\Enums\Orders\OrderRefusalReason;
use App\Enums\Orders\PaymentType;
use App\Enums\Plans\PlanDuration;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\Branch;
use App\Models\ProductVariant;
use App\Models\SaleSession;
use App\Support\Money\Lyd;
use App\Support\Orders\CartReview;

/**
 * An in-store sale's cart seen as a one-store checkout on installments at the session's branch,
 * so it goes through the same catalog, plan and capacity rules as an app checkout.
 */
final readonly class SaleCart
{
    public function __construct(private CartReview $review) {}

    public function asCheckout(SaleSession $session, ?PlanDuration $months = null): CheckoutCart
    {
        $variants = ProductVariant::query()->with(['product.merchant', 'product.category'])
            ->findMany(array_column($session->cart, 'variant_id'))->keyBy('id');

        $lines = array_map(fn (array $line): CartLine => new CartLine(
            $variants->get($line['variant_id']) ?? ProductVariant::query()->findOrFail($line['variant_id']),
            $session->branch,
            $line['quantity'],
            Lyd::ofDirham($line['unit_amount']),
        ), $session->cart);

        return new CheckoutCart(PaymentType::Installment, $lines, $months === null ? [] : [$session->merchant_id => $months]);
    }

    /**
     * The session planned with the chosen months.
     */
    public function planned(SaleSession $session, PlanDuration $months): PlannedOrder
    {
        return $this->review->review($this->asCheckout($session, $months))[0];
    }

    /**
     * The session planned with the longest plan the store offers for it: the lowest monthly
     * installment, used to check the customer's limit before they choose (MW-1.2).
     */
    public function longestPlan(SaleSession $session): PlannedOrder
    {
        foreach (array_reverse(PlanDuration::cases()) as $months) {
            try {
                return $this->planned($session, $months);
            } catch (OrderRefusal $refusal) {
                if ($refusal->reason !== OrderRefusalReason::PlanNotOffered) {
                    throw $refusal;
                }
            }
        }

        throw new OrderRefusal(OrderRefusalReason::PlanNotOffered, ['store' => $session->merchant->displayName()]);
    }

    /**
     * The lines at today's installment price, checked against the catalog and the branch stock.
     *
     * @param  list<SaleLine>  $lines
     * @return list<array{variant_id: int, quantity: int, unit_amount: int}>
     */
    public function priceLines(Branch $branch, array $lines): array
    {
        $cartLines = array_map(function (SaleLine $line) use ($branch): CartLine {
            $line->variant->loadMissing(['product.merchant', 'product.category']);

            if ($line->variant->product->merchant_id !== $branch->merchant_id) {
                throw new OrderRefusal(OrderRefusalReason::ProductUnavailable, ['product' => $line->variant->product->name]);
            }

            $price = QuoteCustomerPrice::run($line->variant)->installmentPrice ?? Lyd::zero();

            return new CartLine($line->variant, $branch, $line->quantity, $price);
        }, $lines);

        $this->review->priced(new CheckoutCart(PaymentType::Installment, $cartLines));

        return array_map(fn (CartLine $line): array => [
            'variant_id' => $line->variant()->id,
            'quantity' => $line->quantity,
            'unit_amount' => $line->shownUnitPrice->dirham(),
        ], $cartLines);
    }
}
