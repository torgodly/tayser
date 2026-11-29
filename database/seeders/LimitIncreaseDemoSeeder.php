<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Customers\RecalculateCustomerAvailable;
use App\Actions\Customers\RegisterCustomer;
use App\Actions\LimitIncrease\ApproveLimitIncrease;
use App\Actions\LimitIncrease\ConsentToLimitIncrease;
use App\Actions\LimitIncrease\DeclineLimitIncrease;
use App\Actions\LimitIncrease\ExpireLimitIncreaseRequests;
use App\Actions\LimitIncrease\RecommendLimitIncrease;
use App\Actions\LimitIncrease\RejectLimitIncrease;
use App\Actions\LimitIncrease\RequestLimitIncrease;
use App\Actions\LimitIncrease\WithdrawLimitIncreaseRequest;
use App\Data\Customers\CustomerRegistration;
use App\Data\LimitIncrease\LimitIncreaseSubmission;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\LimitIncrease\LimitIncreaseReason;
use App\Enums\LimitIncrease\LimitIncreaseRejectionReason;
use App\Models\Bank;
use App\Models\Customer;
use App\Models\LimitIncreaseRequest;
use App\Models\Merchant;
use App\Models\User;
use App\States\Customers\Active;
use App\Support\Money\Lyd;
use Illuminate\Database\Seeder;

/**
 * Local demo limit increases from الريادة للإلكترونيات · فرع قرجي to customers of مصرف الجمهورية,
 * one per status, driven through the real actions. The design's example (B-4.1): a 3,000.00 salary
 * at 33% (990.00) asking +750.00, 58%, which needs the manager. Customers of their own (phones
 * +2189255502xx) so the activation demo stays as it is. Idempotent: a customer already seeded is skipped.
 */
class LimitIncreaseDemoSeeder extends Seeder
{
    /** @var list<array{name: string, phone: string, national_id: string, salary: int, increase: string, step: string}> */
    private const array REQUESTS = [
        ['name' => 'سالم الورفلي', 'phone' => '+218925550201', 'national_id' => '205100002201', 'salary' => 3_000_000, 'increase' => '750', 'step' => 'manager'],
        ['name' => 'آمنة القذافي', 'phone' => '+218925550202', 'national_id' => '205100002202', 'salary' => 2_400_000, 'increase' => '58', 'step' => 'customer'],
        ['name' => 'عبدالله الزنتاني', 'phone' => '+218925550203', 'national_id' => '205100002203', 'salary' => 2_800_000, 'increase' => '200', 'step' => 'bank'],
        ['name' => 'فاطمة بن غلبون', 'phone' => '+218925550204', 'national_id' => '205100002204', 'salary' => 3_200_000, 'increase' => '300', 'step' => 'approved'],
        ['name' => 'محمد الشريف', 'phone' => '+218925550205', 'national_id' => '205100002205', 'salary' => 3_000_000, 'increase' => '750', 'step' => 'partial'],
        ['name' => 'سعاد المقريف', 'phone' => '+218925550206', 'national_id' => '205100002206', 'salary' => 2_500_000, 'increase' => '400', 'step' => 'rejected'],
        ['name' => 'علي الككلي', 'phone' => '+218925550207', 'national_id' => '205100002207', 'salary' => 2_600_000, 'increase' => '150', 'step' => 'declined'],
        ['name' => 'هند السنوسي', 'phone' => '+218925550208', 'national_id' => '205100002208', 'salary' => 2_200_000, 'increase' => '120', 'step' => 'expired'],
        ['name' => 'طارق البرغثي', 'phone' => '+218925550209', 'national_id' => '205100002209', 'salary' => 2_900_000, 'increase' => '90', 'step' => 'withdrawn'],
    ];

    public function run(): void
    {
        $bank = Bank::query()->where('code', 'JMH')->firstOrFail();
        $merchant = Merchant::query()->where('trade_name', 'الريادة للإلكترونيات')->firstOrFail();
        $seller = $merchant->users()->holdingStaffRole([MerchantRole::Seller])->orderBy('id')->firstOrFail();
        $officer = $bank->users()->holdingStaffRole([BankRole::ActivationOfficer])->firstOrFail();

        foreach (self::REQUESTS as $row) {
            if (Customer::query()->where('phone', $row['phone'])->exists()) {
                continue;
            }

            $customer = $this->activeCustomer($bank, $row);
            $request = RequestLimitIncrease::run($seller, new LimitIncreaseSubmission($customer, Lyd::of($row['increase']), LimitIncreaseReason::InstallmentAboveAvailable, shortfall: Lyd::of($row['increase'])));
            $this->advance($request, $customer, $seller, $officer, $row['step']);
        }

        ExpireLimitIncreaseRequests::run();
    }

    /**
     * @param  array{name: string, phone: string, national_id: string, salary: int, increase: string, step: string}  $row
     */
    private function activeCustomer(Bank $bank, array $row): Customer
    {
        $customer = RegisterCustomer::run(new CustomerRegistration($row['name'], $row['phone'], $row['national_id']));
        $customer->forceFill([
            'status' => Active::class,
            'employer' => 'وزارة التعليم',
            'declared_salary_amount' => $row['salary'],
            'bank_salary_amount' => $row['salary'],
            'activated_at' => now(),
        ])->bank()->associate($bank)->save();
        RecalculateCustomerAvailable::run($customer, null, 'demo', false);

        return $customer->refresh();
    }

    private function advance(LimitIncreaseRequest $request, Customer $customer, User $seller, User $officer, string $step): void
    {
        match ($step) {
            'declined' => DeclineLimitIncrease::run($customer, $request),
            'withdrawn' => WithdrawLimitIncreaseRequest::run($seller, $request),
            'expired' => $request->forceFill(['customer_deadline_at' => now()->subMinute()])->save(),
            'customer' => null,
            default => $this->atBank(ConsentToLimitIncrease::run($customer, $request), $officer, $step),
        };
    }

    private function atBank(LimitIncreaseRequest $request, User $officer, string $step): void
    {
        match ($step) {
            'manager' => RecommendLimitIncrease::run($officer, $request, $request->requestedIncrease(), 'سجل سداد منتظم ومرتب ثابت منذ 3 سنوات'),
            'approved' => ApproveLimitIncrease::run($officer, $request, $request->requestedIncrease()),
            'partial' => ApproveLimitIncrease::run($officer, $request, Lyd::of('510')),
            'rejected' => RejectLimitIncrease::run($officer, $request, LimitIncreaseRejectionReason::HighDeductionRatio),
            default => null,
        };
    }
}
