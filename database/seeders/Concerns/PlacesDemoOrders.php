<?php

declare(strict_types=1);

namespace Database\Seeders\Concerns;

use App\Actions\Fulfilment\HandOverOrder;
use App\Actions\Fulfilment\RevealPickupCode;
use App\Actions\Orders\AcceptOrder;
use App\Actions\Orders\MarkOrderReady;
use App\Data\Orders\CartLine;
use App\Data\Orders\CheckoutCart;
use App\Enums\Governance\CashPurchaseMode;
use App\Enums\Orders\FulfilmentMethod;
use App\Enums\Orders\OrderSource;
use App\Enums\Orders\PaymentType;
use App\Enums\Plans\PlanDuration;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Settings\PlatformSettings;
use App\Support\Orders\CartReview;
use App\Support\Orders\OrderPlacement;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Places demo orders through the Orders placement (the cart review runs; the customer's
 * confirmation code step is skipped), for the Orders and Fulfilment demo seeders.
 */
trait PlacesDemoOrders
{
    /** The timeline events that move with each dated step. */
    private const array EVENT_STEPS = [
        'placed' => 'created_at', 'accepted' => 'accepted_at', 'auto_accepted' => 'accepted_at', 'partially_accepted' => 'accepted_at', 'preparing' => 'accepted_at',
        'ready' => 'ready_at', 'delivered' => 'delivered_at', 'rejected' => 'closed_at', 'auto_rejected' => 'closed_at',
        'cancelled_by_customer' => 'closed_at', 'put_on_hold' => 'created_at',
    ];

    /**
     * @param  list<string>  $products
     */
    private function order(Customer $customer, Branch $branch, array $products, PlanDuration $months = PlanDuration::TwelveMonths, PaymentType $paymentType = PaymentType::Installment, FulfilmentMethod $fulfilment = FulfilmentMethod::Pickup, ?string $address = null, int $quantity = 1): Order
    {
        $lines = array_map(function (string $name) use ($branch, $paymentType, $quantity): CartLine {
            $variant = $this->variant($branch->merchant, $name);
            $price = $paymentType === PaymentType::Installment
                ? $variant->merchantInstallmentPrice()?->withMarkup($branch->merchant->rate())
                : $variant->merchantCashPrice()?->withMarkup($branch->merchant->rate()->half());

            return new CartLine($variant, $branch, $quantity, $price ?? throw new RuntimeException("{$name} has no {$paymentType->value} price."));
        }, $products);

        $cart = new CheckoutCart($paymentType, $lines, [$branch->merchant_id => $months], $fulfilment, $address);
        $planned = app(CartReview::class)->review($cart);

        return DB::transaction(fn (): Order => OrderPlacement::place($customer, $planned, OrderSource::App, $paymentType, $fulfilment, $address)->firstOrFail());
    }

    /**
     * Accepts a pickup order, makes it ready and hands it over at the branch with the code the
     * customer reveals: delivered, with its plan (installments) or its cash share (cash).
     */
    private function handOverPickup(User $staff, Branch $branch, Order $order): Order
    {
        MarkOrderReady::run($staff, AcceptOrder::run($staff, $order));
        $order->loadMissing('customer');

        return HandOverOrder::run($staff, $branch, RevealPickupCode::run($order->customer, $order)->code, $order);
    }

    /**
     * Runs the steps with the cash switch on for everyone, then puts the switch back: open cash
     * orders continue when it is off (R6.4).
     *
     * @template T
     *
     * @param  Closure(): T  $steps
     * @return T
     */
    private function withCashSwitchOn(Closure $steps): mixed
    {
        $settings = app(PlatformSettings::class);
        $mode = $settings->cash_purchase_mode;
        $settings->cash_purchase_mode = CashPurchaseMode::All;
        $settings->save();

        try {
            return $steps();
        } finally {
            $settings->cash_purchase_mode = $mode;
            $settings->save();
        }
    }

    /**
     * Dates an order placed through the actions back to its day, with its timeline: placed at `$placedAt` (answered by
     * the branch's response hours later), accepted an hour later and ready three hours later unless `$moments` says
     * otherwise; delivery and closing keep their moment unless given. Steps it never took stay empty.
     *
     * @param  array{accepted_at?: CarbonImmutable, ready_at?: CarbonImmutable, delivered_at?: CarbonImmutable, closed_at?: CarbonImmutable}  $moments
     */
    private function dated(Order $order, CarbonImmutable $placedAt, array $moments = []): void
    {
        $order->refresh()->loadMissing('branch');
        $times = array_filter([
            'created_at' => $placedAt,
            'respond_by' => $placedAt->addHours($order->branch->response_hours),
            'accepted_at' => $order->accepted_at === null ? null : ($moments['accepted_at'] ?? $placedAt->addHour()),
            'ready_at' => $order->ready_at === null ? null : ($moments['ready_at'] ?? $placedAt->addHours(3)),
            'delivered_at' => $order->delivered_at === null ? null : ($moments['delivered_at'] ?? null),
            'closed_at' => $order->closed_at === null ? null : ($moments['closed_at'] ?? null),
        ]);
        Order::query()->whereKey($order->id)->update(array_map(fn (CarbonImmutable $at): string => $at->utc()->toDateTimeString(), $times));

        foreach (self::EVENT_STEPS as $type => $column) {
            if (isset($times[$column])) {
                $order->events()->where('type', $type)->update(['created_at' => $times[$column]->utc()->toDateTimeString()]);
            }
        }
    }

    private function variant(Merchant $merchant, string $name): ProductVariant
    {
        $product = Product::query()->whereBelongsTo($merchant)->where('name', $name)->firstOrFail();

        return $product->variants()->with(['product.merchant', 'product.category'])->orderBy('position')->firstOrFail();
    }
}
