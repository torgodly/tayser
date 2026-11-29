<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Enums\Orders\CheckoutStatus;
use App\Enums\Orders\OrderMessage;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\Checkout;
use App\States\Customers\Active;
use App\States\Customers\PendingActivation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * GS3-06: sends the orders of checkouts that waited for the bank as soon as the customer is
 * active. A checkout that can no longer be placed (the bank rejected the customer, the cart
 * changed, or it no longer fits the capacity) is cancelled and the customer is told to review it.
 * Scheduled every minute; idempotent, since only waiting checkouts are picked up.
 */
class PlaceCheckoutsAwaitingActivation
{
    use AsAction;

    public string $commandSignature = 'orders:place-awaiting-activation';

    public string $commandDescription = 'Place checkouts that waited for the customer\'s bank activation.';

    public function handle(): int
    {
        $handled = 0;

        Checkout::query()->where('status', CheckoutStatus::AwaitingActivation)
            ->whereHas('customer', fn ($customers) => $customers->whereNot('status', PendingActivation::$name))
            ->with('customer')
            ->chunkById(100, function ($checkouts) use (&$handled): void {
                foreach ($checkouts as $checkout) {
                    $this->settle($checkout);
                    $handled++;
                }
            });

        return $handled;
    }

    public function asCommand(Command $command): void
    {
        $command->info("Settled {$this->handle()} waiting checkout(s).");
    }

    private function settle(Checkout $checkout): void
    {
        try {
            if ($checkout->customer->status instanceof Active) {
                PlaceCheckoutOrders::run($checkout);

                return;
            }
        } catch (OrderRefusal) {
            // The cart can no longer be placed as it was confirmed: cancel it below.
        }

        DB::transaction(function () use ($checkout): void {
            $cancelled = Checkout::query()->whereKey($checkout->id)->where('status', CheckoutStatus::AwaitingActivation)
                ->update(['status' => CheckoutStatus::Cancelled, 'cancelled_at' => now(), 'cancel_reason' => 'not_placeable']);

            if ($cancelled === 1) {
                NotifyOrderCustomer::run($checkout->customer->phone, OrderMessage::CheckoutCancelled);
            }
        });
    }
}
