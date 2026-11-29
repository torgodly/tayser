<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Models\Delivery;
use App\Models\User;
use App\Support\Fulfilment\DeliveryFlow;
use App\Support\Orders\OrderLifecycle;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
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
}
