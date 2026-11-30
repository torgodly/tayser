<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Catalog\SetBranchStock;
use App\Actions\Orders\AcceptOrder;
use App\Actions\Orders\AutoAcceptOrder;
use App\Actions\Orders\CancelOrderByCustomer;
use App\Actions\Orders\MarkOrderReady;
use App\Actions\Orders\PartiallyAcceptOrder;
use App\Actions\Orders\RejectOrder;
use App\Actions\Orders\StartPreparingOrder;
use App\Actions\Sales\StartSaleSession;
use App\Data\Orders\ItemRejection;
use App\Data\Orders\OrderListFilter;
use App\Data\Sales\SaleLine;
use App\Enums\Catalog\GrammaticalGender;
use App\Enums\Customers\Gender;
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
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Local demo orders for الريادة للإلكترونيات at فرع قرجي as Figma draws MW-3 (4147:60894 …): three new orders
 * (the washer's deadline ends within two hours and it sold out here, so accepting it offers فرع الظهرة; a cash
 * fridge), the store's part of a two-store order accepted automatically, a TV in preparation for delivery, an air
 * conditioner ready, and the closed ones (auto-rejected, cancelled by the customer, rejected as sold out), plus a
 * partly accepted order, holds (the customer's limit changed, the bank not answering) and an open in-store cart.
 * Placed through the Orders placement (the confirmation code step is skipped), moved on by the real actions, then
 * dated back. Idempotent: skipped once the store has orders from the last few days.
 */
class OrderDemoSeeder extends Seeder
{
    use PlacesDemoOrders, PlacesTwoStoreOrder;

    /**
     * The customers of the examples by name, picked by their unique phone (CustomerDemoSeeder): a name is not unique
     * across the demo (LimitIncreaseDemoSeeder has another «سالم الورفلي»). With their gender, for the copy's agreement.
     *
     * @var array<string, array{string, Gender}>
     */
    private const array CUSTOMERS = [
        'نورا بن عامر' => ['+218925550101', Gender::Female],
        'مريم الشريف' => ['+218925550102', Gender::Female],
        'أحمد المصراتي' => ['+218925550103', Gender::Male],
        'هدى الككلي' => ['+218923003318', Gender::Female],
        'سالم الورفلي' => ['+218910005678', Gender::Male],
        'أسامة العبيدي' => ['+218940002210', Gender::Male],
        'مريم العريبي' => ['+218910003304', Gender::Female],
        'خالد البرعصي' => ['+218920007781', Gender::Male],
        'وليد الزوي' => ['+218910004417', Gender::Male],
        'رحاب المقريف' => ['+218920005520', Gender::Female],
    ];

    /**
     * The noun the copy names each product by, from the start of its name, with its grammatical gender («نفدت الغسالة»).
     *
     * @var array<string, array{string, GrammaticalGender}>
     */
    private const array NOUNS = [
        'غسالة' => ['الغسالة', GrammaticalGender::Feminine],
        'ثلاجة' => ['الثلاجة', GrammaticalGender::Feminine],
        'سماعات' => ['السماعات', GrammaticalGender::Feminine],
        'بطاقات' => ['البطاقات', GrammaticalGender::Feminine],
        'سامسونج Galaxy' => ['الجوال', GrammaticalGender::Masculine],
        'آيفون' => ['الجوال', GrammaticalGender::Masculine],
        'هاتف' => ['الهاتف', GrammaticalGender::Masculine],
        'شاحن' => ['الشاحن', GrammaticalGender::Masculine],
        'تلفزيون' => ['التلفزيون', GrammaticalGender::Masculine],
        'لابتوب' => ['اللابتوب', GrammaticalGender::Masculine],
        'مكيف' => ['المكيف', GrammaticalGender::Masculine],
    ];

    /** «مسلّمة · هذا الشهر» reaches Figma's 46 with the other demos' deliveries this month (28 today). */
    private const int DELIVERED_THIS_MONTH = 18;

    public function run(): void
    {
        $merchant = Merchant::query()->where('trade_name', 'الريادة للإلكترونيات')->first();
        $branch = $merchant?->branches()->where('name', 'فرع قرجي')->first();
        $customers = Customer::query()->whereState('status', Active::class)->orderBy('id')->get()->keyBy(fn (Customer $customer): string => (string) $customer->phone);

        if ($merchant === null || $branch === null || $customers->count() < 10 || $this->seeded($merchant)) {
            return;
        }

        $owner = User::query()->whereMorphedTo('organization', $merchant)->holdingStaffRole([MerchantRole::Owner])->firstOrFail();
        $at = fn (string $name): Customer => $customers->get(self::CUSTOMERS[$name][0] ?? '') ?? $customers->firstOrFail();
        $now = CarbonImmutable::now();
        $this->describe($merchant, $customers);

        $this->waiting($branch, $at, $now);
        $this->inProgress($owner, $branch, $at, $now);
        $this->closed($owner, $branch, $at, $now);
        $this->held($owner, $branch, $at);
        $this->deliveredThisMonth($owner, $branch, $at, $now);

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
     * The customers' gender and the products' nouns, for Arabic agreement in the copy (MW3 QA M5, M8).
     *
     * @param  Collection<string, Customer>  $customers  keyed by phone
     */
    private function describe(Merchant $merchant, Collection $customers): void
    {
        foreach (self::CUSTOMERS as [$phone, $gender]) {
            $customers->get($phone)?->forceFill(['gender' => $gender])->save();
        }

        foreach ($merchant->products()->get() as $product) {
            $noun = collect(self::NOUNS)->first(fn (array $noun, string $prefix): bool => str_starts_with($product->name, $prefix));

            if ($noun !== null) {
                $product->forceFill(['noun' => $noun[0], 'grammatical_gender' => $noun[1]])->save();
            }
        }
    }

    /**
     * This month's pickups handed over at فرع قرجي (cash chargers, restocked first so the catalogue keeps its stock),
     * spread over the days of the month so far.
     *
     * @param  callable(string): Customer  $at
     */
    private function deliveredThisMonth(User $owner, Branch $branch, callable $at, CarbonImmutable $now): void
    {
        $charger = $this->variant($branch->merchant, 'شاحن أنكر 30 واط');
        $stock = BranchStock::query()->whereBelongsTo($branch)->whereBelongsTo($charger, 'variant')->firstOrFail();
        SetBranchStock::run($owner, $charger, $branch, $stock->quantity + self::DELIVERED_THIS_MONTH);
        $names = array_keys(self::CUSTOMERS);
        $start = $now->setTimezone(OrderListFilter::TIMEZONE)->startOfMonth()->setTime(10, 0);
        $hours = max(1, (int) $start->diffInHours($now->subHour()));

        $this->withCashSwitchOn(function () use ($owner, $branch, $at, $names, $start, $hours): void {
            for ($index = 0; $index < self::DELIVERED_THIS_MONTH; $index++) {
                $order = $this->order($at($names[$index % count($names)]), $branch, ['شاحن أنكر 30 واط'], paymentType: PaymentType::Cash);
                $this->handOverPickup($owner, $branch, $order);
                $placed = $start->addHours(intdiv($hours * $index, self::DELIVERED_THIS_MONTH));
                $this->dated($order, $placed, ['accepted_at' => $placed->addMinutes(20), 'ready_at' => $placed->addHour(), 'delivered_at' => $placed->addHours(3)]);
            }
        });
    }

    /**
     * Its orders are the store's last few days (MerchantHistoryDemoSeeder's months are older): there are some already.
     */
    private function seeded(Merchant $merchant): bool
    {
        return $merchant->orders()->where('created_at', '>=', now()->subDays(5))->exists();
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
}
