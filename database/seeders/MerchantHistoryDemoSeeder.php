<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Orders\FulfilmentMethod;
use App\Enums\Orders\OrderSource;
use App\Enums\Orders\PaymentType;
use App\Enums\Plans\PlanDuration;
use App\Models\Bank;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Product;
use App\States\Orders\OrderStatus\Completed;
use App\States\Plans\InstallmentPlanStatus\Completed as PlanCompleted;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The older months of الريادة · فرع قرجي's installment sales for the merchant home chart (MW-1.0 4103:40202): every
 * day before the last 30, back to the first of the 12 months, gets accepted, handed-over sales whose monthly totals
 * follow MerchantHomeDemoPlan::MONTH_TARGETS (less the iPhones CollectionDemoSeeder sells in September and the window
 * days MerchantHomeDemoSeeder sells through the actions). Inserted in bulk as historic records: each order is
 * completed, with its line and a plan settled before the demo's collection history starts (no installments, no
 * ledger postings), so no deduction, transfer or capacity figure changes. Runs before the other order seeders so the
 * history keeps the lowest order numbers. Idempotent: skipped once the store has orders.
 */
class MerchantHistoryDemoSeeder extends Seeder
{
    /** @var array<string, array{variant: int, installment: int, cash: int}> */
    private array $prices = [];

    /** How many orders the month being inserted has. */
    private int $planned = 0;

    public function run(): void
    {
        $merchant = Merchant::query()->where('trade_name', 'الريادة للإلكترونيات')->first();
        $branch = $merchant?->branches()->where('name', 'فرع قرجي')->first();
        $bank = Bank::query()->where('code', 'JMH')->first();

        if ($merchant === null || $branch === null || $bank === null || $merchant->orders()->exists()) {
            return;
        }

        $customers = MerchantHomeDemoPlan::customers($bank);
        $count = 0;

        DB::transaction(function () use ($merchant, $branch, $customers, &$count): void {
            foreach (array_slice(MerchantHomeDemoPlan::months(), 0, -1) as $index => $month) {
                $days = $this->bulkDays($month);

                foreach ($this->products($merchant, $this->target($merchant, $month, $index)) as $each => $product) {
                    $day = $days[intdiv($each * count($days), max(1, $this->planned))];
                    $this->insert($merchant, $branch, $customers[$count % $customers->count()], $product, $day->setTime(10 + ($count * 7) % 10, ($count * 13) % 60), $count);
                    $count++;
                }
            }
        });
    }

    /**
     * The month's total left for the bulk history.
     */
    private function target(Merchant $merchant, CarbonImmutable $month, int $index): int
    {
        $target = MerchantHomeDemoPlan::MONTH_TARGETS[$index];
        $iphones = $month->format('Y-m') === '2026-09' && CarbonImmutable::now()->greaterThanOrEqualTo(CarbonImmutable::parse(CollectionDemoSeeder::LAST_STEP, 'Africa/Tripoli'))
            ? CollectionDemoSeeder::PLANS * $this->price($merchant, 'آيفون 15 · 128GB')['installment'] : 0;
        $window = 0;

        for ($day = MerchantHomeDemoPlan::windowStart(); $day->month === $month->month && $day->year === $month->year; $day = $day->addDay()) {
            foreach (MerchantHomeDemoPlan::previousMonthDay($day) as $product) {
                $window += $this->price($merchant, $product)['installment'];
            }
        }

        return max(0, $target - $iphones - $window);
    }

    /**
     * The month's days before the window.
     *
     * @return list<CarbonImmutable>
     */
    private function bulkDays(CarbonImmutable $month): array
    {
        $days = [];

        for ($day = $month; $day->month === $month->month && $day->lessThan(MerchantHomeDemoPlan::windowStart()); $day = $day->addDay()) {
            $days[] = $day;
        }

        return $days === [] ? [$month] : $days;
    }

    /**
     * Products whose store prices add up to the target: the mix in turn while the dearest still fits, then headphones
     * and chargers for the rest.
     *
     * @return list<string>
     */
    private function products(Merchant $merchant, int $target): array
    {
        $products = [];
        $left = $target;

        $dearest = max(array_map(fn (string $name): int => $this->price($merchant, $name)['installment'], MerchantHomeDemoPlan::MIX));

        for ($turn = 0; $left >= $dearest; $turn++) {
            $name = MerchantHomeDemoPlan::MIX[($turn * 7) % count(MerchantHomeDemoPlan::MIX)];
            $products[] = $name;
            $left -= $this->price($merchant, $name)['installment'];
        }

        foreach (['سماعات JBL Tune 520', 'شاحن أنكر 30 واط'] as $small) {
            while ($left >= $this->price($merchant, $small)['installment']) {
                $products[] = $small;
                $left -= $this->price($merchant, $small)['installment'];
            }
        }

        $this->planned = count($products);

        return $products;
    }

