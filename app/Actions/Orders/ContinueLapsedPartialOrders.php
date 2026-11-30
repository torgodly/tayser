<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Exceptions\Orders\OrderRefusal;
use App\Models\Order;
use App\States\Orders\OrderStatus\PartiallyRejected;
use App\States\Orders\OrderStatus\Preparing;
use Illuminate\Console\Command;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * A customer who did not answer a partial acceptance within 24 hours continues with the remaining
 * items (MW-3.2: they «can cancel within 24 hours»). Scheduled every five minutes; idempotent,
 * since a continued order is no longer partly rejected.
 */
class ContinueLapsedPartialOrders
{
    use AsAction;

    public string $commandSignature = 'orders:continue-lapsed-partials';

    public string $commandDescription = 'Continue partly accepted orders the customer did not answer within 24 hours.';

    public function handle(): int
    {
        $continued = 0;

        Order::query()->whereState('status', [PartiallyRejected::class, Preparing::class])
            ->where('customer_decision_by', '<=', now())
            ->chunkById(100, function ($orders) use (&$continued): void {
                foreach ($orders as $order) {
                    try {
                        ContinuePartialOrder::run(null, $order);
                        $continued++;
                    } catch (OrderRefusal) {
                        // The customer answered (or the order was held) since the query: nothing to continue.
                    }
                }
            });

        return $continued;
    }

    public function asCommand(Command $command): void
    {
        $command->info("Continued {$this->handle()} partly accepted order(s).");
    }
}
