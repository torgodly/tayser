<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Actions\TayserShare\AccrueTayserShare;
use App\Data\TayserShare\ShareAccrualData;
use App\Enums\Ledger\SaleType;
use App\Events\Orders\OrderDelivered;
use App\Models\Order;
use App\Models\ShareAccrual;
use Carbon\CarbonImmutable;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Accrues Tayser's cash share when a cash sale is delivered (rules.md R5.2, ADR 0006 Orders §14):
 * the customer's cash price × (p/2)/(1+p/2) at the order's snapshot rate, on the Tripoli day of
 * delivery. Installment orders accrue per transferred installment instead (Transfers domain).
 * Listens to OrderDelivered (after commit); idempotent per order.
 */
class AccrueCashShareOnDelivery
{
    use AsAction;

    public function handle(Order $order): ?ShareAccrual
    {
        if ($order->isInstallment() || $order->total_amount <= 0) {
            return null;
        }

        $order->loadMissing('merchant');

        return AccrueTayserShare::run(new ShareAccrualData(
            merchant: $order->merchant,
            source: $order,
            saleType: SaleType::Cash,
            baseAmount: $order->total(),
            rateBps: $order->rate_bps,
            at: CarbonImmutable::instance($order->delivered_at ?? now()),
        ));
    }

    public function asListener(OrderDelivered $event): void
    {
        $this->handle($event->order);
    }
}
