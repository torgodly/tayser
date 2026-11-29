<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Orders\AcceptOrder;
use App\Actions\Orders\MarkOrderReady;
use App\Actions\Orders\RejectOrder;
use App\Actions\Sales\LinkSaleSessionCustomer;
use App\Actions\Sales\StartSaleSession;
use App\Data\Sales\SaleLine;
use App\Enums\Identity\MerchantRole;
use App\Enums\Orders\OrderRejectionReason;
use App\Enums\Plans\PlanDuration;
use App\Models\Bank;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\SaleSession;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Concerns\PlacesDemoOrders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Demo history for the merchant home (MW-1.0) at الريادة · فرع قرجي: a month of orders placed, accepted, made ready
 * and handed over on different days, so the KPI sparklines and the sales chart have a shape; and «عمر الفرجاني», a
 * customer near their limit, so «فوق متاح الزبون» (MW-1.2 4113:19198) shows when the seller links him to a Galaxy
 * A55 while a charger stays within his limit. Idempotent: skipped once the customer exists.
 */
class MerchantHomeDemoSeeder extends Seeder
{
    use PlacesDemoOrders;

    public const string NEAR_LIMIT_PHONE = '+218925550120';

    /** @var array<string, string> */
    private const array HISTORY_CUSTOMERS = ['+218925550121' => 'ليلى بن يوسف', '+218925550122' => 'طارق الزنتاني', '+218925550123' => 'سارة القاضي'];

    /** Orders placed per day, oldest first (the last 30 days, today excluded). */
    private const array DAILY = [1, 0, 2, 1, 0, 1, 2, 3, 1, 0, 1, 2, 1, 1, 0, 2, 3, 2, 1, 0, 1, 1, 2, 0, 1, 2, 1, 3, 2, 1];

    public function run(): void
    {
        $merchant = Merchant::query()->where('trade_name', 'الريادة للإلكترونيات')->first();
        $branch = $merchant?->branches()->where('name', 'فرع قرجي')->first();

        if ($merchant === null || $branch === null || Customer::query()->where('phone', self::NEAR_LIMIT_PHONE)->exists()) {
            return;
        }

        $omar = $this->nearLimitCustomer();
        $customers = $this->historyCustomers();
        $manager = User::query()->whereMorphedTo('organization', $merchant)->where('branch_id', $branch->id)
            ->holdingStaffRole([MerchantRole::BranchManager])->firstOrFail();
        $count = 0;

        foreach (self::DAILY as $index => $orders) {
            $day = CarbonImmutable::now('Africa/Tripoli')->startOfDay()->subDays(count(self::DAILY) - $index)->setTime(10, 0);

            for ($each = 0; $each < $orders; $each++) {
                $this->historyOrder($manager, $branch, $customers->get($count % 3) ?? $customers->firstOrFail(), $count, $day->addMinutes(37 * $each));
                $count++;
            }
        }

        $this->todaySales($branch, $customers->firstOrFail(), $omar);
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
     * One past order: most are handed over, some only made ready, some rejected; then dated back to its day.
     */
    private function historyOrder(User $manager, Branch $branch, Customer $customer, int $index, CarbonImmutable $at): void
    {
        $product = $index % 4 === 3 ? 'سماعات JBL Tune 520' : 'شاحن أنكر 30 واط';
        $order = $this->order($customer, $branch, [$product], PlanDuration::ThreeMonths);
        $fate = $index % 6;

        if ($fate === 5) {
            RejectOrder::run($manager, $order, OrderRejectionReason::OutOfStock);
        } elseif ($fate === 4) {
            MarkOrderReady::run($manager, AcceptOrder::run($manager, $order));
        } else {
            $this->handOverPickup($manager, $branch, $order);
        }

        $order->refresh();
        Order::query()->whereKey($order->id)->update(array_filter([
            'created_at' => $at->utc(),
            'respond_by' => $at->addDay()->utc(),
            'accepted_at' => $order->accepted_at === null ? null : $at->addHour()->utc(),
            'ready_at' => $order->ready_at === null ? null : $at->addHours(3)->utc(),
            'delivered_at' => $order->delivered_at === null ? null : $at->addHours(5)->utc(),
            'closed_at' => $order->closed_at === null ? null : $at->addHour()->utc(),
        ], fn (?CarbonImmutable $value): bool => $value !== null));
    }

    /**
     * The customers of the month's history, with room for a month of small orders.
     *
     * @return Collection<int, Customer>
     */
    private function historyCustomers(): Collection
    {
        $bank = Bank::query()->where('code', 'JMH')->firstOrFail();

        return collect(self::HISTORY_CUSTOMERS)->map(fn (string $name, string $phone): Customer => Customer::factory()
            ->active($bank, salaryAmount: 6_000_000)->create(['name' => $name, 'phone' => $phone]))->values();
    }

    /**
     * «عمر الفرجاني»: 1,300 د.ل salary and 120 د.ل already deducted, so about 309 د.ل a month is available: a Galaxy
     * A55 over 12 months is above it, a charger is within it.
     */
    private function nearLimitCustomer(): Customer
    {
        return Customer::factory()->active(Bank::query()->where('code', 'JMH')->firstOrFail(), salaryAmount: 1_300_000, existingDeductionsAmount: 120_000)
            ->create(['name' => 'عمر الفرجاني', 'phone' => self::NEAR_LIMIT_PHONE]);
    }
}
