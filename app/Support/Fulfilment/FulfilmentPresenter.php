<?php

declare(strict_types=1);

namespace App\Support\Fulfilment;

use App\Models\CashCollection;
use App\Models\Delivery;
use App\Models\Driver;
use App\Models\Order;
use App\Models\OrderItem;
use App\Support\Orders\OrderPresenter;
use App\Support\Phone\LibyanPhone;

/**
 * The allow-listed shapes of fulfilment records (docs/domain.md §8.2): public ids, statuses,
 * amounts the customer pays, and the customer's abbreviated name and masked phone. Never the
 * pickup code itself to staff, never the rate or merchant prices.
 */
final class FulfilmentPresenter
{
    /**
     * What staff check before confirming a handover (MW-1.4 «الرمز صحيح»). Needs customer,
     * branch and items loaded.
     *
     * @return array<string, mixed>
     */
    public static function preview(Order $order): array
    {
        return [
            ...OrderPresenter::row($order),
            'fulfilment' => $order->fulfilment->value,
            'cash_to_collect_amount' => $order->isInstallment() ? null : $order->total_amount,
            'items' => $order->items->reject(fn (OrderItem $item): bool => $item->isRejected())->values()
                ->map(fn (OrderItem $item): array => ['name' => $item->name, 'options' => $item->options, 'quantity' => $item->quantity])->all(),
        ];
    }

    /**
     * Needs driver loaded.
     *
     * @return array<string, mixed>
     */
    public static function delivery(Delivery $delivery): array
    {
        return [
            'public_id' => $delivery->public_id,
            'attempt_no' => $delivery->attempt_no,
            'status' => $delivery->status->getValue(),
            'status_label' => $delivery->status->label(),
            'driver' => $delivery->driver === null ? null : self::driverRef($delivery->driver),
            'sms_status' => $delivery->sms_status?->value,
            'driver_sms_sent' => $delivery->driverSmsSent(),
            'scheduled_for' => $delivery->scheduled_for?->toIso8601String(),
            'assigned_at' => $delivery->assigned_at?->toIso8601String(),
            'dispatched_at' => $delivery->dispatched_at?->toIso8601String(),
            'delivered_at' => $delivery->delivered_at?->toIso8601String(),
            'failed_at' => $delivery->failed_at?->toIso8601String(),
            'failure_reason' => $delivery->failure_reason?->value,
            'failure_note' => $delivery->failure_note,
            'customer_choice_by' => $delivery->customer_choice_by?->toIso8601String(),
            'pickup_by' => $delivery->pickup_by?->toIso8601String(),
        ];
    }

    /**
     * Needs driver and settlement loaded.
     *
     * @return array<string, mixed>
     */
    public static function cash(CashCollection $collection): array
    {
        return [
            'public_id' => $collection->public_id,
            'status' => $collection->status->value,
            'status_label' => $collection->status->label(),
            'driver' => $collection->driver === null ? null : self::driverRef($collection->driver),
            'expected_amount' => $collection->expected_amount,
            'received_amount' => $collection->received_amount,
            'cash_shortfall' => $collection->shortfall_amount,
            'cash_surplus' => $collection->surplus_amount,
            'collected_at' => $collection->collected_at->toIso8601String(),
            'received_at' => $collection->received_at?->toIso8601String(),
            'settlement' => $collection->settlement === null ? null : [
                'method' => $collection->settlement->method->value,
                'amount' => $collection->settlement->amount,
                'note' => $collection->settlement->note,
                'at' => $collection->settlement->created_at->toIso8601String(),
            ],
        ];
    }

    /**
     * The driver as staff see them: the phone in full, since the store calls its own drivers (grouped
     * `092 345 6610` for the edit form; lists draw it masked). Needs branch loaded.
     *
     * @return array<string, mixed>
     */
    public static function driver(Driver $driver): array
    {
        return [
            ...self::driverRef($driver),
            'phone' => $driver->phone->formatNational(),
            'phone_display' => LibyanPhone::display($driver->phone),
            'vehicle' => $driver->vehicle,
            'status' => $driver->status->value,
            'status_label' => $driver->status->label(),
            'branch' => ['public_id' => $driver->branch->public_id, 'name' => $driver->branch->name],
            'created_at' => $driver->created_at->toIso8601String(),
            'suspended_at' => $driver->suspended_at?->toIso8601String(),
        ];
    }

    /**
     * The driver on an order or a cash record: the name, «فرج ك.» and the masked phone (`092 ••• 6610`).
     *
     * @return array{public_id: string, name: string, short_name: string, phone_masked: string}
     */
    public static function driverRef(Driver $driver): array
    {
        return ['public_id' => $driver->public_id, 'name' => $driver->name, 'short_name' => $driver->shortName(), 'phone_masked' => LibyanPhone::mask($driver->phone)];
    }
}
