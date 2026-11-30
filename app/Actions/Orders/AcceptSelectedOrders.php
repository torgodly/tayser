<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Exceptions\Orders\OrderRefusal;
use App\Http\Portals\PortalContext;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * «قبول المحدد» on the orders table (MW-3.0 bulk bar): accepts each selected order on its own through
 * AcceptOrder, so one order put on hold or refused (deadline passed, already answered) never stops the
 * others. Returns how many were accepted, held and refused.
 */
class AcceptSelectedOrders
{
    use AsAction;

    /**
     * @param  iterable<Order>  $orders
     * @return array{accepted: int, held: int, refused: int}
     */
    public function handle(User $actor, iterable $orders): array
    {
        $result = ['accepted' => 0, 'held' => 0, 'refused' => 0];

        foreach ($orders as $order) {
            try {
                AcceptOrder::run($actor, $order);
                $result['accepted']++;
            } catch (OrderRefusal $refusal) {
                $result[$order->refresh()->hold_reason === null ? 'refused' : 'held']++;
            }
        }

        return $result;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'orders' => ['required', 'array', 'min:1', 'max:50'],
            'orders.*' => ['required', 'string', 'max:26'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getValidationAttributes(): array
    {
        return ['orders' => __('orders.attributes.orders'), 'orders.*' => __('orders.attributes.order')];
    }

    public function asController(ActionRequest $request): RedirectResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);

        /** @var list<string> $ids */
        $ids = $request->validated('orders');
        $orders = Order::query()->whereBelongsTo($merchant)->whereIn('public_id', $ids)->orderBy('respond_by')->orderBy('id')->get();
        Inertia::flash('order_result', ['kind' => 'bulk_accepted', ...$this->handle($actor, $orders)]);

        return back();
    }
}
