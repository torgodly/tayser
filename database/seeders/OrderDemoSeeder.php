<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Orders\AcceptOrder;
use App\Actions\Orders\AutoAcceptOrder;
use App\Actions\Orders\CancelOrderByCustomer;
use App\Actions\Orders\MarkOrderReady;
use App\Actions\Orders\PartiallyAcceptOrder;
use App\Actions\Orders\RejectOrder;
use App\Actions\Orders\StartPreparingOrder;
use App\Actions\Sales\StartSaleSession;
use App\Data\Orders\ItemRejection;
use App\Data\Sales\SaleLine;
use App\Enums\Identity\MerchantRole;
use App\Enums\Orders\FulfilmentMethod;
use App\Enums\Orders\OrderEventType;
use App\Enums\Orders\OrderHoldReason;
use App\Enums\Orders\OrderRejectionReason;
use App\Enums\Orders\PaymentType;
use App\Enums\Plans\PlanDuration;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\User;
use App\States\Customers\Active;
use App\States\Orders\OrderStatus\AutoRejected;
use App\Support\Orders\OrderCapacity;
use App\Support\Orders\OrderHolds;
use App\Support\Orders\OrderLifecycle;
use Carbon\CarbonImmutable;
use Database\Seeders\Concerns\PlacesDemoOrders;
use Database\Seeders\Concerns\PlacesTwoStoreOrder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Local demo orders for الريادة للإلكترونيات at فرع قرجي as Figma draws MW-3 (4147:60894 …): three new orders
 * (the washer's deadline ends within two hours and it sold out here, so accepting it offers فرع الظهرة; a cash
 * fridge), the store's part of a two-store order accepted automatically, a TV in preparation for delivery, an air
 * conditioner ready, and the closed ones (auto-rejected, cancelled by the customer, rejected as sold out), plus a
 * partly accepted order, holds (the customer's limit changed, the bank not answering) and an open in-store cart.
 * Placed through the Orders placement (the confirmation code step is skipped), moved on by the real actions, then
 * dated back. Idempotent: skipped once the store has orders.
 */
class OrderDemoSeeder extends Seeder
{
    use PlacesDemoOrders, PlacesTwoStoreOrder;

    public function run(): void
    {
        $merchant = Merchant::query()->where('trade_name', 'الريادة للإلكترونيات')->first();
        $branch = $merchant?->branches()->where('name', 'فرع قرجي')->first();
        $customers = Customer::query()->whereState('status', Active::class)->orderBy('id')->get()->keyBy(fn (Customer $customer): string => $customer->name);

        if ($merchant === null || $branch === null || $customers->count() < 10 || $merchant->orders()->exists()) {
            return;
        }

        $owner = User::query()->whereMorphedTo('organization', $merchant)->holdingStaffRole([MerchantRole::Owner])->firstOrFail();
        $at = fn (string $name): Customer => $customers->get($name) ?? $customers->firstOrFail();
        $now = CarbonImmutable::now();

        $this->waiting($branch, $at, $now);
        $this->inProgress($owner, $branch, $at, $now);
        $this->closed($owner, $branch, $at, $now);
        $this->held($owner, $branch, $at);

        $seller = User::query()->whereMorphedTo('organization', $merchant)->where('branch_id', $branch->id)->holdingStaffRole([MerchantRole::Seller])->first();

        if ($seller !== null) {
            StartSaleSession::run($seller, $branch, [new SaleLine($this->variant($merchant, 'سامسونج Galaxy A55'))]);
        }
    }

    /**
     * «جديدة · بانتظار ردك»: the washer has two hours left and sells out here (فرع الظهرة has two), the phone and
     * headphones 18 hours, the cash fridge 20 hours.
     *
     * @param  callable(string): Customer  $at
     */
    private function waiting(Branch $branch, callable $at, CarbonImmutable $now): void
    {
        $washer = $this->order($at('هدى الككلي'), $branch, ['غسالة سامسونج 9 كيلو']);
        $this->dated($washer, $now->subHours(22));
        BranchStock::query()->whereBelongsTo($branch)->whereIn('product_variant_id', $washer->items()->pluck('product_variant_id'))->update(['is_available' => false]);

        $this->dated($this->order($at('سالم الورفلي'), $branch, ['سامسونج Galaxy A55', 'سماعات JBL Tune 520']), $now->subHours(6));
        $fridge = $this->withCashSwitchOn(fn (): Order => $this->order($at('أسامة العبيدي'), $branch, ['ثلاجة LG 18 قدم'], paymentType: PaymentType::Cash, fulfilment: FulfilmentMethod::Delivery, address: 'جنزور'));
        $this->dated($fridge, $now->subHours(4));
    }

    /**
     * «قيد التجهيز» and «جاهزة»: the store's part of مريم's two-store order (accepted automatically), خالد's TV for
     * delivery to الظهرة in preparation, وليد's air conditioner ready an hour ago, and نورا's partly accepted order.
     *
     * @param  callable(string): Customer  $at
     */
    private function inProgress(User $owner, Branch $branch, callable $at, CarbonImmutable $now): void
    {
        $yesterday = $now->subDay();
        $split = AutoAcceptOrder::run($this->twoStoreOrder($at('مريم العريبي'), $branch, 'لابتوب Lenovo IdeaPad 3'));
        $this->dated($split, $yesterday->setTime(16, 15), ['accepted_at' => $yesterday->setTime(16, 16)]);

        $tv = $this->order($at('خالد البرعصي'), $branch, ['تلفزيون TCL 55'], fulfilment: FulfilmentMethod::Delivery, address: 'الظهرة');
        StartPreparingOrder::run($owner, AcceptOrder::run($owner, $tv));
        $this->dated($tv, $yesterday->setTime(14, 2), ['accepted_at' => $yesterday->setTime(14, 30)]);

        $cooler = $this->order($at('وليد الزوي'), $branch, ['مكيف Gree 18000'], PlanDuration::SixMonths);
        MarkOrderReady::run($owner, AcceptOrder::run($owner, $cooler));
        $this->dated($cooler, $yesterday->setTime(9, 0), ['accepted_at' => $yesterday->setTime(9, 20), 'ready_at' => $now->subHour()]);

        $partial = $this->order($at('نورا بن عامر'), $branch, ['سامسونج Galaxy A55', 'شاحن أنكر 30 واط']);
        $charger = $partial->items()->where('name', 'شاحن أنكر 30 واط')->firstOrFail();
        PartiallyAcceptOrder::run($owner, $partial, [new ItemRejection($charger, OrderRejectionReason::OutOfStock)]);
        $this->dated($partial, $now->subHours(3));
    }

    /**
     * «ملغاة»: the fridge auto-rejected yesterday, رحاب's phone cancelled this morning, the air conditioner rejected
     * as sold out.
     *
     * @param  callable(string): Customer  $at
     */
    private function closed(User $owner, Branch $branch, callable $at, CarbonImmutable $now): void
    {
        $fridge = $this->order($at('أحمد المصراتي'), $branch, ['ثلاجة LG 420 لتر']);
        DB::transaction(fn (): Order => OrderLifecycle::close(OrderLifecycle::lock($fridge), AutoRejected::class, OrderEventType::AutoRejected, null, OrderRejectionReason::NoReply));
        $this->dated($fridge, $now->subDays(2)->setTime(13, 40), ['closed_at' => $now->subDay()->setTime(13, 40)]);

        $phone = $this->order($at('رحاب المقريف'), $branch, ['سامسونج Galaxy S24']);
        CancelOrderByCustomer::run($at('رحاب المقريف'), $phone);
        $this->dated($phone, $now->subHours(5), ['closed_at' => $now->subHours(2)]);

        $cooler = $this->order($at('مريم الشريف'), $branch, ['مكيف Gree 18000'], PlanDuration::SixMonths);
        RejectOrder::run($owner, $cooler, OrderRejectionReason::OutOfStock);
        $this->dated($cooler, $now->subDays(3), ['closed_at' => $now->subDays(3)->addHour()]);
    }

    /**
     * On hold before acceptance: خالد's limit changed (MW-3.4 «المتاح تغيّر»); the bank did not answer while
     * pinning مريم's plan, so her deadline is paused («تعذّر القبول»).
     *
     * @param  callable(string): Customer  $at
     */
    private function held(User $owner, Branch $branch, callable $at): void
    {
        $holds = app(OrderHolds::class);
        $khaled = $at('خالد البرعصي');
        $limit = $this->order($khaled, $branch, ['سماعات JBL Tune 520']);
        $this->lowerLimit($khaled, 45_000);
        DB::transaction(fn (): Order => $holds->hold(OrderLifecycle::lock($limit), OrderHoldReason::CapacityChanged));

        $bank = $this->order($at('مريم الشريف'), $branch, ['شاحن أنكر 30 واط'], PlanDuration::ThreeMonths);
        DB::transaction(fn (): Order => $holds->hold(OrderLifecycle::lock($bank), OrderHoldReason::BankUnreachable, $owner));
    }

    /**
     * The bank lowers the customer's limit so their installments exceed it by `$dirham` a month.
     */
    private function lowerLimit(Customer $customer, int $dirham): void
    {
        $customer->forceFill(['available_amount' => 0])->save();
        $committed = app(OrderCapacity::class)->overcommitment($customer->refresh())->dirham();
        $customer->forceFill(['available_amount' => $committed - $dirham])->save();
    }

    /**
     * Dates an order and its timeline back: placed at `$placed`, answered by `respond_by` 24 hours later, and the
     * other moments given (`accepted_at`, `ready_at`, `closed_at`); each timeline step takes the matching moment.
     *
     * @param  array<string, CarbonImmutable>  $moments
     */
    private function dated(Order $order, CarbonImmutable $placed, array $moments = []): void
    {
        $order->refresh();
        $times = ['created_at' => $placed, 'respond_by' => $placed->addHours($order->branch->response_hours), ...$moments];
        Order::query()->whereKey($order->id)->update(array_map(fn (CarbonImmutable $time): string => $time->utc()->toDateTimeString(), $times));

        $events = [
            OrderEventType::Placed->value => $placed,
            OrderEventType::Accepted->value => $moments['accepted_at'] ?? null,
            OrderEventType::AutoAccepted->value => $moments['accepted_at'] ?? null,
            OrderEventType::Preparing->value => isset($moments['accepted_at']) ? $moments['accepted_at']->addMinutes(5) : null,
            OrderEventType::Ready->value => $moments['ready_at'] ?? null,
            OrderEventType::AutoRejected->value => $moments['closed_at'] ?? null,
            OrderEventType::CancelledByCustomer->value => $moments['closed_at'] ?? null,
            OrderEventType::Rejected->value => $moments['closed_at'] ?? null,
            OrderEventType::PartiallyAccepted->value => $placed->addMinutes(20),
        ];

        foreach (array_filter($events) as $type => $time) {
            $order->events()->where('type', $type)->update(['created_at' => $time->utc()->toDateTimeString()]);
        }
    }
}
