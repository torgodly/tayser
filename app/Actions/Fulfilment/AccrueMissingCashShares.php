<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Enums\Orders\PaymentType;
use App\Models\Order;
use App\Models\ShareAccrual;
use App\States\Orders\OrderStatus\Completed;
use App\States\Orders\OrderStatus\Delivered;
use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * A safety net for the AccrueCashShareOnDelivery listener (wave 3 M1), which runs after the
 * delivery commits and so can be lost if it throws: any delivered cash order without a share
 * accrual gets one, as of its delivery. Scheduled hourly; idempotent, as the accrual is.
 */
class AccrueMissingCashShares
{
    use AsAction;

    public string $commandSignature = 'fulfilment:accrue-missing-cash-shares';

    public string $commandDescription = 'Accrue Tayser\'s share of delivered cash orders that have none.';

    public function handle(): int
    {
        $accrued = 0;

        Order::query()->where('payment_type', PaymentType::Cash)->where('total_amount', '>', 0)
            ->whereState('status', [Delivered::class, Completed::class])
            ->whereNotExists(fn (Builder $accrual) => $accrual->selectRaw('1')->from((new ShareAccrual)->getTable())
                ->whereColumn('share_accruals.source_id', 'orders.id')->where('share_accruals.source_type', (new Order)->getMorphClass()))
            ->with('merchant')
            ->lazyById(100)
            ->each(function (Order $order) use (&$accrued): void {
                $accrued += AccrueCashShareOnDelivery::run($order) === null ? 0 : 1;
            });

        return $accrued;
    }

    public function asCommand(Command $command): void
    {
        $command->info("Accrued {$this->handle()} missing cash share(s).");
    }
}
