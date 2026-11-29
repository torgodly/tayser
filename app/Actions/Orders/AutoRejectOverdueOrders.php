<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Enums\Orders\OrderEventType;
use App\Enums\Orders\OrderMessage;
use App\Enums\Orders\OrderNotice;
use App\Enums\Orders\OrderRejectionReason;
use App\Models\Order;
use App\States\Orders\OrderStatus\AutoRejected;
use App\States\Orders\OrderStatus\NewOrder;
use App\States\Orders\OrderStatus\OnHold;
use App\Support\Orders\OrderLifecycle;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Rejects orders the merchant did not answer within the response window (GS5-05, MW-3.4): stock
 * and capacity come back, the customer and the merchant are told, and the reason `no_reply` is
 * kept for Tayser's monitoring (A-5.1). A new order held before acceptance keeps counting, except
 * while the bank is unreachable (the deadline is paused). Scheduled every five minutes;
 * idempotent, since a rejected order is no longer waiting.
 */
class AutoRejectOverdueOrders
{
    use AsAction;

    public string $commandSignature = 'orders:auto-reject-overdue';

    public string $commandDescription = 'Reject orders not answered within the response window.';

    public function handle(): int
    {
        $rejected = 0;

        self::overdue()->chunkById(100, function ($orders) use (&$rejected): void {
            foreach ($orders as $order) {
                $rejected += $this->reject($order) ? 1 : 0;
            }
        });

        return $rejected;
    }

    public function asCommand(Command $command): void
    {
        $command->info("Auto-rejected {$this->handle()} order(s).");
    }

    /**
     * @return Builder<Order>
     */
    private static function overdue(): Builder
    {
        return Order::query()->where('respond_by', '<=', now())->where(fn (Builder $waiting) => $waiting
            ->whereState('status', NewOrder::class)
            ->orWhere(fn (Builder $held) => $held->whereState('status', OnHold::class)
                ->where('held_from', NewOrder::$name)->whereNull('deadline_paused_at')));
    }

    private function reject(Order $order): bool
    {
        return DB::transaction(function () use ($order): bool {
            $locked = OrderLifecycle::lock($order);
            $waiting = $locked->status instanceof NewOrder || ($locked->status instanceof OnHold && $locked->held_from === NewOrder::$name);

            if (! $waiting || $locked->deadline_paused_at !== null || $locked->respond_by->isFuture()) {
                return false;
            }

            OrderLifecycle::close($locked, AutoRejected::class, OrderEventType::AutoRejected, null, OrderRejectionReason::NoReply);
            NotifyOrderTeam::run($locked, OrderNotice::AutoRejected);
            NotifyOrderCustomer::run($locked->customer->phone, OrderMessage::AutoRejected, [
                'reference' => (string) $locked->reference,
                'store' => $locked->merchant->displayName(),
            ]);

            return true;
        });
    }
}
