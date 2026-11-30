<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Orders\AcceptOrder;
use App\Actions\Orders\MarkOrderReady;
use App\Actions\Sales\LinkSaleSessionCustomer;
use App\Actions\Sales\StartSaleSession;
use App\Data\Orders\OrderListFilter;
use App\Data\Sales\SaleLine;
use App\Enums\Identity\MerchantRole;
use App\Enums\Orders\PaymentType;
use App\Enums\Plans\PlanDuration;
use App\Models\Bank;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SaleSession;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Concerns\PlacesDemoOrders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * The last 30 days of الريادة · فرع قرجي for the merchant home (MW-1.0 4103:40202), through the real actions: every
 * day 3 to 8 sales placed, accepted, made ready and handed over, then dated back to their day, so the KPI sparklines
 * and the chart have Figma's shape and this month reads «الأكثر طلباً» A55 38 · LG 21 · IdeaPad 14 · 85 others near
 * 412,300.00 (MerchantHomeDemoBag). Today's 7 orders are OrderDemoSeeder's MW-3 examples and FulfilmentDemoSeeder's
 * order out with the driver; with one more placed yesterday evening, 4 wait for a reply («+2 من أمس»: two were waiting
 * this time yesterday). Then stock is put back (A55: 2 left beside its reservations, «منتج قارب على النفاد»),
 * and «عمر الفرجاني», a customer near his limit, gets «فوق متاح الزبون» (MW-1.2 4113:19198) among today's in-store
 * sales. Idempotent: skipped once the near-limit customer exists.
 */
class MerchantHomeDemoSeeder extends Seeder
{
    use PlacesDemoOrders;

    public const string NEAR_LIMIT_PHONE = '+218925550120';

    private User $manager;

    private Branch $branch;

    /** @var Collection<int, Customer> */
    private Collection $customers;

    private int $sold = 0;

    public function run(): void
    {
        $merchant = Merchant::query()->where('trade_name', 'الريادة للإلكترونيات')->first();
        $branch = $merchant?->branches()->where('name', 'فرع قرجي')->first();
        $bank = Bank::query()->where('code', 'JMH')->first();

        if ($merchant === null || $branch === null || $bank === null || Customer::query()->where('phone', self::NEAR_LIMIT_PHONE)->exists()) {
            return;
        }

        $omar = $this->nearLimitCustomer($bank);
        $this->branch = $branch;
        $this->customers = MerchantHomeDemoPlan::customers($bank);
        $this->manager = User::query()->whereMorphedTo('organization', $merchant)->where('branch_id', $branch->id)
            ->holdingStaffRole([MerchantRole::BranchManager])->firstOrFail();
        $stock = new MerchantHomeDemoStock($merchant);
        $stock->fill($branch);

        $this->window($merchant);
        $this->yesterdayEvening();
        $stock->settle($branch);
        $this->todaySales($branch, $this->customers->firstOrFail(), $omar);
    }

    /**
     * The window's days before today: the previous month's days as MerchantHomeDemoPlan fixes them, this month's from
     * the bag. Yesterday's first two were placed before this time yesterday and accepted after it.
     */
    private function window(Merchant $merchant): void
    {
        $today = MerchantHomeDemoPlan::now()->startOfDay();
        $days = [];

        for ($day = MerchantHomeDemoPlan::windowStart(); $day->lessThan($today); $day = $day->addDay()) {
            $days[] = $day;
        }

        $thisMonth = array_values(array_filter($days, fn (CarbonImmutable $day): bool => $day->month === $today->month));
        $units = $this->bag($merchant)->units(...$this->monthSoFar($merchant));
        $perDay = MerchantHomeDemoBag::perDay(count($thisMonth), count($units));
        $offset = 0;

        foreach ($days as $day) {
            $index = array_search($day, $thisMonth, false);
            $products = $index === false ? MerchantHomeDemoPlan::previousMonthDay($day) : array_slice($units, $offset, $perDay[$index]);
            $offset += $index === false ? 0 : $perDay[$index];
            // Yesterday's second sale is still ready this morning: not an A55, whose reservations stay at 3.
            $other = array_key_first(array_filter(array_slice($products, 2, null, true), fn (string $name): bool => $name !== MerchantHomeDemoStock::RUNNING_LOW));

            if ($day->equalTo($today->subDay()) && ($products[1] ?? null) === MerchantHomeDemoStock::RUNNING_LOW && $other !== null) {
                [$products[1], $products[$other]] = [$products[$other], $products[1]];
            }

            foreach ($products as $each => $product) {
                $this->pastSale($product, $day, $each, $day->equalTo($today->subDay()) && $each < 2);
            }
        }
    }

