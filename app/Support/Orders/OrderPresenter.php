<?php

declare(strict_types=1);

namespace App\Support\Orders;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\OrderItem;
use App\Models\OrderItemComponent;
use App\Models\User;
use App\Support\Money\Lyd;
use App\Support\Phone\LibyanPhone;

/**
 * The allow-listed shapes of an order (docs/domain.md §8.2). Merchants see the customer's
 * abbreviated name and masked phone only, never a national ID, salary or available amount
 * (merchant-web.md §0); sellers also lose the net and Tayser's share (MW-3.1). Tayser sees the
 * rate and its share for monitoring (A-5.1). Only public ids leave the server.
 */
final class OrderPresenter
{
    /**
     * Needs customer and branch loaded.
     *
     * @return array<string, mixed>
     */
    public static function row(Order $order, bool $forTayser = false): array
    {
        return [
            'public_id' => $order->public_id,
            'reference' => $order->reference,
            'status' => $order->status->getValue(),
            'status_label' => $order->status->label(),
            'source' => $order->source->value,
            'payment_type' => $order->payment_type->value,
            'plan_months' => $order->plan_months?->value,
            'monthly_amount' => $order->monthly_amount,
            'total_amount' => $order->total_amount,
            'branch' => ['public_id' => $order->branch->public_id, 'name' => $order->branch->name],
            'customer' => self::customer($order->customer, $forTayser),
            'respond_by' => $order->respond_by->toIso8601String(),
            'seconds_to_respond' => $order->secondsToRespond(now()),
            'hold_reason' => $order->hold_reason?->value,
            'rejection_reason' => $order->rejection_reason?->value,
            'created_at' => $order->created_at->toIso8601String(),
        ];
    }

    /**
     * Needs customer, branch, items and events.actor loaded (and merchant for Tayser).
     *
     * @return array<string, mixed>
     */
    public static function details(Order $order, bool $withFinancials, bool $forTayser = false): array
    {
        $details = [
            ...self::row($order, $forTayser),
            'fulfilment' => $order->fulfilment->value,
            'delivery_address' => $order->delivery_address,
            'schedule' => $order->schedule,
            'hold_explanation' => $order->hold_reason?->explanation(),
            'rejection_note' => $order->rejection_note,
            'customer_decision_by' => $order->customer_decision_by?->toIso8601String(),
            'items' => $order->items->loadMissing('components')->map(fn (OrderItem $item): array => self::item($item))->all(),
            'timeline' => $order->events->sortBy('id')->values()->map(fn (OrderEvent $event): array => self::event($event, $forTayser))->all(),
        ];

        if ($withFinancials) {
            $details['merchant_net_amount'] = $order->merchant_total_amount;
            $details['tayser_share_amount'] = $order->total_amount - $order->merchant_total_amount;
        }

        if ($forTayser) {
            $details['merchant'] = ['public_id' => $order->merchant->public_id, 'name' => $order->merchant->displayName()];
            $details['rate_bps'] = $order->rate_bps;
            $details['tayser_share_per_installment_amount'] = $order->monthly_amount === null ? null : Lyd::ofDirham($order->monthly_amount)->shareAt($order->rate())->dirham();
        }

        return $details;
    }

    /**
     * «091 ••• 5678».
     */
    public static function maskedPhone(Customer $customer): string
    {
        return LibyanPhone::mask($customer->phone);
    }

    /**
     * @return array{public_id: string, name: string, phone: string}
     */
    private static function customer(Customer $customer, bool $forTayser): array
    {
        return [
            'public_id' => $customer->public_id,
            'name' => $forTayser ? $customer->name : $customer->shopperDisplayName(),
            'phone' => self::maskedPhone($customer),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function item(OrderItem $item): array
    {
        return [
            'public_id' => $item->public_id,
            'name' => $item->name,
            'options' => $item->options,
            'quantity' => $item->quantity,
            'unit_amount' => $item->unit_amount,
            'line_amount' => $item->line_amount,
            'monthly_amount' => $item->monthly_amount,
            'status' => $item->status->value,
            'rejection_reason' => $item->rejection_reason?->value,
            'is_bundle' => $item->isBundle(),
            'components' => $item->components->map(fn (OrderItemComponent $component): array => ['name' => $component->name, 'options' => $component->options])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function event(OrderEvent $event, bool $forTayser): array
    {
        $actor = $event->actor;

        return [
            'type' => $event->type->value,
            'label' => $event->type->label(),
            'actor' => match (true) {
                $actor instanceof User => ['kind' => 'staff', 'name' => $actor->name],
                $actor instanceof Customer => ['kind' => 'customer', 'name' => $forTayser ? $actor->name : $actor->shopperDisplayName()],
                default => ['kind' => 'system', 'name' => null],
            },
            'payload' => $event->payload,
            'at' => $event->created_at->toIso8601String(),
        ];
    }
}
