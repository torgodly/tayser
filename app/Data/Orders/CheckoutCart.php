<?php

declare(strict_types=1);

namespace App\Data\Orders;

use App\Enums\Orders\FulfilmentMethod;
use App\Enums\Orders\PaymentType;
use App\Enums\Plans\PlanDuration;
use App\Models\Branch;
use App\Models\Bundle;
use App\Models\Checkout;
use App\Models\ProductVariant;
use App\Support\Money\Lyd;

/**
 * A customer's cart at checkout (GS3-01, R1.4): lines (variants or bundles) from one or more
 * merchants, one way of paying, and the plan the customer picked for each merchant (`plans` keyed by merchant id).
 */
final readonly class CheckoutCart
{
    /**
     * @param  list<CartLine>  $lines
     * @param  array<int, PlanDuration>  $plans
     */
    public function __construct(
        public PaymentType $paymentType,
        public array $lines,
        public array $plans = [],
        public FulfilmentMethod $fulfilment = FulfilmentMethod::Pickup,
        public ?string $deliveryAddress = null,
    ) {}

    /**
     * The cart stored on a checkout, with its variants, bundles and branches loaded in a few queries.
     */
    public static function fromCheckout(Checkout $checkout): self
    {
        $stored = $checkout->cart;
        $variantIds = array_merge(array_column($stored['lines'], 'variant_id'), ...array_column($stored['lines'], 'component_ids'));
        $variants = ProductVariant::query()->with(['product.merchant', 'product.category'])->findMany($variantIds)->keyBy('id');
        $bundles = Bundle::query()->with(['merchant', 'products.category'])->findMany(array_column($stored['lines'], 'bundle_id'))->keyBy('id');
        $branches = Branch::query()->findMany(array_column($stored['lines'], 'branch_id'))->keyBy('id');
        $variant = fn (int $id): ProductVariant => $variants->get($id) ?? ProductVariant::query()->findOrFail($id);

        $lines = array_map(fn (array $line): CartLine => new CartLine(
            isset($line['variant_id']) ? $variant($line['variant_id']) : null,
            $branches->get($line['branch_id']) ?? Branch::query()->findOrFail($line['branch_id']),
            $line['quantity'],
            Lyd::ofDirham($line['unit_amount']),
            isset($line['bundle_id']) ? ($bundles->get($line['bundle_id']) ?? Bundle::query()->findOrFail($line['bundle_id'])) : null,
            array_map($variant, $line['component_ids'] ?? []),
        ), $stored['lines']);

        $plans = [];

        foreach ($stored['plans'] as $merchantId => $months) {
            $plans[(int) $merchantId] = PlanDuration::from($months);
        }

        return new self($checkout->payment_type, $lines, $plans, $checkout->fulfilment, $checkout->delivery_address);
    }

    /**
     * @return array{lines: list<array{variant_id?: int, bundle_id?: int, component_ids?: list<int>, branch_id: int, quantity: int, unit_amount: int}>, plans: array<int, int>}
     */
    public function toStored(): array
    {
        return [
            'lines' => array_map(fn (CartLine $line): array => $line->toStored(), $this->lines),
            'plans' => array_map(fn (PlanDuration $months): int => $months->value, $this->plans),
        ];
    }
}
