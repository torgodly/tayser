<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Enums\Fulfilment\DeliveryFailureReason;
use App\Enums\Fulfilment\FulfilmentMessage;
use App\Enums\Fulfilment\FulfilmentRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Enums\Locale;
use App\Enums\Orders\OrderEventType;
use App\Exceptions\Fulfilment\FulfilmentRefusal;
use App\Http\Portals\PortalContext;
use App\Models\Delivery;
use App\Models\User;
use App\States\Fulfilment\DeliveryStatus\Failed;
use App\States\Fulfilment\DeliveryStatus\WithDriver as DeliveryWithDriver;
use App\States\Orders\OrderStatus\DeliveryFailed;
use App\States\Orders\OrderStatus\WithDriver;
use App\Support\Fulfilment\DeliveryFlow;
use App\Support\Fulfilment\DeliveryOutcome;
use App\Support\Fulfilment\FulfilmentAudit;
use App\Support\Orders\OrderLifecycle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The driver tells the branch the delivery failed (MW-4.2, GS6-04): the reason is logged and
 * texted to the customer, and the order is «تعذّر التسليم». After a first failure the customer has
 * 24 hours to choose a second attempt or branch pickup (or the store reschedules); after the
 * second the order returns to the branch, ready, with 3 days to collect it.
 */
class ReportDeliveryFailed
{
    use AsAction;

    public function handle(User $actor, Delivery $delivery, DeliveryFailureReason $reason, ?string $note = null): Delivery
    {
        $delivery->loadMissing('order');
        Gate::forUser($actor)->authorize('fulfil', [Delivery::class, $delivery->order]);
        $note = $note === null || trim($note) === '' ? null : mb_substr(trim($note), 0, 500);

        if ($reason === DeliveryFailureReason::Other && $note === null) {
            throw new FulfilmentRefusal(FulfilmentRefusalReason::NoteRequired);
        }

        return DB::transaction(function () use ($actor, $delivery, $reason, $note): Delivery {
            $order = OrderLifecycle::lock($delivery->order);
            $attempt = Delivery::query()->lockForUpdate()->findOrFail($delivery->id);

            if (! $attempt->status instanceof DeliveryWithDriver || ! $order->status instanceof WithDriver) {
                throw new FulfilmentRefusal(FulfilmentRefusalReason::TransitionNotAllowed, ['status' => $attempt->status->label()]);
            }

            $last = $attempt->isLastAttempt();
            $attempt->forceFill(['failed_at' => now(), 'failure_reason' => $reason, 'failure_note' => $note, 'customer_choice_by' => $last ? null : now()->addHours(Delivery::CHOICE_HOURS)]);
            $attempt->status->transitionTo(Failed::class);
            OrderLifecycle::move($order, DeliveryFailed::class, OrderEventType::DeliveryFailed, $actor, ['delivery' => $attempt->public_id, 'reason' => $reason->value, 'attempt' => $attempt->attempt_no]);
            FulfilmentAudit::order(AuditEvent::DeliveryFailed, $actor, $order, ['delivery' => $attempt->public_id, 'attempt' => $attempt->attempt_no], $note ?? $reason->value);

            if ($last) {
                return DeliveryFlow::returnToBranch($order, $attempt, $actor);
            }

            NotifyFulfilmentCustomer::run($order, FulfilmentMessage::DeliveryFailed, ['reason' => $reason->label(Locale::Arabic->value)]);

            return $attempt;
        });
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', Rule::in(array_map(fn (DeliveryFailureReason $reason): string => $reason->value, DeliveryFailureReason::merchantChoices()))],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getValidationAttributes(): array
    {
        return ['reason' => __('fulfilment.attributes.reason'), 'note' => __('fulfilment.attributes.note')];
    }

    /**
     * «تعذّر التوصيل» with its reason: the second attempt's window next (MW-4.2 «موعد المحاولة الثانية»), or after
     * the last attempt «تعذّر التوصيل مرتين» with the order back at the branch for 3 days.
     */
    public function asController(ActionRequest $request, Delivery $delivery): RedirectResponse
    {
        [$actor] = PortalContext::merchantStaff($request);
        $note = $request->validated('note');
        $attempt = $this->handle($actor, $delivery, DeliveryFailureReason::from($request->string('reason')->toString()), is_string($note) ? $note : null);
        $attempt->loadMissing('order.branch');

        return DeliveryOutcome::flash($attempt->pickup_by === null ? 'failed' : 'returned_after_two', $attempt->order, [
            'delivery' => $attempt->public_id,
            'attempt_no' => $attempt->attempt_no,
            'reason' => $request->string('reason')->toString(),
            'branch' => $attempt->order->branch->name,
            'pickup_by' => $attempt->pickup_by?->toIso8601String(),
        ]);
    }
}
