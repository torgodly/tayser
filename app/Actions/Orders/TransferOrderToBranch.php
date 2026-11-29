<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Enums\Governance\AuditEvent;
use App\Enums\Orders\OrderEventType;
use App\Enums\Orders\OrderHoldReason;
use App\Enums\Orders\OrderRefusalReason;
use App\Enums\Organizations\BranchStatus;
use App\Exceptions\Orders\OrderRefusal;
use App\Http\Portals\PortalContext;
use App\Models\Branch;
use App\Models\Order;
use App\Models\User;
use App\States\Orders\OrderStatus\NewOrder;
use App\States\Orders\OrderStatus\OnHold;
use App\Support\Orders\OrderAudit;
use App\Support\Orders\OrderLifecycle;
use App\Support\Orders\OrderStock;
use App\Support\Orders\OrderTimeline;
use App\Support\Orders\ResponseDeadline;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Moves a new order, or one held because it sold out, to another branch of the store that has the
 * items (MW-3.4 «تم تحويل الطلب»): the reservation moves (released here, reserved there under a
 * new reference) and a stock hold is lifted. Whoever may answer the order may send it to any
 * active branch of the same store (the branch manager of قرجي to فرع الظهرة). The stock rows of
 * both branches are locked together in ascending id first, so two opposite transfers never
 * deadlock between the release here and the reservation there.
 */
class TransferOrderToBranch
{
    use AsAction;

    public function handle(User $actor, Order $order, Branch $branch): Order
    {
        Gate::forUser($actor)->authorize('respond', $order);

        if ($branch->merchant_id !== $order->merchant_id || $branch->status !== BranchStatus::Active || $branch->id === $order->branch_id) {
            throw new OrderRefusal(OrderRefusalReason::BranchNotEligible);
        }

        return DB::transaction(function () use ($actor, $order, $branch): Order {
            $locked = OrderLifecycle::lock($order);
            $heldForStock = $locked->status instanceof OnHold && $locked->hold_reason === OrderHoldReason::OutOfStock && $locked->held_from === NewOrder::$name;

            if (! $locked->status instanceof NewOrder && ! $heldForStock) {
                throw new OrderRefusal(OrderRefusalReason::TransitionNotAllowed, ['status' => $locked->status->label()]);
            }

            ResponseDeadline::ensureOpen($locked);
            $from = $locked->branch;
            $items = OrderLifecycle::openItems($locked);
            OrderStock::lockAcross($items, [$from, $branch]);
            OrderStock::release($items);
            $locked->branch()->associate($branch)->save();
            OrderStock::reserve($items);
            OrderTimeline::record($locked, OrderEventType::TransferredToBranch, $actor, ['from' => $from->public_id, 'to' => $branch->public_id]);

            if ($heldForStock) {
                $locked->forceFill(['held_from' => null, 'hold_reason' => null]);
                OrderLifecycle::move($locked, NewOrder::class, OrderEventType::Resumed, $actor, ['reason' => OrderHoldReason::OutOfStock->value]);
            }

            OrderAudit::record(AuditEvent::OrderTransferred, $actor, $locked, $heldForStock ? OnHold::$name : NewOrder::$name, ['branch' => $branch->public_id]);

            return $locked;
        });
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return ['branch' => ['required', 'string', 'max:26']];
    }

    /**
     * @return array<string, string>
     */
    public function getValidationAttributes(): array
    {
        return ['branch' => __('orders.attributes.branch')];
    }

    /**
     * «تحويل إلى فرع …» (MW-3.4): the order may now belong to a branch the actor cannot see, so the
     * list opens without it and «تم تحويل الطلب» carries what it shows.
     */
    public function asController(ActionRequest $request, Order $order): RedirectResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        $branch = $merchant->branches()->where('public_id', $request->string('branch')->toString())->firstOrFail();
        $moved = $this->handle($actor, $order, $branch);
        Inertia::flash('order_result', [
            'kind' => 'transferred',
            'reference' => $moved->reference,
            'branch' => $branch->name,
            'respond_by' => $moved->respond_by->toIso8601String(),
        ]);

        return to_route('merchant.orders', array_filter(['order' => Gate::forUser($actor)->allows('view', $moved) ? $moved->public_id : null]));
    }
}
