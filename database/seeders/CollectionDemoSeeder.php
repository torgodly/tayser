<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Catalog\SetBranchStock;
use App\Actions\Customers\RegisterCustomer;
use App\Data\Customers\CustomerRegistration;
use App\Enums\Identity\MerchantRole;
use App\Enums\Plans\PlanDuration;
use App\Models\Bank;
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
 * failures: two retried and collected on the 28th, one paid at the branch (RC-7781) and one moved to the end of its plan (CollectionDemoCycle).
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

            (new CollectionDemoCycle($bank, $merchant))->run(fn (string $moment) => $this->at($moment));
        });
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
            $name = self::FIRST_NAMES[$index % 15].' '.self::FAMILY_NAMES[intdiv($index, 15)];
            $customer = RegisterCustomer::run(new CustomerRegistration($name, sprintf('+21892556%04d', $index), sprintf('2051000%05d', 20000 + $index)));
            $customer->bank()->associate($bank);
            $customer->forceFill([
                'status' => Active::class, 'employer' => 'وزارة التعليم', 'declared_salary_amount' => 3_800_000,
                'bank_salary_amount' => 3_800_000, 'available_amount' => 1_254_000, 'account_number' => sprintf('0012%08d', 30000 + $index),
                'activated_at' => now(),
            ])->save();
            $customers[] = $customer;
        }

        return $customers;
    }

    /**
     * One of the 40 demo buyers, for the other history replays (BillingDemoSeeder's cash sales).
     */
    public static function buyer(int $index): Customer
    {
        return Customer::query()->where('phone', sprintf('+21892556%04d', $index))->firstOrFail();
    }
}
