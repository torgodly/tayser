<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Actions\Orders\AcceptOrder;
use App\Actions\Orders\MarkOrderDelivered;
use App\Actions\Orders\MarkOrderReady;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Organizations\BankIntegrationMode;
use App\Enums\Plans\PlanDuration;
use App\Models\Bank;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\DeductionBatch;
use App\Models\Installment;
use App\Models\InstallmentPlan;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\TayserOrganization;
use App\Models\TransferAccount;
use App\Models\User;
use App\Support\Deductions\SimulatedApiBankGateway;
use Carbon\CarbonImmutable;

/**
 * Plans, deductions and transfers test data built through the real actions: a customer of a bank
 * buys at الريادة (Tests\Support\Orders), the order is accepted, made ready and delivered, and the
 * OrderDelivered listener creates the plan. Times are Tripoli wall-clock moments.
 */
final class Collections
{
    public static function bank(BankIntegrationMode $mode = BankIntegrationMode::Api): Bank
    {
        TayserOrganization::query()->firstOr(fn (): TayserOrganization => TayserOrganization::factory()->create(['name' => 'تيسير']));

        return Bank::factory()->create(['name' => 'مصرف الجمهورية', 'code' => 'JMH'.random_int(100, 999), 'integration_mode' => $mode]);
    }

    public static function customer(Bank $bank, int $salaryAmount = 2_400_000): Customer
    {
        return Customer::factory()->active($bank, $salaryAmount)->create(['name' => 'سالم الورفلي']);
    }

    public static function at(string $tripoliMoment): CarbonImmutable
    {
        return CarbonImmutable::parse($tripoliMoment, 'Africa/Tripoli')->utc();
    }

    public static function deliver(Customer $customer, Branch $branch, ProductVariant ...$variants): Order
    {
        return self::deliverOrder($branch, Orders::place($customer, $branch, ...$variants));
    }

    public static function plan(Customer $customer, Branch $branch, ProductVariant ...$variants): InstallmentPlan
    {
        return self::deliver($customer, $branch, ...$variants)->installmentPlan()->firstOrFail();
    }

    /**
     * A delivered plan of the given length (the default checkout is 12 months).
     */
    public static function planOver(PlanDuration $duration, Customer $customer, Branch $branch, ProductVariant $variant): InstallmentPlan
    {
        $order = Orders::checkout($customer, Orders::cart([[$variant, $branch]], plans: [$branch->merchant_id => $duration]))->orders()->sole();

        return self::deliverOrder($branch, $order)->installmentPlan()->firstOrFail();
    }

    private static function deliverOrder(Branch $branch, Order $order): Order
    {
        $manager = User::query()->whereMorphedTo('organization', $branch->merchant)->where('branch_id', $branch->id)->holdingStaffRole([MerchantRole::BranchManager])->first()
            ?? staffMember(MerchantRole::BranchManager, branch: $branch);
        MarkOrderReady::run($manager, AcceptOrder::run($manager, $order));

        return MarkOrderDelivered::run($order->refresh());
    }

    public static function collector(Bank $bank): User
    {
        return staffMember(BankRole::CollectionOfficer, $bank);
    }

    public static function api(): SimulatedApiBankGateway
    {
        return app(SimulatedApiBankGateway::class);
    }

    public static function installment(InstallmentPlan $plan, int $sequence): Installment
    {
        return $plan->installments()->where('sequence', $sequence)->firstOrFail();
    }

    public static function batch(Bank $bank, int $attemptNo = DeductionBatch::FIRST_ATTEMPT): DeductionBatch
    {
        return $bank->deductionBatches()->where('attempt_no', $attemptNo)->latest('id')->firstOrFail();
    }

    public static function payableAccount(Branch $branch, Bank $bank): TransferAccount
    {
        return TransferAccount::factory()->usable()->for($branch->merchant)->for($bank)->create();
    }
}
