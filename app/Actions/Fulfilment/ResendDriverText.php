<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Enums\Fulfilment\FulfilmentRefusalReason;
use App\Exceptions\Fulfilment\FulfilmentRefusal;
use App\Models\Delivery;
use App\Models\User;
use App\States\Fulfilment\DeliveryStatus\Assigned;
use App\States\Fulfilment\DeliveryStatus\WithDriver;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Sends the order to the assigned driver again (MW-4.1 «تعذّر إرسال الرسالة للسائق» → resend),
 * while the attempt is assigned or out with the driver.
 */
class ResendDriverText
{
    use AsAction;

    public function handle(User $actor, Delivery $delivery): Delivery
    {
        $delivery->loadMissing(['order.customer', 'order.merchant', 'order.branch', 'order.items', 'driver']);
        Gate::forUser($actor)->authorize('fulfil', [Delivery::class, $delivery->order]);

        if (! $delivery->status instanceof Assigned && ! $delivery->status instanceof WithDriver) {
            throw new FulfilmentRefusal(FulfilmentRefusalReason::TransitionNotAllowed, ['status' => $delivery->status->label()]);
        }

        return TextDriverAssignment::run($delivery);
    }
}
