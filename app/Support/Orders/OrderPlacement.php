<?php

declare(strict_types=1);

namespace App\Support\Orders;

use App\Actions\Customers\HoldCustomerCapacity;
use App\Data\Orders\PlannedLine;
use App\Data\Orders\PlannedOrder;
use App\Enums\Orders\FulfilmentMethod;
use App\Enums\Orders\OrderEventType;
use App\Enums\Orders\OrderSource;
use App\Enums\Orders\PaymentType;
use App\Models\Checkout;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemComponent;
use App\Models\ProductVariant;
use App\Models\SaleSession;
use App\Support\Customers\LockedCustomer;
use Illuminate\Support\Collection;

/**
 * Turns planned orders into orders inside the caller's transaction, in the Orders lock order: the
 * caller has locked the checkout or sale session and then the customer (LockedCustomer, before
 * any order row references it); here every order and line is created, the customer's capacity
 * held per installment line, then all lines' stock reserved in branch-stock id order (every item
 * of a bundle line too). The snapshot (rate, prices, plan, schedule, a bundle's items) is taken
 * here (ADR 0002 §7). An app order holding a bundle line has the source `bundle`.
 */
final class OrderPlacement
{
    /**
     * @param  list<PlannedOrder>  $planned
     * @return Collection<int, Order>
     */
    public static function place(Customer $customer, array $planned, OrderSource $source, PaymentType $paymentType, FulfilmentMethod $fulfilment, ?string $address = null, ?Checkout $checkout = null, ?SaleSession $session = null): Collection
    {
        $customer = LockedCustomer::lock($customer->id);
        $orders = collect($planned)->map(fn (PlannedOrder $plan): Order => self::create($customer, $plan, $source, $paymentType, $fulfilment, $address, $checkout, $session));
        $items = $orders->flatMap(fn (Order $order) => $order->items);

        $items->filter(fn (OrderItem $item): bool => $item->schedule !== null)
            ->each(fn (OrderItem $item) => HoldCustomerCapacity::run($customer, $item, $item->capacityAmount()));
        OrderStock::reserve($items);

        return $orders->each(fn (Order $order) => OrderTimeline::record($order, OrderEventType::Placed, $customer, [
            'total_amount' => $order->total_amount,
            'respond_by' => $order->respond_by->toIso8601String(),
        ]));
    }

    private static function create(Customer $customer, PlannedOrder $plan, OrderSource $source, PaymentType $paymentType, FulfilmentMethod $fulfilment, ?string $address, ?Checkout $checkout, ?SaleSession $session): Order
    {
        $order = new Order([
            'source' => $source === OrderSource::App && $plan->hasBundle() ? OrderSource::Bundle : $source,
            'payment_type' => $paymentType,
            'fulfilment' => $fulfilment,
            'delivery_address' => $fulfilment === FulfilmentMethod::Delivery ? $address : null,
            'plan_months' => $plan->months,
            'rate_bps' => $plan->merchant->rate_bps,
            'total_amount' => $plan->total()->dirham(),
            'merchant_total_amount' => 0,
            'monthly_amount' => $plan->months === null ? null : $plan->monthly()->dirham(),
            'schedule' => $plan->months === null ? null : self::schedule($plan->lines),
            'respond_by' => now()->addHours($plan->branch->response_hours),
        ]);
        $order->merchant()->associate($plan->merchant);
        $order->branch()->associate($plan->branch);
        $order->customer()->associate($customer);
        $order->checkout()->associate($checkout);
        $order->saleSession()->associate($session);
        $order->save();

        $items = collect($plan->lines)->map(fn (PlannedLine $line): OrderItem => self::item($order, $line, $plan));
        $order->forceFill([
            'reference' => sprintf('TS-%05d', 10_000 + $order->id),
            'merchant_total_amount' => $items->sum(fn (OrderItem $item): int => $item->merchantLineAmount($paymentType === PaymentType::Installment)),
        ])->save();

        return $order->setRelation('items', $items)->setRelation('customer', $customer);
    }

    private static function item(Order $order, PlannedLine $line, PlannedOrder $plan): OrderItem
    {
        $item = new OrderItem($line->itemAttributes($plan->merchant->rate_bps, $plan->months));
        $item->variant()->associate($line->variant);
        $item->bundle()->associate($line->bundle);
        $item->order()->associate($order)->save();

        $components = array_map(function (ProductVariant $variant) use ($item): OrderItemComponent {
            $component = new OrderItemComponent(['name' => $variant->product->name, 'options' => $variant->optionsLabel() === '' ? null : $variant->optionsLabel()]);
            $component->variant()->associate($variant);
            $component->orderItem()->associate($item)->save();

            return $component;
        }, $line->components);

        return $item->setRelation('order', $order)->setRelation('components', $item->components()->getRelated()->newCollection($components));
    }

    /**
     * The order's schedule: its lines' installments added month by month, so it sums to the
     * order total exactly.
     *
     * @param  list<PlannedLine>  $lines
     * @return list<int>
     */
    private static function schedule(array $lines): array
    {
        $months = [];

        foreach ($lines as $line) {
            foreach ($line->schedule ?? [] as $index => $amount) {
                $months[$index] = ($months[$index] ?? 0) + $amount->dirham();
            }
        }

        return array_values($months);
    }

    /**
     * The order's figures recomputed from its accepted lines after a partial rejection.
     *
     * @param  Collection<int, OrderItem>  $kept
     * @return array{total_amount: int, merchant_total_amount: int, monthly_amount: int|null, schedule: list<int>|null}
     */
    public static function totalsOf(Order $order, Collection $kept): array
    {
        $schedule = [];

        foreach ($kept as $item) {
            foreach ($item->schedule ?? [] as $index => $amount) {
                $schedule[$index] = ($schedule[$index] ?? 0) + $amount;
            }
        }

        return [
            'total_amount' => (int) $kept->sum('line_amount'),
            'merchant_total_amount' => (int) $kept->sum(fn (OrderItem $item): int => $item->merchantLineAmount($order->isInstallment())),
            'monthly_amount' => $order->isInstallment() ? (int) $kept->sum('monthly_amount') : null,
            'schedule' => $order->isInstallment() ? array_values($schedule) : null,
        ];
    }
}
