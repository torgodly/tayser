<?php

declare(strict_types=1);

namespace Database\Seeders\Concerns;

use App\Data\Orders\CartLine;
use App\Data\Orders\CheckoutCart;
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
use App\Support\Orders\CartReview;
use App\Support\Orders\OrderPlacement;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Places demo orders through the Orders placement (the cart review runs; the customer's
 * confirmation code step is skipped), for the Orders and Fulfilment demo seeders.
 */
trait PlacesDemoOrders
{
    /**
     * @param  list<string>  $products
     */
    private function order(Customer $customer, Branch $branch, array $products, PlanDuration $months = PlanDuration::TwelveMonths, PaymentType $paymentType = PaymentType::Installment, FulfilmentMethod $fulfilment = FulfilmentMethod::Pickup, ?string $address = null): Order
    {
        $lines = array_map(function (string $name) use ($branch, $paymentType): CartLine {
            $variant = $this->variant($branch->merchant, $name);
            $price = $paymentType === PaymentType::Installment
                ? $variant->merchantInstallmentPrice()?->withMarkup($branch->merchant->rate())
                : $variant->merchantCashPrice()?->withMarkup($branch->merchant->rate()->half());

            return new CartLine($variant, $branch, 1, $price ?? throw new RuntimeException("{$name} has no {$paymentType->value} price."));
        }, $products);

        $cart = new CheckoutCart($paymentType, $lines, [$branch->merchant_id => $months], $fulfilment, $address);
        $planned = app(CartReview::class)->review($cart);

        return DB::transaction(fn (): Order => OrderPlacement::place($customer, $planned, OrderSource::App, $paymentType, $fulfilment, $address)->firstOrFail());
    }

    private function variant(Merchant $merchant, string $name): ProductVariant
    {
        $product = Product::query()->whereBelongsTo($merchant)->where('name', $name)->firstOrFail();

        return $product->variants()->with(['product.merchant', 'product.category'])->orderBy('position')->firstOrFail();
    }
}
