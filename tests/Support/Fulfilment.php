<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Actions\Fulfilment\AssignDriver;
use App\Actions\Fulfilment\RevealPickupCode;
use App\Actions\Fulfilment\SendOrderWithDriver;
use App\Actions\Orders\AcceptOrder;
use App\Actions\Orders\MarkOrderReady;
use App\Enums\Governance\CashPurchaseMode;
use App\Enums\Orders\FulfilmentMethod;
use App\Enums\Orders\PaymentType;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\Driver;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;

/**
 * Fulfilment test data built through the real Orders and Fulfilment actions: a ready order
 * (installment 4,500.00 or cash 3,960.00 for the A55), for pickup or delivery to الظهرة, its
 * customer's code, and the same order out with a driver.
 */
final class Fulfilment
{
    public const string ADDRESS = 'طرابلس، الظهرة، شارع الجمهورية';

    public static function readyOrder(User $manager, Branch $branch, ?Customer $customer = null, PaymentType $paymentType = PaymentType::Installment, FulfilmentMethod $fulfilment = FulfilmentMethod::Delivery): Order
    {
        if ($paymentType === PaymentType::Cash) {
            Catalog::cash(CashPurchaseMode::All);
        }

        $existing = Product::query()->whereBelongsTo($branch->merchant)->where('name', 'سامسونج Galaxy A55')->first()?->variants()->first();
        $variant = $existing ?? Orders::phone($branch);
        $cart = Orders::cart([[$variant, $branch]], $paymentType, fulfilment: $fulfilment, address: $fulfilment === FulfilmentMethod::Delivery ? self::ADDRESS : null);
        $order = Orders::checkout($customer ?? Orders::customer(), $cart)->orders()->sole();

        return MarkOrderReady::run($manager, AcceptOrder::run($manager, $order))->fresh() ?? $order;
    }

    public static function code(Order $order): string
    {
        $order->loadMissing('customer');

        return RevealPickupCode::run($order->customer, $order)->code;
    }

    public static function driver(Branch $branch, string $name = 'فرج الككلي'): Driver
    {
        return Driver::factory()->for($branch)->create(['merchant_id' => $branch->merchant_id, 'name' => $name]);
    }

    /**
     * The order assigned to a driver and out on the road.
     */
    public static function outWithDriver(User $manager, Order $order, ?Driver $driver = null): Delivery
    {
        $order->loadMissing('branch');
        $attempt = AssignDriver::run($manager, $order, $driver ?? self::driver($order->branch));

        return SendOrderWithDriver::run($manager, $attempt);
    }
}
