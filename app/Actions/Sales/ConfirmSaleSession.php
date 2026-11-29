<?php

declare(strict_types=1);

namespace App\Actions\Sales;

use App\Actions\Identity\VerifyOtpChallenge;
use App\Actions\Orders\AutoAcceptOrder;
use App\Enums\Orders\FulfilmentMethod;
use App\Enums\Orders\OrderNotice;
use App\Enums\Orders\OrderRefusalReason;
use App\Enums\Orders\OrderSource;
use App\Enums\Orders\PaymentType;
use App\Exceptions\Orders\OrderRefusal;
use App\Models\Customer;
use App\Models\Order;
use App\Models\SaleSession;
use App\Notifications\Orders\OrderNotification;
use App\States\Sales\SaleSessionStatus\Confirmed;
use App\Support\Orders\OrderCapacity;
use App\Support\Orders\OrderPlacement;
use App\Support\Sales\CustomerSession;
use App\Support\Sales\SaleCart;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Customer step (GS4-01): confirms the in-store cart with the texted code within 30 minutes. The
 * order is created with source in_store at the session's branch (snapshot, capacity hold, stock
 * reservation, in the Orders lock order) and, since the customer is in the store, accepted at once
 * (MW-1.2 «الزبون أكّد: اجتاز الطلب الفحص وأصبح مقبولاً»); the seller is told.
 */
class ConfirmSaleSession
{
    use AsAction;

    public function __construct(private readonly SaleCart $cart, private readonly OrderCapacity $capacity) {}

    public function handle(Customer $customer, SaleSession $session, string $code): Order
    {
        $session->refresh();

        if ($session->customer_id !== $customer->id) {
            throw new AuthorizationException;
        }

        if ($session->otpChallenge === null || $session->plan_months === null) {
            throw new OrderRefusal(OrderRefusalReason::SessionNotOpen);
        }

        VerifyOtpChallenge::run($session->otpChallenge, $code);

        $order = DB::transaction(function () use ($customer, $session): Order {
            $locked = CustomerSession::lockFor($customer, $session);
            $planned = $this->cart->planned($locked, $locked->plan_months ?? throw new OrderRefusal(OrderRefusalReason::SessionNotOpen));
            $this->capacity->ensureAffordable($customer, [$planned]);

            $order = OrderPlacement::place($customer, [$planned], OrderSource::InStore, PaymentType::Installment, FulfilmentMethod::Pickup, session: $locked)->firstOrFail();
            $locked->forceFill(['closed_at' => now()]);
            $locked->status->transitionTo(Confirmed::class);
            $locked->seller->notify(OrderNotification::aboutSale(OrderNotice::SaleConfirmed, $locked));

            return $order;
        });

        return AutoAcceptOrder::run($order);
    }
}
