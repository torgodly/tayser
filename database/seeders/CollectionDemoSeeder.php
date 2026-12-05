<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Catalog\SetBranchStock;
use App\Actions\Customers\RegisterCustomer;
use App\Data\Customers\CustomerRegistration;
use App\Enums\Identity\MerchantRole;
use App\Enums\Plans\PlanDuration;
use App\Models\Bank;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\User;
use App\States\Customers\Active;
use Database\Seeders\Concerns\PlacesDemoOrders;
use Database\Seeders\Concerns\ReplaysOnFixedClock;
use Illuminate\Database\Seeder;

/**
 * Local demo plans and collection for الريادة للإلكترونيات at مصرف الجمهورية (MW6, B-5, B-6.1):
 * 40 customers bought an «آيفون 15» over 6 months (7,020.00 = 6 × 1,170.00) in early September
 * through the real checkout, acceptance and pickup handover, which sold out the 40 units فرع قرجي
 * received. September and October were collected in full and paid to the store on 1 October and
 * 1 November: 40 × 1,170.00 = 46,800.00 each, Tayser's share 40 × 195.00 = 7,800.00 each (rules.md
 * §5; BillingDemoSeeder invoices the September deductions transferred in October). Each share is a
 * whole dirham amount, so the invoice line is exactly the rules' figure (ADR 0002 §6). November has
 * failures: one retried and collected on the 28th, one paid at the branch (RC-7781) and two moved to the end of their plans,
 * one of a customer who moved his salary to another bank (CollectionDemoCycle).
 * Replayed on fixed 2026 dates, only once the seeding clock has passed the last one. Idempotent:
 * skipped once the bank has a deduction batch.
 */
class CollectionDemoSeeder extends Seeder
{
    use PlacesDemoOrders, ReplaysOnFixedClock;

    public const int PLANS = 40;

    public const string LAST_STEP = '2026-11-28 06:10';

    private const string PHONE = 'آيفون 15 · 128GB';

    private const array FIRST_NAMES = ['سالم', 'نوري', 'عادل', 'محمد', 'علي', 'خالد', 'فرج', 'عمر', 'يوسف', 'إبراهيم', 'مصطفى', 'حمزة', 'طارق', 'أسامة', 'هشام'];

    private const array FAMILY_NAMES = ['الورفلي', 'الحاسي', 'الككلي'];

    /** @var list<array{string, PlanDuration}> first installments 1,500 + 1,300 + 1,160 + 1,440 + 1,500 + 840 + 240 = 7,980.00 */
    private const array NOVEMBER_SALES = [
        ['سامسونج Galaxy A55', PlanDuration::ThreeMonths], ['ثلاجة LG 18 قدم', PlanDuration::ThreeMonths],
        ['مكيف جري 18000 وحدة', PlanDuration::ThreeMonths], ['تلفزيون TCL 55', PlanDuration::ThreeMonths],
        ['سامسونج Galaxy A55', PlanDuration::ThreeMonths], ['سامسونج Galaxy S24', PlanDuration::SixMonths],
        ['لابتوب Lenovo IdeaPad 3', PlanDuration::TwelveMonths],
    ];

    private const array NOVEMBER_BUYERS = ['خالد بن سعيد', 'هشام القماطي', 'منى الزوي', 'عبد الله الشريف', 'سعاد المقريف', 'فتحي العبيدي', 'إيمان الكوني'];

    public function run(): void
    {
        $bank = Bank::query()->where('code', 'JMH')->first();
        $merchant = Merchant::query()->where('trade_name', 'الريادة للإلكترونيات')->first();
        $branch = $merchant?->branches()->where('name', 'فرع قرجي')->first();
        $iphone = $merchant === null ? null : Product::query()->whereBelongsTo($merchant)->where('name', self::PHONE)->first()?->variants()->first();

        if ($bank === null || $merchant === null || $branch === null || $iphone === null
            || $bank->deductionBatches()->exists() || ! $this->hasReached(self::LAST_STEP)) {
            return;
        }

        $this->replayed(function () use ($bank, $merchant, $branch, $iphone): void {
            $owner = User::query()->whereMorphedTo('organization', $merchant)->holdingStaffRole([MerchantRole::Owner])->firstOrFail();
            $this->at('2026-08-31 18:00');
            SetBranchStock::run($owner, $iphone, $branch, self::PLANS);

            foreach ($this->customers($bank) as $index => $customer) {
                $this->at(sprintf('2026-09-%02d 11:00', 1 + $index % 20));
                $this->handOverPickup($owner, $branch, $this->order($customer, $branch, [self::PHONE], PlanDuration::SixMonths));
            }

            (new CollectionDemoCycle($bank, $merchant))->run(fn (string $moment) => $this->at($moment), fn () => $this->novemberSales($bank, $owner, $branch));
        });
    }

    /**
     * Seven more plans handed over in early November, so the store's November installments come to 54,780.00
     * (MW-1.0 «أقساط هذا الشهر» 4103:40202): 46,800.00 of iPhones plus these first installments, 7,980.00.
     */
    private function novemberSales(Bank $bank, User $owner, Branch $branch): void
    {
        foreach (self::NOVEMBER_SALES as $index => [$product, $months]) {
            $this->at(sprintf('2026-11-%02d 12:00', 2 + $index));
            $customer = $this->activated($bank, self::NOVEMBER_BUYERS[$index], sprintf('+21892557%04d', $index), 6_000_000);
            $this->handOverPickup($owner, $branch, $this->order($customer, $branch, [$product], $months));
        }
    }

    /**
     * The 40 buyers, activated at مصرف الجمهورية in late August.
     *
     * @return list<Customer>
     */
    private function customers(Bank $bank): array
    {
        $this->at('2026-08-25 10:00');
        $customers = [];

        for ($index = 0; $index < self::PLANS; $index++) {
            $customers[] = $this->activated($bank, self::FIRST_NAMES[$index % 15].' '.self::FAMILY_NAMES[intdiv($index, 15)], sprintf('+21892556%04d', $index), 3_800_000);
        }

        return $customers;
    }

    /**
     * A buyer registered and activated at the bank with a third of the salary available (R3.3).
     */
    private function activated(Bank $bank, string $name, string $phone, int $salary): Customer
    {
        $customer = RegisterCustomer::run(new CustomerRegistration($name, $phone, '2051'.substr($phone, -8)));
        $customer->bank()->associate($bank);
        $customer->forceFill([
            'status' => Active::class, 'employer' => 'وزارة التعليم', 'declared_salary_amount' => $salary,
            'bank_salary_amount' => $salary, 'available_amount' => intdiv($salary * 3300, 10_000), 'account_number' => '0012'.substr($phone, -8),
            'activated_at' => now(),
        ])->save();

        return $customer;
    }

    /**
     * One of the 40 demo buyers, for the other history replays (BillingDemoSeeder's cash sales).
     */
    public static function buyer(int $index): Customer
    {
        return Customer::query()->where('phone', sprintf('+21892556%04d', $index))->firstOrFail();
    }
}
