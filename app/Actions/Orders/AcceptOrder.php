<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Enums\Governance\AuditEvent;
use App\Enums\Orders\OrderEventType;
use App\Models\Order;
use App\Models\User;
use App\States\Orders\OrderStatus\Accepted;
use App\States\Orders\OrderStatus\NewOrder;
use App\Support\Orders\OrderAcceptance;
use App\Support\Orders\OrderAudit;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The merchant confirms every item is available and accepts the whole order within the window
 * (MW-3.2 «تأكيد التوفر», GS5-01/02): the stock reserved at confirmation and the customer's
 * capacity hold are kept, the bank pins the plan, the sale is posted and the customer is texted.
 * If something changed since the order was placed it goes on hold instead, with the reason.
 */
class AcceptOrder
{
    use AsAction;

    public function __construct(private readonly OrderAcceptance $acceptance) {}

    public function handle(User $actor, Order $order): Order
    {
        Gate::forUser($actor)->authorize('respond', $order);

        return $this->acceptance->decide($order, $actor, Accepted::class, function (Order $locked) use ($actor): void {
            OrderAcceptance::finalize($locked, $actor, OrderEventType::Accepted);
            OrderAudit::record(AuditEvent::OrderAccepted, $actor, $locked, NewOrder::$name);
        });
    }
}
