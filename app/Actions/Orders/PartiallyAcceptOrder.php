<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Data\Orders\ItemRejection;
use App\Enums\Governance\AuditEvent;
use App\Enums\Orders\OrderEventType;
use App\Enums\Orders\OrderItemStatus;
use App\Enums\Orders\OrderMessage;
use App\Enums\Orders\OrderRefusalReason;
use App\Enums\Orders\OrderRejectionReason;
use App\Exceptions\Orders\OrderRefusal;
use App\Http\Portals\PortalContext;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\States\Orders\OrderStatus\NewOrder;
use App\States\Orders\OrderStatus\PartiallyRejected;
use App\Support\Money\Lyd;
use App\Support\Orders\OrderAcceptance;
use App\Support\Orders\OrderAudit;
use App\Support\Orders\OrderLifecycle;
use App\Support\Orders\OrderPlacement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The merchant rejects some items with a reason and accepts the rest (MW-3.2 «رفض جزئي»,
 * GS5-03): the rejected lines give back their stock and capacity, the order's total and monthly
 * installment are recalculated, and the customer has 24 hours to continue with the rest or cancel
 * (silence continues). At least one item must be kept and one rejected.
 */
class PartiallyAcceptOrder
{
    use AsAction;

    public const int CUSTOMER_DECISION_HOURS = 24;

    public function __construct(private readonly OrderAcceptance $acceptance) {}

    /**
     * @param  list<ItemRejection>  $rejections
     */
    public function handle(User $actor, Order $order, array $rejections): Order
    {
        Gate::forUser($actor)->authorize('respond', $order);
        $rejected = $this->validated($order, $rejections);

        return $this->acceptance->decide($order, $actor, PartiallyRejected::class, function (Order $locked) use ($actor, $rejected): void {
            $this->apply($locked, $actor, $rejected);
        });
    }

    /**
     * @param  list<ItemRejection>  $rejections
     * @return array<int, OrderRejectionReason> reasons keyed by item id
     */
    private function validated(Order $order, array $rejections): array
    {
        $reasons = [];

        foreach ($rejections as $rejection) {
            if ($rejection->item->order_id !== $order->id) {
                throw new OrderRefusal(OrderRefusalReason::ItemNotInOrder);
            }

            if (! in_array($rejection->reason, OrderRejectionReason::merchantChoices(), true)) {
                throw new OrderRefusal(OrderRefusalReason::ReasonNotAllowed);
            }

            $reasons[$rejection->item->id] = $rejection->reason;
        }

        if ($reasons === [] || count($reasons) >= $order->items()->count()) {
            throw new OrderRefusal(OrderRefusalReason::PartialNeedsBoth);
        }

        return $reasons;
    }

    /**
     * @param  array<int, OrderRejectionReason>  $rejected
     */
    private function apply(Order $order, User $actor, array $rejected): void
    {
        $dropped = $order->items->filter(fn (OrderItem $item): bool => isset($rejected[$item->id]))->values();
        OrderLifecycle::release($dropped);
        $dropped->each(fn (OrderItem $item): bool => $item->forceFill(['status' => OrderItemStatus::Rejected, 'rejection_reason' => $rejected[$item->id]])->save());

        $kept = OrderLifecycle::openItems($order);
        $kept->each(fn (OrderItem $item): bool => $item->forceFill(['status' => OrderItemStatus::Accepted])->save());
        $order->forceFill([
            ...OrderPlacement::totalsOf($order, $kept),
            'customer_decision_by' => now()->addHours(self::CUSTOMER_DECISION_HOURS),
            'accepted_at' => now(),
            'accepted_by_id' => $actor->id,
        ]);

        OrderLifecycle::move($order, PartiallyRejected::class, OrderEventType::PartiallyAccepted, $actor, [
            'rejected_items' => $dropped->map(fn (OrderItem $item): array => ['item' => $item->public_id, 'reason' => $rejected[$item->id]->value])->all(),
            'total_amount' => $order->total_amount,
        ]);
        OrderAudit::record(AuditEvent::OrderPartiallyAccepted, $actor, $order, NewOrder::$name, ['total_amount' => $order->total_amount]);
        NotifyOrderCustomer::run($order->customer->phone, OrderMessage::PartiallyAccepted, [
            'reference' => (string) $order->reference,
            'total' => $order->total()->format(),
            'monthly' => Lyd::ofDirham((int) $order->monthly_amount)->format(),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.item' => ['required', 'string', 'max:26'],
            'items.*.reason' => ['required', 'string', Rule::in(array_map(fn (OrderRejectionReason $reason): string => $reason->value, OrderRejectionReason::merchantChoices()))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getValidationAttributes(): array
    {
        return ['items' => __('orders.attributes.items'), 'items.*.item' => __('orders.attributes.item'), 'items.*.reason' => __('orders.attributes.reason')];
    }

    /**
     * «رفض … وقبول الباقي» (MW-3.2 «رفض جزئي»); «قبول جزئي» opens over the list.
     */
    public function asController(ActionRequest $request, Order $order): RedirectResponse
    {
        [$actor] = PortalContext::merchantStaff($request);

        /** @var list<array{item: string, reason: string}> $lines */
        $lines = $request->validated('items');
        $rejections = array_map(fn (array $line): ItemRejection => new ItemRejection(
            $order->items()->where('public_id', $line['item'])->firstOrFail(),
            OrderRejectionReason::from($line['reason']),
        ), $lines);
        $this->handle($actor, $order, $rejections);
        Inertia::flash('order_result', ['kind' => 'partial']);

        return back();
    }
}
