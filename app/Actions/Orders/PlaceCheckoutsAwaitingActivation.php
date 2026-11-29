<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Enums\Orders\CheckoutStatus;
use App\Enums\Orders\OrderMessage;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Exceptions\Customers\CustomerActionRefused;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\Checkout;
use App\States\Customers\Active;
use App\States\Customers\PendingActivation;
use Illuminate\Console\Command;
use Illuminate\Database\DetectsConcurrencyErrors;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Lorisleiva\Actions\Concerns\AsAction;
use Throwable;

/**
 * GS3-06: sends the orders of checkouts that waited for the bank as soon as the customer is
 * active. A checkout that can no longer be placed (the bank rejected the customer, the cart
 * changed, the stock or the capacity no longer fits) is cancelled and the customer is told to
 * review it. Every checkout is settled on its own: a deadlock is retried, and any other failure is
 * logged and left waiting for the next run, so one checkout never stops the others. Scheduled
 * every minute; idempotent, since only waiting checkouts are picked up and placing or cancelling
 * re-checks the status under the checkout lock.
 */
class PlaceCheckoutsAwaitingActivation
{
    use AsAction, DetectsConcurrencyErrors;

    public const int ATTEMPTS = 3;

    public string $commandSignature = 'orders:place-awaiting-activation';

    public string $commandDescription = 'Place checkouts that waited for the customer\'s bank activation.';

    /**
     * @return int the checkouts placed or cancelled
     */
    public function handle(): int
    {
        $settled = 0;

        Checkout::query()->where('status', CheckoutStatus::AwaitingActivation)
            ->whereHas('customer', fn ($customers) => $customers->whereNot('status', PendingActivation::$name))
            ->with('customer')
            ->chunkById(100, function ($checkouts) use (&$settled): void {
                foreach ($checkouts as $checkout) {
                    $settled += $this->settle($checkout) ? 1 : 0;
                }
            });

        return $settled;
    }

    public function asCommand(Command $command): void
    {
        $command->info("Settled {$this->handle()} waiting checkout(s).");
    }

    private function settle(Checkout $checkout): bool
    {
        try {
            if ($checkout->customer->status instanceof Active) {
                $this->place($checkout);

                return true;
            }
        } catch (OrderRefusal|CustomerActionRefused|CatalogRefusal) {
            // The cart can no longer be placed as it was confirmed: cancel it below.
        } catch (Throwable $failure) {
            Log::warning('A checkout waiting for activation could not be settled; it stays waiting.', [
                'checkout' => $checkout->public_id,
                'exception' => $failure::class,
                'message' => $failure->getMessage(),
            ]);

            return false;
        }

        return $this->cancel($checkout);
    }

    /**
     * Places the checkout, retrying when the database chose it as a deadlock victim.
     */
    private function place(Checkout $checkout): void
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                PlaceCheckoutOrders::run($checkout);

                return;
            } catch (Throwable $failure) {
                if ($attempt >= self::ATTEMPTS || ! $this->causedByConcurrencyError($failure)) {
                    throw $failure;
                }
            }
        }
    }

    private function cancel(Checkout $checkout): bool
    {
        return DB::transaction(function () use ($checkout): bool {
            $cancelled = Checkout::query()->whereKey($checkout->id)->where('status', CheckoutStatus::AwaitingActivation)
                ->update(['status' => CheckoutStatus::Cancelled, 'cancelled_at' => now(), 'cancel_reason' => 'not_placeable']);

            if ($cancelled === 1) {
                NotifyOrderCustomer::run($checkout->customer->phone, OrderMessage::CheckoutCancelled);
            }

            return $cancelled === 1;
        });
    }
}
