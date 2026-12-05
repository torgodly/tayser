<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Http\Portals\PortalContext;
use App\Models\Order;
use App\Models\User;
use App\Support\Fulfilment\DeliveryOutcome;
use App\Support\Fulfilment\FulfilmentPresenter;
use Illuminate\Http\RedirectResponse;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * «الرمز من السائق» (MW-4.1 4159:62234): the code the driver reads from the customer's app at the door, entered with
 * its order, hands the order over (HandOverOrder checks and consumes it). «تم التسليم» follows; for a cash order the
 * money is then with the driver (MW-4.3).
 */
class HandOverOrderFromDriver
{
    use AsAction;

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return ['code' => ['required', 'string', 'max:12']];
    }

    /**
     * @return array<string, string>
     */
    public function getValidationAttributes(): array
    {
        return ['code' => __('fulfilment.attributes.code')];
    }

    /**
     * Hands the order over with the code the driver read out; returns the delivered order with its customer and cash.
     */
    public function handle(User $actor, Order $order, string $code): Order
    {
        $order->loadMissing('branch');
        $delivered = HandOverOrder::run($actor, $order->branch, $code, $order);

        return $delivered->loadMissing('customer')->load('cashCollection');
    }

    public function asController(ActionRequest $request, Order $order): RedirectResponse
    {
        [$actor] = PortalContext::merchantStaff($request);
        $driver = $order->loadMissing('latestDelivery.driver')->latestDelivery?->driver;
        $delivered = $this->handle($actor, $order, $request->string('code')->toString());

        return DeliveryOutcome::flash('delivered', $delivered, [
            'driver' => $driver === null ? null : FulfilmentPresenter::driverRef($driver),
            'customer' => $delivered->customer->shopperDisplayName(),
            'cash_amount' => $delivered->cashCollection?->driver_id === null ? null : $delivered->cashCollection->expected_amount,
            'cash' => $delivered->cashCollection?->public_id,
        ]);
    }
}
