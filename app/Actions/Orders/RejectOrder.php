<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Enums\Governance\AuditEvent;
use App\Enums\Orders\OrderEventType;
use App\Enums\Orders\OrderMessage;
use App\Enums\Orders\OrderRefusalReason;
use App\Enums\Orders\OrderRejectionReason;
use App\Exceptions\Orders\OrderRefusal;
use App\Http\Portals\PortalContext;
use App\Models\Order;
use App\Models\User;
use App\States\Orders\OrderStatus\NewOrder;
use App\States\Orders\OrderStatus\OnHold;
use App\States\Orders\OrderStatus\Rejected;
use App\Support\Orders\OrderAudit;
use App\Support\Orders\OrderLifecycle;
use App\Support\Orders\ResponseDeadline;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The merchant rejects the whole order with a reason (MW-3.2 «تأكيد الرفض», GS5-04): the
 * customer is told why, their capacity comes back at once and the stock reservation is cancelled;
 * they may order from another store. A new order or one on hold (e.g. sold out before acceptance,
 * MW-3.4) can be rejected; it cannot be undone. `other` needs a note.
 */
class RejectOrder
{
    use AsAction;

    public const int MIN_NOTE_LENGTH = 5;

    public function handle(User $actor, Order $order, OrderRejectionReason $reason, ?string $note = null): Order
    {
        Gate::forUser($actor)->authorize('respond', $order);
        $note = $note === null ? null : trim($note);

        if (! in_array($reason, OrderRejectionReason::merchantChoices(), true)) {
            throw new OrderRefusal(OrderRefusalReason::ReasonNotAllowed);
        }

        if ($reason->requiresNote() && mb_strlen((string) $note) < self::MIN_NOTE_LENGTH) {
            throw new OrderRefusal(OrderRefusalReason::NoteRequired);
        }

        return DB::transaction(function () use ($actor, $order, $reason, $note): Order {
            $locked = OrderLifecycle::lock($order);
            $before = $locked->status->getValue();
            OrderLifecycle::ensureIn($locked, [NewOrder::class, OnHold::class], Rejected::class);
            ResponseDeadline::ensureOpen($locked);
            OrderLifecycle::close($locked, Rejected::class, OrderEventType::Rejected, $actor, $reason, $note);

            OrderAudit::record(AuditEvent::OrderRejected, $actor, $locked, $before, ['rejection_reason' => $reason->value], $note ?? $reason->value);
            NotifyOrderCustomer::run($locked->customer->phone, OrderMessage::Rejected, [
                'reference' => (string) $locked->reference,
                'store' => $locked->merchant->displayName(),
                'reason' => $reason->label('ar'),
            ]);

            return $locked;
        });
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', Rule::in(array_map(fn (OrderRejectionReason $reason): string => $reason->value, OrderRejectionReason::merchantChoices()))],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getValidationAttributes(): array
    {
        return ['reason' => __('orders.attributes.reason'), 'note' => __('orders.attributes.note')];
    }

    /**
     * «رفض الطلب» (MW-3.2 «تأكيد الرفض»); «تم الرفض» opens over the list.
     */
    public function asController(ActionRequest $request, Order $order): RedirectResponse
    {
        [$actor] = PortalContext::merchantStaff($request);
        $note = $request->validated('note');
        $this->handle($actor, $order, OrderRejectionReason::from($request->string('reason')->toString()), is_string($note) ? $note : null);
        Inertia::flash('order_result', ['kind' => 'rejected']);

        return back();
    }
}
