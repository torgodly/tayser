<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Exceptions\Fulfilment\FulfilmentRefusal;
use App\Http\Portals\PortalContext;
use App\Models\Branch;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\PickupCode;
use App\Models\User;
use App\Support\Fulfilment\CodeEntry;
use App\Support\Fulfilment\FulfilmentPresenter;
use App\Support\Fulfilment\Handover;
use App\Support\Fulfilment\HandoverDesk;
use App\Support\Fulfilment\PickupCodeCheck;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Confirms the handover with the customer's code (MW-1.4 «تم التسليم», GS6-01/02): at the
 * branch, or for an order out with a driver who read the code at the door. The code is checked
 * again (wrong: an attempt; 3: a 15-minute lock; another branch: refused) and consumed, and the
 * staff member's suspicious-entry count starts over; the order
 * is delivered through the Orders contract, so the plan starts (OrderDelivered). A cash order's
 * cash is then with the driver, or taken at the branch.
 */
class HandOverOrder
{
    use AsAction;

    public function handle(User $actor, Branch $branch, string $code, ?Order $order = null): Order
    {
        Gate::forUser($actor)->authorize('handOverAt', [Delivery::class, $branch]);

        $delivered = CodeEntry::attempt($actor, $branch, $code, $order, function (Order $locked, PickupCode $pickup) use ($actor): Order {
            $pickup->forceFill(['used_at' => now(), 'attempts' => 0, 'locked_until' => null])->save();

            return Handover::complete($locked, $actor);
        });
        PickupCodeCheck::cleared($actor);

        return $delivered;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return ['code' => ['required', 'string', 'max:12']];
    }

    /**
     * «إتمام التسليم» in the global window (MW-1.4 «تم التسليم»): the delivered order as JSON, or the refusal.
     */
    public function asController(ActionRequest $request): JsonResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        $code = $request->string('code')->toString();

        try {
            $order = $this->handle($actor, HandoverDesk::branchFor($actor, $merchant, $code), $code);
        } catch (FulfilmentRefusal $refusal) {
            return HandoverDesk::refusal($refusal);
        }

        return response()->json(['order' => [
            ...FulfilmentPresenter::preview($order->loadMissing(['customer', 'branch', 'items'])),
            'first_transfer_on' => HandoverDesk::firstTransfer($order),
        ]]);
    }
}
