<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Enums\Fulfilment\FulfilmentRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Enums\Orders\OrderEventType;
use App\Enums\Organizations\BranchStatus;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Exceptions\Fulfilment\FulfilmentRefusal;
use App\Http\Portals\PortalContext;
use App\Models\Branch;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\PickupCode;
use App\Models\User;
use App\States\Orders\OrderStatus\Ready;
use App\Support\Fulfilment\FulfilmentAudit;
use App\Support\Fulfilment\FulfilmentPresenter;
use App\Support\Fulfilment\HandoverDesk;
use App\Support\Fulfilment\PickupCodeCheck;
use App\Support\Orders\OrderLifecycle;
use App\Support\Orders\OrderStock;
use App\Support\Orders\OrderTimeline;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * «حوّل الطلب إلى قرجي» (MW-1.4 4113:20696, GS6-03): the customer shows a ready order's code at another branch of
 * the store, so the order moves to the branch where the code was entered and is handed over there. The customer's
 * code proves they are at the counter; the order must be ready (a code with a driver or after a failed delivery
 * stays with its branch) and every line must be in stock here. Locks follow the Orders lock order (ADR 0006 Orders
 * §6): the customer and the order, the code, then the lines' stock rows at both branches in one ascending-id pass;
 * the reservation is released at the old branch and taken here under a new reference. Nothing is handed over yet.
 */
class TransferOrderForHandover
{
    use AsAction;

    public function handle(User $actor, Branch $branch, string $code): Order
    {
        Gate::forUser($actor)->authorize('handOverAt', [Delivery::class, $branch]);
        PickupCodeCheck::ensureNotThrottled($actor, $branch, true);
        $code = trim($code);
        $pickup = PickupCodeCheck::isWellFormed($code) ? PickupCodeCheck::find($branch, $code, null) : null;

        if ($pickup === null) {
            throw PickupCodeCheck::unknown($actor, $branch, true);
        }

        return DB::transaction(function () use ($actor, $branch, $pickup): Order {
            $locked = OrderLifecycle::lock($pickup->loadMissing('order')->order);
            $lockedCode = PickupCode::query()->lockForUpdate()->findOrFail($pickup->id);

            if ($lockedCode->used_at !== null || $lockedCode->isLocked(now()) || ! $locked->status instanceof Ready) {
                throw new FulfilmentRefusal(FulfilmentRefusalReason::NotHandoverable);
            }

            if ($locked->branch_id === $branch->id) {
                return $locked;
            }

            if ($branch->status !== BranchStatus::Active) {
                throw new FulfilmentRefusal(FulfilmentRefusalReason::BranchNotEligible);
            }

            $this->move($actor, $locked, $branch);

            return $locked;
        });
    }

    /**
     * Releases the lines at the order's branch and reserves them here, under the locks of both branches' rows.
     */
    private function move(User $actor, Order $order, Branch $branch): void
    {
        $from = $order->branch;
        $items = OrderLifecycle::openItems($order);
        OrderStock::lockAcross($items, [$from, $branch]);
        OrderStock::release($items);
        $order->branch()->associate($branch)->save();

        try {
            OrderStock::reserve($items);
        } catch (CatalogRefusal) {
            throw new FulfilmentRefusal(FulfilmentRefusalReason::TransferUnavailable);
        }

        OrderTimeline::record($order, OrderEventType::TransferredToBranch, $actor, ['from' => $from->public_id, 'to' => $branch->public_id, 'at_handover' => true]);
        FulfilmentAudit::order(AuditEvent::OrderTransferred, $actor, $order, ['from' => $from->public_id, 'branch' => $branch->public_id]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return ['code' => ['required', 'string', 'max:12']];
    }

    /**
     * The window's transfer step: the order as moved, then the window previews it for the handover as usual. Only
     * branch-bound staff transfer; the owner already enters codes at each order's own branch.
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

        return response()->json(['order' => FulfilmentPresenter::preview($order->loadMissing(['customer', 'branch', 'items']))]);
    }
}
