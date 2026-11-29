<?php

declare(strict_types=1);

use App\Actions\Activation\AcceptBankSalary;
use App\Actions\Activation\ActivateCustomer;
use App\Actions\Customers\ConfirmSalaryUpdate;
use App\Actions\Customers\RecalculateBankCustomerLimits;
use App\Actions\Customers\ReinstateCustomer;
use App\Actions\Customers\RequestSalaryUpdate;
use App\Actions\Governance\DecideApproval;
use App\Actions\Organizations\ProposeBankLimitPolicy;
use App\Data\Organizations\BankLimitPolicyChange;
use App\Enums\Customers\SalaryUpdateSource;
use App\Enums\Governance\ApprovalDecision;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\BankRole;
use App\Enums\Organizations\BankLimitPolicy;
use App\Models\AuditEntry;
use App\Models\Bank;
use App\Models\BankCustomerRecord;
use App\Models\Customer;
use App\States\Activation\AwaitingCustomer;
use App\Support\Money\Lyd;
use Illuminate\Support\Facades\Queue;
use Tests\Support\ActivationScenario;

beforeEach(function (): void {
    $this->bank = Bank::factory()->create(['code' => 'JMH']);
    $this->manager = staffMember(BankRole::Manager, $this->bank);
    $this->systemAdmin = staffMember(BankRole::SystemAdmin, $this->bank);
    $this->officer = ActivationScenario::officer($this->bank);
    // Activated with no other deductions: 2,400.00 × 33% = 792.00; the bank file now shows a 380.00 loan.
    $this->customer = Customer::factory()->active($this->bank, 2_400_000)->create();
    BankCustomerRecord::factory()->matching($this->customer)->create(['existing_deductions_amount' => 380_000]);
    $this->approvePolicy = function (int $baseBps): void {
        $this->approval = ProposeBankLimitPolicy::run($this->manager, $this->bank, new BankLimitPolicyChange(BankLimitPolicy::FixedRatio, $baseBps, 5000), 'Change the base ratio');
        DecideApproval::run($this->systemAdmin, $this->approval, ApprovalDecision::Approve);
    };
});

it('refreshes the account\'s deductions from the bank file on a salary update (QA M3)', function (): void {
    $update = RequestSalaryUpdate::run($this->customer, Lyd::of('3000'), SalaryUpdateSource::Bank);

    ConfirmSalaryUpdate::run($this->officer, $update);

    // 3,000.00 × 33% − 380.00 = 610.00
    expect($this->customer->refresh()->existing_deductions_amount)->toBe(380_000)
        ->and($this->customer->available_amount)->toBe(610_000);
});

it('refreshes the account\'s deductions on a policy change and on reinstatement (QA M3)', function (): void {
    ($this->approvePolicy)(4000);

    // 2,400.00 × 40% − 380.00 = 580.00
    expect($this->customer->refresh()->available_amount)->toBe(580_000);

    BankCustomerRecord::query()->update(['existing_deductions_amount' => 100_000]);
    $suspended = $this->customer;
    $suspended->forceFill(['status' => 'suspended'])->save();
    ReinstateCustomer::run($this->officer, $suspended, 'سداد القرض');

    expect($this->customer->refresh()->existing_deductions_amount)->toBe(100_000)
        ->and($this->customer->available_amount)->toBe(860_000);
});

it('keeps the stored deductions when the bank file has no record of the customer (QA M3)', function (): void {
    BankCustomerRecord::query()->delete();
    ($this->approvePolicy)(4000);

    expect($this->customer->refresh()->existing_deductions_amount)->toBe(0)
        ->and($this->customer->available_amount)->toBe(960_000);
});

it('completes an activation awaiting the customer on the policy current at acceptance (QA M4)', function (): void {
    $request = ActivateCustomer::run($this->officer, ActivationScenario::inReview($this->officer, salary: '2600'));
    expect($request->status)->toBeInstanceOf(AwaitingCustomer::class)
        ->and($request->available_amount)->toBe(792_000);

    ($this->approvePolicy)(4000);
    $accepted = AcceptBankSalary::run($request->customer, $request);

    expect($accepted->available_amount)->toBe(960_000)
        ->and($accepted->customer->refresh()->available_amount)->toBe(960_000)
        ->and(sms()->lastMessageTo($accepted->customer->phone->formatE164()))->toContain('960.00');
});

it('commits the policy first and recalculates afterwards in queued chunks by id (QA L3)', function (): void {
    Queue::fake();
    Customer::factory()->count(2)->active($this->bank, 2_400_000)->create();

    ($this->approvePolicy)(4000);

    expect($this->bank->refresh()->base_ratio_bps)->toBe(4000)
        ->and($this->customer->refresh()->available_amount)->toBe(792_000);
    RecalculateBankCustomerLimits::assertPushed(1, fn ($action, array $parameters): bool => $parameters[0]->is($this->bank) && $parameters[1] === 'limit_policy:'.$this->approval->public_id);
});

it('recalculates chunk by chunk, queueing the next chunk, and is idempotent (QA L3)', function (): void {
    $others = Customer::factory()->count(2)->active($this->bank, 2_400_000)->create();
    $this->bank->forceFill(['base_ratio_bps' => 4000])->save();

    $changed = RecalculateBankCustomerLimits::run($this->bank, 'limit_policy:test', $this->systemAdmin, chunkSize: 2);
    $sent = count(sms()->sent());
    $again = RecalculateBankCustomerLimits::run($this->bank, 'limit_policy:test', $this->systemAdmin, chunkSize: 2);

    expect($changed)->toBe(2)
        ->and($again)->toBe(0)
        ->and(count(sms()->sent()))->toBe($sent)
        ->and($others->every(fn (Customer $customer): bool => $customer->refresh()->available_amount === 960_000))->toBeTrue()
        ->and(AuditEntry::query()->where('event', AuditEvent::CustomerAvailableRecalculated->value)->count())->toBe(3);
});