    private function insert(Merchant $merchant, Branch $branch, Customer $customer, string $product, CarbonImmutable $placedAt, int $index): void
    {
        $price = $this->price($merchant, $product);
        $months = $index % 3 === 0 ? PlanDuration::SixMonths : PlanDuration::TwelveMonths;
        $customerPrice = Lyd::ofDirham($price['installment'])->withMarkup($merchant->rate());
        $schedule = array_map(fn (Lyd $amount): int => $amount->dirham(), $customerPrice->installments($months));
        $at = fn (int $minutes): string => $placedAt->addMinutes($minutes)->utc()->toDateTimeString();
        $plan = ['plan_months' => $months->value, 'monthly_amount' => $schedule[0], 'schedule' => json_encode($schedule)];

        $orderId = DB::table('orders')->insertGetId([
            'public_id' => strtolower((string) Str::ulid()), 'merchant_id' => $merchant->id, 'branch_id' => $branch->id, 'customer_id' => $customer->id,
            'source' => $index % 4 === 0 ? OrderSource::InStore->value : OrderSource::App->value, 'payment_type' => PaymentType::Installment->value,
            'fulfilment' => FulfilmentMethod::Pickup->value, 'rate_bps' => $merchant->rate_bps, 'total_amount' => $customerPrice->dirham(),
            'merchant_total_amount' => $price['installment'], ...$plan, 'status' => Completed::$name, 'auto_accepted' => false,
            'respond_by' => $at(24 * 60), 'accepted_at' => $at(40), 'ready_at' => $at(150), 'delivered_at' => $at(240),
            'created_at' => $at(0), 'updated_at' => $at(240),
        ]);
        DB::table('orders')->where('id', $orderId)->update(['reference' => sprintf('TS-%05d', 10_000 + $orderId)]);
        DB::table('order_items')->insert([
            'public_id' => strtolower((string) Str::ulid()), 'order_id' => $orderId, 'product_variant_id' => $price['variant'], 'name' => $product,
            'quantity' => 1, 'rate_bps' => $merchant->rate_bps, 'merchant_installment_unit_amount' => $price['installment'],
            'merchant_cash_unit_amount' => $price['cash'], 'customer_installment_unit_amount' => $customerPrice->dirham(),
            'customer_cash_unit_amount' => Lyd::ofDirham($price['cash'])->withMarkup($merchant->rate()->half())->dirham(),
            'unit_amount' => $customerPrice->dirham(), 'line_amount' => $customerPrice->dirham(), ...$plan, 'status' => 'accepted',
            'created_at' => $at(0), 'updated_at' => $at(40),
        ]);
        $this->plan($merchant, $customer, $orderId, $months, $schedule, $placedAt);
    }

    /**
     * The order's plan, settled before the demo's collection history (historic: no installment rows).
     *
     * @param  list<int>  $schedule
     */
    private function plan(Merchant $merchant, Customer $customer, int $orderId, PlanDuration $months, array $schedule, CarbonImmutable $placedAt): void
    {
        $first = $placedAt->startOfMonth()->addMonthNoOverflow()->setDay(25);
        $ends = $first->addMonthsNoOverflow($months->value - 1);

        DB::table('installment_plans')->insert([
            'public_id' => strtolower((string) Str::ulid()), 'order_id' => $orderId, 'customer_id' => $customer->id, 'merchant_id' => $merchant->id,
            'bank_id' => $customer->bank_id, 'months' => $months->value, 'monthly_amount' => $schedule[0], 'total_amount' => array_sum($schedule),
            'rate_bps' => $merchant->rate_bps, 'starts_on' => $first->toDateString(), 'ends_on' => $ends->toDateString(),
            'status' => PlanCompleted::$name, 'completed_at' => $placedAt->addWeeks(3)->utc()->toDateTimeString(),
            'created_at' => $placedAt->addHours(4)->utc()->toDateTimeString(), 'updated_at' => $placedAt->addHours(4)->utc()->toDateTimeString(),
        ]);
    }

    /**
     * @return array{variant: int, installment: int, cash: int}
     */
    private function price(Merchant $merchant, string $name): array
    {
        if (! isset($this->prices[$name])) {
            $product = Product::query()->whereBelongsTo($merchant)->where('name', $name)->firstOrFail();
            $this->prices[$name] = [
                'variant' => (int) $product->variants()->orderBy('position')->value('id'),
                'installment' => (int) $product->merchant_installment_amount,
                'cash' => (int) $product->merchant_cash_amount,
            ];
        }

        return $this->prices[$name];
    }
}
