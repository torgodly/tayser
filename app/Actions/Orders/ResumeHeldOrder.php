<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Enums\Governance\AuditEvent;
use App\Models\Order;
use App\Models\User;
use App\States\Orders\OrderStatus\OnHold;
use App\Support\Orders\OrderAudit;
use App\Support\Orders\OrderHolds;
use App\Support\Orders\OrderLifecycle;
use App\Support\Orders\ResponseDeadline;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The merchant takes an order off hold once its cause is gone (MW-3.4): the stock is back, the
 * customer's capacity fits again, the customer was reinstated, or (for an unreachable bank) to
 * retry. The order returns to the status it was held from, and a paused deadline resumes with
 * the time it had left. Refused while the cause remains.
 */
class ResumeHeldOrder
{
    use AsAction;

    public function __construct(private readonly OrderHolds $holds) {}

    public function handle(User $actor, Order $order): Order
    {
        Gate::forUser($actor)->authorize('respond', $order);

        return DB::transaction(function () use ($actor, $order): Order {
            $locked = OrderLifecycle::lock($order);
            ResponseDeadline::ensureOpen($locked);
            $reason = $locked->hold_reason?->value;
            $this->holds->resume($locked, $actor);
            OrderAudit::record(AuditEvent::OrderResumed, $actor, $locked, OnHold::$name, [], $reason);

            return $locked;
        });
    }
}
