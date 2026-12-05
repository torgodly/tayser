<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Http\Portals\PortalContext;
use App\Models\Delivery;
use App\Models\User;
use App\Support\Fulfilment\DeliveryFlow;
use App\Support\Fulfilment\DeliveryOutcome;
use App\Support\Orders\OrderLifecycle;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The store reschedules a failed delivery (MW-4.2 «إعادة الجدولة»): a second attempt opens,
 * optionally at a slot within the next 7 days, and the order is back «بانتظار سائق».
 */
class RescheduleDelivery
{
    use AsAction;

    public function handle(User $actor, Delivery $failed, ?CarbonImmutable $slot = null): Delivery
    {
        $failed->loadMissing('order');
        Gate::forUser($actor)->authorize('fulfil', [Delivery::class, $failed->order]);

        return DB::transaction(function () use ($actor, $failed, $slot): Delivery {
            $order = OrderLifecycle::lock($failed->order);
            $attempt = Delivery::query()->lockForUpdate()->findOrFail($failed->id);

            return DeliveryFlow::reschedule($order, $attempt, $slot, $actor);
        });
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return ['scheduled_for' => ['nullable', 'date']];
    }

    /**
     * @return array<string, string>
     */
    public function getValidationAttributes(): array
    {
        return ['scheduled_for' => __('fulfilment.attributes.scheduled_for')];
    }

    /**
     * «موعد المحاولة الثانية» (MW-4.2): a slot the store chose; the order waits for a driver again.
     */
    public function asController(ActionRequest $request, Delivery $delivery): RedirectResponse
    {
        [$actor] = PortalContext::merchantStaff($request);
        $slot = $request->validated('scheduled_for');
        $next = $this->handle($actor, $delivery, is_string($slot) ? Date::parse($slot)->toImmutable() : null);

        $delivery->refresh();

        return DeliveryOutcome::flash('rescheduled', $next->order, [
            'attempt_no' => $next->attempt_no,
            'scheduled_for' => $next->scheduled_for?->toIso8601String(),
            'reason' => $delivery->failure_reason?->value,
            'reason_note' => $delivery->failure_note,
        ]);
    }
}
