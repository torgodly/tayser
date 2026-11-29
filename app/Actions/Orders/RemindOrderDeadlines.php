<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Enums\Orders\OrderEventType;
use App\Enums\Orders\OrderNotice;
use App\Models\Order;
use App\States\Orders\OrderStatus\NewOrder;
use App\Support\Orders\OrderTimeline;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Warns the merchant when a new order has less than 2 hours left before the auto-reject
 * (MW-3.0 «مهلة تقترب»). Scheduled every five minutes; each order is reminded once.
 */
class RemindOrderDeadlines
{
    use AsAction;

    public const int WARN_HOURS = 2;

    public string $commandSignature = 'orders:remind-deadlines';

    public string $commandDescription = 'Warn merchants about orders with less than 2 hours left to answer.';

    public function handle(): int
    {
        $reminded = 0;

        Order::query()->whereState('status', NewOrder::class)->whereNull('deadline_reminded_at')
            ->where('respond_by', '>', now())->where('respond_by', '<=', now()->addHours(self::WARN_HOURS))
            ->with('customer')
            ->chunkById(100, function ($orders) use (&$reminded): void {
                foreach ($orders as $order) {
                    $reminded += $this->remind($order) ? 1 : 0;
                }
            });

        return $reminded;
    }

    public function asCommand(Command $command): void
    {
        $command->info("Reminded {$this->handle()} order(s).");
    }

    private function remind(Order $order): bool
    {
        return DB::transaction(function () use ($order): bool {
            $updated = Order::query()->whereKey($order->id)->whereNull('deadline_reminded_at')->update(['deadline_reminded_at' => now()]);

            if ($updated !== 1) {
                return false;
            }

            OrderTimeline::record($order, OrderEventType::DeadlineReminded, null, ['respond_by' => $order->respond_by->toIso8601String()]);
            NotifyOrderTeam::run($order, OrderNotice::DeadlineNear);

            return true;
        });
    }
}
