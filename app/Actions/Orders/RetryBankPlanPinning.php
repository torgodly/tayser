<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Contracts\Orders\BankPlanPinning;
use App\Enums\Orders\OrderHoldReason;
use App\Exceptions\Orders\BankUnreachable;
use App\Models\Order;
use App\States\Orders\OrderStatus\OnHold;
use App\Support\Orders\OrderHolds;
use App\Support\Orders\OrderLifecycle;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * MW-3.4 «تعذّر القبول · المصرف لا يستجيب»: every five minutes (BankPinningRetry), asks the bank again to pin the plan
 * of each order held because it did not answer («نعيد المحاولة تلقائياً»). Once it answers, the
 * order is taken off hold through OrderHolds (back to new, the paused deadline moved by the pause)
 * and the store can accept it. Idempotent: the hold is re-checked under the order lock, and an order
 * someone resumed, rejected or that the customer cancelled meanwhile is left alone; a bank still not
 * answering leaves the order as it is for the next run.
 */
class RetryBankPlanPinning
{
    use AsAction;

    public string $commandSignature = 'orders:retry-bank-pinning';

    public string $commandDescription = 'Retry pinning the plan at the bank for orders held because the bank did not answer.';

    public function __construct(private readonly BankPlanPinning $pinning, private readonly OrderHolds $holds) {}

    /**
     * @return int the orders taken off hold
     */
    public function handle(): int
    {
        $resumed = 0;

        Order::query()->whereState('status', OnHold::class)->where('hold_reason', OrderHoldReason::BankUnreachable)
            ->chunkById(100, function ($orders) use (&$resumed): void {
                foreach ($orders as $order) {
                    $resumed += $this->retry($order) ? 1 : 0;
                }
            });

        return $resumed;
    }

    public function asCommand(Command $command): void
    {
        $command->info("Took {$this->handle()} order(s) off hold after the bank answered.");
    }

    private function retry(Order $order): bool
    {
        try {
            $this->pinning->pin($order);
        } catch (BankUnreachable) {
            return false;
        }

        return DB::transaction(function () use ($order): bool {
            $locked = OrderLifecycle::lock($order);

            if (! $locked->status instanceof OnHold || $locked->hold_reason !== OrderHoldReason::BankUnreachable) {
                return false;
            }

            $this->holds->resume($locked, null);

            return true;
        });
    }
}
