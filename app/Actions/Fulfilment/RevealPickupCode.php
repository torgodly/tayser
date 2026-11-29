<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Data\Fulfilment\PickupCodeView;
use App\Enums\Fulfilment\FulfilmentRefusalReason;
use App\Exceptions\Fulfilment\FulfilmentRefusal;
use App\Models\Customer;
use App\Models\Order;
use App\Support\Fulfilment\PickupCodes;
use App\Support\Orders\OrderLifecycle;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Customer step: shows the order's handover code (C-5.3, R7.4) once the order is ready, out with
 * the driver or back from a failed delivery; the first reveal issues it. With `refresh` a new
 * code replaces the old one (attempts start again, a running lock stays).
 */
class RevealPickupCode
{
    use AsAction;

    public function handle(Customer $customer, Order $order, bool $refresh = false): PickupCodeView
    {
        if ($order->customer_id !== $customer->id) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($order, $refresh): PickupCodeView {
            $locked = OrderLifecycle::lock($order);

            if (! PickupCodes::isHandoverable($locked)) {
                throw new FulfilmentRefusal(FulfilmentRefusalReason::NotHandoverable);
            }

            $pickup = $refresh ? PickupCodes::refresh($locked) : PickupCodes::forOrder($locked);

            return PickupCodeView::of($locked, $pickup);
        });
    }
}
