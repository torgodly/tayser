<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Customers\RegisterCustomer;
use App\Actions\Plans\CreateInstallmentPlan;
use App\Data\Customers\CustomerRegistration;
use App\Enums\Orders\FulfilmentMethod;
use App\Enums\Orders\OrderItemStatus;
use App\Enums\Orders\OrderSource;
use App\Enums\Orders\PaymentType;
use App\Enums\Plans\PlanDuration;
use App\Models\Bank;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\States\Customers\Active;
use App\States\Orders\OrderStatus\Delivered;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Local demo plans and collection for الريادة للإلكترونيات at مصرف الجمهورية (MW6, B-5, B-6.1):
 * 45 customers bought an «آيفون 15» over 6 months (6,240.00 = 6 × 1,040.00) and received it before
 * the October deduction day. October was collected in full and paid to the store on 1 November:
 * 45 × 1,040.00 = 46,800.00, Tayser's share 7,800.00 (ADR 0002's November statement). November has
 * failures: two retried and collected on the 28th, one paid at the branch (RC-7781) and one moved to
 * the end of its plan (CollectionDemoCycle). Dates are fixed to the Figma month, November 2026.
 * Idempotent: skipped once the store has a plan.
 */
class CollectionDemoSeeder extends Seeder
{
    public const int PLANS = 45;

    private const array FIRST_NAMES = ['سالم', 'نوري', 'عادل', 'محمد', 'علي', 'خالد', 'فرج', 'عمر', 'يوسف', 'إبراهيم', 'مصطفى', 'حمزة', 'طارق', 'أسامة', 'هشام'];

    private const array FAMILY_NAMES = ['الورفلي', 'الحاسي', 'الككلي'];

    public function run(): void
    {
        $bank = Bank::query()->where('code', 'JMH')->first();
        $merchant = Merchant::query()->where('trade_name', 'الريادة للإلكترونيات')->first();
        $branch = $merchant?->branches()->where('name', 'فرع قرجي')->first();
        $iphone = $merchant === null ? null : Product::query()->whereBelongsTo($merchant)->where('name', 'آيفون 15 · 128GB')->first()?->variants()->first();

        if ($bank === null || $merchant === null || $branch === null || $iphone === null || $merchant->installmentPlans()->exists()) {
            return;
        }

        try {
            foreach ($this->customers($bank) as $index => $customer) {
                $this->at(sprintf('2026-10-%02d 11:00', 1 + $index % 20));
                CreateInstallmentPlan::run($this->deliveredOrder($customer, $branch, $iphone, 10482 + $index));
            }

            (new CollectionDemoCycle($bank, $merchant))->run(fn (string $moment) => $this->at($moment));
        } finally {
            Carbon::setTestNow();
            CarbonImmutable::setTestNow();
        }
    }

    /**
     * @return list<Customer>
     */
    private function customers(Bank $bank): array
    {
        $customers = [];

        for ($index = 0; $index < self::PLANS; $index++) {
            $name = self::FIRST_NAMES[$index % 15].' '.self::FAMILY_NAMES[intdiv($index, 15)];
            $customer = RegisterCustomer::run(new CustomerRegistration($name, sprintf('+21892556%04d', $index), sprintf('2051000%05d', 20000 + $index)));
            $customer->bank()->associate($bank);
            $customer->forceFill([
                'status' => Active::class, 'employer' => 'وزارة التعليم', 'declared_salary_amount' => 3_500_000,
                'bank_salary_amount' => 3_500_000, 'available_amount' => 1_155_000, 'account_number' => sprintf('0012%08d', 30000 + $index),
                'activated_at' => now(),
            ])->save();
            $customers[] = $customer;
        }

        return $customers;
    }

    private function deliveredOrder(Customer $customer, Branch $branch, ProductVariant $variant, int $number): Order
    {
        $schedule = array_fill(0, 6, 1_040_000);
        $order = new Order([
            'source' => OrderSource::App, 'payment_type' => PaymentType::Installment, 'fulfilment' => FulfilmentMethod::Pickup,
            'plan_months' => PlanDuration::SixMonths, 'rate_bps' => 2000, 'total_amount' => 6_240_000, 'merchant_total_amount' => 5_200_000,
            'monthly_amount' => 1_040_000, 'schedule' => $schedule, 'respond_by' => now()->addDay(),
        ]);
        $order->forceFill(['reference' => "TS-{$number}", 'status' => Delivered::class, 'accepted_at' => now(), 'ready_at' => now(), 'delivered_at' => now()]);
        $order->merchant()->associate($branch->merchant_id)->branch()->associate($branch)->customer()->associate($customer)->save();

        $item = $order->items()->make([
            'name' => 'آيفون 15 · 128GB', 'quantity' => 1, 'rate_bps' => 2000, 'merchant_installment_unit_amount' => 5_200_000,
            'customer_installment_unit_amount' => 6_240_000, 'unit_amount' => 6_240_000, 'line_amount' => 6_240_000,
            'plan_months' => PlanDuration::SixMonths, 'monthly_amount' => 1_040_000, 'schedule' => $schedule, 'status' => OrderItemStatus::Accepted,
        ]);
        $item->variant()->associate($variant)->save();

        return $order;
    }

    private function at(string $tripoliMoment): void
    {
        $moment = CarbonImmutable::parse($tripoliMoment, 'Africa/Tripoli')->utc();
        Carbon::setTestNow($moment);
        CarbonImmutable::setTestNow($moment);
    }
}
