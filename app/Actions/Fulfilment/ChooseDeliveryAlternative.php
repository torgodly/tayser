<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Enums\Fulfilment\DeliveryAlternative;
use App\Enums\Fulfilment\FulfilmentNotice;
use App\Enums\Fulfilment\FulfilmentRefusalReason;
use App\Exceptions\Fulfilment\FulfilmentRefusal;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\Order;
use App\Support\Fulfilment\DeliveryFlow;
use App\Support\Orders\OrderLifecycle;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Customer step after a failed delivery (MW-1.4 «تعذّر التسليم», within 24 hours): a second
 * attempt, at a time they pick or the store sets, or collecting at the branch (3 days). The
 * branch team is told.
 */
class ChooseDeliveryAlternative
{
    use AsAction;

    public function handle(Customer $customer, Order $order, DeliveryAlternative $choice, ?CarbonImmutable $slot = null): Delivery
    {
        if ($order->customer_id !== $customer->id) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($customer, $order, $choice, $slot): Delivery {
            $locked = OrderLifecycle::lock($order);
            $attempt = DeliveryFlow::currentAttempt($locked);
            DeliveryFlow::ensureFailed($attempt);

            if ($attempt->customer_choice_by === null || $attempt->customer_choice_by->isPast()) {
                throw new FulfilmentRefusal(FulfilmentRefusalReason::ChoiceWindowClosed);
            }

            $result = $choice === DeliveryAlternative::SecondAttempt
                ? DeliveryFlow::reschedule($locked, $attempt, $slot, $customer)
                : DeliveryFlow::returnToBranch($locked, $attempt, $customer);
            NotifyFulfilmentTeam::run($locked, FulfilmentNotice::CustomerChoseAlternative, ['choice' => $choice->value]);

            return $result;
        });
    }
}
