<?php

declare(strict_types=1);

namespace Database\Seeders\Concerns;

use App\Data\Orders\CartLine;
use App\Data\Orders\CheckoutCart;
use App\Enums\Orders\CheckoutStatus;
use App\Enums\Orders\FulfilmentMethod;
use App\Enums\Orders\OrderSource;
use App\Enums\Orders\PaymentType;
use App\Enums\Plans\PlanDuration;
use App\Models\Branch;
use App\Models\Checkout;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\Product;
use App\Support\Orders\CartReview;
use App\Support\Orders\OrderPlacement;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * One checkout across two stores (GS3-03, MW-3.1 «طلب من محلين»): the product at the branch, and دار الأناقة's
 * watch at فرع بنغازي, both on 12 months. Returns the branch's store's part.
 */
trait PlacesTwoStoreOrder
{
    private function twoStoreOrder(Customer $customer, Branch $branch, string $product): Order
    {
        $other = Merchant::query()->where('trade_name', 'دار الأناقة')->firstOrFail();
        $otherBranch = $other->branches()->where('name', 'فرع بنغازي')->firstOrFail();
        $line = fn (Merchant $merchant, Branch $at, string $name): CartLine => new CartLine(
            $variant = Product::query()->whereBelongsTo($merchant)->where('name', $name)->firstOrFail()->variants()->with(['product.merchant', 'product.category'])->orderBy('position')->firstOrFail(),
            $at,
            1,
            $variant->merchantInstallmentPrice()?->withMarkup($merchant->rate()) ?? throw new RuntimeException("{$name} has no installment price."),
        );
        $cart = new CheckoutCart(PaymentType::Installment, [
            $line($branch->merchant, $branch, $product),
            $line($other, $otherBranch, 'ساعة كاسيو إديفيس'),
        ], [$branch->merchant_id => PlanDuration::TwelveMonths, $other->id => PlanDuration::TwelveMonths]);
        $planned = app(CartReview::class)->review($cart);

        return DB::transaction(function () use ($customer, $cart, $planned, $branch): Order {
            $checkout = new Checkout(['payment_type' => $cart->paymentType, 'fulfilment' => FulfilmentMethod::Pickup, 'cart' => ['lines' => array_map(fn (CartLine $line): array => $line->toStored(), $cart->lines), 'plans' => [$branch->merchant_id => 12]], 'status' => CheckoutStatus::Placed]);
            $checkout->customer()->associate($customer)->forceFill(['placed_at' => now()])->save();

            return OrderPlacement::place($customer, $planned, OrderSource::App, PaymentType::Installment, FulfilmentMethod::Pickup, null, $checkout)
                ->firstOrFail(fn (Order $order): bool => $order->merchant_id === $branch->merchant_id);
        });
    }
}
