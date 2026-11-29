<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Data\Orders\CheckoutCart;
use App\Enums\Orders\CheckoutStatus;
use App\Enums\Orders\OrderNotice;
use App\Enums\Orders\OrderRefusalReason;
use App\Enums\Orders\OrderSource;
use App\Enums\Orders\PaymentType;
use App\Enums\Organizations\BranchAcceptanceMode;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\Checkout;
use App\Models\Order;
use App\Support\Orders\CartReview;
use App\Support\Orders\CustomerGate;
use App\Support\Orders\OrderCapacity;
use App\Support\Orders\OrderPlacement;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Places a confirmed checkout: the cart is reviewed once more, then one order per merchant is
 * created with its snapshot, the customer's capacity held and the stock reserved at each branch
 * (Orders lock order: checkout, customer, stock rows by id). Each merchant is told at once with
 * its deadline (GS3-01, GS3-03), and branches on automatic acceptance accept straight away
 * (GS5-07). Placing a placed checkout returns its orders.
 */
class PlaceCheckoutOrders
{
    use AsAction;

    public function __construct(private readonly CartReview $review, private readonly OrderCapacity $capacity) {}

    /**
     * @return Collection<int, Order>
     */
    public function handle(Checkout $checkout): Collection
    {
        $orders = DB::transaction(function () use ($checkout): Collection {
            $locked = Checkout::query()->with('customer')->lockForUpdate()->findOrFail($checkout->id);

            if ($locked->status === CheckoutStatus::Placed) {
                return $locked->orders()->get();
            }

            if (! in_array($locked->status, [CheckoutStatus::AwaitingCustomerCode, CheckoutStatus::AwaitingActivation], true)) {
                throw new OrderRefusal(OrderRefusalReason::CheckoutNotOpen);
            }

            return $this->place($locked)->each(fn (Order $order) => NotifyOrderTeam::run($order, OrderNotice::NewOrder));
        });

        return $orders->map(fn (Order $order): Order => $order->branch->acceptance_mode === BranchAcceptanceMode::Auto && $order->wasRecentlyCreated
            ? AutoAcceptOrder::run($order)
            : $order);
    }

    /**
     * @return Collection<int, Order>
     */
    private function place(Checkout $checkout): Collection
    {
        $customer = $checkout->customer;
        $cart = CheckoutCart::fromCheckout($checkout);

        if (CustomerGate::mustWaitForActivation($customer, $cart->paymentType)) {
            throw new OrderRefusal(OrderRefusalReason::ActivationRequired);
        }

        $planned = $this->review->review($cart);

        if ($cart->paymentType === PaymentType::Installment) {
            $this->capacity->ensureAffordable($customer, $planned);
        }

        $orders = OrderPlacement::place($customer, $planned, OrderSource::App, $cart->paymentType, $cart->fulfilment, $cart->deliveryAddress, $checkout);
        $checkout->forceFill(['status' => CheckoutStatus::Placed, 'placed_at' => now()])->save();

        return $orders;
    }
}
