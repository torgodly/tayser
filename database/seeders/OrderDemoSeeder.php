<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Orders\AcceptOrder;
use App\Actions\Orders\CancelOrderByCustomer;
use App\Actions\Orders\MarkOrderReady;
use App\Actions\Orders\PartiallyAcceptOrder;
use App\Actions\Orders\RejectOrder;
use App\Actions\Orders\StartPreparingOrder;
use App\Actions\Sales\StartSaleSession;
use App\Data\Orders\CartLine;
use App\Data\Orders\CheckoutCart;
use App\Data\Orders\ItemRejection;
use App\Data\Sales\SaleLine;
use App\Enums\Identity\MerchantRole;
use App\Enums\Orders\OrderEventType;
use App\Enums\Orders\OrderHoldReason;
use App\Enums\Orders\OrderRejectionReason;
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
use App\States\Customers\Active;
use App\States\Orders\OrderStatus\AutoRejected;
use App\Support\Orders\CartReview;
use App\Support\Orders\OrderHolds;
use App\Support\Orders\OrderLifecycle;
use App\Support\Orders\OrderPlacement;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Local demo orders for الريادة للإلكترونيات at فرع قرجي, one in each state of MW-3 (new,
 * accepted, preparing, ready, partly accepted, rejected, auto-rejected, cancelled, on hold), for
 * the activated demo customers (نورا، مريم، أحمد), plus an open in-store cart. Placed through the
 * Orders placement (the confirmation code step is skipped) and moved on by the real actions.
 * Idempotent: skipped once the store has orders.
 */
class OrderDemoSeeder extends Seeder
{
    public function run(): void
    {
        $merchant = Merchant::query()->where('trade_name', 'الريادة للإلكترونيات')->first();
        $branch = $merchant?->branches()->where('name', 'فرع قرجي')->first();
        $customers = Customer::query()->whereState('status', Active::class)->orderBy('id')->take(3)->get()->values();

        if ($merchant === null || $branch === null || $customers->count() < 3 || $merchant->orders()->exists()) {
            return;
        }

        $owner = User::query()->whereMorphedTo('organization', $merchant)->holdingStaffRole([MerchantRole::Owner])->firstOrFail();
        [$nora, $maryam, $ahmed] = [$customers[0], $customers[1], $customers[2]];

        AcceptOrder::run($owner, $this->order($nora, $branch, ['سماعات JBL Tune 520']));
        StartPreparingOrder::run($owner, AcceptOrder::run($owner, $this->order($maryam, $branch, ['شاحن أنكر 30 واط'], PlanDuration::ThreeMonths)));
        MarkOrderReady::run($owner, AcceptOrder::run($owner, $this->order($ahmed, $branch, ['شاحن أنكر 30 واط'], PlanDuration::ThreeMonths)));
        $this->order($nora, $branch, ['سامسونج Galaxy A55']);
        $this->partial($owner, $this->order($maryam, $branch, ['سامسونج Galaxy A55', 'شاحن أنكر 30 واط']));
        RejectOrder::run($owner, $this->order($ahmed, $branch, ['سماعات JBL Tune 520']), OrderRejectionReason::PriceError);
        $this->autoRejected($this->order($ahmed, $branch, ['شاحن أنكر 30 واط'], PlanDuration::ThreeMonths));
        CancelOrderByCustomer::run($nora, $this->order($nora, $branch, ['شاحن أنكر 30 واط'], PlanDuration::ThreeMonths));
        $this->onHold($this->order($ahmed, $branch, ['سماعات JBL Tune 520']));

        $seller = User::query()->whereMorphedTo('organization', $merchant)->where('branch_id', $branch->id)->holdingStaffRole([MerchantRole::Seller])->first();

        if ($seller !== null) {
            StartSaleSession::run($seller, $branch, [new SaleLine($this->variant($merchant, 'سامسونج Galaxy A55'))]);
        }
    }

    /**
     * @param  list<string>  $products
     */
    private function order(Customer $customer, Branch $branch, array $products, PlanDuration $months = PlanDuration::TwelveMonths): Order
    {
        $lines = array_map(function (string $name) use ($branch): CartLine {
            $variant = $this->variant($branch->merchant, $name);
            $price = $variant->merchantInstallmentPrice()?->withMarkup($branch->merchant->rate());

            return new CartLine($variant, $branch, 1, $price ?? throw new RuntimeException("{$name} has no installment price."));
        }, $products);

        $cart = new CheckoutCart(PaymentType::Installment, $lines, [$branch->merchant_id => $months]);
        $planned = app(CartReview::class)->review($cart);

        return DB::transaction(fn (): Order => OrderPlacement::place($customer, $planned, OrderSource::App, PaymentType::Installment, $cart->fulfilment)->firstOrFail());
    }

    private function variant(Merchant $merchant, string $name): ProductVariant
    {
        $product = Product::query()->whereBelongsTo($merchant)->where('name', $name)->firstOrFail();

        return $product->variants()->with(['product.merchant', 'product.category'])->orderBy('position')->firstOrFail();
    }

    private function partial(User $owner, Order $order): void
    {
        $charger = $order->items()->where('name', 'شاحن أنكر 30 واط')->firstOrFail();
        PartiallyAcceptOrder::run($owner, $order, [new ItemRejection($charger, OrderRejectionReason::OutOfStock)]);
    }

    private function autoRejected(Order $order): void
    {
        DB::transaction(fn (): Order => OrderLifecycle::close(OrderLifecycle::lock($order), AutoRejected::class, OrderEventType::AutoRejected, null, OrderRejectionReason::NoReply));
    }

    private function onHold(Order $order): void
    {
        DB::transaction(fn (): Order => app(OrderHolds::class)->hold(OrderLifecycle::lock($order), OrderHoldReason::CapacityChanged));
    }
}