    /**
     * A past sale handed over on its day; yesterday's first two were waiting for a reply this time yesterday.
     */
    private function pastSale(string $product, CarbonImmutable $day, int $each, bool $waitingThisTimeYesterday): void
    {
        $readyToday = $waitingThisTimeYesterday && $each === 1;
        $placedOrder = $this->order($this->buyer(), $this->branch, [$product], $this->months($product));
        // The second was made ready this morning and waits for its customer («جاهزة للتسليم · 3 اليوم» with
        // OrderDemoSeeder's air conditioner and FulfilmentDemoSeeder's order out with the driver).
        $order = $readyToday
            ? MarkOrderReady::run($this->manager, AcceptOrder::run($this->manager, $placedOrder))
            : $this->handOverPickup($this->manager, $this->branch, $placedOrder);
        $placed = $waitingThisTimeYesterday
            ? MerchantHomeDemoPlan::now()->subHours(26)->subMinutes(20 * $each)
            : $day->setTime(10, 0)->addMinutes(80 * $each + ($day->day * 11) % 40);
        $accepted = $waitingThisTimeYesterday ? MerchantHomeDemoPlan::now()->subHours(22)->addMinutes(10 * $each) : $placed->addMinutes(35);
        $ready = $readyToday ? MerchantHomeDemoPlan::today(0.2) : $accepted->addMinutes(50);

        $this->dated($order, $placed, ['accepted_at' => $accepted, 'ready_at' => $ready, 'delivered_at' => $ready->addMinutes(60)]);
    }

    /**
     * One more order waiting for a reply, placed yesterday evening.
     */
    private function yesterdayEvening(): void
    {
        $this->dated($this->order($this->buyer(), $this->branch, ['غسالة LG 9 كيلو'], PlanDuration::TwelveMonths), MerchantHomeDemoPlan::yesterdayEvening(40));
    }

    /**
     * What this month already has (orders whose acceptance stands), as the bag takes it: quantities by product, the installment sales amount and the month's target.
     *
     * @return array{array<string, int>, int, int}
     */
    private function monthSoFar(Merchant $merchant): array
    {
        $standing = Order::query()->whereBelongsTo($merchant)->whereNotNull('accepted_at')
            ->where('accepted_at', '>=', MerchantHomeDemoPlan::now()->startOfMonth()->utc())
            ->whereNotIn('status', OrderListFilter::TABS['closed']);
        $sold = OrderItem::query()->whereIn('order_id', (clone $standing)->select('id'))->toBase()
            ->selectRaw('name, sum(quantity) as quantity')->groupBy('name')->pluck('quantity', 'name')
            ->map(fn (mixed $quantity): int => (int) $quantity)->all();
        $amount = (int) (clone $standing)->where('payment_type', PaymentType::Installment)->sum('merchant_total_amount');

        return [$sold, $amount, MerchantHomeDemoPlan::MONTH_TARGETS[count(MerchantHomeDemoPlan::MONTH_TARGETS) - 1]];
    }

    private function bag(Merchant $merchant): MerchantHomeDemoBag
    {
        $names = [...array_keys(MerchantHomeDemoBag::TOP), ...MerchantHomeDemoBag::OTHER_PRODUCTS];

        return new MerchantHomeDemoBag(array_combine($names, array_map(fn (string $name): int => $this->price($merchant, $name), $names)));
    }

    private function price(Merchant $merchant, string $name): int
    {
        return (int) Product::query()->whereBelongsTo($merchant)->where('name', $name)->value('merchant_installment_amount');
    }

    /**
     * The next of the history's buyers, in turn.
     */
    private function buyer(): Customer
    {
        return $this->customers[$this->sold++ % $this->customers->count()];
    }

    /**
     * Phones and laptops over 12 months, the rest over 6 or 3.
     */
    private function months(string $product): PlanDuration
    {
        return match (true) {
            in_array($product, ['سماعات JBL Tune 520', 'شاحن أنكر 30 واط'], true) => PlanDuration::ThreeMonths,
            in_array($product, ['ساعة Galaxy Watch6', 'غسالة LG 9 كيلو'], true) => PlanDuration::SixMonths,
            default => PlanDuration::TwelveMonths,
        };
    }

    /**
     * Today's in-store sales at قرجي beside the open cart: one waiting for its customer, one for a customer the bank
     * has not activated yet (سالم الفيتوري), and one over the near-limit customer's limit (MW-1.2 list and outcomes).
     */
    private function todaySales(Branch $branch, Customer $within, Customer $nearLimit): void
    {
        $seller = User::query()->whereMorphedTo('organization', $branch->merchant)->where('branch_id', $branch->id)
            ->holdingStaffRole([MerchantRole::Seller])->first();
        $pending = Customer::query()->where('phone', '+218925550104')->first();

        if ($seller === null) {
            return;
        }

        $local = fn (Customer $customer): string => '0'.substr($customer->phone->formatE164(), 4);
        $sale = fn (string $product): SaleSession => StartSaleSession::run($seller, $branch, [new SaleLine($this->variant($branch->merchant, $product))]);

        LinkSaleSessionCustomer::run($seller, $sale('شاحن أنكر 30 واط'), $local($within));
        LinkSaleSessionCustomer::run($seller, $sale('سامسونج Galaxy A55'), $local($nearLimit));

        if ($pending !== null) {
            LinkSaleSessionCustomer::run($seller, $sale('سماعات JBL Tune 520'), $local($pending));
        }
    }

    /**
     * «عمر الفرجاني»: 1,300 د.ل salary and 120 د.ل already deducted, so about 309 د.ل a month is available: a Galaxy
     * A55 over 12 months is above it, a charger is within it.
     */
    private function nearLimitCustomer(Bank $bank): Customer
    {
        return Customer::factory()->active($bank, salaryAmount: 1_300_000, existingDeductionsAmount: 120_000)
            ->create(['name' => 'عمر الفرجاني', 'phone' => self::NEAR_LIMIT_PHONE]);
    }
}
