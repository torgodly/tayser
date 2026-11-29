<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Enums\Fulfilment\DeliverySmsStatus;
use App\Enums\Fulfilment\FulfilmentMessage;
use App\Enums\Fulfilment\FulfilmentNotice;
use App\Enums\Locale;
use App\Models\Delivery;
use App\Models\OrderItem;
use App\Support\Sms\SmsGateway;
use Illuminate\Support\Facades\App;
use Lorisleiva\Actions\Concerns\AsAction;
use Throwable;

/**
 * Texts the assigned driver the order (MW-4.1: reference, address, customer name and phone, the
 * products; drivers have no app) and records whether it went out. Runs after the assignment
 * commits: a failed text keeps the assignment, marks `sms_status` failed and tells the branch so
 * staff resend or call the driver.
 */
class TextDriverAssignment
{
    use AsAction;

    public function __construct(private readonly SmsGateway $sms) {}

    public function handle(Delivery $delivery): Delivery
    {
        $delivery->loadMissing(['driver', 'order.customer', 'order.merchant', 'order.branch', 'order.items']);
        $driver = $delivery->driver;

        if ($driver === null) {
            return $delivery;
        }

        try {
            $this->sms->send($driver->phone, $this->text($delivery));
            $delivery->forceFill(['sms_status' => DeliverySmsStatus::Sent, 'sms_sent_at' => now()])->save();
        } catch (Throwable $failure) {
            report($failure);
            $delivery->forceFill(['sms_status' => DeliverySmsStatus::Failed])->save();
            NotifyFulfilmentTeam::run($delivery->order, FulfilmentNotice::DriverSmsFailed, ['driver' => $driver->public_id]);
        }

        return $delivery;
    }

    private function text(Delivery $delivery): string
    {
        $order = $delivery->order;
        $previous = App::getLocale();
        App::setLocale(Locale::Arabic->value);

        try {
            return FulfilmentMessage::DriverAssignment->text([
                'reference' => (string) $order->reference,
                'store' => $order->merchant->displayName(),
                'branch' => $order->branch->name,
                'address' => (string) $order->delivery_address,
                'customer' => $order->customer->shopperDisplayName(),
                'phone' => $order->customer->phone->formatNational(),
                'items' => $order->items->reject(fn (OrderItem $item): bool => $item->isRejected())
                    ->map(fn (OrderItem $item): string => $item->quantity > 1 ? "{$item->name} ×{$item->quantity}" : $item->name)->implode('، '),
            ]);
        } finally {
            App::setLocale($previous);
        }
    }
}
